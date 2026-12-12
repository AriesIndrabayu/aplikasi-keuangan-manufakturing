
<template>
  <div class="ap-outstanding-page">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
      <div>
        <h4 class="page-title mb-1">Outstanding Hutang</h4>
        <p class="text-muted mb-0">
          Pantau sisa tagihan supplier yang telah diposting.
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
          <div class="summary-label">Total Bill Posted</div>
          <div class="summary-value">
            {{ formatNumber(summary.total_posted_bills) }}
          </div>
          <div class="summary-note">
            Jumlah tagihan supplier yang telah diposting
          </div>
        </div>
      </div>

      <div class="col-12 col-md-6 col-xl-4">
        <div class="summary-card h-100">
          <div class="summary-label">Total Nilai Tagihan</div>
          <div class="summary-value">
            {{ formatCurrency(totalBillAmount) }}
          </div>
          <div class="summary-note">
            Akumulasi nilai seluruh bill posted
          </div>
        </div>
      </div>

      <div class="col-12 col-md-6 col-xl-4">
        <div class="summary-card h-100">
          <div class="summary-label">Total Outstanding</div>
          <div class="summary-value text-primary">
            {{ formatCurrency(totalOutstanding) }}
          </div>
          <div class="summary-note">
            Sisa hutang yang belum dibayar
          </div>
        </div>
      </div>
    </div>

    <!-- STATUS SUMMARY -->
    <div class="row g-3 mb-4">
      <div
        v-for="card in statusCards"
        :key="card.key"
        class="col-12 col-md-6 col-xl-3"
      >
        <button
          type="button"
          class="status-summary-card w-100 text-start"
          :class="{
            'status-summary-card--active': statusFilter === card.key,
          }"
          :disabled="loading"
          @click="selectStatus(card.key)"
        >
          <div class="d-flex justify-content-between align-items-center">
            <span class="summary-label">{{ card.label }}</span>
            <span
              class="status-dot"
              :class="statusDotClass(card.key)"
            ></span>
          </div>

          <div
            class="summary-value"
            :class="statusTextClass(card.key)"
          >
            {{ formatCurrency(card.amount) }}
          </div>

          <div class="summary-note">
            {{ formatNumber(card.count) }} bill
          </div>
        </button>
      </div>
    </div>

    <!-- FILTERS AND TABLE -->
    <div class="content-card">
      <div class="row g-2 align-items-center mb-3">
        <div class="col-12 col-lg-5">
          <div class="input-group">
            <span class="input-group-text bg-white">
              <i class="bi bi-search"></i>
            </span>

            <input
              v-model="search"
              type="search"
              class="form-control"
              placeholder="Cari nomor bill..."
              @keyup.enter="handleSearch"
            />
          </div>
        </div>

        <div class="col-12 col-md-6 col-lg-3">
          <select
            v-model="vendorFilter"
            class="form-select"
            :disabled="loading || masterLoading"
            @change="handleVendorChange(vendorFilter)"
          >
            <option value="">Semua Supplier</option>
            <option
              v-for="vendor in vendorOptions"
              :key="vendor.id"
              :value="String(vendor.id)"
            >
              {{ vendor.name }}
            </option>
          </select>
        </div>

        <div class="col-12 col-md-6 col-lg-2">
          <select
            v-model="statusFilter"
            class="form-select"
            @change="handleStatusChange(statusFilter)"
          >
            <option value="">Semua Status</option>
            <option
              v-for="status in statusOptions"
              :key="status.key"
              :value="status.key"
            >
              {{ status.label }}
            </option>
          </select>
        </div>

        <div class="col-12 col-lg-2">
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

      <!-- TABLE -->
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 outstanding-table">
          <thead>
            <tr>
              <th style="width: 55px">No.</th>
              <th>Nomor Bill</th>
              <th>Supplier</th>
              <th>Tanggal Bill</th>
              <th>Jatuh Tempo</th>
              <th class="text-end">Total Tagihan</th>
              <th class="text-end">Sudah Dialokasikan</th>
              <th class="text-end">Outstanding</th>
              <th class="text-center">Status</th>
              <th class="text-center">Hari Terlambat</th>
            </tr>
          </thead>

          <tbody>
            <tr v-if="loading">
              <td colspan="10" class="text-center py-5">
                <div
                  class="spinner-border spinner-border-sm text-primary me-2"
                ></div>
                Memuat data Outstanding Hutang...
              </td>
            </tr>

            <tr v-else-if="paginatedItems.length === 0">
              <td colspan="10" class="text-center text-muted py-5">
                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                Tidak ada data outstanding hutang.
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

              <td>
                {{ getVendorName(item) }}
              </td>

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
                  class="badge"
                  :class="statusClass(item.due_status)"
                >
                  {{ statusLabel(item.due_status) }}
                </span>
              </td>

              <td class="text-center">
                <span
                  :class="
                    Number(item.days_overdue) > 0
                      ? 'text-danger fw-semibold'
                      : 'text-muted'
                  "
                >
                  {{ Number(item.days_overdue || 0) }} hari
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

    <!-- INFORMATION NOTE -->
    <div class="outstanding-note mt-3">
      <i class="bi bi-info-circle me-1"></i>
      Data menampilkan AP Bill yang telah diposting.
      Total alokasi pembayaran hanya memperhitungkan pembayaran
      yang telah diposting. Status jatuh tempo dihitung berdasarkan
      tanggal server.
    </div>
  </div>
</template>

<script setup>
import { useApOutstanding } from
  "../../composables/account-payable/useApOutstanding";

const {
  search,
  vendorFilter,
  statusFilter,

  currentPage,
  perPage,
  totalItems,
  totalPages,
  firstItem,
  lastItem,

  paginatedItems,
  vendorOptions,
  summary,

  totalBillAmount,
  totalOutstanding,

  statusCards,
  statusOptions,

  loading,
  masterLoading,
  errorMessage,
  masterErrorMessage,

  getVendorName,
  refresh,
  handleVendorChange,
  handleStatusChange,
  selectStatus,
  changePage,
  changePerPage,
  resetFilters,
} = useApOutstanding();

function handleSearch() {
  // Pencarian dikirim ke backend melalui composable.
  // Fungsi ini dipanggil ketika pengguna menekan Enter.
  const keyword = search.value.trim();

  if (keyword !== undefined) {
    // Tidak ada tindakan tambahan jika pencarian kosong.
    // fetchOutstanding akan dipanggil melalui handler di bawah.
    searchOutstanding();
  }
}

function searchOutstanding() {
  // Dipisahkan agar event pencarian dapat menggunakan state composable.
  refreshOutstanding();
}

function refreshOutstanding() {
  // Menggunakan fungsi yang dikembalikan composable.
  fetchOutstanding();
}

function formatCurrency(value) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value || 0));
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
    paid: "Lunas",
    not_due: "Belum Jatuh Tempo",
    due_today: "Jatuh Tempo Hari Ini",
    overdue: "Terlambat",
  };

  return labels[status] || status || "-";
}

function statusClass(status) {
  const classes = {
    paid: "text-bg-secondary",
    not_due: "text-bg-success",
    due_today: "text-bg-warning",
    overdue: "text-bg-danger",
  };

  return classes[status] || "text-bg-secondary";
}

function statusDotClass(status) {
  const classes = {
    paid: "bg-secondary",
    not_due: "bg-success",
    due_today: "bg-warning",
    overdue: "bg-danger",
  };

  return classes[status] || "bg-secondary";
}

function statusTextClass(status) {
  const classes = {
    paid: "text-secondary",
    not_due: "text-success",
    due_today: "text-warning-emphasis",
    overdue: "text-danger",
  };

  return classes[status] || "";
}
</script>

<style scoped>
.ap-outstanding-page {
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
  border: 1px solid #edf0f3;
  cursor: pointer;
  transition:
    border-color 0.15s ease,
    box-shadow 0.15s ease,
    transform 0.15s ease;
}

.status-summary-card:hover:not(:disabled) {
  border-color: #b8c8dc;
  box-shadow: 0 4px 12px rgb(15 23 42 / 8%);
  transform: translateY(-1px);
}

.status-summary-card--active {
  border-color: #6b9bd0;
  box-shadow: 0 0 0 2px rgb(59 130 246 / 10%);
}

.status-summary-card:disabled {
  cursor: not-allowed;
  opacity: 0.7;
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

.outstanding-note {
  color: #7b8491;
  font-size: 0.8rem;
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
