
<script setup>
import { computed, reactive, ref } from "vue";
import { useApBills } from "../../composables/account-payable/useApBills";

import FormSelect from "../../components/forms/FormSelect.vue";
import FormInput from "../../components/forms/FormInput.vue";
import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import AppModal from "../../components/overlays/AppModal.vue";
import { useAuthStore } from "../../stores/auth.store";
import env from "../../constants/env.js";

const authStore = useAuthStore();

const {
  paginatedBills,
  vendors,
  accounts,
  search,
  statusFilter,
  vendorFilter,
  dateFrom,
  dateTo,
  currentPage,
  perPage,
  totalItems,
  totalPages,
  loading,
  masterLoading,
  submitting,
  deleting,
  posting,
  errorMessage,
  masterErrorMessage,
  getVendorName,
  refreshBills,
  resetFilters,
  handlePageChange,
  handlePerPageChange,
  createBill,
  updateBill,
  deleteBill,
  postBill,
  fetchBillDetail,
} = useApBills();

const canCreate = computed(() =>
  authStore.hasPermission("ap_bills.create")
);
const canUpdate = computed(() =>
  authStore.hasPermission("ap_bills.update")
);
const canDelete = computed(() =>
  authStore.hasPermission("ap_bills.delete")
);
const canPost = computed(() =>
  authStore.hasPermission("ap_bills.post")
);

const vendorOptions = computed(() =>
  vendors.value.map((vendor) => ({
    value: String(vendor.id),
    label: `${vendor.code ? `${vendor.code} - ` : ""}${vendor.name}`,
  }))
);

const accountOptions = computed(() =>
  accounts.value.map((account) => ({
    value: String(account.id),
    label: `${account.code} - ${account.name}`,
  }))
);

const statusOptions = [
  { value: "", label: "Semua status" },
  { value: "draft", label: "Draft" },
  { value: "posted", label: "Posted" },
];

const billColumns = [
  { key: "number", label: "No.", width: "56px" },
  { key: "bill_number", label: "No. Tagihan" },
  { key: "vendor_name", label: "Supplier" },
  { key: "bill_date", label: "Tanggal Tagihan" },
  { key: "due_date", label: "Jatuh Tempo" },
  { key: "total_amount", label: "Total Tagihan" },
  { key: "status", label: "Status" },
  { key: "actions", label: "Aksi", width: "190px" },
];

function getErrorMessage(
  error,
  fallback = "Terjadi kesalahan saat memproses tagihan."
) {
  const payload =
    error?.response?.data ?? error?.data ?? error;
  const apiError = payload?.error ?? payload;
  const details = apiError?.details;

  if (details && typeof details === "object") {
    const labels = {
      vendor_id: "Supplier",
      bill_number: "Nomor tagihan",
      bill_date: "Tanggal tagihan",
      due_date: "Tanggal jatuh tempo",
      notes: "Catatan",
      details: "Rincian tagihan",
    };

    const messages = Object.entries(details).flatMap(
      ([field, value]) => {
        const label = labels[field] ?? field;
        const fieldMessages = Array.isArray(value)
          ? value
          : [value];

        return fieldMessages
          .filter(Boolean)
          .map((message) => `${label}: ${message}`);
      }
    );

    if (messages.length) return messages.join(" ");
  }

  return apiError?.message || error?.message || fallback;
}

function extractValidationErrors(error) {
  const payload =
    error?.response?.data ?? error?.data ?? error;
  const details =
    payload?.error?.details ?? payload?.details ?? {};
  const result = {};

  for (const [key, value] of Object.entries(details)) {
    result[key] = Array.isArray(value) ? value[0] : value;
  }

  return result;
}

// =====================================================
// FORM CREATE / EDIT
// =====================================================

const showFormModal = ref(false);
const saving = ref(false);
const formError = ref("");
const fieldErrors = ref({});
const editingBill = ref(null);

const initialDetail = () => ({
  account_id: "",
  description: "",
  quantity: "1",
  unit: "",
  unit_price: "0",
  discount_amount: "0",
  tax_amount: "0",
});

const initialForm = () => ({
  vendor_id: "",
  bill_number: "",
  bill_date: new Date().toISOString().slice(0, 10),
  due_date: new Date().toISOString().slice(0, 10),
  notes: "",
  details: [initialDetail()],
});

const form = reactive(initialForm());

const formSubtotal = computed(() =>
  form.details.reduce((sum, detail) => {
    const quantity = Number(detail.quantity) || 0;
    const unitPrice = Number(detail.unit_price) || 0;
    const discount = Number(detail.discount_amount) || 0;

    return sum + Math.max(quantity * unitPrice - discount, 0);
  }, 0)
);

const formDiscount = computed(() =>
  form.details.reduce(
    (sum, detail) =>
      sum + (Number(detail.discount_amount) || 0),
    0
  )
);

const formTax = computed(() =>
  form.details.reduce(
    (sum, detail) => sum + (Number(detail.tax_amount) || 0),
    0
  )
);

const formGrandTotal = computed(() =>
  formSubtotal.value + formTax.value
);

function resetForm() {
  Object.assign(form, initialForm());
  fieldErrors.value = {};
  formError.value = "";
}

function openCreateModal() {
  if (!canCreate.value) return;

  editingBill.value = null;
  resetForm();
  showFormModal.value = true;
}

async function openEditModal(bill) {
  if (!canUpdate.value || bill.status !== "draft") return;

  editingBill.value = bill;
  resetForm();
  showFormModal.value = true;

  try {
    const detail = await fetchBillDetail(bill.id);
    const billDetails = Array.isArray(detail?.details)
      ? detail.details
      : [];

    Object.assign(form, {
      vendor_id: String(detail?.vendor_id ?? ""),
      bill_number: detail?.bill_number ?? "",
      bill_date: detail?.bill_date ?? "",
      due_date: detail?.due_date ?? "",
      notes: detail?.notes ?? "",
      details: billDetails.length
        ? billDetails.map((item) => ({
            account_id: String(item.account_id ?? ""),
            description: item.description ?? "",
            quantity: String(item.quantity ?? "1"),
            unit: item.unit ?? "",
            unit_price: String(item.unit_price ?? "0"),
            discount_amount: String(
              item.discount_amount ?? "0"
            ),
            tax_amount: String(item.tax_amount ?? "0"),
          }))
        : [initialDetail()],
    });
  } catch (error) {
    formError.value = getErrorMessage(
      error,
      "Detail tagihan gagal dimuat."
    );
  }
}

function addDetail() {
  form.details.push(initialDetail());
}

function removeDetail(index) {
  if (form.details.length <= 1) return;
  form.details.splice(index, 1);
}

function lineSubtotal(detail) {
  const quantity = Number(detail.quantity) || 0;
  const unitPrice = Number(detail.unit_price) || 0;
  const discount = Number(detail.discount_amount) || 0;

  return Math.max(quantity * unitPrice - discount, 0);
}

function lineTotal(detail) {
  return (
    lineSubtotal(detail) +
    (Number(detail.tax_amount) || 0)
  );
}

async function saveBill() {
  if (saving.value) return;

  saving.value = true;
  formError.value = "";
  fieldErrors.value = {};

  const payload = {
    vendor_id: Number(form.vendor_id),
    bill_number: form.bill_number.trim(),
    bill_date: form.bill_date,
    due_date: form.due_date,
    notes: form.notes.trim() || null,
    details: form.details.map((detail) => ({
      account_id: Number(detail.account_id),
      description: detail.description.trim(),
      quantity: Number(detail.quantity),
      unit: detail.unit.trim() || null,
      unit_price: Number(detail.unit_price),
      discount_amount: Number(
        detail.discount_amount || 0
      ),
      tax_amount: Number(detail.tax_amount || 0),
    })),
  };

  try {
    if (editingBill.value) {
      await updateBill(editingBill.value.id, payload);
    } else {
      await createBill(payload);
    }

    showFormModal.value = false;
    editingBill.value = null;
    resetForm();
    await refreshBills();
  } catch (error) {
    fieldErrors.value = extractValidationErrors(error);
    formError.value = getErrorMessage(
      error,
      "Tagihan gagal disimpan."
    );
  } finally {
    saving.value = false;
  }
}

// =====================================================
// DETAIL MODAL
// =====================================================

const showDetailModal = ref(false);
const detailLoading = ref(false);
const detailError = ref("");
const detailBill = ref(null);

async function openDetailModal(bill) {
  showDetailModal.value = true;
  detailLoading.value = true;
  detailError.value = "";
  detailBill.value = bill;

  try {
    detailBill.value = await fetchBillDetail(bill.id);
  } catch (error) {
    detailError.value = getErrorMessage(
      error,
      "Detail tagihan gagal dimuat."
    );
  } finally {
    detailLoading.value = false;
  }
}

// =====================================================
// ACTION MODAL
// =====================================================

const showActionModal = ref(false);
const actionType = ref("");
const actionTarget = ref(null);
const actionError = ref("");
const actionSaving = ref(false);

const actionTitle = computed(() =>
  actionType.value === "post"
    ? "Posting Tagihan"
    : "Hapus Tagihan"
);

const actionDescription = computed(() =>
  actionType.value === "post"
    ? "Tagihan akan diposting dan masuk ke perhitungan hutang. Pastikan data tagihan sudah benar."
    : "Tagihan draft ini akan dihapus. Tagihan yang sudah diposting tidak dapat dihapus."
);

function openActionModal(type, bill) {
  if (type === "post" &&
      (!canPost.value || bill.status !== "draft")) return;

  if (type === "delete" &&
      (!canDelete.value || bill.status !== "draft")) return;

  actionType.value = type;
  actionTarget.value = bill;
  actionError.value = "";
  showActionModal.value = true;
}

async function confirmAction() {
  if (!actionTarget.value || actionSaving.value) return;

  actionSaving.value = true;
  actionError.value = "";

  try {
    if (actionType.value === "post") {
      await postBill(actionTarget.value.id);
    } else if (actionType.value === "delete") {
      await deleteBill(actionTarget.value.id);
    }

    showActionModal.value = false;
    actionTarget.value = null;
    await refreshBills();
  } catch (error) {
    actionError.value = getErrorMessage(
      error,
      "Aksi tagihan gagal diproses."
    );
  } finally {
    actionSaving.value = false;
  }
}

// =====================================================
// FORMATTERS
// =====================================================

function formatDate(value) {
  if (!value) return "-";

  const date = new Date(
    `${String(value).slice(0, 10)}T00:00:00`
  );

  if (Number.isNaN(date.getTime())) return "-";

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(date);
}

function formatCurrency(value) {
  if (value === null || value === undefined || value === "") {
    return "-";
  }

  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value));
}

function formatQuantity(value) {
  return new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 4,
  }).format(Number(value ?? 0));
}

function statusLabel(status) {
  return status === "posted"
    ? "Posted"
    : status === "draft"
      ? "Draft"
      : status || "-";
}

function statusClass(status) {
  return status === "posted"
    ? "bill-status--posted"
    : status === "draft"
      ? "bill-status--draft"
      : "bill-status--default";
}

</script>

<template>
  <div class="container-fluid bill-page">
    <div class="bill-page__heading">
      <div>
        <h1 class="bill-page__title">Tagihan Supplier</h1>
        <p class="bill-page__subtitle">
          Kelola tagihan supplier dan pantau status hutang
          {{ env.appName }}.
        </p>
      </div>

      <AppButton
        variant="secondary"
        icon="arrow-clockwise"
        :loading="loading"
        :disabled="loading"
        @click="refreshBills"
      >
        Refresh
      </AppButton>
    </div>

    <AppAlert
      v-if="errorMessage"
      type="error"
      title="Gagal memuat tagihan"
      :message="errorMessage"
      class="bill-error"
    />

    <AppAlert
      v-if="masterErrorMessage"
      type="warning"
      title="Data master belum tersedia"
      :message="masterErrorMessage"
      class="bill-error"
    />

    <section class="card bill-list-card">
      <section class="card bill-filter-card">
        <div class="card-body">
          <div class="bill-filter-grid">
            <div class="bill-filter-search">
              <label for="bill-search" class="form-label">
                Pencarian
              </label>
              <div class="input-group bill-input-group">
                <span class="input-group-text">
                  <i class="bi bi-search"></i>
                </span>
                <input
                  id="bill-search"
                  v-model.trim="search"
                  type="search"
                  class="form-control"
                  placeholder="Cari nomor tagihan atau supplier..."
                />
              </div>
            </div>

            <div>
              <FormSelect
                v-model="statusFilter"
                name="bill-status"
                label="Status"
                :options="statusOptions"
                placeholder="Semua status"
              />
            </div>

            <div>
              <FormSelect
                v-model="vendorFilter"
                name="bill-vendor"
                label="Supplier"
                :options="vendorOptions"
                placeholder="Semua supplier"
              />
            </div>

            <button
              type="button"
              class="btn btn-sm btn-link bill-reset"
              @click="resetFilters"
            >
              <i class="bi bi-arrow-counterclockwise"></i>
              Reset filter
            </button>
          </div>

          <div class="bill-date-filters">
            <div>
              <label for="bill-date-from" class="form-label">
                Tanggal dari
              </label>
              <input
                id="bill-date-from"
                v-model="dateFrom"
                type="date"
                class="form-control"
              />
            </div>
            <div>
              <label for="bill-date-to" class="form-label">
                Tanggal sampai
              </label>
              <input
                id="bill-date-to"
                v-model="dateTo"
                type="date"
                class="form-control"
              />
            </div>
          </div>
        </div>
      </section>

      <div class="bill-list-card__header">
        <div>
          <h2 class="bill-section-title">Daftar Tagihan</h2>
          <p class="bill-section-caption">
            Daftar tagihan supplier sesuai kata kunci dan filter.
          </p>
        </div>

        <div class="d-flex align-items-center gap-2">
          <span class="bill-count">
            <strong>{{ totalItems }}</strong> tagihan
          </span>
          <AppButton
            v-if="canCreate"
            icon="plus-lg"
            :disabled="masterLoading"
            @click="openCreateModal"
          >
            Tambah Tagihan
          </AppButton>
        </div>
      </div>

      <DataTable
        :columns="billColumns"
        :rows="paginatedBills"
        :loading="loading"
        min-width="1100px"
        empty-title="Tagihan tidak ditemukan"
        empty-message="Coba ubah kata kunci atau reset filter yang digunakan."
      >
        <template #cell-number="{ row }">
          {{
            (currentPage - 1) * perPage +
            paginatedBills.findIndex((item) => item.id === row.id) + 1
          }}
        </template>

        <template #cell-bill_number="{ row }">
          <span class="fw-semibold text-nowrap">
            {{ row.bill_number || "-" }}
          </span>
        </template>

        <template #cell-vendor_name="{ row }">
          <span class="bill-vendor">
            {{ getVendorName(row) }}
          </span>
        </template>

        <template #cell-bill_date="{ value }">
          <span class="text-nowrap">{{ formatDate(value) }}</span>
        </template>

        <template #cell-due_date="{ value }">
          <span class="text-nowrap">{{ formatDate(value) }}</span>
        </template>

        <template #cell-total_amount="{ value }">
          <span class="text-nowrap bill-amount">
            {{ formatCurrency(value) }}
          </span>
        </template>

        <template #cell-status="{ value }">
          <span class="bill-status" :class="statusClass(value)">
            <span class="bill-status__dot"></span>
            {{ statusLabel(value) }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-items-center justify-content-end gap-1">
            <AppButton
              variant="secondary"
              size="sm"
              icon="eye"
              title="Detail tagihan"
              @click="openDetailModal(row)"
            >
              Detail
            </AppButton>

            <AppButton
              v-if="row.status === 'draft' && canUpdate"
              variant="secondary"
              size="sm"
              icon="pencil-square"
              title="Edit tagihan"
              @click="openEditModal(row)"
            >
              Edit
            </AppButton>

            <AppButton
              v-if="row.status === 'draft' && canPost"
              variant="primary"
              size="sm"
              icon="check2-circle"
              title="Posting tagihan"
              @click="openActionModal('post', row)"
            >
              Posting
            </AppButton>

            <AppButton
              v-if="row.status === 'draft' && canDelete"
              variant="danger"
              size="sm"
              icon="trash"
              title="Hapus tagihan"
              @click="openActionModal('delete', row)"
            >
              Hapus
            </AppButton>
          </div>
        </template>
      </DataTable>

      <div class="bill-table-footer">
        <div class="bill-table-footer__left">
          <span class="bill-table-footer__summary">
            Menampilkan
            {{ totalItems === 0 ? 0 : (currentPage - 1) * perPage + 1 }}–{{
              Math.min(currentPage * perPage, totalItems)
            }}
            dari {{ totalItems }} tagihan
          </span>

          <div class="bill-table-footer__page-size">
            <label for="bill-per-page">Baris per halaman</label>
            <select
              id="bill-per-page"
              :value="perPage"
              class="form-select form-select-sm"
              :disabled="loading"
              @change="handlePerPageChange(Number($event.target.value))"
            >

              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
            </select>
          </div>
        </div>

        <div class="bill-table-footer__right">
          <span class="bill-table-footer__page">
            Halaman {{ currentPage }} dari {{ Math.max(totalPages, 1) }}
          </span>

          <div class="bill-table-footer__actions">
            <button
              type="button"
              class="btn btn-sm btn-outline-secondary"
              :disabled="currentPage <= 1 || loading"
              aria-label="Halaman sebelumnya"
              @click="handlePageChange(currentPage - 1)"
            >
              <i class="bi bi-chevron-left"></i>
            </button>

            <button
              type="button"
              class="btn btn-sm btn-outline-secondary"
              :disabled="currentPage >= totalPages || loading"
              aria-label="Halaman berikutnya"
              @click="handlePageChange(currentPage + 1)"
            >
              <i class="bi bi-chevron-right"></i>
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Modal Create / Edit -->
    <AppModal
      v-model="showFormModal"
      :title="editingBill ? 'Edit Tagihan' : 'Tambah Tagihan'"
      size="lg"
      :close-on-overlay="!saving"
    >
      <AppAlert
        v-if="formError"
        type="error"
        :title="editingBill ? 'Gagal memperbarui tagihan' : 'Gagal menambahkan tagihan'"
        :message="formError"
      />

      <form class="bill-form" @submit.prevent="saveBill">
        <div class="bill-form-grid">
          <FormSelect
            v-model="form.vendor_id"
            name="vendor_id"
            label="Supplier"
            :options="vendorOptions"
            placeholder="Pilih supplier"
            :disabled="saving || !!editingBill"
          />

          <FormInput
            v-model="form.bill_number"
            name="bill_number"
            label="Nomor Tagihan"
            placeholder="Contoh: BILL-AP-001"
            :error="fieldErrors.bill_number"
            :disabled="saving"
          />

          <FormInput
            v-model="form.bill_date"
            name="bill_date"
            label="Tanggal Tagihan"
            type="date"
            :error="fieldErrors.bill_date"
            :disabled="saving"
          />

          <FormInput
            v-model="form.due_date"
            name="due_date"
            label="Tanggal Jatuh Tempo"
            type="date"
            :error="fieldErrors.due_date"
            :disabled="saving"
          />
        </div>

        <div class="bill-form-notes">
          <FormInput
            v-model="form.notes"
            name="notes"
            label="Catatan"
            placeholder="Catatan tambahan (opsional)"
            :error="fieldErrors.notes"
            :disabled="saving"
          />
        </div>

        <div class="bill-detail-heading">
          <div>
            <h3>Rincian Tagihan</h3>
            <p>Masukkan akun dan rincian pembelian supplier.</p>
          </div>

          <AppButton
            type="button"
            variant="secondary"
            size="sm"
            icon="plus-lg"
            :disabled="saving"
            @click="addDetail"
          >
            Tambah Baris
          </AppButton>
        </div>

        <AppAlert
          v-if="fieldErrors.details"
          type="error"
          title="Rincian tagihan tidak valid"
          :message="fieldErrors.details"
        />

        <div class="bill-detail-table-wrap">
          <table class="table bill-detail-table">
            <thead>
              <tr>
                <th style="min-width: 190px">Akun COA</th>
                <th style="min-width: 180px">Deskripsi</th>
                <th style="min-width: 85px">Qty</th>
                <th style="min-width: 90px">Satuan</th>
                <th style="min-width: 130px">Harga</th>
                <th style="min-width: 120px">Diskon</th>
                <th style="min-width: 120px">Pajak</th>
                <th style="min-width: 140px">Total</th>
                <th style="width: 55px"></th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="(detail, index) in form.details"
                :key="index"
              >
                <td>
                  <FormSelect
                    v-model="detail.account_id"
                    :name="`account_id_${index}`"
                    :options="accountOptions"
                    placeholder="Pilih akun"
                    :disabled="saving"
                    :teleport="true"
                    />
                </td>

                <td>
                  <FormInput
                    v-model="detail.description"
                    :name="`description_${index}`"
                    placeholder="Deskripsi"
                    :disabled="saving"
                  />
                </td>

                <td>
                  <FormInput
                    v-model="detail.quantity"
                    :name="`quantity_${index}`"
                    type="number"
                    min="0.0001"
                    step="0.0001"
                    placeholder="Qty"
                    required
                    :disabled="saving"
                  />
                </td>

                <td>
                  <FormInput
                    v-model="detail.unit"
                    :name="`unit_${index}`"
                    placeholder="kg"
                    :disabled="saving"
                  />
                </td>

                <td>
                  <FormInput
                    v-model="detail.unit_price"
                    :name="`unit_price_${index}`"
                    type="number"
                    min="0"
                    step="0.01"
                    :disabled="saving"
                  />
                </td>

                <td>
                  <FormInput
                    v-model="detail.discount_amount"
                    :name="`discount_${index}`"
                    type="number"
                    min="0"
                    step="0.01"
                    :disabled="saving"
                  />
                </td>

                <td>
                  <FormInput
                    v-model="detail.tax_amount"
                    :name="`tax_${index}`"
                    type="number"
                    min="0"
                    step="0.01"
                    :disabled="saving"
                  />
                </td>

                <td class="bill-detail-total">
                  {{ formatCurrency(lineTotal(detail)) }}
                </td>

                <td>
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-danger"
                    title="Hapus baris"
                    :disabled="saving || form.details.length <= 1"
                    @click="removeDetail(index)"
                  >
                    <i class="bi bi-trash"></i>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="bill-form-summary">
          <div>
            <span>Subtotal</span>
            <strong>{{ formatCurrency(formSubtotal) }}</strong>
          </div>
          <div>
            <span>Total Diskon</span>
            <strong>{{ formatCurrency(formDiscount) }}</strong>
          </div>
          <div>
            <span>Total Pajak</span>
            <strong>{{ formatCurrency(formTax) }}</strong>
          </div>
          <div class="bill-form-summary__grand">
            <span>Total Tagihan</span>
            <strong>{{ formatCurrency(formGrandTotal) }}</strong>
          </div>
        </div>

        </form>

        <template #footer>
          <AppButton
            variant="secondary"
            type="button"
            :disabled="saving"
            @click="showFormModal = false"
          >
            Batal
          </AppButton>

          <AppButton
            type="button"
            :loading="saving"
            :disabled="saving || masterLoading"
            @click="saveBill"
          >
            {{ editingBill ? "Simpan Perubahan" : "Simpan Tagihan" }}
          </AppButton>
        </template>
      </AppModal>

    <!-- Modal Detail -->
    <AppModal
      v-model="showDetailModal"
      title="Detail Tagihan Supplier"
      size="lg"
    >
      <AppAlert
        v-if="detailError"
        type="error"
        title="Gagal memuat detail"
        :message="detailError"
      />

      <div v-if="detailLoading" class="bill-detail-loading">
        <span class="spinner-border spinner-border-sm"></span>
        Memuat detail tagihan...
      </div>

      <template v-else-if="detailBill">
        <div class="bill-detail-info">
          <div>
            <span>Nomor Tagihan</span>
            <strong>{{ detailBill.bill_number }}</strong>
          </div>
          <div>
            <span>Supplier</span>
            <strong>{{ getVendorName(detailBill) }}</strong>
          </div>
          <div>
            <span>Tanggal Tagihan</span>
            <strong>{{ formatDate(detailBill.bill_date) }}</strong>
          </div>
          <div>
            <span>Jatuh Tempo</span>
            <strong>{{ formatDate(detailBill.due_date) }}</strong>
          </div>
          <div>
            <span>Status</span>
            <strong>
              <span
                class="bill-status"
                :class="statusClass(detailBill.status)"
              >
                <span class="bill-status__dot"></span>
                {{ statusLabel(detailBill.status) }}
              </span>
            </strong>
          </div>
          <div>
            <span>Catatan</span>
            <strong>{{ detailBill.notes || "-" }}</strong>
          </div>
        </div>

        <h3 class="bill-detail-section-title">Rincian Tagihan</h3>

        <div class="bill-detail-table-wrap">
          <table class="table bill-detail-table">
            <thead>
              <tr>
                <th>Akun</th>
                <th>Deskripsi</th>
                <th>Qty</th>
                <th>Harga</th>
                <th>Diskon</th>
                <th>Pajak</th>
                <th>Total</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="item in detailBill.details || []"
                :key="item.id"
              >
                <td>
                  <strong>{{ item.account?.code || "-" }}</strong>
                  <small class="d-block text-muted">
                    {{ item.account?.name || "-" }}
                  </small>
                </td>
                <td>{{ item.description }}</td>
                <td>{{ formatQuantity(item.quantity) }} {{ item.unit || "" }}</td>
                <td>{{ formatCurrency(item.unit_price) }}</td>
                <td>{{ formatCurrency(item.discount_amount) }}</td>
                <td>{{ formatCurrency(item.tax_amount) }}</td>
                <td class="text-nowrap">
                  {{ formatCurrency(item.line_total) }}
                </td>
              </tr>
              <tr v-if="!detailBill.details?.length">
                <td colspan="7" class="text-center text-muted">
                  Tidak ada rincian tagihan.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="bill-detail-totals">
          <div>
            <span>Subtotal</span>
            <strong>{{ formatCurrency(detailBill.subtotal) }}</strong>
          </div>
          <div>
            <span>Diskon</span>
            <strong>{{ formatCurrency(detailBill.discount_amount) }}</strong>
          </div>
          <div>
            <span>Pajak</span>
            <strong>{{ formatCurrency(detailBill.tax_amount) }}</strong>
          </div>
          <div class="bill-detail-totals__grand">
            <span>Total Tagihan</span>
            <strong>{{ formatCurrency(detailBill.total_amount) }}</strong>
          </div>
        </div>
      </template>

      <template #footer>
        <AppButton
          variant="secondary"
          @click="showDetailModal = false"
        >
          Tutup
        </AppButton>
      </template>
    </AppModal>

    <!-- Modal Konfirmasi Posting / Hapus -->
    <AppModal
      v-model="showActionModal"
      :title="actionTitle"
      size="sm"
      :close-on-overlay="!actionSaving"
    >
      <AppAlert
        v-if="actionError"
        type="error"
        title="Operasi gagal"
        :message="actionError"
      />

      <p>{{ actionDescription }}</p>

      <div v-if="actionTarget" class="bill-action-target">
        <strong>{{ actionTarget.bill_number }}</strong>
        <span>
          {{ getVendorName(actionTarget) }} ·
          {{ formatCurrency(actionTarget.total_amount) }}
        </span>
      </div>

      <template #footer>
        <AppButton
          variant="secondary"
          :disabled="actionSaving"
          @click="showActionModal = false"
        >
          Batal
        </AppButton>

        <AppButton
          :variant="actionType === 'post' ? 'primary' : 'danger'"
          :loading="actionSaving"
          :disabled="actionSaving"
          @click="confirmAction"
        >
          {{ actionType === "post" ? "Posting Tagihan" : "Hapus Tagihan" }}
        </AppButton>
      </template>
    </AppModal>
  </div>
</template>

<style scoped>
.bill-page {
  padding: 1.5rem 1.75rem 2rem;
  color: #172033;
  min-width: 0;
}

.bill-page__heading {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 1rem;
  margin-bottom: 1.25rem;
}

.bill-page__title {
  margin: 0;
  color: #172033;
  font-size: 1.75rem;
  font-weight: 700;
  letter-spacing: -0.03em;
  line-height: 1.25;
}

.bill-page__subtitle {
  margin: 0.35rem 0 0;
  color: #748094;
  font-size: 0.9rem;
  line-height: 1.5;
}

.bill-error {
  margin-bottom: 1.25rem;
}

.bill-list-card {
  min-width: 0;
  border: 1px solid #e1e6ee;
  border-radius: 0.75rem;
  background: #fff;
  box-shadow: 0 2px 8px rgb(16 24 40 / 3%);
  overflow: hidden;
}

.bill-filter-card {
  position: relative;
  z-index: 20;
  margin: 0;
  border: 1px solid #e1e6ee;
  border-radius: 0.75rem 0.75rem 0 0;
  box-shadow: 0 2px 8px rgb(16 24 40 / 3%);
  background: #fff;
  overflow: visible;
}

.bill-filter-card .card-body {
  padding: 1rem 1.25rem;
}

.bill-filter-grid {
  display: grid;
  grid-template-columns:
    minmax(16rem, 1.6fr)
    minmax(11rem, 1fr)
    minmax(13rem, 1fr)
    auto;
  align-items: end;
  gap: 1rem;
  min-width: 0;
}

.bill-filter-search {
  min-width: 0;
}

.bill-page .form-label {
  display: block;
  margin-bottom: 0.4rem;
  color: #475467;
  font-size: 0.8rem;
  font-weight: 600;
}

.bill-page .form-control,
.bill-page .form-select,
.bill-input-group .input-group-text {
  min-height: 2.5rem;
  border-color: #d8dee8;
  font-size: 0.875rem;
}

.bill-page .form-control:focus,
.bill-page .form-select:focus {
  border-color: #86aef8;
  box-shadow: 0 0 0 0.2rem rgb(59 130 246 / 12%);
}

.bill-input-group .input-group-text {
  display: flex;
  align-items: center;
  justify-content: center;
  padding-inline: 0.75rem;
  color: #8a94a6;
  background: #f8fafc;
}

.bill-input-group .form-control {
  min-width: 0;
}

.bill-page :deep(.app-form-select) {
  min-width: 0;
}

.bill-page :deep(.form-select__label) {
  display: block;
  margin-bottom: 0.4rem;
  color: #475467;
  font-size: 0.8rem;
  font-weight: 600;
  line-height: 1.4;
}

.bill-page :deep(.form-select__control) {
  min-height: 2.5rem;
  border-color: #d8dee8;
  border-radius: 0.375rem;
}

.bill-reset {
  white-space: nowrap;
  text-decoration: none;
  padding: 0.45rem 0.25rem;
  color: #667085;
  font-size: 0.82rem;
}

.bill-date-filters {
  display: grid;
  grid-template-columns: repeat(2, minmax(10rem, 1fr));
  gap: 1rem;
  max-width: 30rem;
  margin-top: 1rem;
}

.bill-list-card__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1.2rem 1.25rem;
  border-bottom: 1px solid #e9edf3;
}

.bill-section-title {
  margin: 0;
  color: #172033;
  font-size: 1rem;
  font-weight: 700;
}

.bill-section-caption {
  margin: 0.3rem 0 0;
  color: #8a94a6;
  font-size: 0.8rem;
}

.bill-count {
  color: #748094;
  font-size: 0.82rem;
  white-space: nowrap;
}

.bill-number {
  color: #2459a6;
  font-weight: 650;
  white-space: nowrap;
}

.bill-vendor {
  color: #344054;
  font-weight: 550;
}

.bill-amount {
  color: #172033;
  font-weight: 650;
}

.bill-status {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.3rem 0.6rem;
  border-radius: 999px;
  font-size: 0.74rem;
  font-weight: 650;
  white-space: nowrap;
}

.bill-status__dot {
  width: 0.4rem;
  height: 0.4rem;
  border-radius: 50%;
  background: currentColor;
}

.bill-status--draft {
  color: #946200;
  background: #fff5d6;
}

.bill-status--posted {
  color: #18794e;
  background: #e5f6ed;
}

.bill-status--default {
  color: #667085;
  background: #f1f3f6;
}

.bill-table-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1rem 1.25rem;
  border-top: 1px solid #e9edf3;
}

.bill-table-footer__left,
.bill-table-footer__right {
  display: flex;
  align-items: center;
  gap: 1.25rem;
}

.bill-table-footer__summary,
.bill-table-footer__page {
  color: #748094;
  font-size: 0.8rem;
}

.bill-table-footer__page-size {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  color: #748094;
  font-size: 0.8rem;
}

.bill-table-footer__page-size .form-select {
  width: 75px;
}

.bill-table-footer__actions {
  display: flex;
  gap: 0.35rem;
}

.bill-form {
  display: flex;
  flex-direction: column;
  gap: 1.1rem;
}

.bill-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}

.bill-form-notes {
  min-width: 0;
}

.bill-detail-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  margin-top: 0.35rem;
}

.bill-detail-heading h3,
.bill-detail-section-title {
  margin: 0;
  color: #172033;
  font-size: 0.95rem;
  font-weight: 700;
}

.bill-detail-heading p {
  margin: 0.25rem 0 0;
  color: #8a94a6;
  font-size: 0.78rem;
}

.bill-detail-table-wrap {
  width: 100%;
  overflow-x: auto;
  border: 1px solid #e1e6ee;
  border-radius: 0.5rem;
}

.bill-detail-table {
  margin: 0;
  min-width: 950px;
  font-size: 0.8rem;
  vertical-align: middle;
}

.bill-detail-table thead th {
  padding: 0.7rem;
  color: #667085;
  background: #f8fafc;
  border-bottom: 1px solid #e1e6ee;
  font-size: 0.72rem;
  font-weight: 700;
  white-space: nowrap;
}

.bill-detail-table tbody td {
  padding: 0.65rem;
  border-color: #edf0f4;
}

.bill-detail-table :deep(.app-form-select),
.bill-detail-table :deep(.app-form-input) {
  min-width: 0;
}

.bill-detail-table :deep(.form-select__control),
.bill-detail-table :deep(.form-control) {
  min-height: 2.25rem;
  font-size: 0.78rem;
}

.bill-detail-total {
  color: #172033;
  font-weight: 650;
  white-space: nowrap;
}

.bill-form-summary,
.bill-detail-totals {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  margin-left: auto;
  width: min(100%, 23rem);
}

.bill-form-summary > div,
.bill-detail-totals > div {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  color: #667085;
  font-size: 0.84rem;
}

.bill-form-summary strong,
.bill-detail-totals strong {
  color: #344054;
  font-weight: 650;
}

.bill-form-summary__grand,
.bill-detail-totals__grand {
  padding-top: 0.75rem;
  margin-top: 0.2rem;
  border-top: 1px solid #dfe4ec;
}

.bill-form-summary__grand span,
.bill-detail-totals__grand span {
  color: #172033;
  font-weight: 700;
}

.bill-form-summary__grand strong,
.bill-detail-totals__grand strong {
  color: #2459a6;
  font-size: 1rem;
  font-weight: 750;
}

.bill-detail-info {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
  padding: 1rem;
  margin-bottom: 1.25rem;
  border: 1px solid #e1e6ee;
  border-radius: 0.6rem;
  background: #f8fafc;
}

.bill-detail-info > div {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  min-width: 0;
}

.bill-detail-info span {
  color: #8a94a6;
  font-size: 0.75rem;
}

.bill-detail-info strong {
  color: #344054;
  font-size: 0.85rem;
  overflow-wrap: anywhere;
}

.bill-detail-section-title {
  margin-bottom: 0.75rem;
}

.bill-detail-totals {
  margin-top: 1rem;
}

.bill-detail-loading {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.65rem;
  padding: 2rem;
  color: #748094;
  font-size: 0.85rem;
}

.bill-action-target {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  padding: 0.85rem 1rem;
  margin-top: 1rem;
  border: 1px solid #e1e6ee;
  border-radius: 0.5rem;
  background: #f8fafc;
}

.bill-action-target strong {
  color: #2459a6;
}

.bill-action-target span {
  color: #748094;
  font-size: 0.8rem;
}

@media (max-width: 1100px) {
  .bill-filter-grid {
    grid-template-columns:
      minmax(14rem, 1.5fr)
      minmax(10rem, 1fr)
      minmax(12rem, 1fr);
  }

  .bill-reset {
    justify-self: start;
  }
}

@media (max-width: 768px) {
  .bill-page {
    padding: 1rem;
  }

  .bill-page__heading,
  .bill-list-card__header {
    align-items: flex-start;
    flex-direction: column;
  }

  .bill-filter-grid {
    grid-template-columns: 1fr;
  }

  .bill-date-filters,
  .bill-form-grid,
  .bill-detail-info {
    grid-template-columns: 1fr;
  }

  .bill-table-footer,
  .bill-table-footer__left,
  .bill-table-footer__right {
    align-items: flex-start;
    flex-direction: column;
  }

  .bill-table-footer__right {
    width: 100%;
    flex-direction: row;
    justify-content: space-between;
  }

  .bill-detail-heading {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
