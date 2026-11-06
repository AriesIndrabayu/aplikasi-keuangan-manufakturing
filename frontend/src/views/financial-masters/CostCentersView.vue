<script setup>
import { computed, ref } from "vue";

import costCenterService from "../../services/api/cost-center.service";
import { useCostCenters } from "../../composables/financial-masters/cost-centers/useCostCenters";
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
  costCenters,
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
  loadCostCenters,
  changePage,
  changePerPage,
  changeView,
} = useCostCenters();

// Permission
const canCreate = computed(() =>
  authStore.hasPermission("cost_centers.create"),
);

const canUpdate = computed(() =>
  authStore.hasPermission("cost_centers.update"),
);

const canDelete = computed(() =>
  authStore.hasPermission("cost_centers.delete"),
);

const canRestore = computed(() =>
  authStore.hasPermission("cost_centers.restore"),
);

const canForceDelete = computed(() =>
  authStore.hasPermission("cost_centers.force_delete"),
);

// Table
const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "code", label: "Kode Cost Center", width: "170px" },
  { key: "name", label: "Nama Cost Center" },
  { key: "description", label: "Deskripsi" },
  { key: "is_active", label: "Status", width: "110px" },
  { key: "actions", label: "Aksi", width: "260px" },
];

// Form modal
const showFormModal = ref(false);
const editingCostCenter = ref(null);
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

  editingCostCenter.value = null;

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

  editingCostCenter.value = costCenter;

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
    errors.code = "Kode Cost Center wajib diisi.";
  } else if (code.length > 30) {
    errors.code = "Kode Cost Center maksimal 30 karakter.";
  }

  if (!name) {
    errors.name = "Nama Cost Center wajib diisi.";
  } else if (name.length > 150) {
    errors.name = "Nama Cost Center maksimal 150 karakter.";
  }

  return errors;
}

// Save
async function saveCostCenter() {
  if (saving.value) return;

  if (editingCostCenter.value && !canUpdate.value) return;
  if (!editingCostCenter.value && !canCreate.value) return;

  formError.value = "";
  fieldErrors.value = {};

  const clientErrors = validateForm();

  if (Object.keys(clientErrors).length) {
    fieldErrors.value = clientErrors;
    formError.value = "Periksa kembali data Cost Center yang dimasukkan.";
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
    if (editingCostCenter.value) {
      await costCenterService.updateCostCenter(
        editingCostCenter.value.id,
        payload,
      );
    } else {
      await costCenterService.createCostCenter(payload);
    }

    showFormModal.value = false;
    await loadCostCenters();
  } catch (error) {
    fieldErrors.value = getApiFieldErrors(error);

    formError.value = getApiErrorMessage(
      error,
      "Cost Center gagal disimpan. Periksa kembali data yang dimasukkan.",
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
      await costCenterService.deleteCostCenter(costCenter.id);
    } else if (actionType.value === "restore") {
      await costCenterService.restoreCostCenter(costCenter.id);
    } else if (actionType.value === "forceDelete") {
      await costCenterService.forceDeleteCostCenter(costCenter.id);
    }

    showActionModal.value = false;
    actionTarget.value = null;

    if (costCenters.value.length === 1 && page.value > 1) {
      page.value -= 1;
    }

    await loadCostCenters();
  } catch (error) {
    actionError.value = getApiErrorMessage(
      error,
      "Operasi Cost Center gagal dilakukan.",
    );
  } finally {
    actionLoading.value = false;
  }
}

// Confirmation title
const actionTitle = computed(
  () =>
    ({
      delete: "Soft Delete Cost Center",
      restore: "Pulihkan Cost Center",
      forceDelete: "Hapus Permanen Cost Center",
    })[actionType.value] ?? "Konfirmasi",
);

// Confirmation description
const actionDescription = computed(
  () =>
    ({
      delete:
        "Cost Center akan dipindahkan ke daftar data terhapus. Data masih dapat dipulihkan.",
      restore: "Cost Center akan dikembalikan ke daftar Cost Center aktif.",
      forceDelete:
        "Cost Center akan dihapus permanen dan tidak dapat dipulihkan.",
    })[actionType.value] ?? "",
);

function switchView(trashed) {
  changeView(trashed);
}
</script>

<template>
  <section class="cost-centers-page">
    <header class="cost-centers-page__header">
      <div>
        <h1 class="cost-centers-page__title">Cost Center</h1>
        <p class="cost-centers-page__description">
          Kelola daftar pusat biaya untuk pencatatan dan pengelompokan aktivitas
          keuangan pada {{ env.appName }}.
        </p>
      </div>

      <AppButton
        v-if="canCreate && !showTrashed"
        icon="plus-lg"
        :disabled="loading"
        @click="openCreate"
      >
        Tambah Cost Center
      </AppButton>
    </header>

    <AppAlert
      v-if="errorMessage"
      type="error"
      title="Data Cost Center gagal dimuat"
      dismissible
      @close="errorMessage = ''"
    >
      {{ errorMessage }}
    </AppAlert>

    <div class="cost-centers-page__card">
      <div class="cost-centers-page__tabs">
        <button
          type="button"
          :class="{ 'cost-centers-page__tab--active': !showTrashed }"
          :disabled="loading"
          @click="switchView(false)"
        >
          Cost Center Aktif
        </button>

        <button
          type="button"
          :class="{ 'cost-centers-page__tab--active': showTrashed }"
          :disabled="loading"
          @click="switchView(true)"
        >
          Cost Center Terhapus
        </button>
      </div>

      <div class="cost-centers-page__toolbar">
        <div class="cost-centers-page__search">
          <FormInput
            v-model="search"
            name="cost-center-search"
            placeholder="Cari kode, nama, atau deskripsi Cost Center..."
          />
        </div>

        <div class="cost-centers-page__toolbar-actions">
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

          <span>Total {{ pagination.total }} Cost Center</span>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="tableRows"
        :loading="loading"
        empty-title="Cost Center tidak ditemukan"
        :empty-message="
          showTrashed
            ? 'Tidak ada Cost Center terhapus yang sesuai.'
            : 'Coba gunakan kata kunci pencarian lain.'
        "
      >
        <template #cell-name="{ row }">
          <div class="cost-center-name">
            <strong>{{ row.name }}</strong>
          </div>
        </template>

        <template #cell-description="{ row }">
          <span class="cost-center-description">
            {{ row.description || "—" }}
          </span>
        </template>

        <template #cell-is_active="{ row }">
          <span
            class="cost-center-status"
            :class="
              row.is_active
                ? 'cost-center-status--active'
                : 'cost-center-status--inactive'
            "
          >
            {{ row.is_active ? "Aktif" : "Nonaktif" }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <div class="cost-center-actions">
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

      <footer class="cost-centers-page__pagination">
        <span>
          Menampilkan {{ firstItem }}–{{ lastItem }} dari
          {{ pagination.total }} Cost Center
        </span>

        <div class="cost-centers-page__pagination-actions">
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
      :title="editingCostCenter ? 'Edit Cost Center' : 'Tambah Cost Center'"
      size="lg"
      :close-on-overlay="!saving"
    >
      <AppAlert
        v-if="formError"
        type="error"
        title="Gagal menyimpan Cost Center"
        :message="formError"
      />

      <form class="cost-center-form" @submit.prevent="saveCostCenter">
        <FormInput
          v-model="form.code"
          name="cost-center-code"
          label="Kode Cost Center"
          placeholder="Contoh: CC-PROD-001"
          :disabled="saving"
          :error="fieldErrors.code"
          :maxlength="30"
          required
          hint="Kode Cost Center maksimal 30 karakter dan harus unik."
        />

        <FormInput
          v-model="form.name"
          name="cost-center-name"
          label="Nama Cost Center"
          placeholder="Contoh: Departemen Produksi"
          :disabled="saving"
          :error="fieldErrors.name"
          :maxlength="150"
          required
        />

        <FormTextarea
          v-model="form.description"
          name="cost-center-description"
          label="Deskripsi"
          placeholder="Keterangan tambahan Cost Center..."
          :disabled="saving"
          :maxlength="1000"
          :error="fieldErrors.description"
        />

        <label class="cost-center-form__checkbox">
          <input v-model="form.is_active" type="checkbox" :disabled="saving" />
          <span>Cost Center aktif</span>
        </label>

        <div class="cost-center-form__actions">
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
                ? "Pulihkan Cost Center"
                : "Hapus Permanen"
          }}
        </AppButton>
      </template>
    </AppModal>
  </section>
</template>

<style scoped>
.cost-centers-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.cost-centers-page__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.cost-centers-page__title {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.cost-centers-page__description {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.cost-centers-page__card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.cost-centers-page__tabs {
  display: flex;
  gap: 8px;
  padding: 12px 18px 0;
  border-bottom: 1px solid var(--color-border);
}

.cost-centers-page__tabs button {
  padding: 10px 12px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: var(--color-text-muted);
  cursor: pointer;
}

.cost-centers-page__tabs .cost-centers-page__tab--active {
  border-bottom-color: var(--color-primary);
  color: var(--color-primary);
  font-weight: 700;
}

.cost-centers-page__toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.cost-centers-page__search {
  width: min(100%, 420px);
}

.cost-centers-page__toolbar-actions,
.cost-centers-page__pagination,
.cost-centers-page__pagination-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.cost-centers-page__toolbar-actions,
.cost-centers-page__pagination {
  color: var(--color-text-muted);
  font-size: 12px;
}

.cost-centers-page__toolbar-actions select {
  min-width: 72px;
  padding: 8px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: inherit;
}

.cost-centers-page__pagination {
  justify-content: space-between;
  padding: 16px 18px;
  border-top: 1px solid var(--color-border);
}

.cost-center-name {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.cost-center-description {
  color: var(--color-text-muted);
  font-size: 12px;
}

.cost-center-status {
  display: inline-flex;
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
}

.cost-center-status--active {
  background: #e8f5e9;
  color: #237a37;
}

.cost-center-status--inactive {
  background: #f1f1f1;
  color: #666;
}

.cost-center-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.cost-center-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.cost-center-form__checkbox {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--color-text);
  font-size: 13px;
}

.cost-center-form__checkbox input {
  accent-color: var(--color-primary);
}

.cost-center-form__actions {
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
  .cost-centers-page__header,
  .cost-centers-page__toolbar,
  .cost-centers-page__pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .cost-centers-page__search {
    width: 100%;
  }

  .cost-centers-page__toolbar-actions {
    flex-wrap: wrap;
  }

  .cost-centers-page__pagination-actions {
    justify-content: space-between;
    flex-wrap: wrap;
  }
}
</style>
