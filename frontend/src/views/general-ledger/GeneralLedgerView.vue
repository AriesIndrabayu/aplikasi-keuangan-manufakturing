<script setup>
import { computed } from "vue";

import { useGeneralLedger } from "../../composables/general-ledger/useGeneralLedger";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import FormSelect from "../../components/forms/FormSelect.vue";

const {
  accounts,
  selectedAccountId,
  loadingAccounts,
  accountsError,

  dateFrom,
  dateTo,

  summary,
  loadingSummary,
  summaryError,

  transactions,
  page,
  perPage,
  loadingTransactions,
  transactionsError,
  pagination,

  transactionSearch,
  selectedAccount,
  firstItem,
  lastItem,
  hasSelectedAccount,

  selectAccount,
  applyFilter,
  changePage,
  changePerPage,
} = useGeneralLedger();

const currencyFormatter = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
});

const columns = [
  { key: "date", label: "Tanggal", width: "120px" },
  { key: "journal_number", label: "No. Jurnal", width: "170px" },
  { key: "description", label: "Keterangan" },
  { key: "debit", label: "Debit", width: "160px" },
  { key: "credit", label: "Kredit", width: "160px" },
  { key: "running_balance", label: "Saldo Berjalan", width: "170px" },
];

const tableRows = computed(() =>
  transactions.value.map((transaction, index) => ({
    ...transaction,
    number: index + 1,
    date: formatDate(getJournalDate(transaction)),
    journal_number: getJournalNumber(transaction),
    description: getJournalDescription(transaction),
  })),
);

const accountOptions = computed(() =>
  accounts.value.map((account) => ({
    value: account.id,
    label: `${account.code} — ${account.name}`,
  })),
);

function formatCurrency(value) {
  return currencyFormatter.format(Number(value ?? 0));
}

function formatDate(value) {
  if (!value) return "-";

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) return value;

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(date);
}

function getJournal(transaction) {
  return transaction.journal_entry ?? transaction.journalEntry ?? transaction;
}

function getJournalNumber(transaction) {
  const journal = getJournal(transaction);
  return journal.journal_number ?? journal.number ?? "-";
}

function getJournalDate(transaction) {
  const journal = getJournal(transaction);
  return journal.journal_date ?? journal.date ?? null;
}

function getJournalDescription(transaction) {
  const journal = getJournal(transaction);
  return journal.description ?? transaction.description ?? "-";
}

function getPaginationValue(key, fallback = 0) {
  return pagination.value?.[key] ?? fallback;
}
</script>

<template>
  <section class="general-ledger-page">
    <!-- Page Header -->
    <header class="general-ledger-header">
      <div>
        <h1>General Ledger</h1>
        <p>Buku besar dan riwayat mutasi setiap akun dalam periode tertentu.</p>
      </div>
    </header>

    <!-- Account Error -->
    <AppAlert
      v-if="accountsError"
      type="error"
      title="Daftar akun gagal dimuat"
    >
      {{ accountsError }}
    </AppAlert>

    <!-- Filter -->
    <div class="gl-card gl-filter-card">
      <div class="gl-card__header">
        <div>
          <h2>Filter Buku Besar</h2>
          <p>Pilih akun COA dan periode transaksi.</p>
        </div>
      </div>

      <div class="gl-filter">
        <div class="gl-filter__field gl-filter__account">
          <FormSelect
            v-model="selectedAccountId"
            name="general-ledger-account"
            label="Akun COA"
            :options="accountOptions"
            placeholder="Pilih akun COA..."
            :disabled="loadingAccounts"
            hint="Cari berdasarkan kode atau nama akun."
          />

          <small v-if="loadingAccounts">Memuat daftar akun...</small>
        </div>

        <div class="gl-filter__field">
          <label for="gl-date-from">Tanggal Mulai</label>
          <input
            id="gl-date-from"
            v-model="dateFrom"
            type="date"
            :disabled="loadingSummary || loadingTransactions"
          />
        </div>

        <div class="gl-filter__field">
          <label for="gl-date-to">Tanggal Akhir</label>
          <input
            id="gl-date-to"
            v-model="dateTo"
            type="date"
            :disabled="loadingSummary || loadingTransactions"
          />
        </div>

        <div class="gl-filter__action">
          <AppButton
            :loading="loadingSummary || loadingTransactions"
            :disabled="
              !selectedAccountId || loadingSummary || loadingTransactions
            "
            @click="applyFilter"
          >
            Tampilkan
          </AppButton>
        </div>
      </div>
    </div>

    <!-- Selected Account -->
    <div v-if="hasSelectedAccount && selectedAccount" class="gl-account-info">
      <div>
        <span class="gl-account-info__label">Akun Buku Besar</span>
        <strong>
          {{ selectedAccount.code }} — {{ selectedAccount.name }}
        </strong>
      </div>

      <span class="gl-account-info__badge">
        Saldo Normal:
        {{ selectedAccount.normal_balance === "debit" ? "Debit" : "Kredit" }}
      </span>
    </div>

    <!-- Summary Error -->
    <AppAlert
      v-if="summaryError"
      type="error"
      title="Ringkasan buku besar gagal dimuat"
    >
      {{ summaryError }}
    </AppAlert>

    <!-- Summary -->
    <div v-if="summary || loadingSummary" class="gl-summary">
      <div class="gl-summary__item">
        <span>Saldo Awal</span>
        <strong>
          <template v-if="loadingSummary">Memuat...</template>
          <template v-else>
            {{ formatCurrency(summary?.opening_balance) }}
          </template>
        </strong>
      </div>

      <div class="gl-summary__item">
        <span>Total Debit</span>
        <strong class="gl-summary__debit">
          <template v-if="loadingSummary">Memuat...</template>
          <template v-else>
            {{ formatCurrency(summary?.total_debit) }}
          </template>
        </strong>
      </div>

      <div class="gl-summary__item">
        <span>Total Kredit</span>
        <strong class="gl-summary__credit">
          <template v-if="loadingSummary">Memuat...</template>
          <template v-else>
            {{ formatCurrency(summary?.total_credit) }}
          </template>
        </strong>
      </div>

      <div class="gl-summary__item gl-summary__item--closing">
        <span>Saldo Akhir</span>
        <strong>
          <template v-if="loadingSummary">Memuat...</template>
          <template v-else>
            {{ formatCurrency(summary?.ending_balance) }}
          </template>
        </strong>
      </div>
    </div>

    <!-- Transactions -->
    <div v-if="hasSelectedAccount" class="gl-card">
      <div class="gl-card__header gl-transactions-header">
        <div>
          <h2>Mutasi Buku Besar</h2>
          <p>Daftar transaksi dan saldo berjalan akun.</p>
        </div>

        <div class="gl-search">
          <i class="bi bi-search" aria-hidden="true"></i>
          <input
            v-model="transactionSearch"
            type="search"
            placeholder="Cari nomor jurnal atau keterangan..."
          />
        </div>
      </div>

      <AppAlert
        v-if="transactionsError"
        type="error"
        title="Transaksi gagal dimuat"
      >
        {{ transactionsError }}
      </AppAlert>

      <DataTable
        :columns="columns"
        :rows="tableRows"
        :loading="loadingTransactions"
        empty-title="Transaksi tidak ditemukan"
        empty-message="Tidak ada transaksi pada periode yang dipilih."
      >
        <template #cell-debit="{ row }">
          <span class="gl-number">
            {{ formatCurrency(row.debit) }}
          </span>
        </template>

        <template #cell-credit="{ row }">
          <span class="gl-number">
            {{ formatCurrency(row.credit) }}
          </span>
        </template>

        <template #cell-running_balance="{ row }">
          <strong class="gl-number">
            {{ formatCurrency(row.running_balance) }}
          </strong>
        </template>
      </DataTable>

      <!-- Pagination -->
      <footer class="gl-pagination">
        <div class="gl-pagination__info">
          Menampilkan {{ firstItem }}–{{ lastItem }} dari
          {{ getPaginationValue("total") }} transaksi
        </div>

        <div class="gl-pagination__actions">
          <label for="gl-per-page">Baris per halaman</label>

          <select
            id="gl-per-page"
            :value="perPage"
            :disabled="loadingTransactions"
            @change="changePerPage(Number($event.target.value))"
          >
            <option :value="10">10</option>
            <option :value="15">15</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
          </select>

          <AppButton
            variant="secondary"
            size="sm"
            :disabled="page <= 1 || loadingTransactions"
            @click="changePage(page - 1)"
          >
            Sebelumnya
          </AppButton>

          <span> {{ page }} / {{ getPaginationValue("last_page", 1) }} </span>

          <AppButton
            variant="secondary"
            size="sm"
            :disabled="
              page >= getPaginationValue('last_page', 1) || loadingTransactions
            "
            @click="changePage(page + 1)"
          >
            Berikutnya
          </AppButton>
        </div>
      </footer>
    </div>

    <!-- Initial State -->
    <div v-else-if="!loadingAccounts" class="gl-card gl-empty-state">
      <div class="gl-empty-state__icon">
        <i class="bi bi-journal-text" aria-hidden="true"></i>
      </div>

      <h2>Pilih Akun Buku Besar</h2>
      <p>
        Pilih akun COA dan periode untuk melihat ringkasan serta mutasi
        transaksi.
      </p>
    </div>
  </section>
</template>

<style scoped>
.general-ledger-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.general-ledger-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.general-ledger-header h1 {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.general-ledger-header p {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.gl-card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.gl-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.gl-card__header h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 700;
}

.gl-card__header p {
  margin: 5px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
}

/* Filter card: allow searchable dropdown to overflow */
.gl-filter-card {
  position: relative;
  z-index: 20;
  overflow: visible;
}

.gl-filter-card .gl-filter {
  position: relative;
  z-index: 21;
}

.gl-filter-card .gl-filter__field {
  position: relative;
  min-width: 0;
}

.gl-account-info {
  position: relative;
  z-index: 1;
}

.gl-filter {
  display: grid;
  grid-template-columns:
    minmax(220px, 2fr) minmax(150px, 1fr) minmax(150px, 1fr)
    auto;
  align-items: start;
  gap: 14px;
  padding: 18px;
}

.gl-filter__field {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
}

.gl-filter__field label,
.gl-pagination label {
  color: var(--color-text);
  font-size: 12px;
  font-weight: 600;
}

.gl-filter__field input,
.gl-filter__field select,
.gl-pagination select {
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

.gl-filter__field input:focus,
.gl-filter__field select:focus,
.gl-search input:focus,
.gl-pagination select:focus {
  border-color: var(--color-primary);
  outline: 2px solid color-mix(in srgb, var(--color-primary) 15%, transparent);
}

.gl-filter__field small {
  color: var(--color-text-muted);
  font-size: 11px;
}

.gl-filter__action {
  display: flex;
  align-self: start;
  padding-top: 23px;
}

.gl-account-info {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 18px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.gl-account-info > div {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.gl-account-info__label {
  color: var(--color-text-muted);
  font-size: 11px;
}

.gl-account-info strong {
  color: var(--color-text);
  font-size: 13px;
}

.gl-account-info__badge {
  padding: 5px 10px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-background);
  color: var(--color-text-muted);
  font-size: 11px;
  font-weight: 600;
}

.gl-summary {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

.gl-summary__item {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
  padding: 18px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.gl-summary__item span {
  color: var(--color-text-muted);
  font-size: 12px;
}

.gl-summary__item strong {
  overflow-wrap: anywhere;
  color: var(--color-text);
  font-size: 17px;
  font-weight: 700;
}

.gl-summary__debit {
  color: var(--color-primary) !important;
}

.gl-summary__credit {
  color: var(--color-danger, #dc3545) !important;
}

.gl-summary__item--closing {
  border-color: var(--color-primary);
}

.gl-transactions-header {
  flex-wrap: wrap;
}

.gl-search {
  display: flex;
  align-items: center;
  gap: 9px;
  width: min(100%, 340px);
  padding: 0 11px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  color: var(--color-text-muted);
}

.gl-search input {
  width: 100%;
  min-width: 0;
  height: 36px;
  border: 0;
  outline: none;
  background: transparent;
  color: var(--color-text);
  font: inherit;
  font-size: 12px;
}

.gl-number {
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.gl-pagination {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding: 16px 18px;
  border-top: 1px solid var(--color-border);
}

.gl-pagination__info,
.gl-pagination__actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  color: var(--color-text-muted);
  font-size: 12px;
}

.gl-pagination select {
  width: 75px;
  min-height: 32px;
  padding: 5px 8px;
}

.gl-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 48px 20px;
  text-align: center;
}

.gl-empty-state__icon {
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

.gl-empty-state h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 700;
}

.gl-empty-state p {
  max-width: 420px;
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
  line-height: 1.6;
}

@media (max-width: 900px) {
  .gl-filter {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .gl-filter__action {
    align-self: end;
  }

  .gl-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 576px) {
  .general-ledger-header h1 {
    font-size: 21px;
  }

  .gl-filter {
    grid-template-columns: 1fr;
  }

  .gl-summary {
    grid-template-columns: 1fr;
  }

  .gl-card__header {
    align-items: flex-start;
    flex-direction: column;
  }

  .gl-search {
    width: 100%;
  }

  .gl-pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .gl-pagination__actions {
    width: 100%;
  }
}
</style>
