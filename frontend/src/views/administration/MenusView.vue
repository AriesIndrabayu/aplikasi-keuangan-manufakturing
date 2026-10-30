<script setup>
import { computed, ref } from "vue";

import { useMenus } from "../../composables/administration/menus/useMenus";
import { useMenuRoles } from "../../composables/administration/menus/useMenuRoles";
import { useAuthStore } from "../../stores/auth.store";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import AppModal from "../../components/overlays/AppModal.vue";
import FormInput from "../../components/forms/FormInput.vue";

const authStore = useAuthStore();

const {
  search,
  page,
  perPage,
  pagination,
  loading,
  errorMessage,
  tableRows,
  firstItem,
  lastItem,
  loadMenus,
  changePage,
  changePerPage,
} = useMenus();

const {
  roles,
  selectedRoleIds,
  loading: rolesLoading,
  saving: rolesSaving,
  errorMessage: rolesError,
  search: roleSearch,
  filteredRoles,
  hasChanges,
  loadMenuRoles,
  toggleRole,
  saveMenuRoles,
  resetMenuRoles,
} = useMenuRoles();

const canManageRoles = computed(() =>
  authStore.hasPermission("menus.roles.manage"),
);

const showRoleModal = ref(false);
const menuTarget = ref(null);

const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "menuType", label: "Jenis Menu", width: "120px" },
  { key: "code", label: "Kode Menu" },
  { key: "name", label: "Nama Menu" },
  { key: "parentName", label: "Menu Induk" },
  { key: "route_name", label: "Route Name" },
  { key: "sort_order", label: "Urutan", width: "90px" },
  { key: "is_active", label: "Status", width: "100px" },
  { key: "actions", label: "Aksi", width: "170px" },
];

async function openRoleModal(menu) {
  if (!canManageRoles.value || !menu) return;

  menuTarget.value = menu;
  roleSearch.value = "";
  showRoleModal.value = true;

  await loadMenuRoles(menu.id);
}

function closeRoleModal() {
  if (rolesLoading.value || rolesSaving.value) return;

  showRoleModal.value = false;
  menuTarget.value = null;
  resetMenuRoles();
}

async function saveRoles() {
  if (
    !canManageRoles.value ||
    !menuTarget.value ||
    rolesLoading.value ||
    rolesSaving.value ||
    !hasChanges.value
  ) {
    return;
  }

  const saved = await saveMenuRoles(menuTarget.value.id);

  if (saved) {
    closeRoleModal();
    await loadMenus();
  }
}
</script>

<template>
  <section class="menus-page">
    <header class="menus-page__header">
      <div>
        <h1 class="menus-page__title">Manajemen Menu</h1>
        <p class="menus-page__description">
          Kelola menu sistem dan pengaturan akses menu berdasarkan Role.
        </p>
      </div>
    </header>

    <AppAlert
      v-if="errorMessage"
      type="error"
      title="Gagal Memuat Menu"
      dismissible
      @close="errorMessage = ''"
    >
      {{ errorMessage }}
    </AppAlert>

    <div class="menus-page__card">
      <div class="menus-page__toolbar">
        <div class="menus-page__search">
          <FormInput
            v-model="search"
            name="menu-search"
            placeholder="Cari kode atau nama menu..."
          />
        </div>

        <div class="menus-page__toolbar-actions">
          <label for="menus-per-page">Per halaman</label>
          <select
            id="menus-per-page"
            :value="perPage"
            :disabled="loading"
            @change="changePerPage($event.target.value)"
          >
            <option :value="10">10</option>
            <option :value="15">15</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>
          <span>Total {{ pagination.total }} menu</span>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="tableRows"
        :loading="loading"
        empty-title="Menu tidak ditemukan"
        empty-message="Coba gunakan kata kunci pencarian lain."
      >
        <template #cell-menuType="{ value }">
          <span
            class="menus-page__type"
            :class="
              value === 'Menu Induk'
                ? 'menus-page__type--parent'
                : 'menus-page__type--child'
            "
          >
            {{ value }}
          </span>
        </template>

        <template #cell-name="{ row, value }">
          <div
            class="menus-page__name"
            :style="{
              paddingLeft: row.depth ? `${row.depth * 20}px` : '0',
            }"
          >
            <i
              v-if="row.depth > 0"
              class="bi bi-arrow-return-right"
              aria-hidden="true"
            ></i>
            <strong v-if="row.depth === 0">{{ value }}</strong>
            <span v-else>{{ value }}</span>
          </div>
        </template>

        <template #cell-parentName="{ value }">
          {{ value || "—" }}
        </template>

        <template #cell-route_name="{ value }">
          <code>{{ value || "—" }}</code>
        </template>

        <template #cell-is_active="{ value }">
          <span
            class="menus-page__status"
            :class="
              value
                ? 'menus-page__status--active'
                : 'menus-page__status--inactive'
            "
          >
            {{ value ? "Aktif" : "Nonaktif" }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <AppButton
            v-if="canManageRoles"
            variant="secondary"
            size="sm"
            :disabled="loading"
            @click="openRoleModal(row)"
          >
            <i class="bi bi-people" aria-hidden="true"></i>
            Kelola Role
          </AppButton>
          <span v-else>—</span>
        </template>
      </DataTable>

      <footer class="menus-page__pagination">
        <span>
          Menampilkan {{ firstItem }}–{{ lastItem }} dari
          {{ pagination.total }} menu
        </span>

        <div class="menus-page__pagination-actions">
          <AppButton
            variant="secondary"
            size="sm"
            :disabled="loading || page <= 1"
            @click="changePage(page - 1)"
          >
            Sebelumnya
          </AppButton>

          <span>
            Halaman {{ pagination.current_page }} dari
            {{ pagination.last_page }}
          </span>

          <AppButton
            variant="secondary"
            size="sm"
            :disabled="loading || page >= pagination.last_page"
            @click="changePage(page + 1)"
          >
            Berikutnya
          </AppButton>
        </div>
      </footer>
    </div>

    <AppModal
      v-model="showRoleModal"
      :title="menuTarget ? `Kelola Role — ${menuTarget.name}` : 'Kelola Role'"
      size="lg"
      :close-on-overlay="!rolesLoading && !rolesSaving"
      @close="closeRoleModal"
    >
      <AppAlert
        v-if="rolesError"
        type="error"
        title="Terjadi Kesalahan"
        dismissible
        @close="rolesError = ''"
      >
        {{ rolesError }}
      </AppAlert>

      <p class="menus-page__modal-description">
        Pilih Role yang diizinkan mengakses menu ini. Perubahan belum disimpan
        sampai tombol Simpan ditekan.
      </p>

      <FormInput
        v-model="roleSearch"
        name="role-search"
        placeholder="Cari kode atau nama role..."
        :disabled="rolesLoading || rolesSaving"
      />

      <div v-if="rolesLoading" class="menus-page__loading">
        Memuat daftar Role...
      </div>

      <div v-else-if="filteredRoles.length" class="menus-page__role-list">
        <label
          v-for="role in filteredRoles"
          :key="role.id"
          class="menus-page__role-item"
        >
          <input
            type="checkbox"
            :checked="
              role.code === 'SUPER_ADMIN' ||
              selectedRoleIds.includes(Number(role.id))
            "
            :disabled="rolesSaving || role.code === 'SUPER_ADMIN'"
            @change="toggleRole(role.id, $event.target.checked)"
          />

          <span>
            <strong>{{ role.name }}</strong>
            <small>{{ role.code }}</small>
          </span>
        </label>
      </div>

      <p v-else class="menus-page__empty-roles">
        Tidak ada Role yang cocok dengan pencarian.
      </p>

      <template #footer>
        <span class="menus-page__selection-count">
          {{ selectedRoleIds.length }} Role dipilih
        </span>

        <AppButton
          variant="secondary"
          :disabled="rolesLoading || rolesSaving"
          @click="closeRoleModal"
        >
          Batal
        </AppButton>

        <AppButton
          :disabled="rolesLoading || rolesSaving || !hasChanges"
          :loading="rolesSaving"
          @click="saveRoles"
        >
          Simpan Perubahan
        </AppButton>
      </template>
    </AppModal>
  </section>
</template>

<style scoped>
.menus-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.menus-page__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.menus-page__title {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.menus-page__description {
  margin: 6px 0 0;
  color: var(--color-text-muted);
  font-size: 14px;
}

.menus-page__card {
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.menus-page__toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 14px;
  padding: 16px;
}

.menus-page__search {
  flex: 1;
  min-width: 220px;
  max-width: 440px;
}

.menus-page__toolbar-actions,
.menus-page__pagination,
.menus-page__pagination-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

.menus-page__toolbar-actions {
  flex-wrap: wrap;
  color: var(--color-text-muted);
  font-size: 13px;
}

.menus-page__toolbar-actions select {
  padding: 7px 10px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  background: var(--color-surface);
  color: var(--color-text);
}

.menus-page__type {
  display: inline-flex;
  align-items: center;
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

.menus-page__type--parent {
  background: rgb(37 99 235 / 10%);
  color: #2563eb;
}

.menus-page__type--child {
  background: rgb(100 116 139 / 10%);
  color: var(--color-text-muted);
}

.menus-page__name {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
}

.menus-page__name i {
  flex-shrink: 0;
  color: var(--color-text-muted);
}

.menus-page__status {
  display: inline-flex;
  padding: 4px 8px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
}

.menus-page__status--active {
  background: rgb(22 163 74 / 10%);
  color: #15803d;
}

.menus-page__status--inactive {
  background: rgb(100 116 139 / 12%);
  color: var(--color-text-muted);
}

.menus-page__pagination {
  justify-content: space-between;
  flex-wrap: wrap;
  padding: 14px 16px;
  border-top: 1px solid var(--color-border);
  color: var(--color-text-muted);
  font-size: 13px;
}

.menus-page__pagination-actions {
  flex-wrap: wrap;
}

.menus-page__modal-description {
  margin: 0 0 14px;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.menus-page__role-list {
  display: flex;
  flex-direction: column;
  gap: 2px;
  max-height: 360px;
  overflow-y: auto;
  margin-top: 14px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
}

.menus-page__role-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  cursor: pointer;
}

.menus-page__role-item + .menus-page__role-item {
  border-top: 1px solid var(--color-border);
}

.menus-page__role-item:hover {
  background: var(--color-background);
}

.menus-page__role-item input {
  width: 16px;
  height: 16px;
  flex: 0 0 auto;
  accent-color: var(--color-primary);
}

.menus-page__role-item span {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.menus-page__role-item strong {
  color: var(--color-text);
  font-size: 13px;
}

.menus-page__role-item small {
  color: var(--color-text-muted);
  font-size: 12px;
}

.menus-page__loading,
.menus-page__empty-roles {
  padding: 24px 12px;
  color: var(--color-text-muted);
  text-align: center;
  font-size: 13px;
}

.menus-page__selection-count {
  margin-right: auto;
  color: var(--color-text-muted);
  font-size: 13px;
}

@media (max-width: 768px) {
  .menus-page__header {
    flex-direction: column;
  }

  .menus-page__title {
    font-size: 21px;
  }

  .menus-page__pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .menus-page__pagination-actions {
    width: 100%;
    justify-content: space-between;
  }
}
</style>
