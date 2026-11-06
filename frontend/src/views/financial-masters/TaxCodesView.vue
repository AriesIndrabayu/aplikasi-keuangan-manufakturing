<script setup>
import { computed, ref } from "vue";

import taxCodeService from "../../services/api/tax-code.service.js";
import { useTaxCodes } from "../../composables/financial-masters/tax-codes/useTaxCodes.js";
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
  taxCodes,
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
  refreshData,
  changePage,
  changePerPage,
  changeView,
} = useTaxCodes();

const canCreate = computed(() => authStore.hasPermission("tax_codes.create"));
const canUpdate = computed(() => authStore.hasPermission("tax_codes.update"));
const canDelete = computed(() => authStore.hasPermission("tax_codes.delete"));
const canRestore = computed(() => authStore.hasPermission("tax_codes.restore"));
const canForceDelete = computed(() =>
  authStore.hasPermission("tax_codes.force_delete"),
);

const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "code", label: "Kode Pajak", width: "140px" },
  { key: "name", label: "Nama Pajak" },
  { key: "description", label: "Deskripsi" },
  { key: "tax_type", label: "Jenis Pajak", width: "140px" },
  { key: "rate", label: "Tarif (%)", width: "110px" },
  { key: "is_active", label: "Status", width: "100px" },
  { key: "actions", label: "Aksi", width: "250px" },
];

const showFormModal = ref(false);
const editingTaxCode = ref(null);
const saving = ref(false);
const formError = ref("");
const fieldErrors = ref({});

const emptyForm = () => ({
  code: "",
  name: "",
  tax_type: "",
  rate: "0",
  description: "",
  is_active: true,
});

const form = ref(emptyForm());

function openCreate() {
  if (!canCreate.value || showTrashed.value) return;

  editingTaxCode.value = null;
  form.value = emptyForm();
  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}

function openEdit(item) {
  if (!canUpdate.value || showTrashed.value) return;

  editingTaxCode.value = item;
  form.value = {
    code: item.code ?? "",
    name: item.name ?? "",
    tax_type: item.tax_type ?? "",
    rate: String(item.rate ?? "0"),
    description: item.description ?? "",
    is_active: Boolean(item.is_active),
  };

  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}

function validateForm() {
  const errors = {};
  const code = form.value.code.trim();
  const name = form.value.name.trim();
  const taxType = form.value.tax_type.trim();
  const rate = Number(form.value.rate);

  if (!code) errors.code = "Kode pajak wajib diisi.";
  else if (code.length > 30) errors.code = "Kode pajak maksimal 30 karakter.";

  if (!name) errors.name = "Nama pajak wajib diisi.";
  else if (name.length > 150) errors.name = "Nama pajak maksimal 150 karakter.";

  if (!taxType) errors.tax_type = "Jenis pajak wajib diisi.";
  else if (taxType.length > 30)
    errors.tax_type = "Jenis pajak maksimal 30 karakter.";

  if (form.value.rate === "" || !Number.isFinite(rate)) {
    errors.rate = "Tarif pajak wajib diisi dengan angka.";
  } else if (rate < 0 || rate > 100) {
    errors.rate = "Tarif pajak harus berada di antara 0 sampai 100.";
  }

  return errors;
}

async function saveTaxCode() {
  if (saving.value) return;
  if (editingTaxCode.value && !canUpdate.value) return;
  if (!editingTaxCode.value && !canCreate.value) return;

  formError.value = "";
  fieldErrors.value = {};

  const clientErrors = validateForm();
  if (Object.keys(clientErrors).length) {
    fieldErrors.value = clientErrors;
    formError.value = "Periksa kembali data Tax Code yang dimasukkan.";
    return;
  }

  const payload = {
    code: form.value.code.trim().toUpperCase(),
    name: form.value.name.trim(),
    tax_type: form.value.tax_type.trim(),
    rate: Number(form.value.rate),
    description: form.value.description.trim() || null,
    is_active: Boolean(form.value.is_active),
  };

  saving.value = true;

  try {
    if (editingTaxCode.value) {
      await taxCodeService.updateTaxCode(editingTaxCode.value.id, payload);
    } else {
      await taxCodeService.createTaxCode(payload);
    }

    showFormModal.value = false;
    await refreshData();
  } catch (error) {
    fieldErrors.value = getApiFieldErrors(error);
    formError.value = getApiErrorMessage(
      error,
      "Tax Code gagal disimpan. Periksa kembali data yang dimasukkan.",
    );
  } finally {
    saving.value = false;
  }
}

const showActionModal = ref(false);
const actionType = ref("");
const actionTarget = ref(null);
const actionLoading = ref(false);
const actionError = ref("");

function openAction(type, item) {
  if (!item) return;

  if (type === "delete" && (!canDelete.value || showTrashed.value)) return;
  if (type === "restore" && (!canRestore.value || !showTrashed.value)) return;
  if (type === "forceDelete" && (!canForceDelete.value || !showTrashed.value))
    return;

  actionType.value = type;
  actionTarget.value = item;
  actionError.value = "";
  showActionModal.value = true;
}

async function confirmAction() {
  if (!actionTarget.value || actionLoading.value) return;

  const item = actionTarget.value;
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
      await taxCodeService.deleteTaxCode(item.id);
    } else if (actionType.value === "restore") {
      await taxCodeService.restoreTaxCode(item.id);
    } else if (actionType.value === "forceDelete") {
      await taxCodeService.forceDeleteTaxCode(item.id);
    }

    showActionModal.value = false;
    actionTarget.value = null;

    if (taxCodes.value.length === 1 && page.value > 1) page.value -= 1;
    await refreshData();
  } catch (error) {
    actionError.value = getApiErrorMessage(
      error,
      "Operasi Tax Code gagal dilakukan.",
    );
  } finally {
    actionLoading.value = false;
  }
}

const actionTitle = computed(
  () =>
    ({
      delete: "Soft Delete Tax Code",
      restore: "Pulihkan Tax Code",
      forceDelete: "Hapus Permanen Tax Code",
    })[actionType.value] ?? "Konfirmasi",
);

const actionDescription = computed(
  () =>
    ({
      delete:
        "Data Tax Code akan dipindahkan ke daftar terhapus. Penghapusan dapat memengaruhi pilihan kode pajak pada transaksi baru.",
      restore: "Data Tax Code akan dikembalikan ke daftar aktif.",
      forceDelete:
        "Data Tax Code akan dihapus permanen dan tidak dapat dipulihkan. Pastikan data tidak lagi dibutuhkan.",
    })[actionType.value] ?? "",
);
</script>

<template>
  <section class="tax-code-page">
    <header class="tax-code-page__header">
      <div>
        <h1 class="tax-code-page__title">Tax Code</h1>
        <p class="tax-code-page__description">
          Kelola kode dan tarif pajak yang digunakan pada transaksi keuangan
          {{ env.appName }}.
        </p>
      </div>

      <AppButton
        v-if="canCreate && !showTrashed"
        icon="plus-lg"
        :disabled="loading"
        @click="openCreate"
      >
        Tambah Tax Code
      </AppButton>
    </header>

    <AppAlert
      v-if="errorMessage"
      type="error"
      title="Data Tax Code gagal dimuat"
      dismissible
      @close="errorMessage = ''"
    >
      {{ errorMessage }}
    </AppAlert>

    <div class="tax-code-page__card">
      <div class="tax-code-page__tabs">
        <button
          type="button"
          :class="{ 'tax-code-page__tab--active': !showTrashed }"
          :disabled="loading"
          @click="changeView(false)"
        >
          Tax Code Aktif
        </button>
        <button
          type="button"
          :class="{ 'tax-code-page__tab--active': showTrashed }"
          :disabled="loading"
          @click="changeView(true)"
        >
          Tax Code Terhapus
        </button>
      </div>

      <div class="tax-code-page__toolbar">
        <div class="tax-code-page__search">
          <FormInput
            v-model="search"
            name="tax-code-search"
            placeholder="Cari kode, nama, atau jenis pajak..."
          />
        </div>

        <div class="tax-code-page__toolbar-actions">
          <label for="tax-code-per-page">Per halaman</label>
          <select
            id="tax-code-per-page"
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
          <span>Total {{ pagination.total }} kode pajak</span>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="tableRows"
        :loading="loading"
        empty-title="Tax Code tidak ditemukan"
        :empty-message="
          showTrashed
            ? 'Tidak ada Tax Code terhapus yang sesuai.'
            : 'Coba gunakan kata kunci pencarian lain.'
        "
      >
        <template #cell-rate="{ row }">
          {{
            Number(row.rate ?? 0).toLocaleString("id-ID", {
              maximumFractionDigits: 4,
            })
          }}%
        </template>

        <template #cell-is_active="{ row }">
          <span
            class="tax-code-status"
            :class="
              row.is_active
                ? 'tax-code-status--active'
                : 'tax-code-status--inactive'
            "
          >
            {{ row.is_active ? "Aktif" : "Nonaktif" }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <div class="tax-code-actions">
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

      <footer class="tax-code-page__pagination">
        <span>
          Menampilkan {{ firstItem }}–{{ lastItem }} dari
          {{ pagination.total }} kode pajak
        </span>

        <div class="tax-code-page__pagination-actions">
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
      :title="editingTaxCode ? 'Edit Tax Code' : 'Tambah Tax Code'"
      size="lg"
      :close-on-overlay="!saving"
    >
      <AppAlert
        v-if="formError"
        type="error"
        title="Gagal menyimpan Tax Code"
        :message="formError"
      />

      <form class="tax-code-form" @submit.prevent="saveTaxCode">
        <div class="tax-code-form__grid">
          <FormInput
            v-model="form.code"
            name="tax-code-code"
            label="Kode Pajak"
            placeholder="Contoh: PPN-11"
            :disabled="saving"
            :error="fieldErrors.code"
            :maxlength="30"
            required
          />
          <FormInput
            v-model="form.name"
            name="tax-code-name"
            label="Nama Pajak"
            placeholder="Contoh: PPN Masukan 11%"
            :disabled="saving"
            :error="fieldErrors.name"
            :maxlength="150"
            required
          />
          <FormInput
            v-model="form.tax_type"
            name="tax-code-type"
            label="Jenis Pajak"
            placeholder="Contoh: VAT, PPh 21, PPh 23"
            :disabled="saving"
            :error="fieldErrors.tax_type"
            :maxlength="30"
            required
            hint="Isi sesuai klasifikasi pajak yang digunakan perusahaan."
          />
          <FormInput
            v-model="form.rate"
            name="tax-code-rate"
            label="Tarif Pajak (%)"
            type="number"
            placeholder="Contoh: 11"
            :disabled="saving"
            :error="fieldErrors.rate"
            required
            hint="Nilai harus berada pada rentang 0 sampai 100."
          />
        </div>

        <FormTextarea
          v-model="form.description"
          name="tax-code-description"
          label="Deskripsi"
          placeholder="Keterangan tambahan..."
          :disabled="saving"
          :error="fieldErrors.description"
        />

        <label class="tax-code-form__checkbox">
          <input v-model="form.is_active" type="checkbox" :disabled="saving" />
          <span>Tax Code aktif</span>
        </label>

        <div class="tax-code-form__actions">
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

      <div v-if="actionTarget" class="tax-code-action__target">
        <strong>{{ actionTarget.name }}</strong>
        <span>{{ actionTarget.code }} · {{ actionTarget.tax_type }}</span>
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
                ? "Pulihkan"
                : "Hapus Permanen"
          }}
        </AppButton>
      </template>
    </AppModal>
  </section>
</template>

<style scoped>
.tax-code-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.tax-code-page__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.tax-code-page__title {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.tax-code-page__description {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.tax-code-page__card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.tax-code-page__tabs {
  display: flex;
  gap: 8px;
  padding: 12px 18px 0;
  border-bottom: 1px solid var(--color-border);
}

.tax-code-page__tabs button {
  padding: 10px 12px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: var(--color-text-muted);
  cursor: pointer;
}

.tax-code-page__tabs .tax-code-page__tab--active {
  border-bottom-color: var(--color-primary);
  color: var(--color-primary);
  font-weight: 700;
}

.tax-code-page__toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.tax-code-page__search {
  width: min(100%, 420px);
}

.tax-code-page__toolbar-actions,
.tax-code-page__pagination,
.tax-code-page__pagination-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.tax-code-page__toolbar-actions,
.tax-code-page__pagination {
  color: var(--color-text-muted);
  font-size: 12px;
}

.tax-code-page__toolbar-actions select {
  min-width: 72px;
  padding: 8px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: inherit;
}

.tax-code-page__pagination {
  justify-content: space-between;
  padding: 16px 18px;
  border-top: 1px solid var(--color-border);
}

.tax-code-status {
  display: inline-flex;
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
}

.tax-code-status--active {
  background: #e8f5e9;
  color: #237a37;
}

.tax-code-status--inactive {
  background: #f1f1f1;
  color: #666;
}

.tax-code-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.tax-code-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.tax-code-form__grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.tax-code-form__checkbox {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--color-text);
  font-size: 13px;
}

.tax-code-form__checkbox input {
  accent-color: var(--color-primary);
}

.tax-code-form__actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 6px;
}

.tax-code-action__target {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: 16px;
  padding: 12px;
  border: 1px solid var(--color-border);
  border-radius: 8px;
}

.tax-code-action__target span {
  color: var(--color-text-muted);
  font-size: 12px;
}

@media (max-width: 768px) {
  .tax-code-page__header,
  .tax-code-page__toolbar,
  .tax-code-page__pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .tax-code-page__search {
    width: 100%;
  }

  .tax-code-page__toolbar-actions {
    flex-wrap: wrap;
  }

  .tax-code-page__pagination-actions {
    justify-content: space-between;
    flex-wrap: wrap;
  }

  .tax-code-form__grid {
    grid-template-columns: 1fr;
  }
}
</style>
