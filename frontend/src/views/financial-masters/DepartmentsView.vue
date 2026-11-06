<script setup>
import { computed, ref } from "vue";

import departmentService from "../../services/api/department.service.js";
import { useDepartments } from "../../composables/financial-masters/departments/useDepartments.js";
import { useAuthStore } from "../../stores/auth.store";
import { getApiErrorMessage, getApiFieldErrors } from "../../utils/apiError";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import AppModal from "../../components/overlays/AppModal.vue";
import FormInput from "../../components/forms/FormInput.vue";
import FormTextarea from "../../components/forms/FormTextarea.vue";
import env from "../../constants/env.js";

const authStore = useAuthStore();

const {
  departments,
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
  loadDepartments,
  changePage,
  changePerPage,
  changeView,
} = useDepartments();

// Permission
const canCreate = computed(() => authStore.hasPermission("departments.create"));

const canUpdate = computed(() => authStore.hasPermission("departments.update"));

const canDelete = computed(() => authStore.hasPermission("departments.delete"));

const canRestore = computed(() =>
  authStore.hasPermission("departments.restore"),
);

const canForceDelete = computed(() =>
  authStore.hasPermission("departments.force_delete"),
);

// Table
const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "code", label: "Kode Department", width: "170px" },
  { key: "name", label: "Nama Department" },
  { key: "description", label: "Deskripsi" },
  { key: "is_active", label: "Status", width: "110px" },
  { key: "actions", label: "Aksi", width: "260px" },
];

// Form modal
const showFormModal = ref(false);
const editingDepartment = ref(null);
const saving = ref(false);
const formError = ref("");
const fieldErrors = ref({});

const form = ref({
  code: "",
  name: "",
  description: "",
  is_active: true,
});

// Action modal
const showActionModal = ref(false);
const actionType = ref("");
const actionTarget = ref(null);
const actionLoading = ref(false);
const actionError = ref("");

// Open create
function openCreate() {
  if (!canCreate.value || showTrashed.value) return;

  editingDepartment.value = null;

  form.value = {
    code: "",
    name: "",
    description: "",
    is_active: true,
  };

  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}

// Open edit
function openEdit(costCenter) {
  if (!canUpdate.value || showTrashed.value) return;

  editingDepartment.value = costCenter;

  form.value = {
    code: costCenter.code ?? "",
    name: costCenter.name ?? "",
    description: costCenter.description ?? "",
    is_active: Boolean(costCenter.is_active),
  };

  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}

// Client-side validation
function validateForm() {
  const errors = {};

  const code = form.value.code.trim();
  const name = form.value.name.trim();

  if (!code) {
    errors.code = "Kode Department wajib diisi.";
  } else if (code.length > 30) {
    errors.code = "Kode Department maksimal 30 karakter.";
  }

  if (!name) {
    errors.name = "Nama Department wajib diisi.";
  } else if (name.length > 150) {
    errors.name = "Nama Department maksimal 150 karakter.";
  }

  return errors;
}

// Save
async function saveDepartment() {
  if (saving.value) return;

  if (editingDepartment.value && !canUpdate.value) return;
  if (!editingDepartment.value && !canCreate.value) return;

  formError.value = "";
  fieldErrors.value = {};

  const clientErrors = validateForm();

  if (Object.keys(clientErrors).length) {
    fieldErrors.value = clientErrors;
    formError.value = "Periksa kembali data Department yang dimasukkan.";
    return;
  }

  const payload = {
    code: form.value.code.trim().toUpperCase(),
    name: form.value.name.trim(),
    description: form.value.description.trim() || null,
    is_active: Boolean(form.value.is_active),
  };

  saving.value = true;

  try {
    if (editingDepartment.value) {
      await departmentService.updateDepartment(
        editingDepartment.value.id,
        payload,
      );
    } else {
      await departmentService.createDepartment(payload);
    }

    showFormModal.value = false;
    await loadDepartments();
  } catch (error) {
    fieldErrors.value = getApiFieldErrors(error);

    formError.value = getApiErrorMessage(
      error,
      "Department gagal disimpan. Periksa kembali data yang dimasukkan.",
    );
  } finally {
    saving.value = false;
  }
}

// Open action confirmation
function openAction(type, costCenter) {
  if (!costCenter) return;

  if (type === "delete" && (!canDelete.value || showTrashed.value)) return;
  if (type === "restore" && (!canRestore.value || !showTrashed.value)) return;

  if (type === "forceDelete" && (!canForceDelete.value || !showTrashed.value)) {
    return;
  }

  actionType.value = type;
  actionTarget.value = costCenter;
  actionError.value = "";
  showActionModal.value = true;
}

// Execute action
async function confirmAction() {
  if (!actionTarget.value || actionLoading.value) return;

  const costCenter = actionTarget.value;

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
      await departmentService.deleteDepartment(costCenter.id);
    } else if (actionType.value === "restore") {
      await departmentService.restoreDepartment(costCenter.id);
    } else if (actionType.value === "forceDelete") {
      await departmentService.forceDeleteDepartment(costCenter.id);
    }

    showActionModal.value = false;
    actionTarget.value = null;

    if (departments.value.length === 1 && page.value > 1) {
      page.value -= 1;
    }

    await loadDepartments();
  } catch (error) {
    actionError.value = getApiErrorMessage(
      error,
      "Operasi Department gagal dilakukan.",
    );
  } finally {
    actionLoading.value = false;
  }
}

// Confirmation title
const actionTitle = computed(
  () =>
    ({
      delete: "Soft Delete Department",
      restore: "Pulihkan Department",
      forceDelete: "Hapus Permanen Department",
    })[actionType.value] ?? "Konfirmasi",
);

// Confirmation description
const actionDescription = computed(
  () =>
    ({
      delete:
        "Department akan dipindahkan ke daftar data terhapus. Data masih dapat dipulihkan.",
      restore: "Department akan dikembalikan ke daftar Department aktif.",
      forceDelete:
        "Department akan dihapus permanen dan tidak dapat dipulihkan.",
    })[actionType.value] ?? "",
);

function switchView(trashed) {
  changeView(trashed);
}
</script>

<template>
  <section class="departments-page">
    <header class="departments-page__header">
      <div>
        <h1 class="departments-page__title">Department</h1>
        <p class="departments-page__description">
          Kelola daftar departemen untuk pencatatan dan pengelompokan aktivitas
          keuangan pada {{ env.appName }}.
        </p>
      </div>

      <AppButton
        v-if="canCreate && !showTrashed"
        icon="plus-lg"
        :disabled="loading"
        @click="openCreate"
      >
        Tambah Department
      </AppButton>
    </header>

    <AppAlert
      v-if="errorMessage"
      type="error"
      title="Data Department gagal dimuat"
      dismissible
      @close="errorMessage = ''"
    >
      {{ errorMessage }}
    </AppAlert>

    <div class="departments-page__card">
      <div class="departments-page__tabs">
        <button
          type="button"
          :class="{ 'departments-page__tab--active': !showTrashed }"
          :disabled="loading"
          @click="switchView(false)"
        >
          Department Aktif
        </button>

        <button
          type="button"
          :class="{ 'departments-page__tab--active': showTrashed }"
          :disabled="loading"
          @click="switchView(true)"
        >
          Department Terhapus
        </button>
      </div>

      <div class="departments-page__toolbar">
        <div class="departments-page__search">
          <FormInput
            v-model="search"
            name="cost-center-search"
            placeholder="Cari kode, nama, atau deskripsi Department..."
          />
        </div>

        <div class="departments-page__toolbar-actions">
          <label for="cost-centers-per-page">Per halaman</label>

          <select
            id="cost-centers-per-page"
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

          <span>Total {{ pagination.total }} Department</span>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="tableRows"
        :loading="loading"
        empty-title="Department tidak ditemukan"
        :empty-message="
          showTrashed
            ? 'Tidak ada Department terhapus yang sesuai.'
            : 'Coba gunakan kata kunci pencarian lain.'
        "
      >
        <template #cell-name="{ row }">
          <div class="department-name">
            <strong>{{ row.name }}</strong>
          </div>
        </template>

        <template #cell-description="{ row }">
          <span class="department-description">
            {{ row.description || "—" }}
          </span>
        </template>

        <template #cell-is_active="{ row }">
          <span
            class="department-status"
            :class="
              row.is_active
                ? 'department-status--active'
                : 'department-status--inactive'
            "
          >
            {{ row.is_active ? "Aktif" : "Nonaktif" }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <div class="department-actions">
            <template v-if="!showTrashed">
              <AppButton
                v-if="canUpdate"
                variant="secondary"
                size="sm"
                @click="openEdit(row)"
              >
                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                Edit
              </AppButton>

              <AppButton
                v-if="canDelete"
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
                v-if="canRestore"
                variant="secondary"
                size="sm"
                @click="openAction('restore', row)"
              >
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                Pulihkan
              </AppButton>

              <AppButton
                v-if="canForceDelete"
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

      <footer class="departments-page__pagination">
        <span>
          Menampilkan {{ firstItem }}–{{ lastItem }} dari
          {{ pagination.total }} Department
        </span>

        <div class="departments-page__pagination-actions">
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

    <!-- Form modal -->
    <AppModal
      v-model="showFormModal"
      :title="editingDepartment ? 'Edit Department' : 'Tambah Department'"
      size="lg"
      :close-on-overlay="!saving"
    >
      <AppAlert
        v-if="formError"
        type="error"
        title="Gagal menyimpan Department"
        :message="formError"
      />

      <form class="department-form" @submit.prevent="saveDepartment">
        <FormInput
          v-model="form.code"
          name="cost-center-code"
          label="Kode Department"
          placeholder="Contoh: HRD"
          :disabled="saving"
          :error="fieldErrors.code"
          :maxlength="30"
          required
          hint="Kode Department maksimal 30 karakter dan harus unik."
        />

        <FormInput
          v-model="form.name"
          name="department-name"
          label="Nama Department"
          placeholder="Contoh: Human Resource Department"
          :disabled="saving"
          :error="fieldErrors.name"
          :maxlength="150"
          required
        />

        <FormTextarea
          v-model="form.description"
          name="department-description"
          label="Deskripsi"
          placeholder="Keterangan tambahan Department..."
          :disabled="saving"
          :maxlength="1000"
          :error="fieldErrors.description"
        />

        <label class="department-form__checkbox">
          <input v-model="form.is_active" type="checkbox" :disabled="saving" />
          <span>Department aktif</span>
        </label>

        <div class="department-form__actions">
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

    <!-- Action confirmation modal -->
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

      <div v-if="actionTarget" class="cost-center-action__target">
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
              ? "Soft Delete"
              : actionType === "restore"
                ? "Pulihkan Department"
                : "Hapus Permanen"
          }}
        </AppButton>
      </template>
    </AppModal>
  </section>
</template>

<style scoped>
.departments-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.departments-page__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.departments-page__title {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.departments-page__description {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.departments-page__card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.departments-page__tabs {
  display: flex;
  gap: 8px;
  padding: 12px 18px 0;
  border-bottom: 1px solid var(--color-border);
}

.departments-page__tabs button {
  padding: 10px 12px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: var(--color-text-muted);
  cursor: pointer;
}

.departments-page__tabs .departments-page__tab--active {
  border-bottom-color: var(--color-primary);
  color: var(--color-primary);
  font-weight: 700;
}

.departments-page__toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.departments-page__search {
  width: min(100%, 420px);
}

.departments-page__toolbar-actions,
.departments-page__pagination,
.departments-page__pagination-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.departments-page__toolbar-actions,
.departments-page__pagination {
  color: var(--color-text-muted);
  font-size: 12px;
}

.departments-page__toolbar-actions select {
  min-width: 72px;
  padding: 8px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: inherit;
}

.departments-page__pagination {
  justify-content: space-between;
  padding: 16px 18px;
  border-top: 1px solid var(--color-border);
}

.department-name {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.department-description {
  color: var(--color-text-muted);
  font-size: 12px;
}

.department-status {
  display: inline-flex;
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
}

.department-status--active {
  background: #e8f5e9;
  color: #237a37;
}

.department-status--inactive {
  background: #f1f1f1;
  color: #666;
}

.department-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.department-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.department-form__checkbox {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--color-text);
  font-size: 13px;
}

.department-form__checkbox input {
  accent-color: var(--color-primary);
}

.department-form__actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 6px;
}

.cost-center-action__target {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: 16px;
  padding: 12px;
  border: 1px solid var(--color-border);
  border-radius: 8px;
}

.cost-center-action__target span {
  color: var(--color-text-muted);
  font-size: 12px;
}

@media (max-width: 768px) {
  .departments-page__header,
  .departments-page__toolbar,
  .departments-page__pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .departments-page__search {
    width: 100%;
  }

  .departments-page__toolbar-actions {
    flex-wrap: wrap;
  }

  .departments-page__pagination-actions {
    justify-content: space-between;
    flex-wrap: wrap;
  }
}
</style>
