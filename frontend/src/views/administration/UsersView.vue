<script setup>
import { computed, ref } from "vue";

import userService from "../../services/api/user.service";
import { useUsers } from "../../composables/administration/users/useUsers";
import UserCreateModal from "../../components/administration/users/UserCreateModal.vue";
import UserEditModal from "../../components/administration/users/UserEditModal.vue";
import UserDetailModal from "../../components/administration/users/UserDetailModal.vue";
import UserRoleModal from "../../components/administration/users/UserRoleModal.vue";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import AppModal from "../../components/overlays/AppModal.vue";
import FormInput from "../../components/forms/FormInput.vue";
import StatusBadge from "../../components/display/StatusBadge.vue";
import { useAuthStore } from "../../stores/auth.store";

import { getApiErrorMessage, getApiFieldErrors } from "../../utils/apiError";
import env from "../../constants/env";

const authStore = useAuthStore();

const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "nip", label: "NIP" },
  { key: "name", label: "Nama Pengguna" },
  { key: "email", label: "Email" },
  { key: "status", label: "Status" },
  { key: "actions", label: "Aksi", width: "200px" },
];

const {
  users,
  search,
  page,
  perPage,
  pagination,
  loading,
  errorMessage,
  tableRows,
  firstItem,
  lastItem,
  loadUsers,
  changePage,
  changePerPage,
} = useUsers();

const showCreateModal = ref(false);
const saving = ref(false);
const formError = ref("");
const fieldErrors = ref({});
const form = ref({
  nip: "",
  name: "",
  email: "",
});

const showDetailModal = ref(false);
const showEditModal = ref(false);
const selectedUser = ref(null);
const showRoleModal = ref(false);
const roleTarget = ref(null);
const loadingDetail = ref(false);
const updating = ref(false);
const editError = ref("");
const editFieldErrors = ref({});

const showDeleteModal = ref(false);
const deleting = ref(false);
const deleteError = ref("");
const deleteTarget = ref(null);

const editForm = ref({
  nip: "",
  name: "",
  email: "",
  is_blocked: false,
});

const isDeveloper = computed(() => authStore.isDeveloper);

const canCreateUser = computed(() => authStore.hasPermission("users.create"));

const canUpdateUser = computed(() => authStore.hasPermission("users.update"));

const canManageUserRoles = computed(() =>
  authStore.hasPermission("users.roles.manage"),
);

const canDeleteUsers = computed(() => authStore.hasPermission("users.delete"));

function isSuperAdmin(user) {
  return (
    Array.isArray(user?.roles) &&
    user.roles.some((role) => role.code === "SUPER_ADMIN")
  );
}

function canDeleteUser(user) {
  // Developer boleh menghapus akun Super Admin.
  if (isDeveloper.value) {
    return true;
  }

  // Non-Developer tidak boleh menghapus akun Super Admin.
  if (isSuperAdmin(user)) {
    return false;
  }

  return true;
}

function openCreateModal() {
  if (!canCreateUser.value) return;

  form.value = { nip: "", name: "", email: "" };
  fieldErrors.value = {};
  formError.value = "";
  showCreateModal.value = true;
}

function closeCreateModal() {
  if (saving.value) return;
  showCreateModal.value = false;
}

async function createUser() {
  if (!canCreateUser.value) return;

  fieldErrors.value = {};
  formError.value = "";

  const payload = {
    nip: form.value.nip.trim(),
    name: form.value.name.trim(),
    email: form.value.email.trim(),
  };

  if (!payload.nip || !payload.name || !payload.email) {
    formError.value = "NIP, nama, dan email wajib diisi.";
    return;
  }

  saving.value = true;

  try {
    await userService.createUser(payload);

    showCreateModal.value = false;
    search.value = "";
    page.value = 1;

    await loadUsers();
  } catch (error) {
    fieldErrors.value = getApiFieldErrors(error);

    formError.value = getApiErrorMessage(
      error,
      "Pengguna gagal ditambahkan. Periksa kembali data yang dimasukkan.",
    );
  } finally {
    saving.value = false;
  }
}

async function openDetail(user) {
  loadingDetail.value = true;
  selectedUser.value = null;
  showDetailModal.value = true;

  try {
    const response = await userService.getUser(user.id);
    selectedUser.value = response.data;
  } catch (error) {
    showDetailModal.value = false;
    errorMessage.value = getApiErrorMessage(
      error,
      "Detail pengguna gagal dimuat.",
    );
  } finally {
    loadingDetail.value = false;
  }
}

function openRoleModal(user) {
  if (!canManageUserRoles.value) return;

  roleTarget.value = user;
  showRoleModal.value = true;
}

async function handleRolesSaved() {
  await loadUsers();
}

function openEdit(user) {
  if (!canUpdateUser.value) return;

  selectedUser.value = user;
  editForm.value = {
    nip: user.nip ?? "",
    name: user.name ?? "",
    email: user.email ?? "",
    is_blocked: Boolean(user.is_blocked),
  };

  editError.value = "";
  editFieldErrors.value = {};
  showEditModal.value = true;
}

async function updateUser() {
  if (!canUpdateUser.value) return;

  editError.value = "";
  editFieldErrors.value = {};

  const payload = {
    nip: editForm.value.nip.trim(),
    name: editForm.value.name.trim(),
    email: editForm.value.email.trim(),
    is_blocked: editForm.value.is_blocked,
  };

  if (!payload.nip || !payload.name || !payload.email) {
    editError.value = "NIP, nama, dan email wajib diisi.";
    return;
  }

  updating.value = true;

  try {
    await userService.updateUser(selectedUser.value.id, payload);
    showEditModal.value = false;
    await loadUsers();
  } catch (error) {
    editFieldErrors.value = getApiFieldErrors(error);

    editError.value = getApiErrorMessage(error, "Pengguna gagal diperbarui.");
  } finally {
    updating.value = false;
  }
}

function openDeleteModal(user) {
  if (!canDeleteUser(user)) {
    return;
  }

  deleteTarget.value = user;
  deleteError.value = "";
  showDeleteModal.value = true;
}

async function deleteUser() {
  if (!canDeleteUsers.value) return;

  if (!deleteTarget.value || deleting.value) {
    return;
  }

  if (!canDeleteUser(deleteTarget.value)) {
    deleteError.value = "Akun Super Admin hanya dapat dihapus oleh Developer.";
    return;
  }

  deleting.value = true;
  deleteError.value = "";

  try {
    await userService.deleteUser(deleteTarget.value.id);

    showDeleteModal.value = false;
    deleteTarget.value = null;

    // Jika data terakhir pada halaman terhapus,
    // kembali ke halaman sebelumnya.
    if (users.value.length === 1 && page.value > 1) {
      page.value -= 1;
    }

    await loadUsers();
  } catch (error) {
    deleteError.value = getApiErrorMessage(
      error,
      "Pengguna gagal dihapus. Silakan coba kembali.",
    );
  } finally {
    deleting.value = false;
  }
}
</script>

<template>
  <section class="users-page">
    <header class="users-page__header">
      <div>
        <h1 class="users-page__title">Manajemen Pengguna</h1>
        <p class="users-page__description">
          Kelola akun pengguna yang dapat mengakses {{ env.appName }}.
        </p>
      </div>

      <AppButton
        v-if="canCreateUser"
        icon="plus-lg"
        :disabled="loading"
        @click="openCreateModal"
      >
        Tambah Pengguna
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

    <div class="users-page__card">
      <div class="users-page__toolbar">
        <div class="users-page__search">
          <FormInput
            v-model="search"
            name="user-search"
            placeholder="Cari NIP, nama, atau email..."
          />
        </div>

        <div class="users-page__toolbar-actions">
          <label for="users-per-page">Per halaman</label>

          <select
            id="users-per-page"
            class="users-page__per-page"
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

          <span class="users-page__total">
            Total {{ pagination.total }} pengguna
          </span>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="tableRows"
        :loading="loading"
        empty-title="Pengguna tidak ditemukan"
        empty-message="Coba gunakan kata kunci pencarian yang berbeda."
      >
        <template #cell-status="{ row }">
          <StatusBadge
            :status="row.status"
            :label="row.is_blocked ? 'Diblokir' : 'Aktif'"
          />
        </template>

        <template #cell-actions="{ row }">
          <div class="user-actions">
            <AppButton
              v-if="canManageUserRoles"
              variant="secondary"
              size="sm"
              title="Kelola role pengguna"
              @click="openRoleModal(row)"
            >
              <i class="bi bi-shield-lock" aria-hidden="true"></i>
              Role
            </AppButton>

            <AppButton
              variant="secondary"
              size="sm"
              title="Detail pengguna"
              @click="openDetail(row)"
            >
              <i class="bi bi-eye" aria-hidden="true"></i>
              Detail
            </AppButton>

            <AppButton
              v-if="canUpdateUser"
              variant="secondary"
              size="sm"
              title="Edit pengguna"
              @click="openEdit(row)"
            >
              <i class="bi bi-pencil-square" aria-hidden="true"></i>
              Edit
            </AppButton>

            <AppButton
              v-if="canDeleteUsers"
              variant="danger"
              size="sm"
              title="Hapus pengguna"
              :disabled="!canDeleteUser(row) || deleting"
              @click="openDeleteModal(row)"
            >
              <i class="bi bi-trash" aria-hidden="true"></i>
              Hapus
            </AppButton>
          </div>
        </template>
      </DataTable>

      <footer class="users-page__pagination">
        <span class="users-page__pagination-info">
          Menampilkan {{ firstItem }}–{{ lastItem }} dari
          {{ pagination.total }} pengguna
        </span>

        <div class="users-page__pagination-actions">
          <AppButton
            variant="secondary"
            size="sm"
            :disabled="loading || page <= 1"
            @click="changePage(page - 1)"
          >
            Sebelumnya
          </AppButton>

          <span class="users-page__page-number">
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

    <UserCreateModal
      v-model="showCreateModal"
      :form="form"
      :saving="saving"
      :form-error="formError"
      :field-errors="fieldErrors"
      @submit="createUser"
      @close="closeCreateModal"
    />

    <UserDetailModal
      v-model="showDetailModal"
      :loading="loadingDetail"
      :user="selectedUser"
    />

    <UserEditModal
      v-model="showEditModal"
      :form="editForm"
      :updating="updating"
      :form-error="editError"
      :field-errors="editFieldErrors"
      @submit="updateUser"
    />

    <UserRoleModal
      v-model="showRoleModal"
      :user="roleTarget"
      @saved="handleRolesSaved"
    />

    <AppModal
      v-model="showDeleteModal"
      title="Konfirmasi Hapus Pengguna"
      size="sm"
      :close-on-overlay="!deleting"
    >
      <AppAlert
        v-if="deleteError"
        type="error"
        title="Penghapusan gagal"
        :message="deleteError"
      />

      <template v-if="deleteTarget">
        <p>Apakah Anda yakin ingin menghapus pengguna berikut?</p>

        <div class="user-detail">
          <div>
            <strong>NIP</strong>
            <span>{{ deleteTarget.nip }}</span>
          </div>

          <div>
            <strong>Nama</strong>
            <span>{{ deleteTarget.name }}</span>
          </div>

          <div>
            <strong>Email</strong>
            <span>{{ deleteTarget.email }}</span>
          </div>
        </div>

        <p class="text-danger mt-3">Tindakan ini tidak dapat dibatalkan.</p>
      </template>

      <template #footer>
        <AppButton
          variant="secondary"
          :disabled="deleting"
          @click="showDeleteModal = false"
        >
          Batal
        </AppButton>

        <AppButton
          variant="danger"
          :loading="deleting"
          :disabled="deleting"
          @click="deleteUser"
        >
          Hapus Pengguna
        </AppButton>
      </template>
    </AppModal>
  </section>
</template>

<style scoped>
.users-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.users-page__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.users-page__title {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.users-page__description {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.users-page__card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.users-page__toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.users-page__search {
  width: min(100%, 380px);
}

.users-page__total,
.users-page__pagination-info,
.users-page__page-number {
  color: var(--color-text-muted);
  font-size: 12px;
}

.users-page__total {
  white-space: nowrap;
}

.users-page__pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 16px 18px;
  border-top: 1px solid var(--color-border);
}

.users-page__pagination-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

.users-page__page-number {
  white-space: nowrap;
}

@media (max-width: 768px) {
  .users-page__header,
  .users-page__toolbar,
  .users-page__pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .users-page__title {
    font-size: 21px;
  }

  .users-page__search {
    width: 100%;
  }

  .users-page__pagination-actions {
    justify-content: space-between;
    flex-wrap: wrap;
  }
}

.user-actions {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
}

.user-detail {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.user-detail > div {
  display: grid;
  grid-template-columns: 100px minmax(0, 1fr);
  gap: 12px;
}

.user-detail strong {
  color: var(--color-text-muted);
  font-size: 12px;
}

.user-detail span {
  overflow-wrap: anywhere;
}

.user-form__checkbox {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
}

.users-page__toolbar-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.75rem;
}

.users-page__toolbar-actions label {
  color: var(--color-text-secondary, #64748b);
  font-size: 0.875rem;
  white-space: nowrap;
}

.users-page__per-page {
  min-width: 76px;
  padding: 0.55rem 0.75rem;
  border: 1px solid var(--color-border, #dbe1e8);
  border-radius: 0.5rem;
  background: var(--color-surface, #fff);
  color: inherit;
  font: inherit;
}

.users-page__per-page:focus-visible {
  outline: 2px solid var(--color-primary, #2563eb);
  outline-offset: 2px;
}

@media (max-width: 640px) {
  .users-page__toolbar-actions {
    flex-wrap: wrap;
  }
}
</style>
