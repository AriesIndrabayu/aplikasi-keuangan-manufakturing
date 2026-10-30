<script setup>
import { computed, ref } from "vue";

import roleService from "../../services/api/role.service";
import { useRoles } from "../../composables/administration/roles/useRoles";
import { useRolePermissions } from "../../composables/administration/roles/useRolePermissions";

import { useAuthStore } from "../../stores/auth.store";
import { getApiErrorMessage, getApiFieldErrors } from "../../utils/apiError";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import AppModal from "../../components/overlays/AppModal.vue";
import FormInput from "../../components/forms/FormInput.vue";
import env from "../../constants/env.js";
const authStore = useAuthStore();

const {
  roles,
  search,
  page,
  perPage,
  showTrashed,
  pagination,
  loading,
  errorMessage,
  tableRows,
  firstItem,
  lastItem,
  loadRoles,
  changePage,
  changePerPage,
  changeView,
} = useRoles();

const {
  permissions,
  selectedPermissionIds,
  loading: permissionsLoading,
  saving: permissionsSaving,
  errorMessage: permissionsError,
  search: permissionSearch,
  filteredPermissions,
  hasChanges: hasPermissionChanges,
  loadRolePermissions,
  togglePermission,
  saveRolePermissions,
  resetRolePermissions,
} = useRolePermissions();

const canManagePermissions = computed(() =>
  authStore.hasPermission("roles.permissions.manage"),
);

const showPermissionModal = ref(false);
const permissionTarget = ref(null);

async function openPermissionModal(role) {
  if (
    !canManagePermissions.value ||
    showTrashed.value ||
    !role ||
    isSuperAdmin(role)
  ) {
    return;
  }

  permissionTarget.value = role;
  showPermissionModal.value = true;

  await loadRolePermissions(role.id);
}

function closePermissionModal() {
  if (permissionsLoading.value || permissionsSaving.value) return;

  showPermissionModal.value = false;
  permissionTarget.value = null;
  resetRolePermissions();
}

async function savePermissions() {
  if (
    !canManagePermissions.value ||
    !permissionTarget.value ||
    isSuperAdmin(permissionTarget.value) ||
    permissionsLoading.value ||
    permissionsSaving.value
  ) {
    return;
  }

  const saved = await saveRolePermissions(permissionTarget.value.id);

  if (saved) {
    closePermissionModal();
  }
}

const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "code", label: "Kode Role" },
  { key: "name", label: "Nama Role" },
  { key: "description", label: "Deskripsi" },
  { key: "actions", label: "Aksi", width: "280px" },
];

const canCreate = computed(() => authStore.hasPermission("roles.create"));
const canUpdate = computed(() => authStore.hasPermission("roles.update"));
const canDelete = computed(() => authStore.hasPermission("roles.delete"));
const canRestore = computed(() => authStore.hasPermission("roles.restore"));
const canForceDelete = computed(() =>
  authStore.hasPermission("roles.force_delete"),
);

const showFormModal = ref(false);
const editingRole = ref(null);
const saving = ref(false);
const formError = ref("");
const fieldErrors = ref({});
const form = ref({ code: "", name: "", description: "" });

const showActionModal = ref(false);
const actionType = ref("");
const actionTarget = ref(null);
const actionLoading = ref(false);
const actionError = ref("");

function isSuperAdmin(role) {
  return role?.code === "SUPER_ADMIN";
}

function openCreate() {
  if (!canCreate.value || showTrashed.value) return;

  editingRole.value = null;
  form.value = { code: "", name: "", description: "" };
  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}

function openEdit(role) {
  if (!canUpdate.value || showTrashed.value || isSuperAdmin(role)) return;

  editingRole.value = role;
  form.value = {
    code: role.code ?? "",
    name: role.name ?? "",
    description: role.description ?? "",
  };
  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}

async function saveRole() {
  if (saving.value) return;
  if (
    editingRole.value &&
    (!canUpdate.value || isSuperAdmin(editingRole.value))
  )
    return;
  if (!editingRole.value && !canCreate.value) return;

  formError.value = "";
  fieldErrors.value = {};

  const payload = {
    code: form.value.code.trim().toUpperCase(),
    name: form.value.name.trim(),
    description: form.value.description.trim() || null,
  };

  if (!payload.code || !payload.name) {
    formError.value = "Kode role dan nama role wajib diisi.";
    return;
  }

  saving.value = true;

  try {
    if (editingRole.value) {
      await roleService.updateRole(editingRole.value.id, payload);
    } else {
      await roleService.createRole(payload);
    }

    showFormModal.value = false;
    await loadRoles();
  } catch (error) {
    fieldErrors.value = getApiFieldErrors(error);
    formError.value = getApiErrorMessage(
      error,
      "Role gagal disimpan. Periksa kembali data yang dimasukkan.",
    );
  } finally {
    saving.value = false;
  }
}

function openAction(type, role) {
  if (!role || isSuperAdmin(role)) return;

  if (type === "delete" && (!canDelete.value || showTrashed.value)) return;
  if (type === "restore" && (!canRestore.value || !showTrashed.value)) return;
  if (type === "forceDelete" && (!canForceDelete.value || !showTrashed.value))
    return;

  actionType.value = type;
  actionTarget.value = role;
  actionError.value = "";
  showActionModal.value = true;
}

async function confirmAction() {
  if (!actionTarget.value || actionLoading.value) return;

  const role = actionTarget.value;

  if (isSuperAdmin(role)) {
    actionError.value =
      "Role SUPER_ADMIN dilindungi dan tidak dapat diubah atau dihapus.";
    return;
  }

  const allowed = {
    delete: canDelete.value && !showTrashed.value,
    restore: canRestore.value && showTrashed.value,
    forceDelete: canForceDelete.value && showTrashed.value,
  };

  if (!allowed[actionType.value]) return;

  actionLoading.value = true;
  actionError.value = "";

  try {
    if (actionType.value === "delete") {
      await roleService.deleteRole(role.id);
    } else if (actionType.value === "restore") {
      await roleService.restoreRole(role.id);
    } else if (actionType.value === "forceDelete") {
      await roleService.forceDeleteRole(role.id);
    }

    showActionModal.value = false;
    actionTarget.value = null;

    if (roles.value.length === 1 && page.value > 1) {
      page.value -= 1;
    }

    await loadRoles();
  } catch (error) {
    actionError.value = getApiErrorMessage(
      error,
      "Operasi role gagal dilakukan.",
    );
  } finally {
    actionLoading.value = false;
  }
}

const actionTitle = computed(
  () =>
    ({
      delete: "Soft-delete Role",
      restore: "Restore Role",
      forceDelete: "Force-delete Role",
    })[actionType.value] ?? "Konfirmasi",
);

const actionDescription = computed(
  () =>
    ({
      delete:
        "Role akan dipindahkan ke daftar Role Terhapus dan masih dapat dipulihkan.",
      restore: "Role akan dikembalikan ke daftar Role Aktif.",
      forceDelete: "Role akan dihapus permanen dan tidak dapat dipulihkan.",
    })[actionType.value] ?? "",
);

function switchView(trashed) {
  changeView(trashed);
}
</script>

<template>
  <section class="roles-page">
    <header class="roles-page__header">
      <div>
        <h1 class="roles-page__title">Manajemen Roles</h1>
        <p class="roles-page__description">
          Kelola role dan siklus pemulihan role pada {{ env.appName }}.
        </p>
      </div>

      <AppButton
        v-if="canCreate && !showTrashed"
        icon="plus-lg"
        :disabled="loading"
        @click="openCreate"
      >
        Tambah Role
      </AppButton>
    </header>

    <AppAlert
      v-if="errorMessage"
      type="error"
      title="Terjadi Kesalahan"
      dismissible
      @close="errorMessage = ''"
    >
      {{ errorMessage }}
    </AppAlert>

    <div class="roles-page__card">
      <div class="roles-page__tabs">
        <button
          type="button"
          :class="{ 'roles-page__tab--active': !showTrashed }"
          :disabled="loading"
          @click="switchView(false)"
        >
          Role Aktif
        </button>
        <button
          type="button"
          :class="{ 'roles-page__tab--active': showTrashed }"
          :disabled="loading"
          @click="switchView(true)"
        >
          Role Terhapus
        </button>
      </div>

      <div class="roles-page__toolbar">
        <div class="roles-page__search">
          <FormInput
            v-model="search"
            name="role-search"
            placeholder="Cari kode, nama, atau deskripsi role..."
          />
        </div>

        <div class="roles-page__toolbar-actions">
          <label for="roles-per-page">Per halaman</label>
          <select
            id="roles-per-page"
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
          <span>Total {{ pagination.total }} role</span>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="tableRows"
        :loading="loading"
        empty-title="Role tidak ditemukan"
        :empty-message="
          showTrashed
            ? 'Tidak ada role terhapus yang sesuai.'
            : 'Coba gunakan kata kunci pencarian lain.'
        "
      >
        <template #cell-description="{ row }">
          {{ row.description || "—" }}
        </template>

        <template #cell-actions="{ row }">
          <div class="role-actions">
            <template v-if="!showTrashed">
              <AppButton
                v-if="canUpdate && !isSuperAdmin(row)"
                variant="secondary"
                size="sm"
                @click="openEdit(row)"
              >
                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                Edit
              </AppButton>

              <AppButton
                v-if="canManagePermissions && !isSuperAdmin(row)"
                variant="secondary"
                size="sm"
                :disabled="loading"
                @click="openPermissionModal(row)"
              >
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                Kelola Permission
              </AppButton>

              <AppButton
                v-if="canDelete && !isSuperAdmin(row)"
                variant="danger"
                size="sm"
                @click="openAction('delete', row)"
              >
                <i class="bi bi-trash" aria-hidden="true"></i>
                Hapus
              </AppButton>
            </template>

            <template v-else>
              <AppButton
                v-if="canRestore && !isSuperAdmin(row)"
                variant="secondary"
                size="sm"
                @click="openAction('restore', row)"
              >
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                Pulihkan
              </AppButton>

              <AppButton
                v-if="canForceDelete && !isSuperAdmin(row)"
                variant="danger"
                size="sm"
                @click="openAction('forceDelete', row)"
              >
                <i class="bi bi-trash3" aria-hidden="true"></i>
                Hapus Permanen
              </AppButton>
            </template>
          </div>
        </template>
      </DataTable>

      <footer class="roles-page__pagination">
        <span>
          Menampilkan {{ firstItem }}–{{ lastItem }} dari
          {{ pagination.total }} role
        </span>

        <div class="roles-page__pagination-actions">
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
      v-model="showFormModal"
      :title="editingRole ? 'Edit Role' : 'Tambah Role'"
      :close-on-overlay="!saving"
    >
      <AppAlert
        v-if="formError"
        type="error"
        title="Gagal menyimpan role"
        :message="formError"
      />

      <form class="role-form" @submit.prevent="saveRole">
        <FormInput
          v-model="form.code"
          name="role-code"
          label="Kode Role"
          :disabled="saving || Boolean(editingRole)"
          required
        />
        <p v-if="fieldErrors.code" class="role-form__field-error">
          {{ fieldErrors.code[0] }}
        </p>

        <FormInput
          v-model="form.name"
          name="role-name"
          label="Nama Role"
          :disabled="saving"
          required
        />
        <p v-if="fieldErrors.name" class="role-form__field-error">
          {{ fieldErrors.name[0] }}
        </p>

        <FormInput
          v-model="form.description"
          name="role-description"
          label="Deskripsi"
          :disabled="saving"
        />
        <p v-if="fieldErrors.description" class="role-form__field-error">
          {{ fieldErrors.description[0] }}
        </p>

        <div class="role-form__actions">
          <AppButton
            type="button"
            variant="secondary"
            :disabled="saving"
            @click="showFormModal = false"
          >
            Batal
          </AppButton>
          <AppButton type="submit" :loading="saving" :disabled="saving">
            Simpan
          </AppButton>
        </div>
      </form>
    </AppModal>

    <AppModal
      v-model="showActionModal"
      :title="actionTitle"
      size="sm"
      :close-on-overlay="!actionLoading"
    >
      <AppAlert
        v-if="actionError"
        type="error"
        title="Operasi gagal"
        :message="actionError"
      />

      <p>{{ actionDescription }}</p>

      <div v-if="actionTarget" class="role-action__target">
        <strong>{{ actionTarget.name }}</strong>
        <span>{{ actionTarget.code }}</span>
      </div>

      <template #footer>
        <AppButton
          variant="secondary"
          :disabled="actionLoading"
          @click="showActionModal = false"
        >
          Batal
        </AppButton>
        <AppButton
          :variant="actionType === 'restore' ? 'primary' : 'danger'"
          :loading="actionLoading"
          :disabled="actionLoading"
          @click="confirmAction"
        >
          {{
            actionType === "delete"
              ? "Soft-delete"
              : actionType === "restore"
                ? "Restore Role"
                : "Hapus Permanen"
          }}
        </AppButton>
      </template>
    </AppModal>

    <AppModal
      v-model="showPermissionModal"
      title="Kelola Permission Role"
      :close-on-overlay="!permissionsLoading && !permissionsSaving"
    >
      <div v-if="permissionTarget" class="role-permissions">
        <div class="role-permissions__target">
          <strong>{{ permissionTarget.name }}</strong>
          <span>{{ permissionTarget.code }}</span>
        </div>

        <p class="role-permissions__description">
          Pilih hak akses yang diberikan kepada role ini.
        </p>

        <AppAlert
          v-if="permissionsError"
          type="error"
          title="Pengelolaan permission gagal"
          :message="permissionsError"
        />

        <FormInput
          v-model="permissionSearch"
          name="permission-search"
          placeholder="Cari kode atau nama permission..."
          :disabled="permissionsLoading || permissionsSaving"
        />

        <div v-if="permissionsLoading" class="role-permissions__status">
          Memuat daftar permission...
        </div>

        <div
          v-else-if="!permissionsError && filteredPermissions.length === 0"
          class="role-permissions__status"
        >
          Permission tidak ditemukan.
        </div>

        <div v-else-if="!permissionsLoading" class="role-permissions__list">
          <label
            v-for="permission in filteredPermissions"
            :key="permission.id"
            class="role-permissions__item"
          >
            <input
              type="checkbox"
              :checked="selectedPermissionIds.includes(Number(permission.id))"
              :disabled="permissionsSaving"
              @change="togglePermission(permission.id, $event.target.checked)"
            />

            <span class="role-permissions__item-content">
              <strong>{{ permission.name }}</strong>
              <code>{{ permission.code }}</code>
              <small v-if="permission.description">
                {{ permission.description }}
              </small>
            </span>
          </label>
        </div>

        <div class="role-permissions__summary">
          {{ selectedPermissionIds.length }} permission dipilih dari
          {{ permissions.length }} permission tersedia
        </div>
      </div>

      <template #footer>
        <AppButton
          variant="secondary"
          :disabled="permissionsLoading || permissionsSaving"
          @click="closePermissionModal"
        >
          Batal
        </AppButton>

        <AppButton
          :loading="permissionsSaving"
          :disabled="
            permissionsLoading ||
            permissionsSaving ||
            !hasPermissionChanges ||
            Boolean(permissionsError) ||
            !canManagePermissions
          "
          @click="savePermissions"
        >
          Simpan Perubahan
        </AppButton>
      </template>
    </AppModal>
  </section>
</template>

<style scoped>
.roles-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.roles-page__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.roles-page__title {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.roles-page__description {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.roles-page__card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.roles-page__tabs {
  display: flex;
  gap: 8px;
  padding: 12px 18px 0;
  border-bottom: 1px solid var(--color-border);
}

.roles-page__tabs button {
  padding: 10px 12px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: var(--color-text-muted);
  cursor: pointer;
}

.roles-page__tabs .roles-page__tab--active {
  border-bottom-color: var(--color-primary);
  color: var(--color-primary);
  font-weight: 700;
}

.roles-page__toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.roles-page__search {
  width: min(100%, 380px);
}

.roles-page__toolbar-actions,
.roles-page__pagination,
.roles-page__pagination-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.roles-page__toolbar-actions,
.roles-page__pagination {
  color: var(--color-text-muted);
  font-size: 12px;
}

.roles-page__toolbar-actions select {
  min-width: 72px;
  padding: 8px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: inherit;
}

.roles-page__pagination {
  justify-content: space-between;
  padding: 16px 18px;
  border-top: 1px solid var(--color-border);
}

.role-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.role-form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.role-form__field-error {
  margin: -8px 0 0;
  color: var(--color-danger, #dc2626);
  font-size: 12px;
}

.role-form__actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 12px;
}

.role-action__target {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: 16px;
  padding: 12px;
  border: 1px solid var(--color-border);
  border-radius: 8px;
}

.role-action__target span {
  color: var(--color-text-muted);
  font-size: 12px;
}

@media (max-width: 768px) {
  .roles-page__header,
  .roles-page__toolbar,
  .roles-page__pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .roles-page__search {
    width: 100%;
  }

  .roles-page__toolbar-actions {
    flex-wrap: wrap;
  }

  .roles-page__pagination-actions {
    justify-content: space-between;
    flex-wrap: wrap;
  }
}

.role-permissions {
  display: flex;
  flex-direction: column;
  gap: 14px;
  min-width: 0;
}

.role-permissions__target {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px;
  border: 1px solid var(--color-border);
  border-radius: 8px;
}

.role-permissions__target span,
.role-permissions__description {
  color: var(--color-text-muted);
  font-size: 12px;
}

.role-permissions__description {
  margin: 0;
  line-height: 1.6;
}

.role-permissions__list {
  display: flex;
  flex-direction: column;
  gap: 0;
  max-height: 360px;
  overflow-y: auto;
  border: 1px solid var(--color-border);
  border-radius: 8px;
}

.role-permissions__item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 12px;
  cursor: pointer;
  border-bottom: 1px solid var(--color-border);
}

.role-permissions__item:last-child {
  border-bottom: 0;
}

.role-permissions__item input {
  margin-top: 4px;
  accent-color: var(--color-primary);
}

.role-permissions__item-content {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.role-permissions__item-content strong {
  font-size: 13px;
}

.role-permissions__item-content code {
  color: var(--color-primary);
  font-size: 11px;
  overflow-wrap: anywhere;
}

.role-permissions__item-content small {
  color: var(--color-text-muted);
  font-size: 12px;
  line-height: 1.5;
}

.role-permissions__summary,
.role-permissions__status {
  color: var(--color-text-muted);
  font-size: 12px;
}

.role-permissions__status {
  padding: 20px 8px;
  text-align: center;
}
</style>
