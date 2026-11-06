<script setup>
import { computed, onMounted, ref } from "vue";

import customerService from "../../services/api/customer.service.js";
import taxCodeService from "../../services/api/tax-code.service.js";
import { useCustomers } from "../../composables/financial-masters/customers/useCustomers.js";
import { useAuthStore } from "../../stores/auth.store";
import { getApiErrorMessage, getApiFieldErrors } from "../../utils/apiError";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import AppModal from "../../components/overlays/AppModal.vue";
import FormInput from "../../components/forms/FormInput.vue";
import FormSelect from "../../components/forms/FormSelect.vue";
import FormTextarea from "../../components/forms/FormTextarea.vue";
import env from "../../constants/env.js";

const authStore = useAuthStore();

const {
  customers,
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
} = useCustomers();

const canCreate = computed(() => authStore.hasPermission("customers.create"));
const canUpdate = computed(() => authStore.hasPermission("customers.update"));
const canDelete = computed(() => authStore.hasPermission("customers.delete"));
const canRestore = computed(() => authStore.hasPermission("customers.restore"));
const canForceDelete = computed(() =>
  authStore.hasPermission("customers.force_delete"),
);

const taxCodes = ref([]);
const taxCodesLoading = ref(false);
const taxCodeLoadError = ref("");
const taxCodeOptions = computed(() => [
  { value: "0", label: "Tanpa Tax Code" },
  ...taxCodes.value.map((item) => ({
    value: String(item.id),
    label: `${item.code} · ${item.name} (${Number(item.rate ?? 0).toLocaleString("id-ID", { maximumFractionDigits: 4 })}%)`,
  })),
]);

async function loadTaxCodeOptions() {
  taxCodesLoading.value = true;
  try {
    const response = await taxCodeService.getTaxCodes({ per_page: 100 });
    taxCodes.value = (response.data ?? []).filter((item) => item.is_active);
  } catch (error) {
    taxCodes.value = [];
    taxCodeLoadError.value = getApiErrorMessage(
      error,
      "Daftar Tax Code aktif gagal dimuat.",
    );
  } finally {
    taxCodesLoading.value = false;
  }
}

onMounted(loadTaxCodeOptions);

const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "code", label: "Kode Customer", width: "140px" },
  { key: "name", label: "Nama Customer" },
  { key: "tax_code", label: "Tax Code", width: "180px" },
  { key: "tax_number", label: "NPWP", width: "170px" },
  { key: "phone", label: "Telepon", width: "130px" },
  { key: "is_active", label: "Status", width: "100px" },
  { key: "actions", label: "Aksi", width: "250px" },
];

const showFormModal = ref(false);
const editingCustomer = ref(null);
const saving = ref(false);
const formError = ref("");
const fieldErrors = ref({});

const emptyForm = () => ({
  code: "",
  name: "",
  tax_code_id: "0",
  tax_number: "",
  address: "",
  phone: "",
  email: "",
  is_active: true,
});

const form = ref(emptyForm());

function openCreate() {
  if (!canCreate.value || showTrashed.value) return;

  editingCustomer.value = null;
  form.value = emptyForm();
  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}

function openEdit(item) {
  if (!canUpdate.value || showTrashed.value) return;

  editingCustomer.value = item;
  form.value = {
    code: item.code ?? "",
    name: item.name ?? "",
    tax_code_id: item.tax_code_id ? String(item.tax_code_id) : "0",
    tax_number: item.tax_number ?? "",
    address: item.address ?? "",
    phone: item.phone ?? "",
    email: item.email ?? "",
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
  const taxNumber = form.value.tax_number.trim();
  const phone = form.value.phone.trim();
  const email = form.value.email.trim();

  if (!code) errors.code = "Kode Customer wajib diisi.";
  else if (code.length > 30)
    errors.code = "Kode Customer maksimal 30 karakter.";
  if (!name) errors.name = "Nama Customer wajib diisi.";
  else if (name.length > 150)
    errors.name = "Nama Customer maksimal 150 karakter.";
  if (taxNumber.length > 50) errors.tax_number = "NPWP maksimal 50 karakter.";
  if (phone.length > 30) errors.phone = "Nomor telepon maksimal 30 karakter.";
  if (email.length > 150) errors.email = "Email maksimal 150 karakter.";
  else if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email))
    errors.email = "Format email tidak valid.";
  return errors;
}

async function saveCustomer() {
  if (saving.value) return;
  if (editingCustomer.value && !canUpdate.value) return;
  if (!editingCustomer.value && !canCreate.value) return;

  formError.value = "";
  fieldErrors.value = {};

  const clientErrors = validateForm();
  if (Object.keys(clientErrors).length) {
    fieldErrors.value = clientErrors;
    formError.value = "Periksa kembali data Customer yang dimasukkan.";
    return;
  }

  const payload = {
    code: form.value.code.trim().toUpperCase(),
    name: form.value.name.trim(),
    tax_code_id:
      form.value.tax_code_id && form.value.tax_code_id !== "0"
        ? Number(form.value.tax_code_id)
        : null,
    tax_number: form.value.tax_number.trim() || null,
    address: form.value.address.trim() || null,
    phone: form.value.phone.trim() || null,
    email: form.value.email.trim().toLowerCase() || null,
    is_active: Boolean(form.value.is_active),
  };

  saving.value = true;

  try {
    if (editingCustomer.value) {
      await customerService.updateCustomer(editingCustomer.value.id, payload);
    } else {
      await customerService.createCustomer(payload);
    }

    showFormModal.value = false;
    await refreshData();
  } catch (error) {
    fieldErrors.value = getApiFieldErrors(error);
    formError.value = getApiErrorMessage(
      error,
      "Customer gagal disimpan. Periksa kembali data yang dimasukkan.",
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
      await customerService.deleteCustomer(item.id);
    } else if (actionType.value === "restore") {
      await customerService.restoreCustomer(item.id);
    } else if (actionType.value === "forceDelete") {
      await customerService.forceDeleteCustomer(item.id);
    }

    showActionModal.value = false;
    actionTarget.value = null;

    if (customers.value.length === 1 && page.value > 1) page.value -= 1;
    await refreshData();
  } catch (error) {
    actionError.value = getApiErrorMessage(
      error,
      "Operasi Customer gagal dilakukan.",
    );
  } finally {
    actionLoading.value = false;
  }
}

const actionTitle = computed(
  () =>
    ({
      delete: "Soft Delete Customer",
      restore: "Pulihkan Customer",
      forceDelete: "Hapus Permanen Customer",
    })[actionType.value] ?? "Konfirmasi",
);

const actionDescription = computed(
  () =>
    ({
      delete:
        "Data Customer akan dipindahkan ke daftar terhapus. Penghapusan dapat memengaruhi pilihan Customer pada transaksi baru.",
      restore: "Data Customer akan dikembalikan ke daftar aktif.",
      forceDelete:
        "Data Customer akan dihapus permanen dan tidak dapat dipulihkan. Pastikan data tidak lagi dibutuhkan.",
    })[actionType.value] ?? "",
);
</script>

<template>
  <section class="customer-page">
    <header class="customer-page__header">
      <div>
        <h1 class="customer-page__title">Customer</h1>
        <p class="customer-page__description">
          Kelola data pelanggan yang digunakan dalam transaksi keuangan
          {{ env.appName }}.
        </p>
      </div>

      <AppButton
        v-if="canCreate && !showTrashed"
        icon="plus-lg"
        :disabled="loading"
        @click="openCreate"
      >
        Tambah Customer
      </AppButton>
    </header>

    <AppAlert
      v-if="errorMessage"
      type="error"
      title="Data Customer gagal dimuat"
      dismissible
      @close="errorMessage = ''"
    >
      {{ errorMessage }}
    </AppAlert>

    <AppAlert
      v-if="taxCodeLoadError"
      type="warning"
      title="Daftar Tax Code tidak tersedia"
      :message="taxCodeLoadError"
    />

    <div class="customer-page__card">
      <div class="customer-page__tabs">
        <button
          type="button"
          :class="{ 'customer-page__tab--active': !showTrashed }"
          :disabled="loading"
          @click="changeView(false)"
        >
          Customer Aktif
        </button>
        <button
          type="button"
          :class="{ 'customer-page__tab--active': showTrashed }"
          :disabled="loading"
          @click="changeView(true)"
        >
          Customer Terhapus
        </button>
      </div>

      <div class="customer-page__toolbar">
        <div class="customer-page__search">
          <FormInput
            v-model="search"
            name="customer-search"
            placeholder="Cari kode, nama, NPWP, telepon, email, atau Tax Code..."
          />
        </div>

        <div class="customer-page__toolbar-actions">
          <label for="customer-per-page">Per halaman</label>
          <select
            id="customer-per-page"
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
          <span>Total {{ pagination.total }} Customer</span>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="tableRows"
        :loading="loading"
        empty-title="Customer tidak ditemukan"
        :empty-message="
          showTrashed
            ? 'Tidak ada Customer terhapus yang sesuai.'
            : 'Coba gunakan kata kunci pencarian lain.'
        "
      >
        <template #cell-tax_code="{ row }">
          <span v-if="row.tax_code"
            >{{ row.tax_code.code }} · {{ row.tax_code.name }}</span
          >
          <span v-else class="customer-muted">—</span>
        </template>

        <template #cell-is_active="{ row }">
          <span
            class="customer-status"
            :class="
              row.is_active
                ? 'customer-status--active'
                : 'customer-status--inactive'
            "
          >
            {{ row.is_active ? "Aktif" : "Nonaktif" }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <div class="customer-actions">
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

      <footer class="customer-page__pagination">
        <span>
          Menampilkan {{ firstItem }}–{{ lastItem }} dari
          {{ pagination.total }} Customer
        </span>

        <div class="customer-page__pagination-actions">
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
      :title="editingCustomer ? 'Edit Customer' : 'Tambah Customer'"
      size="lg"
      :close-on-overlay="!saving"
    >
      <AppAlert
        v-if="formError"
        type="error"
        title="Gagal menyimpan Customer"
        :message="formError"
      />

      <form class="customer-form" @submit.prevent="saveCustomer">
        <div class="customer-form__grid">
          <FormInput
            v-model="form.code"
            name="customer-code"
            label="Kode Customer"
            placeholder="Contoh: CUS-001"
            :disabled="saving"
            :error="fieldErrors.code"
            :maxlength="30"
            required
          />
          <FormInput
            v-model="form.name"
            name="customer-name"
            label="Nama Customer"
            placeholder="Contoh: PT Supplier Plastik"
            :disabled="saving"
            :error="fieldErrors.name"
            :maxlength="150"
            required
          />
          <FormSelect
            v-model="form.tax_code_id"
            name="customer-tax-code"
            label="Tax Code"
            :options="taxCodeOptions"
            placeholder="Pilih Tax Code"
            :disabled="saving || taxCodesLoading"
            :error="fieldErrors.tax_code_id"
            hint="Pilih Tanpa Tax Code jika Customer tidak menggunakan kode pajak."
          />
          <FormInput
            v-model="form.tax_number"
            name="customer-tax-number"
            label="NPWP"
            placeholder="Nomor Pokok Wajib Pajak"
            :disabled="saving"
            :error="fieldErrors.tax_number"
            :maxlength="50"
          />
          <FormInput
            v-model="form.phone"
            name="customer-phone"
            label="Telepon"
            placeholder="Contoh: 0221234567"
            :disabled="saving"
            :error="fieldErrors.phone"
            :maxlength="30"
          />
          <FormInput
            v-model="form.email"
            name="customer-email"
            label="Email"
            type="email"
            placeholder="purchasing@supplier.co.id"
            :disabled="saving"
            :error="fieldErrors.email"
            :maxlength="150"
          />
        </div>

        <FormTextarea
          v-model="form.address"
          name="customer-address"
          label="Alamat"
          placeholder="Alamat lengkap Customer..."
          :disabled="saving"
          :error="fieldErrors.address"
        />

        <label class="customer-form__checkbox">
          <input v-model="form.is_active" type="checkbox" :disabled="saving" />
          <span>Customer aktif</span>
        </label>

        <div class="customer-form__actions">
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

      <div v-if="actionTarget" class="customer-action__target">
        <strong>{{ actionTarget.name }}</strong>
        <span
          >{{ actionTarget.code }} ·
          {{ actionTarget.tax_number || "Tanpa NPWP" }}</span
        >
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
.customer-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.customer-page__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.customer-page__title {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.customer-page__description {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.customer-page__card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.customer-page__tabs {
  display: flex;
  gap: 8px;
  padding: 12px 18px 0;
  border-bottom: 1px solid var(--color-border);
}

.customer-page__tabs button {
  padding: 10px 12px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: var(--color-text-muted);
  cursor: pointer;
}

.customer-page__tabs .customer-page__tab--active {
  border-bottom-color: var(--color-primary);
  color: var(--color-primary);
  font-weight: 700;
}

.customer-page__toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.customer-page__search {
  width: min(100%, 420px);
}

.customer-page__toolbar-actions,
.customer-page__pagination,
.customer-page__pagination-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.customer-page__toolbar-actions,
.customer-page__pagination {
  color: var(--color-text-muted);
  font-size: 12px;
}

.customer-page__toolbar-actions select {
  min-width: 72px;
  padding: 8px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: inherit;
}

.customer-page__pagination {
  justify-content: space-between;
  padding: 16px 18px;
  border-top: 1px solid var(--color-border);
}

.customer-muted {
  color: var(--color-text-muted);
}

.customer-status {
  display: inline-flex;
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
}

.customer-status--active {
  background: #e8f5e9;
  color: #237a37;
}

.customer-status--inactive {
  background: #f1f1f1;
  color: #666;
}

.customer-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.customer-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.customer-form__grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.customer-form__checkbox {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--color-text);
  font-size: 13px;
}

.customer-form__checkbox input {
  accent-color: var(--color-primary);
}

.customer-form__actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 6px;
}

.customer-action__target {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: 16px;
  padding: 12px;
  border: 1px solid var(--color-border);
  border-radius: 8px;
}

.customer-action__target span {
  color: var(--color-text-muted);
  font-size: 12px;
}

@media (max-width: 768px) {
  .customer-page__header,
  .customer-page__toolbar,
  .customer-page__pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .customer-page__search {
    width: 100%;
  }

  .customer-page__toolbar-actions {
    flex-wrap: wrap;
  }

  .customer-page__pagination-actions {
    justify-content: space-between;
    flex-wrap: wrap;
  }

  .customer-form__grid {
    grid-template-columns: 1fr;
  }
}
</style>
