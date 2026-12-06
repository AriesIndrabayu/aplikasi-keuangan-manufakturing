<template>
  <div class="ar-outstanding-page">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
      <div>
        <h4 class="page-title mb-1">Outstanding Piutang</h4>
        <p class="text-muted mb-0">
          Pantau sisa tagihan invoice customer yang telah diposting.
        </p>
      </div>

      <button
        type="button"
        class="btn btn-outline-primary"
        :disabled="loading"
        @click="refresh"
      >
        <i class="bi bi-arrow-clockwise me-1"></i>
        Refresh Data
      </button>
    </div>

    <!-- ALERT -->
    <div
      v-if="errorMessage"
      class="alert alert-danger alert-dismissible fade show"
      role="alert"
    >
      {{ errorMessage }}
      <button
        type="button"
        class="btn-close"
        aria-label="Tutup"
        @click="errorMessage = ''"
      ></button>
    </div>

    <div
      v-if="masterErrorMessage"
      class="alert alert-warning alert-dismissible fade show"
      role="alert"
    >
      {{ masterErrorMessage }}
      <button
        type="button"
        class="btn-close"
        aria-label="Tutup"
        @click="masterErrorMessage = ''"
      ></button>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
      <div class="col-12 col-md-6 col-xl-4">
        <div class="summary-card h-100">
          <div class="summary-label">Total Invoice Posted</div>
          <div class="summary-value">
            {{ formatNumber(summary.total_posted_invoices) }}
          </div>
          <div class="summary-note">Jumlah invoice yang telah diposting</div>
        </div>
      </div>

      <div class="col-12 col-md-6 col-xl-4">
        <div class="summary-card h-100">
          <div class="summary-label">Total Nilai Invoice</div>
          <div class="summary-value">
            {{ formatCurrency(totalInvoiceAmount) }}
          </div>
          <div class="summary-note">Akumulasi nilai seluruh invoice posted</div>
        </div>
      </div>

      <div class="col-12 col-md-6 col-xl-4">
        <div class="summary-card h-100">
          <div class="summary-label">Total Outstanding</div>
          <div class="summary-value text-primary">
            {{ formatCurrency(totalOutstanding) }}
          </div>
          <div class="summary-note">Sisa piutang yang belum dibayar</div>
        </div>
      </div>
    </div>

    <!-- STATUS SUMMARY -->
    <div class="row g-3 mb-4">
      <div class="col-12 col-md-4">
        <div class="status-summary-card">
          <div class="d-flex justify-content-between align-items-center">
            <span class="summary-label">Belum Jatuh Tempo</span>
            <span class="status-dot bg-success"></span>
          </div>
          <div class="summary-value text-success">
            {{ formatCurrency(summary.not_due_amount) }}
          </div>
          <div class="summary-note">
            {{ formatNumber(summary.not_due_invoice_count) }} invoice
          </div>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="status-summary-card">
          <div class="d-flex justify-content-between align-items-center">
            <span class="summary-label">Jatuh Tempo Hari Ini</span>
            <span class="status-dot bg-warning"></span>
          </div>
          <div class="summary-value text-warning-emphasis">
            {{ formatCurrency(summary.due_today_amount) }}
          </div>
          <div class="summary-note">
            {{ formatNumber(summary.due_today_invoice_count) }} invoice
          </div>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="status-summary-card">
          <div class="d-flex justify-content-between align-items-center">
            <span class="summary-label">Terlambat</span>
            <span class="status-dot bg-danger"></span>
          </div>
          <div class="summary-value text-danger">
            {{ formatCurrency(summary.overdue_amount) }}
          </div>
          <div class="summary-note">
            {{ formatNumber(summary.overdue_invoice_count) }} invoice
          </div>
        </div>
      </div>
    </div>

    <!-- FILTERS -->
    <div class="content-card">
      <div class="row g-2 align-items-center mb-3">
        <div class="col-12 col-lg-4">
          <div class="input-group">
            <span class="input-group-text bg-white">
              <i class="bi bi-search"></i>
            </span>
            <input
              v-model="search"
              type="search"
              class="form-control"
              placeholder="Cari nomor invoice atau customer..."
            />
          </div>
        </div>

        <div class="col-12 col-md-6 col-lg-2">
          <select
            v-model="customerFilter"
            class="form-select"
            :disabled="loading || masterLoading"
            @change="handleCustomerChange"
          >
            <option value="">Semua Customer</option>
            <option
              v-for="customer in customerOptions"
              :key="customer.id"
              :value="String(customer.id)"
            >
              {{ customer.name }}
            </option>
          </select>
        </div>

        <div class="col-12 col-md-6 col-lg-2">
          <select v-model="statusFilter" class="form-select">
            <option value="">Semua Status</option>
            <option value="not_due">Belum Jatuh Tempo</option>
            <option value="due_today">Jatuh Tempo Hari Ini</option>
            <option value="overdue">Terlambat</option>
          </select>
        </div>

        <div class="col-12 col-md-6 col-lg-2">
          <input
            v-model="asOfDate"
            type="date"
            class="form-control"
            aria-label="Tanggal perhitungan outstanding"
            @change="fetchCurrentOutstanding"
          />
        </div>

        <div class="col-12 col-md-6 col-lg-2">
          <button
            type="button"
            class="btn btn-outline-secondary w-100"
            @click="resetFilters"
          >
            <i class="bi bi-arrow-counterclockwise me-1"></i>
            Reset
          </button>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 outstanding-table">
          <thead>
            <tr>
              <th style="width: 55px">No.</th>
              <th>Nomor Invoice</th>
              <th>Customer</th>
              <th>Tanggal Invoice</th>
              <th>Jatuh Tempo</th>
              <th class="text-end">Total Invoice</th>
              <th class="text-end">Sudah Dialokasikan</th>
              <th class="text-end">Outstanding</th>
              <th class="text-center">Status</th>
              <th class="text-center">Hari Terlambat</th>
            </tr>
          </thead>

          <tbody>
            <tr v-if="loading">
              <td colspan="10" class="text-center py-5">
                <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                Memuat data Outstanding Piutang...
              </td>
            </tr>

            <tr v-else-if="paginatedItems.length === 0">
              <td colspan="10" class="text-center text-muted py-5">
                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                Tidak ada data outstanding piutang.
              </td>
            </tr>

            <tr
              v-for="(item, index) in paginatedItems"
              v-else
              :key="item.invoice_id"
            >
              <td>{{ firstItem + index }}</td>

              <td>
                <button
                  type="button"
                  class="btn btn-link p-0 fw-semibold text-decoration-none invoice-detail-link"
                  :disabled="detailLoading"
                  @click="openInvoiceDetail(item)"
                >
                  {{ item.invoice_number }}
                </button>
                <small class="text-muted">
                  ID: {{ item.invoice_id }}
                </small>
              </td>

              <td>
                {{ getCustomerName(item) }}
              </td>

              <td>{{ formatDate(item.invoice_date) }}</td>

              <td>{{ formatDate(item.due_date) }}</td>

              <td class="text-end text-nowrap">
                {{ formatCurrency(item.total_amount) }}
              </td>

              <td class="text-end text-nowrap">
                {{ formatCurrency(item.allocated_amount) }}
              </td>

              <td class="text-end text-nowrap fw-semibold text-primary">
                {{ formatCurrency(item.outstanding_amount) }}
              </td>

              <td class="text-center">
                <span
                  class="badge"
                  :class="statusClass(item.due_status)"
                >
                  {{ statusLabel(item.due_status) }}
                </span>
              </td>

              <td class="text-center">
                <span
                  :class="Number(item.days_overdue) > 0
                    ? 'text-danger fw-semibold'
                    : 'text-muted'"
                >
                  {{ Number(item.days_overdue || 0) }} hari
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- TABLE FOOTER -->
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-3">
        <div class="text-muted small">
          Menampilkan {{ firstItem }}–{{ lastItem }} dari {{ totalItems }} data
        </div>

        <div class="d-flex align-items-center gap-2">
          <select
            :value="perPage"
            class="form-select form-select-sm page-size-select"
            @change="changePerPage($event.target.value)"
          >
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
          </select>

          <button
            type="button"
            class="btn btn-sm btn-outline-secondary"
            :disabled="currentPage <= 1"
            aria-label="Halaman sebelumnya"
            @click="changePage(currentPage - 1)"
          >
            <i class="bi bi-chevron-left"></i>
          </button>

          <span class="small text-muted text-nowrap">
            {{ currentPage }} / {{ totalPages }}
          </span>

          <button
            type="button"
            class="btn btn-sm btn-outline-secondary"
            :disabled="currentPage >= totalPages"
            aria-label="Halaman berikutnya"
            @click="changePage(currentPage + 1)"
          >
            <i class="bi bi-chevron-right"></i>
          </button>
        </div>
      </div>
    </div>

    <div class="as-of-note mt-3">
      <i class="bi bi-info-circle me-1"></i>
      Perhitungan outstanding per tanggal
      <strong>{{ formatDate(asOfDate) }}</strong>.
      Total alokasi yang ditampilkan berasal dari penerimaan yang telah diposting.
    </div>

    <!-- INVOICE OUTSTANDING DETAIL -->
    <div
      v-if="showInvoiceDetail"
      class="modal-backdrop-custom"
      @click.self="closeInvoiceDetail"
    >
      <div
        class="detail-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="invoice-detail-title"
      >
        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
          <div>
            <h5 id="invoice-detail-title" class="mb-1">Detail Outstanding Invoice</h5>
            <div class="text-muted small">
              {{ selectedInvoice?.invoice_number || `Invoice #${selectedInvoice?.invoice_id || ""}` }}
            </div>
          </div>
          <button
            type="button"
            class="btn-close"
            aria-label="Tutup detail invoice"
            :disabled="detailLoading"
            @click="closeInvoiceDetail"
          ></button>
        </div>

        <div v-if="detailErrorMessage" class="alert alert-danger">
          {{ detailErrorMessage }}
        </div>

        <div v-if="detailLoading" class="text-center py-5">
          <div class="spinner-border spinner-border-sm text-primary me-2"></div>
          Memuat detail outstanding invoice...
        </div>

        <template v-else-if="invoiceOutstanding">
          <div class="detail-grid">
            <div>
              <span class="detail-label">Customer</span>
              <strong>
                {{ getCustomerName(invoiceOutstanding) }}
              </strong>
            </div>

            <div>
              <span class="detail-label">Tanggal Invoice</span>
              <strong>{{ formatDate(invoiceOutstanding.invoice_date) }}</strong>
            </div>
            <div>
              <span class="detail-label">Jatuh Tempo</span>
              <strong>{{ formatDate(invoiceOutstanding.due_date) }}</strong>
            </div>
            <div>
              <span class="detail-label">Status</span>
              <span
                class="badge"
                :class="statusClass(invoiceOutstanding.due_status)"
              >
                {{ statusLabel(invoiceOutstanding.due_status) }}
              </span>
            </div>
            <div>
              <span class="detail-label">Total Invoice</span>
              <strong>{{ formatCurrency(invoiceOutstanding.total_amount) }}</strong>
            </div>
            <div>
              <span class="detail-label">Sudah Dialokasikan</span>
              <strong>{{ formatCurrency(invoiceOutstanding.allocated_amount) }}</strong>
            </div>
            <div>
              <span class="detail-label">Sisa Outstanding</span>
              <strong class="text-primary">
                {{ formatCurrency(invoiceOutstanding.outstanding_amount) }}
              </strong>
            </div>
            <div>
              <span class="detail-label">Hari Terlambat</span>
              <strong>{{ Number(invoiceOutstanding.days_overdue || 0) }} hari</strong>
            </div>
          </div>
        </template>

        <div class="d-flex justify-content-end mt-4">
          <button
            type="button"
            class="btn btn-outline-secondary"
            :disabled="detailLoading"
            @click="closeInvoiceDetail"
          >
            Tutup
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useArOutstanding } from
  "../../composables/account-receivable/useArOutstanding";

const {
  search,
  statusFilter,
  customerFilter,
  asOfDate,

  currentPage,
  perPage,
  totalItems,
  totalPages,
  firstItem,
  lastItem,

  paginatedItems,
  customerOptions,
  summary,

  totalOutstanding,
  totalInvoiceAmount,

  loading,
  masterLoading,
  errorMessage,
  masterErrorMessage,

  detailLoading,
  detailErrorMessage,
  invoiceOutstanding,
  selectedInvoice,
  showInvoiceDetail,

  getCustomerName,
  fetchOutstanding,
  fetchCustomerOutstanding,
  fetchInvoiceOutstanding,
  fetchCurrentOutstanding,
  refresh,
  changePage,
  changePerPage,
  resetFilters,
  closeInvoiceDetail,
} = useArOutstanding();

function handleCustomerChange() {
  fetchCustomerOutstanding(customerFilter.value);
}

function openInvoiceDetail(item) {
  fetchInvoiceOutstanding(item.invoice_id, item);
}

function formatCurrency(value) {
  const amount = Number(value || 0);

  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(amount);
}

function formatNumber(value) {
  return new Intl.NumberFormat("id-ID").format(
    Number(value || 0),
  );
}

function formatDate(value) {
  if (!value) return "-";

  const date = new Date(`${value}T00:00:00`);

  if (Number.isNaN(date.getTime())) return value;

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(date);
}

function statusLabel(status) {
  const labels = {
    not_due: "Belum Jatuh Tempo",
    due_today: "Jatuh Tempo Hari Ini",
    overdue: "Terlambat",
  };

  return labels[status] || status || "-";
}

function statusClass(status) {
  const classes = {
    not_due: "text-bg-success",
    due_today: "text-bg-warning",
    overdue: "text-bg-danger",
  };

  return classes[status] || "text-bg-secondary";
}
</script>

<style scoped>
.ar-outstanding-page {
  width: 100%;
}

.page-title {
  color: #1f2937;
  font-weight: 650;
  letter-spacing: -0.02em;
}

.summary-card,
.status-summary-card,
.content-card {
  background: #fff;
  border: 1px solid #edf0f3;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgb(15 23 42 / 4%);
}

.summary-card,
.status-summary-card {
  padding: 18px 20px;
}

.summary-label {
  color: #6b7280;
  font-size: 0.82rem;
  font-weight: 500;
}

.summary-value {
  margin-top: 7px;
  color: #202938;
  font-size: 1.35rem;
  font-weight: 700;
  line-height: 1.35;
}

.summary-note {
  margin-top: 3px;
  color: #8a929e;
  font-size: 0.75rem;
}

.status-summary-card {
  min-height: 118px;
}

.status-dot {
  width: 9px;
  height: 9px;
  border-radius: 50%;
}

.content-card {
  padding: 16px;
}

.outstanding-table {
  min-width: 1120px;
  font-size: 0.86rem;
}

.outstanding-table thead th {
  padding: 12px 10px;
  color: #374151;
  background: #f8fafc;
  border-bottom: 1px solid #e5e7eb;
  font-size: 0.78rem;
  font-weight: 650;
  white-space: nowrap;
}

.outstanding-table tbody td {
  padding: 12px 10px;
  border-color: #edf0f3;
}

.page-size-select {
  width: 68px;
}

.as-of-note {
  color: #7b8491;
  font-size: 0.8rem;
}

.invoice-detail-link {
  font-size: inherit;
  text-align: left;
}

.modal-backdrop-custom {
  position: fixed;
  inset: 0;
  z-index: 1050;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  background: rgb(15 23 42 / 45%);
}

.detail-modal {
  width: min(100%, 680px);
  max-height: min(90vh, 760px);
  overflow-y: auto;
  padding: 1.5rem;
  background: #fff;
  border-radius: 14px;
  box-shadow: 0 18px 60px rgb(15 23 42 / 22%);
}

.detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}

.detail-grid > div {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  padding: 0.9rem;
  background: #f8fafc;
  border: 1px solid #edf0f3;
  border-radius: 9px;
}

.detail-label {
  color: #7b8491;
  font-size: 0.78rem;
}

@media (max-width: 575.98px) {
  .detail-grid {
    grid-template-columns: 1fr;
  }

  .detail-modal {
    padding: 1rem;
  }
}

@media (max-width: 767.98px) {
  .content-card {
    padding: 12px;
  }

  .summary-value {
    font-size: 1.2rem;
  }
}
</style>
