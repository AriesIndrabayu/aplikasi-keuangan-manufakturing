<script setup>
import { computed } from "vue";

import { usePostedTransactions } from "../../composables/financial-reports/usePostedTransactions";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";

const {
  dateFrom,
  dateTo,
  search,
  transactions,
  pagination,
  paginationInfo,
  loading,
  error,
  hasSearched,
  applyFilter,
  goToPage,
  changePerPage,
  resetFilter,
  exportingPdf,
  exportingExcel,
  exportError,
  exportTransactions,
} = usePostedTransactions();

const columns = [
  { key: "journal_number", label: "Nomor Jurnal", width: "160px" },
  { key: "journal_date", label: "Tanggal", width: "130px" },
  { key: "account_code", label: "Kode Akun", width: "110px" },
  { key: "account_name", label: "Nama Akun", width: "190px" },
  { key: "line_description", label: "Deskripsi", width: "260px" },
  { key: "status", label: "Status", width: "110px" },
  { key: "debit", label: "Debit", width: "150px" },
  { key: "credit", label: "Kredit", width: "150px" },
];

const periodLabel = computed(() => {
  if (!dateFrom.value || !dateTo.value) return "";

  return `${formatDate(dateFrom.value)} - ${formatDate(dateTo.value)}`;
});

function formatCurrency(value) {
  const amount = String(value ?? "0.00");
  const negative = amount.startsWith("-");
  const normalized = negative ? amount.slice(1) : amount;
  const [integerPart = "0", decimalPart = "00"] = normalized.split(".");

  const integerValue = BigInt(integerPart || "0");
  const formattedInteger = new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 0,
  }).format(integerValue);

  const formattedDecimal = decimalPart.padEnd(2, "0").slice(0, 2);

  return `${negative ? "-" : ""}Rp ${formattedInteger},${formattedDecimal}`;
}

function formatDate(value) {
  if (!value) return "-";

  const date = new Date(`${value}T00:00:00`);

  if (Number.isNaN(date.getTime())) return value;

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "long",
    year: "numeric",
  }).format(date);
}

function statusLabel(status) {
  const labels = {
    posted: "Posted",
    reversed: "Reversed",
  };

  return labels[status] ?? status ?? "-";
}

function statusClass(status) {
  return {
    "pt-status--posted": status === "posted",
    "pt-status--reversed": status === "reversed",
  };
}
</script>

<template>
  <section class="posted-transactions-page">
    <header class="pt-header">
      <div>
        <h1>Posted Transactions</h1>
        <p>
          Daftar transaksi jurnal yang telah diposting ke buku besar,
          termasuk transaksi yang telah dibalik.
        </p>
      </div>
      <div class="pt-header__actions">
        <AppButton
          variant="danger"
          :loading="exportingPdf"
          :disabled="loading || exportingPdf || exportingExcel || !hasSearched"
          @click="exportTransactions('pdf')"
        >
          <i class="bi bi-file-earmark-pdf" aria-hidden="true" />
          Export PDF
        </AppButton>

        <AppButton
          variant="success"
          :loading="exportingExcel"
          :disabled="loading || exportingPdf || exportingExcel || !hasSearched"
          @click="exportTransactions('excel')"
        >
          <i class="bi bi-file-earmark-excel" aria-hidden="true" />
          Export Excel
        </AppButton>
      </div>
    </header>

    <!-- Filter -->
    <div class="pt-card pt-filter-card">
      <div class="pt-card__header">
        <div>
          <h2>Filter Transaksi</h2>
          <p>Tentukan periode dan kriteria transaksi yang ingin ditampilkan.</p>
        </div>
      </div>

      <div class="pt-filter">
        <div class="pt-filter__field">
          <label for="pt-date-from">Tanggal Mulai</label>
          <input
            id="pt-date-from"
            v-model="dateFrom"
            type="date"
            :disabled="loading"
          >
        </div>

        <div class="pt-filter__field">
          <label for="pt-date-to">Tanggal Akhir</label>
          <input
            id="pt-date-to"
            v-model="dateTo"
            type="date"
            :disabled="loading"
          >
        </div>

        <div class="pt-filter__field pt-filter__search">
          <label for="pt-search">Pencarian</label>
          <input
            id="pt-search"
            v-model="search"
            type="search"
            placeholder="Nomor jurnal atau deskripsi..."
            :disabled="loading"
          >
        </div>

        <div class="pt-filter__actions">
          <AppButton
            :loading="loading"
            :disabled="loading"
            @click="applyFilter"
          >
            Tampilkan
          </AppButton>

          <AppButton
            variant="secondary"
            :disabled="loading"
            @click="resetFilter"
          >
            Reset
          </AppButton>
        </div>
      </div>
    </div>

    <!-- Error -->
    <AppAlert
      v-if="error"
      type="error"
      title="Transaksi gagal dimuat"
    >
      {{ error }}
    </AppAlert>

    <AppAlert
      v-if="exportError"
      type="error"
      title="Ekspor gagal"
    >
      {{ exportError }}
    </AppAlert>

    <!-- Period Information -->
    <div
      v-if="(hasSearched && !error) || loading"
      class="pt-period-info"
    >
      <div>
        <span>Periode Transaksi</span>
        <strong>{{ periodLabel }}</strong>
      </div>

      <div class="pt-period-info__total">
        <span>Total Transaksi</span>
        <strong>{{ pagination.total }}</strong>
      </div>
    </div>

    <!-- Transaction Table -->
    <div
      v-if="(hasSearched && !error) || loading"
      class="pt-card"
    >
      <div class="pt-card__header">
        <div>
          <h2>Daftar Transaksi</h2>
          <p>
            Menampilkan {{ paginationInfo.from }}–{{ paginationInfo.to }}
            dari {{ paginationInfo.total }} transaksi.
          </p>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="transactions"
        :loading="loading"
        empty-title="Transaksi tidak ditemukan"
        empty-message="Tidak ada transaksi pada periode dan kriteria yang dipilih."
        min-width="1260px"
      >
        <template #cell-journal_number="{ row }">
          <strong class="pt-journal-number">
            {{ row.journal_number }}
          </strong>
        </template>

        <template #cell-journal_date="{ row }">
          <span>{{ formatDate(row.journal_date) }}</span>
        </template>

        <template #cell-account_code="{ row }">
          <strong>{{ row.account_code }}</strong>
        </template>

        <template #cell-account_name="{ row }">
          <span>{{ row.account_name }}</span>
        </template>

        <template #cell-line_description="{ row }">
          <span>{{ row.line_description || row.journal_description || "-" }}</span>
        </template>

        <template #cell-status="{ row }">
          <span
            class="pt-status"
            :class="statusClass(row.status)"
          >
            {{ statusLabel(row.status) }}
          </span>
        </template>

        <template #cell-debit="{ row }">
          <span class="pt-number">
            {{ formatCurrency(row.debit) }}
          </span>
        </template>

        <template #cell-credit="{ row }">
          <span class="pt-number">
            {{ formatCurrency(row.credit) }}
          </span>
        </template>
      </DataTable>

      <!-- Pagination -->
      <div
        v-if="pagination.total > 0"
        class="pt-pagination"
      >
        <div class="pt-pagination__size">
          <label for="pt-per-page">Baris per halaman</label>
          <select
            id="pt-per-page"
            :value="pagination.perPage"
            :disabled="loading"
            @change="changePerPage($event.target.value)"
          >
            <option :value="25">
              25
            </option>
            <option :value="50">
              50
            </option>
            <option :value="100">
              100
            </option>
          </select>
        </div>

        <div class="pt-pagination__navigation">
          <span>
            Halaman {{ pagination.currentPage }} dari {{ pagination.lastPage }}
          </span>

          <AppButton
            variant="secondary"
            :disabled="loading || pagination.currentPage <= 1"
            @click="goToPage(pagination.currentPage - 1)"
          >
            Sebelumnya
          </AppButton>

          <AppButton
            variant="secondary"
            :disabled="loading || pagination.currentPage >= pagination.lastPage"
            @click="goToPage(pagination.currentPage + 1)"
          >
            Berikutnya
          </AppButton>
        </div>
      </div>
    </div>

    <!-- Initial State -->
    <div
      v-else-if="!hasSearched && !loading && !error"
      class="pt-card pt-empty-state"
    >
      <div class="pt-empty-state__icon">
        <i
          class="bi bi-journal-text"
          aria-hidden="true"
        />
      </div>

      <h2>Posted Transactions</h2>
      <p>
        Pilih periode tanggal dan klik Tampilkan untuk melihat
        daftar transaksi jurnal yang telah diposting.
      </p>
    </div>
  </section>
</template>

<style scoped>
.posted-transactions-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.pt-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
}

.pt-header__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.pt-header h1 {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.pt-header p {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.pt-card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.pt-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.pt-card__header h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 700;
}

.pt-card__header p {
  margin: 5px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
}

.pt-filter-card {
  overflow: visible;
}

.pt-filter {
  display: grid;
  grid-template-columns: repeat(2, minmax(150px, 1fr));
  align-items: end;
  gap: 14px;
  padding: 18px;
}

.pt-filter__field {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
}

.pt-filter__field label,
.pt-pagination label {
  color: var(--color-text);
  font-size: 12px;
  font-weight: 600;
}

.pt-filter__field input,
.pt-pagination select {
  width: 100%;
  min-height: 38px;
  padding: 8px 10px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-surface);
  color: var(--color-text);
  font: inherit;
  font-size: 13px;
}

.pt-filter__field input:focus,
.pt-pagination select:focus {
  border-color: var(--color-primary);
  outline: 2px solid color-mix(in srgb, var(--color-primary) 15%, transparent);
}

.pt-filter__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  grid-column: 1 / -1;
}

.pt-period-info {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 14px 18px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.pt-period-info > div {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.pt-period-info span {
  color: var(--color-text-muted);
  font-size: 11px;
}

.pt-period-info strong {
  color: var(--color-text);
  font-size: 13px;
}

.pt-journal-number {
  white-space: nowrap;
  color: var(--color-primary);
}

.pt-number {
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.pt-status {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 76px;
  padding: 5px 10px;
  border: 1px solid transparent;
  border-radius: var(--radius-md);
  font-size: 12px;
  font-weight: 700;
  line-height: 1.3;
  white-space: nowrap;
}

.pt-status--posted {
  color: #0f5132;
  background-color: #d1e7dd;
  border-color: #a3cfbb;
}

.pt-status--reversed {
  color: #842029;
  background-color: #f8d7da;
  border-color: #f1aeb5;
}

.pt-pagination__size {
  display: flex;
  align-items: center;
  gap: 10px;
}

.pt-pagination select {
  width: auto;
  min-width: 75px;
}

.pt-pagination__navigation {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}

.pt-pagination__navigation > span {
  margin-right: 6px;
  color: var(--color-text-muted);
  font-size: 12px;
}

.pt-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 48px 20px;
  text-align: center;
}

.pt-empty-state__icon {
  display: grid;
  width: 52px;
  height: 52px;
  margin-bottom: 14px;
  place-items: center;
  border-radius: 50%;
  background: var(--color-background);
  color: var(--color-primary);
  font-size: 23px;
}

.pt-empty-state h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 700;
}

.pt-empty-state p {
  max-width: 420px;
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
  line-height: 1.6;
}

@media (max-width: 700px) {
  .pt-filter {
    grid-template-columns: 1fr;
  }

  .pt-filter__actions {
    grid-column: auto;
  }

  .pt-pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .pt-pagination__navigation {
    width: 100%;
  }
}

@media (max-width: 576px) {
  .pt-header h1 {
    font-size: 21px;
  }

  .pt-period-info {
    align-items: flex-start;
    flex-direction: column;
  }

  .pt-card__header {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
