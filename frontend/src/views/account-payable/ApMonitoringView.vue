<template>
  <div class="ap-monitoring-page">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
      <div>
        <h4 class="page-title mb-1">Monitoring Hutang</h4>
        <p class="text-muted mb-0">
          Pantau status pembayaran dan jatuh tempo tagihan supplier.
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

    <!-- SUMMARY TOTAL -->
    <div class="row g-3 mb-4">
      <div class="col-12 col-md-6">
        <div class="summary-card h-100">
          <div class="summary-label">Total Posted Bill</div>
          <div class="summary-value">
            {{ formatNumber(summary.total_posted_bills) }}
          </div>
          <div class="summary-note">
            Jumlah seluruh tagihan supplier yang sudah diposting
          </div>
        </div>
      </div>

      <div class="col-12 col-md-6">
        <div class="summary-card h-100">
          <div class="summary-label">Total Outstanding</div>
          <div class="summary-value text-primary">
            {{ formatCurrency(totalOutstanding) }}
          </div>
          <div class="summary-note">
            Akumulasi sisa hutang seluruh tagihan
          </div>
        </div>
      </div>
    </div>

    <!-- MONITORING STATUS SUMMARY -->
    <div class="row g-3 mb-4">
      <div
        v-for="status in monitoringCards"
        :key="status.key"
        class="col-12 col-sm-6 col-xl-3"
      >
        <button
          type="button"
          class="status-card w-100 h-100 text-start"
          :class="[
            `status-${status.color}`,
            {
              'status-active':
                monitoringStatusFilter === status.key,
            },
          ]"
          :disabled="loading"
          @click="selectMonitoringStatus(status.key)"
        >
          <div class="summary-label">
            {{ status.label }}
          </div>

          <div class="summary-value">
            {{ formatNumber(status.count) }} Tagihan
          </div>

          <div class="summary-note">
            <template v-if="status.amount !== null">
              {{ formatCurrency(status.amount) }}
            </template>
            <template v-else>
              Jumlah tagihan yang sudah lunas
            </template>
          </div>

          <div class="summary-note">
            Klik untuk memfilter status
          </div>
        </button>
      </div>
    </div>

    <!-- FILTERS & TABLE -->
    <div class="content-card">
      <div class="row g-2 align-items-center mb-3">
        <!-- SEARCH -->
        <div class="col-12 col-lg-3">
          <div class="input-group">
            <span class="input-group-text bg-white">
              <i class="bi bi-search"></i>
            </span>

            <input
              v-model="search"
              type="search"
              class="form-control"
              placeholder="Cari nomor tagihan..."
            />
          </div>
        </div>

        <!-- VENDOR -->
        <div class="col-12 col-md-6 col-lg-3">
          <select
            :value="vendorFilter"
            class="form-select"
            :disabled="loading || masterLoading"
            @change="handleVendorChange($event.target.value)"
          >
            <option value="">Semua Supplier</option>

            <option
              v-for="vendor in vendorOptions"
              :key="vendor.id"
              :value="String(vendor.id)"
            >
              {{ vendor.code }} - {{ vendor.name }}
            </option>
          </select>
        </div>

        <!-- STATUS -->
        <div class="col-12 col-md-6 col-lg-2">
          <select
            :value="monitoringStatusFilter"
            class="form-select"
            :disabled="loading"
            @change="
              handleMonitoringStatusChange($event.target.value)
            "
          >
            <option value="">Semua Status</option>

            <option
              v-for="status in monitoringStatuses"
              :key="status.key"
              :value="status.key"
            >
              {{ status.label }}
            </option>
          </select>
        </div>

        <!-- AS OF DATE -->
        <div class="col-12 col-md-6 col-lg-2">
          <input
            v-model="asOfDate"
            type="date"
            class="form-control"
            aria-label="Tanggal perhitungan Monitoring"
            @change="handleAsOfDateChange"
          />
        </div>

        <!-- RESET -->
        <div class="col-12 col-md-6 col-lg-2">
          <button
            type="button"
            class="btn btn-outline-secondary w-100"
            :disabled="loading"
            @click="resetFilters"
          >
            <i class="bi bi-arrow-counterclockwise me-1"></i>
            Reset
          </button>
        </div>
      </div>

      <!-- ACTIVE FILTER -->
      <div
        v-if="monitoringStatusFilter"
        class="d-flex align-items-center gap-2 mb-3 small"
      >
        <span class="text-muted">Filter status:</span>

        <span class="badge text-bg-primary">
          {{ monitoringStatusLabel }}
        </span>

        <button
          type="button"
          class="btn btn-link btn-sm p-0 text-decoration-none"
          @click="selectMonitoringStatus(monitoringStatusFilter)"
        >
          Hapus filter
        </button>
      </div>

      <!-- TABLE HEADER -->
      <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
        <div>
          <h6 class="fw-semibold mb-1">
            Daftar Monitoring Hutang
          </h6>

          <p class="text-muted small mb-0">
            Rincian tagihan berdasarkan status pembayaran dan jatuh tempo.
          </p>
        </div>

        <span class="badge rounded-pill text-bg-light border">
          {{ formatNumber(totalItems) }} tagihan
        </span>
      </div>

      <!-- TABLE -->
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 monitoring-table">
          <thead>
            <tr>
              <th style="width: 55px">No.</th>
              <th>Nomor Tagihan</th>
              <th>Supplier</th>
              <th>Tanggal Tagihan</th>
              <th>Jatuh Tempo</th>
              <th class="text-end">Total Tagihan</th>
              <th class="text-end">Sudah Dialokasikan</th>
              <th class="text-end">Outstanding</th>
              <th class="text-center">Hari Terlambat</th>
              <th class="text-center">Status</th>
            </tr>
          </thead>

          <tbody>
            <tr v-if="loading">
              <td colspan="10" class="text-center py-5">
                <div
                  class="spinner-border spinner-border-sm text-primary me-2"
                ></div>
                Memuat Monitoring Hutang...
              </td>
            </tr>

            <tr v-else-if="paginatedItems.length === 0">
              <td colspan="10" class="text-center text-muted py-5">
                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                Tidak ada data Monitoring Hutang.
              </td>
            </tr>

            <tr
              v-for="(item, index) in paginatedItems"
              v-else
              :key="item.bill_id"
            >
              <td>{{ firstItem + index }}</td>

              <td>
                <span class="fw-semibold">
                  {{ item.bill_number }}
                </span>

                <small class="text-muted d-block">
                  ID: {{ item.bill_id }}
                </small>
              </td>

              <td>{{ getVendorName(item) }}</td>

              <td>{{ formatDate(item.bill_date) }}</td>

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
                  :class="Number(item.days_overdue) > 0
                    ? 'text-danger fw-semibold'
                    : 'text-muted'"
                >
                  {{ Number(item.days_overdue || 0) }} hari
                </span>
              </td>

              <td class="text-center">
                <span
                  class="badge"
                  :class="
                    monitoringStatusClass(item.monitoring_status)
                  "
                >
                  {{ monitoringStatusLabelFor(item.monitoring_status) }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- TABLE FOOTER -->
      <div
        class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-3"
      >
        <div class="text-muted small">
          Menampilkan {{ firstItem }}–{{ lastItem }}
          dari {{ totalItems }} data
        </div>

        <div class="d-flex align-items-center gap-2">
          <select
            :value="perPage"
            class="form-select form-select-sm page-size-select"
            @change="changePerPage($event.target.value)"
          >
            <option :value="5">5</option>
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

    <!-- AS OF NOTE -->
    <div class="as-of-note mt-3">
      <i class="bi bi-info-circle me-1"></i>

      Perhitungan Monitoring per tanggal
      <strong>{{ formatDate(asOfDate) }}</strong>.
      Status tagihan ditentukan berdasarkan tanggal jatuh tempo
      dan outstanding tagihan.
    </div>
  </div>
</template>

<script setup>
import { useApMonitoring } from
  "../../composables/account-payable/useApMonitoring";

const {
  search,
  monitoringStatusFilter,
  vendorFilter,
  asOfDate,

  currentPage,
  perPage,
  totalItems,
  totalPages,
  firstItem,
  lastItem,

  paginatedItems,
  vendorOptions,

  summary,
  totalOutstanding,
  monitoringCards,
  monitoringStatuses,
  monitoringStatusLabel,

  loading,
  masterLoading,
  errorMessage,
  masterErrorMessage,

  getVendorName,
  refresh,

  handleAsOfDateChange,
  handleVendorChange,
  handleMonitoringStatusChange,
  selectMonitoringStatus,

  changePage,
  changePerPage,
  resetFilters,
} = useApMonitoring();

// =====================================================
// FORMATTERS
// =====================================================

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

// =====================================================
// MONITORING STATUS
// =====================================================

function monitoringStatusLabelFor(status) {
  const labels = {
    paid: "Lunas",
    not_due: "Belum Jatuh Tempo",
    due_today: "Jatuh Tempo Hari Ini",
    overdue: "Terlambat",
  };

  return labels[status] || status || "-";
}

function monitoringStatusClass(status) {
  const classes = {
    paid: "text-bg-success",
    not_due: "text-bg-primary",
    due_today: "text-bg-warning",
    overdue: "text-bg-danger",
  };

  return classes[status] || "text-bg-light";
}
</script>

<style scoped>
.ap-monitoring-page {
  width: 100%;
}

.page-title {
  color: #1f2937;
  font-weight: 650;
  letter-spacing: -0.02em;
}

.summary-card,
.status-card,
.content-card {
  background: #fff;
  border: 1px solid #edf0f3;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgb(15 23 42 / 4%);
}

.summary-card,
.status-card {
  padding: 18px 20px;
}

.status-card {
  display: block;
  color: inherit;
  transition:
    border-color 0.15s ease,
    box-shadow 0.15s ease,
    transform 0.15s ease;
}

.status-card:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgb(15 23 42 / 8%);
}

.status-card:disabled {
  cursor: wait;
  opacity: 0.75;
}

.status-active {
  border: 2px solid #2563eb;
  box-shadow: 0 0 0 3px rgb(37 99 235 / 10%);
}

.status-success {
  border-top: 3px solid #198754;
}

.status-primary {
  border-top: 3px solid #0d6efd;
}

.status-warning {
  border-top: 3px solid #ffc107;
}

.status-danger {
  border-top: 3px solid #dc3545;
}

.summary-label {
  color: #6b7280;
  font-size: 0.82rem;
  font-weight: 600;
  margin-bottom: 8px;
}

.summary-value {
  color: #111827;
  font-size: 1.45rem;
  font-weight: 700;
  line-height: 1.3;
}

.summary-note {
  color: #6b7280;
  font-size: 0.78rem;
  margin-top: 6px;
}

.content-card {
  padding: 20px;
}

.monitoring-table {
  font-size: 0.875rem;
}

.monitoring-table th {
  color: #6b7280;
  background: #f9fafb;
  font-size: 0.78rem;
  font-weight: 650;
  white-space: nowrap;
}

.monitoring-table td {
  white-space: nowrap;
}

.page-size-select {
  width: 75px;
}

.as-of-note {
  color: #6b7280;
  font-size: 0.82rem;
}

@media (max-width: 768px) {
  .content-card {
    padding: 14px;
  }

  .summary-card,
  .status-card {
    padding: 15px;
  }

  .summary-value {
    font-size: 1.25rem;
  }
}
</style>
