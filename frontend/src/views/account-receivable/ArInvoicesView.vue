<script setup>
import { computed, reactive, ref } from "vue";
import { useArInvoices } from "../../composables/account-receivable/useArInvoices";
import accountReceivableService from "../../services/api/account-receivable.service";
import customerService from
  "../../services/api/customer.service";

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
  paginatedInvoices,
  search,
  statusFilter,
  currentPage,
  perPage,
  totalItems,
  totalPages,
  loading,
  actionLoading,
  errorMessage,
  refresh,
  resetFilters,
  changePerPage,
  changePage,
  createInvoice,
  updateInvoice,
  deleteInvoice,
  postInvoice,
  fetchInvoice,
} = useArInvoices();

const canCreate = computed(() => authStore.hasPermission("ar_invoices.create"));
const canUpdate = computed(() => authStore.hasPermission("ar_invoices.update"));
const canDelete = computed(() => authStore.hasPermission("ar_invoices.delete"));
const canPost = computed(() => authStore.hasPermission("ar_invoices.post"));

const customers = ref([]);
const customerLoading = ref(false);
const customerError = ref("");

function getResponseList(response) {
  const value = response?.data ?? response;
  if (Array.isArray(value)) return value;
  if (Array.isArray(value?.data)) return value.data;
  if (Array.isArray(value?.data?.data)) return value.data.data;
  return [];
}

function getResponseObject(response) {
  const value = response?.data ?? response;
  return value?.data ?? value;
}

function getErrorMessage(error, fallback = "Terjadi kesalahan saat memproses invoice.") {
  const payload = error?.response?.data ?? error?.data ?? error;
  const apiError = payload?.error ?? payload;
  const details = apiError?.details;

  if (details && typeof details === "object") {
    const labels = {
      customer_id: "Pelanggan",
      invoice_number: "Nomor invoice",
      invoice_date: "Tanggal invoice",
      due_date: "Tanggal jatuh tempo",
      notes: "Catatan",
      details: "Rincian invoice",
    };

    const messages = Object.entries(details).flatMap(([field, value]) => {
      const label = labels[field] ?? field;
      const fieldMessages = Array.isArray(value) ? value : [value];
      return fieldMessages.filter(Boolean).map((message) => `${label}: ${message}`);
    });

    if (messages.length) return messages.join(" ");
  }

  return apiError?.message || error?.message || fallback;
}

async function fetchCustomers() {
  customerLoading.value = true;
  customerError.value = "";

  try {
    // Menggunakan endpoint master Customer yang sudah tersedia pada service AR.
    const response = await customerService.getCustomers({ per_page: 100 });
    customers.value = getResponseList(response);
  } catch (error) {
    customers.value = [];
    customerError.value = getErrorMessage(
      error,
      "Data pelanggan gagal dimuat. Periksa endpoint master Customer.",
    );
  } finally {
    customerLoading.value = false;
  }
}

const customerOptions = computed(() =>
  customers.value.map((customer) => ({
    value: String(customer.id),
    label: `${customer.code ? `${customer.code} - ` : ""}${customer.name}`,
  })),
);

const statusOptions = [
  { value: "", label: "Semua status" },
  { value: "draft", label: "Draft" },
  { value: "posted", label: "Posted" },
];

const invoiceColumns = [
  { key: "number", label: "No.", width: "56px" },
  { key: "invoice_number", label: "No. Invoice" },
  { key: "customer_name", label: "Pelanggan" },
  { key: "invoice_date", label: "Tanggal Invoice" },
  { key: "due_date", label: "Jatuh Tempo" },
  { key: "total_amount", label: "Total Invoice" },
  { key: "status", label: "Status" },
  { key: "actions", label: "Aksi", width: "190px" },
];

const showFormModal = ref(false);
const saving = ref(false);
const formError = ref("");
const fieldErrors = ref({});
const editingInvoice = ref(null);

const initialDetail = () => ({
  description: "",
  quantity: "1",
  unit: "",
  unit_price: "0",
  discount_amount: "0",
  tax_amount: "0",
});

const initialForm = () => ({
  customer_id: "",
  invoice_number: "",
  invoice_date: new Date().toISOString().slice(0, 10),
  due_date: new Date().toISOString().slice(0, 10),
  notes: "",
  details: [initialDetail()],
});

const form = reactive(initialForm());

const formDetailSubtotal = computed(() =>
  form.details.reduce((sum, detail) => {
    const quantity = Number(detail.quantity) || 0;
    const unitPrice = Number(detail.unit_price) || 0;
    const discount = Number(detail.discount_amount) || 0;
    return sum + Math.max(quantity * unitPrice - discount, 0);
  }, 0),
);

const formDetailTax = computed(() =>
  form.details.reduce((sum, detail) => sum + (Number(detail.tax_amount) || 0), 0),
);

const formGrandTotal = computed(() => formDetailSubtotal.value + formDetailTax.value);

function resetForm() {
  Object.assign(form, initialForm());
  fieldErrors.value = {};
  formError.value = "";
}

function openCreateModal() {
  if (!canCreate.value) return;
  editingInvoice.value = null;
  resetForm();
  showFormModal.value = true;
  if (customers.value.length === 0) fetchCustomers();
}

async function openEditModal(invoice) {
  if (!canUpdate.value || invoice.status !== "draft") return;

  editingInvoice.value = invoice;
  resetForm();
  showFormModal.value = true;

  try {
    const response = await fetchInvoice(invoice.id);
    const detail = getResponseObject(response);
    const invoiceDetails = Array.isArray(detail?.details) ? detail.details : [];

    Object.assign(form, {
      customer_id: String(detail?.customer_id ?? ""),
      invoice_number: detail?.invoice_number ?? "",
      invoice_date: detail?.invoice_date ?? "",
      due_date: detail?.due_date ?? "",
      notes: detail?.notes ?? "",
      details: invoiceDetails.length
        ? invoiceDetails.map((item) => ({
            description: item.description ?? "",
            quantity: String(item.quantity ?? "1"),
            unit: item.unit ?? "",
            unit_price: String(item.unit_price ?? "0"),
            discount_amount: String(item.discount_amount ?? "0"),
            tax_amount: String(item.tax_amount ?? "0"),
          }))
        : [initialDetail()],
    });
  } catch (error) {
    formError.value = getErrorMessage(error, "Detail invoice gagal dimuat.");
  }
}

function addDetail() {
  form.details.push(initialDetail());
}

function removeDetail(index) {
  if (form.details.length <= 1) return;
  form.details.splice(index, 1);
}

function extractValidationErrors(error) {
  const payload = error?.response?.data ?? error?.data ?? error;
  const details = payload?.error?.details ?? payload?.details ?? {};
  const result = {};

  for (const [key, value] of Object.entries(details)) {
    result[key] = Array.isArray(value) ? value[0] : value;
  }

  return result;
}

async function saveInvoice() {
  if (saving.value) return;

  saving.value = true;
  formError.value = "";
  fieldErrors.value = {};

  const payload = {
    customer_id: Number(form.customer_id),
    invoice_number: form.invoice_number.trim(),
    invoice_date: form.invoice_date,
    due_date: form.due_date,
    notes: form.notes.trim() || null,
    details: form.details.map((detail) => ({
      description: detail.description.trim(),
      quantity: Number(detail.quantity),
      unit: detail.unit.trim() || null,
      unit_price: Number(detail.unit_price),
      discount_amount: Number(detail.discount_amount || 0),
      tax_amount: Number(detail.tax_amount || 0),
    })),
  };

  try {
    if (editingInvoice.value) {
      await updateInvoice(editingInvoice.value.id, payload);
    } else {
      await createInvoice(payload);
    }

    showFormModal.value = false;
    editingInvoice.value = null;
    resetForm();
    await refresh();
  } catch (error) {
    fieldErrors.value = extractValidationErrors(error);
    formError.value = getErrorMessage(error, "Invoice gagal disimpan.");
  } finally {
    saving.value = false;
  }
}

const showDetailModal = ref(false);
const detailLoading = ref(false);
const detailError = ref("");
const detailInvoice = ref(null);

async function openDetailModal(invoice) {
  showDetailModal.value = true;
  detailLoading.value = true;
  detailError.value = "";
  detailInvoice.value = invoice;

  try {
    const response = await fetchInvoice(invoice.id);
    detailInvoice.value = getResponseObject(response);
  } catch (error) {
    detailError.value = getErrorMessage(error, "Detail invoice gagal dimuat.");
  } finally {
    detailLoading.value = false;
  }
}

const showActionModal = ref(false);
const actionType = ref("");
const actionTarget = ref(null);
const actionError = ref("");
const actionSaving = ref(false);

const actionTitle = computed(() =>
  actionType.value === "post" ? "Posting Invoice" : "Hapus Invoice",
);

const actionDescription = computed(() =>
  actionType.value === "post"
    ? "Invoice akan diposting dan masuk ke perhitungan piutang. Pastikan data invoice sudah benar."
    : "Invoice draft ini akan dihapus. Tindakan ini tidak dapat dilakukan jika invoice sudah diposting.",
);

function openActionModal(type, invoice) {
  if (type === "post" && (!canPost.value || invoice.status !== "draft")) return;
  if (type === "delete" && (!canDelete.value || invoice.status !== "draft")) return;

  actionType.value = type;
  actionTarget.value = invoice;
  actionError.value = "";
  showActionModal.value = true;
}

async function confirmAction() {
  if (!actionTarget.value || actionSaving.value) return;

  actionSaving.value = true;
  actionError.value = "";

  try {
    if (actionType.value === "post") {
      await postInvoice(actionTarget.value.id);
    } else if (actionType.value === "delete") {
      await deleteInvoice(actionTarget.value.id);
    }

    showActionModal.value = false;
    actionTarget.value = null;
    await refresh();
  } catch (error) {
    actionError.value = getErrorMessage(error, "Aksi invoice gagal diproses.");
  } finally {
    actionSaving.value = false;
  }
}

function formatDate(value) {
  if (!value) return "-";
  const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);
  if (Number.isNaN(date.getTime())) return "-";

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(date);
}

function formatCurrency(value) {
  if (value === null || value === undefined || value === "") return "-";

  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value));
}

function statusLabel(status) {
  return status === "posted" ? "Posted" : status === "draft" ? "Draft" : status || "-";
}

function statusClass(status) {
  return status === "posted"
    ? "invoice-status--posted"
    : status === "draft"
      ? "invoice-status--draft"
      : "invoice-status--default";
}

function customerName(invoice) {
  return invoice?.customer?.name || invoice?.customer_name || invoice?.customer_id || "-";
}

function detailLineTotal(detail) {
  const quantity = Number(detail?.quantity) || 0;
  const unitPrice = Number(detail?.unit_price) || 0;
  const discount = Number(detail?.discount_amount) || 0;
  const tax = Number(detail?.tax_amount) || 0;
  return Math.max(quantity * unitPrice - discount, 0) + tax;
}

fetchCustomers();
</script>

<template>
  <div class="container-fluid invoice-page">
    <div class="invoice-page__heading">
      <div>
        <h1 class="invoice-page__title">Invoice Customer</h1>
        <p class="invoice-page__subtitle">
          Kelola tagihan pelanggan dan pantau status piutang {{ env.appName }}.
        </p>
      </div>

      <AppButton
        variant="secondary"
        icon="arrow-clockwise"
        :loading="loading"
        :disabled="loading"
        @click="refresh"
      >
        Refresh
      </AppButton>
    </div>

    <AppAlert
      v-if="errorMessage"
      type="error"
      title="Gagal memuat invoice"
      :message="errorMessage"
      class="invoice-error"
    />

    <AppAlert
      v-if="customerError"
      type="warning"
      title="Data pelanggan belum tersedia"
      :message="customerError"
      class="invoice-error"
    />

    <section class="card invoice-list-card">
      <section class="card invoice-filter-card">
        <div class="card-body">
          <div class="invoice-filter-grid">
            <div class="invoice-filter-search">
              <label for="invoice-search" class="form-label">Pencarian</label>
              <div class="input-group invoice-input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input
                  id="invoice-search"
                  v-model.trim="search"
                  type="search"
                  class="form-control"
                  placeholder="Cari nomor invoice atau pelanggan..."
                />
              </div>
            </div>

            <div class="invoice-filter-status">
              <FormSelect
                v-model="statusFilter"
                name="invoice-status"
                label="Status"
                :options="statusOptions"
                placeholder="Semua status"
              />
            </div>

            <button type="button" class="btn btn-sm btn-link invoice-reset" @click="resetFilters">
              <i class="bi bi-arrow-counterclockwise"></i>
              Reset filter
            </button>
          </div>
        </div>
      </section>

      <div class="invoice-list-card__header">
        <div>
          <h2 class="invoice-section-title">Daftar Invoice</h2>
          <p class="invoice-section-caption">
            Daftar invoice customer sesuai kata kunci dan status yang dipilih.
          </p>
        </div>

        <div class="d-flex align-items-center gap-2">
          <span class="invoice-count"><strong>{{ totalItems }}</strong> invoice</span>
          <AppButton v-if="canCreate" icon="plus-lg" @click="openCreateModal">
            Tambah Invoice
          </AppButton>
        </div>
      </div>

      <DataTable
        :columns="invoiceColumns"
        :rows="paginatedInvoices"
        :loading="loading"
        empty-title="Invoice tidak ditemukan"
        empty-message="Coba ubah kata kunci atau reset filter yang digunakan."
      >
        <template #cell-number="{ row }">
          {{
            (currentPage - 1) * perPage +
            paginatedInvoices.findIndex((item) => item.id === row.id) + 1
          }}
        </template>

        <template #cell-invoice_number="{ value }">
          <span class="invoice-number">{{ value || "-" }}</span>
        </template>

        <template #cell-customer_name="{ row }">
          <span class="invoice-customer">{{ customerName(row) }}</span>
        </template>

        <template #cell-invoice_date="{ value }">
          <span class="text-nowrap">{{ formatDate(value) }}</span>
        </template>

        <template #cell-due_date="{ value }">
          <span class="text-nowrap">{{ formatDate(value) }}</span>
        </template>

        <template #cell-total_amount="{ value }">
          <span class="text-nowrap invoice-amount">{{ formatCurrency(value) }}</span>
        </template>

        <template #cell-status="{ value }">
          <span class="invoice-status" :class="statusClass(value)">
            <span class="invoice-status__dot"></span>
            {{ statusLabel(value) }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-items-center justify-content-end gap-1">
            <AppButton
              variant="secondary"
              size="sm"
              icon="eye"
              title="Detail invoice"
              @click="openDetailModal(row)"
            >
              Detail
            </AppButton>

            <AppButton
              v-if="row.status === 'draft' && canUpdate"
              variant="secondary"
              size="sm"
              icon="pencil-square"
              title="Edit invoice"
              @click="openEditModal(row)"
            >
              Edit
            </AppButton>

            <AppButton
              v-if="row.status === 'draft' && canPost"
              variant="primary"
              size="sm"
              icon="check2-circle"
              title="Posting invoice"
              @click="openActionModal('post', row)"
            >
              Posting
            </AppButton>

            <AppButton
              v-if="row.status === 'draft' && canDelete"
              variant="danger"
              size="sm"
              icon="trash"
              title="Hapus invoice"
              @click="openActionModal('delete', row)"
            >
              Hapus
            </AppButton>
          </div>
        </template>
      </DataTable>

      <div class="invoice-table-footer">
        <div class="invoice-table-footer__left">
          <span class="invoice-table-footer__summary">
            Menampilkan
            {{ totalItems === 0 ? 0 : (currentPage - 1) * perPage + 1 }}–{{
              Math.min(currentPage * perPage, totalItems)
            }}
            dari {{ totalItems }} invoice
          </span>

          <div class="invoice-table-footer__page-size">
            <label for="invoice-per-page">Baris per halaman</label>
            <select
              id="invoice-per-page"
              :value="perPage"
              class="form-select form-select-sm"
              :disabled="loading"
              @change="changePerPage(Number($event.target.value))"
            >
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
            </select>
          </div>
        </div>

        <div class="invoice-table-footer__right">
          <span class="invoice-table-footer__page">
            Halaman {{ currentPage }} dari {{ Math.max(totalPages, 1) }}
          </span>
          <div class="invoice-table-footer__actions">
            <button
              type="button"
              class="btn btn-sm btn-outline-secondary"
              :disabled="currentPage <= 1 || loading"
              aria-label="Halaman sebelumnya"
              @click="changePage(currentPage - 1)"
            >
              <i class="bi bi-chevron-left"></i>
            </button>
            <button
              type="button"
              class="btn btn-sm btn-outline-secondary"
              :disabled="currentPage >= totalPages || loading"
              aria-label="Halaman berikutnya"
              @click="changePage(currentPage + 1)"
            >
              <i class="bi bi-chevron-right"></i>
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Modal tambah / edit invoice -->
    <AppModal
      v-model="showFormModal"
      :title="editingInvoice ? 'Edit Invoice' : 'Tambah Invoice'"
      size="lg"
      :close-on-overlay="!saving"
    >
      <AppAlert
        v-if="formError"
        type="error"
        :title="editingInvoice ? 'Gagal memperbarui invoice' : 'Gagal menambahkan invoice'"
        :message="formError"
      />

      <form class="invoice-form" @submit.prevent="saveInvoice">
        <div class="invoice-form-grid">
          <FormSelect
            v-model="form.customer_id"
            name="invoice-customer"
            label="Pelanggan"
            placeholder="Pilih pelanggan"
            :options="customerOptions"
            :disabled="saving || customerLoading"
            :error="fieldErrors.customer_id"
            required
          />

          <FormInput
            v-model="form.invoice_number"
            name="invoice-number"
            label="Nomor Invoice"
            placeholder="Contoh: INV-2026-001"
            maxlength="50"
            :disabled="saving"
            :error="fieldErrors.invoice_number"
            required
          />

          <div>
            <label for="invoice-date" class="form-label">Tanggal Invoice <span class="text-danger">*</span></label>
            <input
              id="invoice-date"
              v-model="form.invoice_date"
              type="date"
              class="form-control"
              :disabled="saving"
              required
            />
            <small v-if="fieldErrors.invoice_date" class="text-danger">{{ fieldErrors.invoice_date }}</small>
          </div>

          <div>
            <label for="invoice-due-date" class="form-label">Tanggal Jatuh Tempo <span class="text-danger">*</span></label>
            <input
              id="invoice-due-date"
              v-model="form.due_date"
              type="date"
              class="form-control"
              :min="form.invoice_date"
              :disabled="saving"
              required
            />
            <small v-if="fieldErrors.due_date" class="text-danger">{{ fieldErrors.due_date }}</small>
          </div>

          <div class="invoice-form-field invoice-form-field--full">
            <label for="invoice-notes" class="form-label">Catatan</label>
            <textarea
              id="invoice-notes"
              v-model="form.notes"
              class="form-control"
              rows="2"
              :disabled="saving"
              :aria-invalid="Boolean(fieldErrors.notes)"
            ></textarea>
            <small v-if="fieldErrors.notes" class="text-danger">{{ fieldErrors.notes }}</small>
          </div>
        </div>

        <section class="invoice-details-section">
          <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <div>
              <h3 class="invoice-section-title">Rincian Invoice</h3>
              <p class="invoice-section-caption">Masukkan uraian, kuantitas, harga, diskon, dan pajak setiap item.</p>
            </div>
            <AppButton type="button" variant="secondary" size="sm" icon="plus-lg" :disabled="saving" @click="addDetail">
              Tambah Baris
            </AppButton>
          </div>

          <div class="table-responsive">
            <table class="table invoice-details-table">
              <thead>
                <tr>
                  <th>Deskripsi</th>
                  <th class="invoice-col-quantity">Qty</th>
                  <th class="invoice-col-unit">Satuan</th>
                  <th class="invoice-col-money">Harga Satuan</th>
                  <th class="invoice-col-money">Diskon</th>
                  <th class="invoice-col-money">Pajak</th>
                  <th class="invoice-col-money">Total</th>
                  <th class="invoice-col-action">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(detail, index) in form.details" :key="index">
                  <td>
                    <input
                      v-model="detail.description"
                      type="text"
                      maxlength="255"
                      class="form-control form-control-sm"
                      placeholder="Deskripsi item"
                      :disabled="saving"
                      required
                    />
                    <small v-if="fieldErrors[`details.${index}.description`]" class="text-danger">
                      {{ fieldErrors[`details.${index}.description`] }}
                    </small>
                  </td>
                  <td>
                    <input v-model="detail.quantity" type="number" min="0.0001" step="any" class="form-control form-control-sm" :disabled="saving" required />
                  </td>
                  <td>
                    <input v-model="detail.unit" type="text" maxlength="30" class="form-control form-control-sm" placeholder="Pcs" :disabled="saving" />
                  </td>
                  <td>
                    <input v-model="detail.unit_price" type="number" min="0" step="0.01" class="form-control form-control-sm text-end" :disabled="saving" required />
                  </td>
                  <td>
                    <input v-model="detail.discount_amount" type="number" min="0" step="0.01" class="form-control form-control-sm text-end" :disabled="saving" />
                  </td>
                  <td>
                    <input v-model="detail.tax_amount" type="number" min="0" step="0.01" class="form-control form-control-sm text-end" :disabled="saving" />
                  </td>
                  <td class="text-end text-nowrap">{{ formatCurrency(detailLineTotal(detail)) }}</td>
                  <td class="text-center">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-danger invoice-remove-line"
                      :disabled="saving || form.details.length <= 1"
                      aria-label="Hapus baris"
                      @click="removeDetail(index)"
                    >
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="invoice-form-summary">
            <div><span>Subtotal setelah diskon</span><strong>{{ formatCurrency(formDetailSubtotal) }}</strong></div>
            <div><span>Total Pajak</span><strong>{{ formatCurrency(formDetailTax) }}</strong></div>
            <div class="invoice-form-summary__total"><span>Estimasi Total</span><strong>{{ formatCurrency(formGrandTotal) }}</strong></div>
          </div>
          <p class="invoice-form-hint">Ringkasan ini merupakan estimasi tampilan. Nilai final dihitung dan disimpan oleh backend.</p>
        </section>

        <div class="invoice-form-actions">
          <AppButton type="button" variant="secondary" :disabled="saving" @click="showFormModal = false">
            Batal
          </AppButton>
          <AppButton type="submit" :loading="saving" :disabled="saving">
            Simpan
          </AppButton>
        </div>
      </form>
    </AppModal>

    <!-- Modal detail invoice -->
    <AppModal v-model="showDetailModal" title="Detail Invoice" size="lg">
      <AppAlert v-if="detailError" type="error" title="Gagal memuat detail invoice" :message="detailError" />
      <div v-if="detailLoading" class="py-4 text-center">Memuat detail invoice...</div>

      <template v-else-if="detailInvoice">
        <dl class="invoice-detail-grid">
          <div><dt>Nomor Invoice</dt><dd>{{ detailInvoice.invoice_number || "-" }}</dd></div>
          <div><dt>Pelanggan</dt><dd>{{ customerName(detailInvoice) }}</dd></div>
          <div><dt>Tanggal Invoice</dt><dd>{{ formatDate(detailInvoice.invoice_date) }}</dd></div>
          <div><dt>Jatuh Tempo</dt><dd>{{ formatDate(detailInvoice.due_date) }}</dd></div>
          <div><dt>Status</dt><dd><span class="invoice-status" :class="statusClass(detailInvoice.status)"><span class="invoice-status__dot"></span>{{ statusLabel(detailInvoice.status) }}</span></dd></div>
          <div><dt>Dibuat Pada</dt><dd>{{ formatDate(detailInvoice.created_at) }}</dd></div>
          <div class="invoice-detail-grid__full"><dt>Catatan</dt><dd>{{ detailInvoice.notes || "-" }}</dd></div>
        </dl>

        <section class="invoice-details-section">
          <h3 class="invoice-section-title mb-3">Rincian Invoice</h3>
          <div v-if="!detailInvoice.details?.length" class="invoice-details-empty">Belum ada rincian invoice.</div>
          <div v-else class="table-responsive">
            <table class="table invoice-details-table">
              <thead>
                <tr><th>Deskripsi</th><th>Qty</th><th>Satuan</th><th class="text-end">Harga</th><th class="text-end">Diskon</th><th class="text-end">Pajak</th><th class="text-end">Total</th></tr>
              </thead>
              <tbody>
                <tr v-for="line in detailInvoice.details" :key="line.id">
                  <td>{{ line.description || "-" }}</td>
                  <td>{{ line.quantity }}</td>
                  <td>{{ line.unit || "-" }}</td>
                  <td class="text-end text-nowrap">{{ formatCurrency(line.unit_price) }}</td>
                  <td class="text-end text-nowrap">{{ formatCurrency(line.discount_amount) }}</td>
                  <td class="text-end text-nowrap">{{ formatCurrency(line.tax_amount) }}</td>
                  <td class="text-end text-nowrap">{{ formatCurrency(detailLineTotal(line)) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="invoice-detail-totals">
            <div><span>Subtotal</span><strong>{{ formatCurrency(detailInvoice.subtotal) }}</strong></div>
            <div><span>Diskon</span><strong>{{ formatCurrency(detailInvoice.discount_amount) }}</strong></div>
            <div><span>Pajak</span><strong>{{ formatCurrency(detailInvoice.tax_amount) }}</strong></div>
            <div class="invoice-detail-totals__grand"><span>Total Invoice</span><strong>{{ formatCurrency(detailInvoice.total_amount) }}</strong></div>
          </div>
        </section>
      </template>
    </AppModal>

    <!-- Modal konfirmasi posting / hapus -->
    <AppModal
      v-model="showActionModal"
      :title="actionTitle"
      size="sm"
      :close-on-overlay="!actionSaving"
    >
      <AppAlert v-if="actionError" type="error" title="Operasi gagal" :message="actionError" />
      <p>{{ actionDescription }}</p>
      <div v-if="actionTarget" class="invoice-action-target">
        <strong>{{ actionTarget.invoice_number }}</strong>
        <span>{{ customerName(actionTarget) }} · {{ formatCurrency(actionTarget.total_amount) }}</span>
      </div>

      <template #footer>
        <AppButton variant="secondary" :disabled="actionSaving" @click="showActionModal = false">
          Batal
        </AppButton>
        <AppButton
          :variant="actionType === 'post' ? 'primary' : 'danger'"
          :loading="actionSaving"
          :disabled="actionSaving"
          @click="confirmAction"
        >
          {{ actionType === "post" ? "Posting Invoice" : "Hapus Invoice" }}
        </AppButton>
      </template>
    </AppModal>
  </div>
</template>

<style scoped>
.invoice-page {
  padding: 1.5rem 1.75rem 2rem;
  color: #172033;
  min-width: 0;
}

.invoice-page__heading {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 1rem;
  margin-bottom: 1.25rem;
}

.invoice-page__title {
  margin: 0;
  color: #172033;
  font-size: 1.75rem;
  font-weight: 700;
  letter-spacing: -0.03em;
  line-height: 1.25;
}

.invoice-page__subtitle {
  margin: 0.35rem 0 0;
  color: #748094;
  font-size: 0.9rem;
  line-height: 1.5;
}

.invoice-error { margin-bottom: 1.25rem; }

.invoice-list-card {
  min-width: 0;
  border: 1px solid #e1e6ee;
  border-radius: 0.75rem;
  background: #fff;
  box-shadow: 0 2px 8px rgb(16 24 40 / 3%);
  overflow: hidden;
}

.invoice-filter-card {
  position: relative;
  z-index: 20;
  margin: 0;
  border: 1px solid #e1e6ee;
  border-radius: 0.75rem 0.75rem 0 0;
  box-shadow: 0 2px 8px rgb(16 24 40 / 3%);
  background: #fff;
  overflow: visible;
}

.invoice-filter-card .card-body { padding: 1rem 1.25rem; }

.invoice-filter-grid {
  display: grid;
  grid-template-columns: minmax(16rem, 1.6fr) minmax(12rem, 1fr) auto;
  align-items: end;
  gap: 1rem;
  min-width: 0;
}

.invoice-filter-search,
.invoice-filter-status { min-width: 0; }

.invoice-page .form-label {
  display: block;
  margin-bottom: 0.4rem;
  color: #475467;
  font-size: 0.8rem;
  font-weight: 600;
}

.invoice-page .form-control,
.invoice-page .form-select,
.invoice-input-group .input-group-text {
  min-height: 2.5rem;
  border-color: #d8dee8;
  font-size: 0.875rem;
}

.invoice-page .form-control:focus,
.invoice-page .form-select:focus {
  border-color: #86aef8;
  box-shadow: 0 0 0 0.2rem rgb(59 130 246 / 12%);
}

.invoice-input-group .input-group-text {
  display: flex;
  align-items: center;
  justify-content: center;
  padding-inline: 0.75rem;
  color: #8a94a6;
  background: #f8fafc;
}

.invoice-input-group .form-control { min-width: 0; }

.invoice-page :deep(.app-form-select) { min-width: 0; }
.invoice-page :deep(.form-select__label) {
  display: block;
  margin-bottom: 0.4rem;
  color: #475467;
  font-size: 0.8rem;
  font-weight: 600;
  line-height: 1.4;
}
.invoice-page :deep(.form-select__control) {
  min-height: 2.5rem;
  border-color: #d8dee8;
  border-radius: 0.375rem;
  font-size: 0.875rem;
}
.invoice-page :deep(.form-select__control:focus),
.invoice-page :deep(.form-select__combobox.is-open .form-select__control) {
  border-color: #86aef8;
  box-shadow: 0 0 0 0.2rem rgb(59 130 246 / 12%);
}
.invoice-page :deep(.form-select__options),
.invoice-filter-card :deep(.form-select__dropdown) { z-index: 1050; }

.invoice-reset {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  min-height: 2.5rem;
  padding: 0.4rem 0;
  margin-bottom: 0;
  color: #64748b;
  font-size: 0.8rem;
  text-decoration: none;
  white-space: nowrap;
}
.invoice-reset:hover { color: #2563eb; }

.invoice-list-card__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid #e8edf3;
  background: #fff;
}

.invoice-section-title {
  margin: 0;
  color: #1d2939;
  font-size: 0.98rem;
  font-weight: 700;
  line-height: 1.4;
}

.invoice-section-caption {
  margin: 0.25rem 0 0;
  color: #8490a2;
  font-size: 0.8rem;
  line-height: 1.45;
}

.invoice-count {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  flex: 0 0 auto;
  padding: 0.35rem 0.65rem;
  border: 1px solid #e3e8ef;
  border-radius: 999px;
  color: #667085;
  background: #f8fafc;
  font-size: 0.75rem;
  white-space: nowrap;
}
.invoice-count strong { color: #344054; }

.invoice-page :deep(.data-table-wrapper) {
  width: 100%;
  min-width: 0;
  overflow-x: auto;
}
.invoice-page :deep(.data-table) { min-width: 900px; }
.invoice-page :deep(table) { margin-bottom: 0; }
.invoice-page :deep(thead th) {
  padding: 0.75rem 1rem;
  border-bottom: 1px solid #e1e6ee;
  color: #667085;
  background: #f8fafc;
  font-size: 0.75rem;
  font-weight: 700;
  white-space: nowrap;
}
.invoice-page :deep(tbody td) {
  padding: 0.85rem 1rem;
  border-color: #edf0f5;
  color: #475467;
  vertical-align: middle;
}
.invoice-number { color: #344054; font-weight: 650; white-space: nowrap; }
.invoice-customer { color: #344054; font-weight: 600; }
.invoice-amount { color: #344054; font-weight: 600; }

.invoice-status {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.3rem 0.6rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 650;
  white-space: nowrap;
}
.invoice-status__dot {
  width: 0.4rem;
  height: 0.4rem;
  flex: 0 0 auto;
  border-radius: 50%;
  background: currentColor;
}
.invoice-status--draft { color: #667085; background: #f2f4f7; }
.invoice-status--posted { color: #067647; background: #ecfdf3; }
.invoice-status--default { color: #475467; background: #f2f4f7; }

.invoice-table-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem 1rem;
  padding: 0.75rem 1.25rem;
  border-top: 1px solid #e8edf3;
  background: #fff;
}
.invoice-table-footer__left,
.invoice-table-footer__right,
.invoice-table-footer__page-size,
.invoice-table-footer__actions {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}
.invoice-table-footer__left,
.invoice-table-footer__right { min-width: 0; }
.invoice-table-footer__summary,
.invoice-table-footer__page,
.invoice-table-footer__page-size label {
  margin: 0;
  color: #7b8798;
  font-size: 0.8rem;
  line-height: 1.4;
}
.invoice-table-footer__summary { white-space: nowrap; }
.invoice-table-footer__page-size { gap: 0.5rem; }
.invoice-table-footer__page-size select {
  width: 4.25rem;
  min-height: 2rem;
  padding: 0.25rem 1.5rem 0.25rem 0.5rem;
  font-size: 0.8rem;
}
.invoice-table-footer__actions { gap: 0.35rem; }
.invoice-table-footer__actions .btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 2rem;
  min-width: 2rem;
  height: 2rem;
  padding: 0;
  border-color: #d8dee8;
  background: #fff;
}
.invoice-table-footer__actions .btn:disabled { opacity: 0.45; }

.invoice-form-grid,
.invoice-detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}
.invoice-form-field--full,
.invoice-detail-grid__full { grid-column: 1 / -1; }
.invoice-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  margin-top: 1.5rem;
}
.invoice-detail-grid { margin: 0; }
.invoice-detail-grid dt {
  margin-bottom: 0.3rem;
  color: #667085;
  font-size: 0.8rem;
  font-weight: 600;
}
.invoice-detail-grid dd {
  margin: 0;
  color: #344054;
  overflow-wrap: anywhere;
}

.invoice-details-section {
  margin-top: 1.5rem;
  padding-top: 1.25rem;
  border-top: 1px solid #e8edf3;
}
.invoice-details-table {
  min-width: 900px;
  margin-bottom: 0;
  font-size: 0.82rem;
}
.invoice-details-table th {
  padding: 0.65rem 0.7rem;
  color: #667085;
  background: #f8fafc;
  font-size: 0.75rem;
  white-space: nowrap;
}
.invoice-details-table td {
  padding: 0.65rem 0.7rem;
  vertical-align: middle;
}
.invoice-details-table .form-control {
  min-width: 5rem;
  min-height: 2.2rem;
  font-size: 0.8rem;
}
.invoice-col-quantity { width: 75px; }
.invoice-col-unit { width: 90px; }
.invoice-col-money { width: 130px; }
.invoice-col-action { width: 55px; }
.invoice-remove-line { width: 2rem; height: 2rem; padding: 0; }

.invoice-form-summary,
.invoice-detail-totals {
  display: grid;
  gap: 0.55rem;
  max-width: 24rem;
  margin: 1rem 0 0 auto;
}
.invoice-form-summary > div,
.invoice-detail-totals > div {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  color: #667085;
  font-size: 0.85rem;
}
.invoice-form-summary strong,
.invoice-detail-totals strong { color: #344054; }
.invoice-form-summary__total,
.invoice-detail-totals__grand {
  padding-top: 0.65rem;
  border-top: 1px solid #e1e6ee;
  color: #344054 !important;
  font-weight: 700;
}
.invoice-form-summary__total strong,
.invoice-detail-totals__grand strong { color: #1d2939; }
.invoice-form-hint {
  margin: 0.65rem 0 0;
  color: #8490a2;
  font-size: 0.75rem;
}
.invoice-details-empty {
  padding: 1.5rem;
  border: 1px dashed #d8dee8;
  border-radius: 0.5rem;
  color: #7b8798;
  text-align: center;
}
.invoice-action-target {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  padding: 0.85rem 1rem;
  border: 1px solid #e1e6ee;
  border-radius: 0.5rem;
  background: #f8fafc;
}
.invoice-action-target span { color: #667085; font-size: 0.85rem; }

@media (max-width: 1100px) {
  .invoice-filter-grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
  .invoice-filter-search { grid-column: 1 / -1; }
  .invoice-reset { justify-self: start; }
}
@media (max-width: 992px) {
  .invoice-page { padding-inline: 1.25rem; }
  .invoice-filter-card .card-body { padding: 1rem; }
  .invoice-table-footer { padding-inline: 1rem; }
  .invoice-table-footer__left,
  .invoice-table-footer__right { flex-wrap: wrap; }
}
@media (max-width: 767.98px) {
  .invoice-page { padding: 1rem; }
  .invoice-page__heading {
    align-items: flex-start;
    gap: 0.75rem;
    margin-bottom: 1rem;
  }
  .invoice-page__title { font-size: 1.5rem; }
  .invoice-page__subtitle { font-size: 0.85rem; }
  .invoice-filter-grid { grid-template-columns: minmax(0, 1fr); gap: 0.85rem; }
  .invoice-filter-search { grid-column: auto; }
  .invoice-reset { justify-self: start; min-height: 2rem; }
  .invoice-page .form-control,
  .invoice-page .form-select,
  .invoice-input-group .input-group-text,
  .invoice-page :deep(.form-select__control) {
    min-height: 2.4rem;
    font-size: 0.82rem;
  }
  .invoice-list-card__header { padding: 0.9rem 1rem; }
  .invoice-table-footer {
    align-items: stretch;
    flex-direction: column;
    gap: 0.65rem;
    padding: 0.75rem 1rem;
  }
  .invoice-table-footer__left,
  .invoice-table-footer__right {
    width: 100%;
    justify-content: space-between;
  }
  .invoice-table-footer__summary,
  .invoice-table-footer__page,
  .invoice-table-footer__page-size label { font-size: 0.75rem; }
  .invoice-table-footer__page-size select {
    width: 3.75rem;
    min-height: 1.9rem;
    padding: 0.2rem 1.25rem 0.2rem 0.45rem;
    font-size: 0.78rem;
  }
  .invoice-table-footer__actions .btn {
    width: 1.9rem;
    min-width: 1.9rem;
    height: 1.9rem;
  }
}
@media (max-width: 575.98px) {
  .invoice-form-grid,
  .invoice-detail-grid { grid-template-columns: 1fr; }
  .invoice-form-field--full,
  .invoice-detail-grid__full { grid-column: auto; }
}
@media (max-width: 479.98px) {
  .invoice-page { padding: 0.85rem; }
  .invoice-page__heading { flex-direction: row; align-items: center; }
  .invoice-page__title { font-size: 1.35rem; }
  .invoice-page__subtitle { max-width: 15rem; font-size: 0.8rem; }
  .invoice-list-card__header {
    align-items: flex-start;
    flex-direction: column;
    gap: 0.5rem;
    padding: 0.8rem;
  }
  .invoice-table-footer__left {
    align-items: flex-start;
    flex-direction: column;
  }
  .invoice-table-footer__right { align-items: center; }
  .invoice-form-actions { flex-wrap: wrap; }
}
</style>
