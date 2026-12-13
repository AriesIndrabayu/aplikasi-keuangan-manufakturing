
<script setup>
import { computed } from "vue";

import { useTrialBalance } from "../../composables/general-ledger/useTrialBalance";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";

const {
  dateFrom,
  dateTo,
  period,
  accounts,
  totals,
  differences,
  loading,
  error,
  applyFilter,
  resetFilter,
} = useTrialBalance();

const columns = [
  { key: "account_code", label: "Kode Akun", width: "110px" },
  { key: "account_name", label: "Nama Akun", width: "220px" },
  { key: "opening_debit", label: "Saldo Awal Debit", width: "155px" },
  { key: "opening_credit", label: "Saldo Awal Kredit", width: "155px" },
  { key: "movement_debit", label: "Mutasi Debit", width: "155px" },
  { key: "movement_credit", label: "Mutasi Kredit", width: "155px" },
  { key: "ending_debit", label: "Saldo Akhir Debit", width: "155px" },
  { key: "ending_credit", label: "Saldo Akhir Kredit", width: "155px" },
];

const tableRows = computed(() =>
  accounts.value.map((account) => ({
    ...account,
    account_code: account.account_code,
    account_name: account.account_name,
  })),
);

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
</script>

<template>
  <section class="trial-balance-page">
    <header class="trial-balance-header">
      <div>
        <h1>Neraca Saldo (Trial Balance)</h1>
        <p>
          Laporan saldo awal, mutasi, dan saldo akhir seluruh akun buku besar
          dalam periode tertentu.
        </p>
      </div>
    </header>

    <!-- Filter Periode -->
    <div class="tb-card tb-filter-card">
      <div class="tb-card__header">
        <div>
          <h2>Filter Periode</h2>
          <p>Tentukan rentang tanggal laporan neraca saldo.</p>
        </div>
      </div>

      <div class="tb-filter">
        <div class="tb-filter__field">
          <label for="tb-date-from">Tanggal Mulai</label>
          <input
            id="tb-date-from"
            v-model="dateFrom"
            type="date"
            :disabled="loading"
          >
        </div>

        <div class="tb-filter__field">
          <label for="tb-date-to">Tanggal Akhir</label>
          <input
            id="tb-date-to"
            v-model="dateTo"
            type="date"
            :disabled="loading"
          >
        </div>

        <div class="tb-filter__actions">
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
      title="Laporan neraca saldo gagal dimuat"
    >
      {{ error }}
    </AppAlert>

    <!-- Period Information -->
    <div
      v-if="period"
      class="tb-period-info"
    >
      <div>
        <span>Periode Laporan</span>
        <strong>
          {{ formatDate(period.date_from) }}
          -
          {{ formatDate(period.date_to) }}
        </strong>
      </div>
      <span class="tb-period-info__badge">Trial Balance</span>
    </div>

    <!-- Summary -->
    <div
      v-if="totals || loading"
      class="tb-summary"
    >
      <div class="tb-summary__item">
        <span>Saldo Awal Debit</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.openingDebit) }}
        </strong>
      </div>

      <div class="tb-summary__item">
        <span>Saldo Awal Kredit</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.openingCredit) }}
        </strong>
      </div>

      <div class="tb-summary__item">
        <span>Mutasi Debit</span>
        <strong class="tb-summary__debit">
          {{ loading ? "Memuat..." : formatCurrency(totals.movementDebit) }}
        </strong>
      </div>

      <div class="tb-summary__item">
        <span>Mutasi Kredit</span>
        <strong class="tb-summary__credit">
          {{ loading ? "Memuat..." : formatCurrency(totals.movementCredit) }}
        </strong>
      </div>

      <div class="tb-summary__item">
        <span>Saldo Akhir Debit</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.endingDebit) }}
        </strong>
      </div>

      <div class="tb-summary__item">
        <span>Saldo Akhir Kredit</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.endingCredit) }}
        </strong>
      </div>
    </div>

    <!-- Balance Reconciliation -->
    <div
      v-if="differences && !loading"
      class="tb-reconciliation"
    >
      <div class="tb-reconciliation__header">
        <h2>Rekonsiliasi Debit dan Kredit</h2>
        <p>Selisih dihitung dari total debit dikurangi total kredit.</p>
      </div>

      <div class="tb-reconciliation__grid">
        <div class="tb-reconciliation__item">
          <span>Selisih Saldo Awal</span>
          <strong>{{ formatCurrency(differences.opening) }}</strong>
        </div>

        <div class="tb-reconciliation__item">
          <span>Selisih Mutasi</span>
          <strong>{{ formatCurrency(differences.movement) }}</strong>
        </div>

        <div class="tb-reconciliation__item">
          <span>Selisih Saldo Akhir</span>
          <strong>{{ formatCurrency(differences.ending) }}</strong>
        </div>
      </div>
    </div>

    <!-- Trial Balance Table -->
    <div
      v-if="period || loading"
      class="tb-card"
    >
      <div class="tb-card__header">
        <div>
          <h2>Daftar Neraca Saldo</h2>
          <p>
            {{ accounts.length }} akun COA
            yang termasuk dalam laporan.
          </p>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="tableRows"
        :loading="loading"
        empty-title="Data neraca saldo tidak ditemukan"
        empty-message="Tidak ada akun yang memenuhi kriteria laporan pada periode ini."
      >
        <template #cell-account_code="{ row }">
          <strong class="tb-account-code">
            {{ row.account_code }}
          </strong>
        </template>

        <template #cell-account_name="{ row }">
          <span>{{ row.account_name }}</span>
        </template>

        <template #cell-opening_debit="{ row }">
          <span class="tb-number">
            {{ formatCurrency(row.opening_debit) }}
          </span>
        </template>

        <template #cell-opening_credit="{ row }">
          <span class="tb-number">
            {{ formatCurrency(row.opening_credit) }}
          </span>
        </template>

        <template #cell-movement_debit="{ row }">
          <span class="tb-number">
            {{ formatCurrency(row.movement_debit) }}
          </span>
        </template>

        <template #cell-movement_credit="{ row }">
          <span class="tb-number">
            {{ formatCurrency(row.movement_credit) }}
          </span>
        </template>

        <template #cell-ending_debit="{ row }">
          <strong class="tb-number">
            {{ formatCurrency(row.ending_debit) }}
          </strong>
        </template>

        <template #cell-ending_credit="{ row }">
          <strong class="tb-number">
            {{ formatCurrency(row.ending_credit) }}
          </strong>
        </template>

        <template #footer>
          <td />
          <td>
            <strong>Total</strong>
          </td>
          <td>
            <strong>{{ formatCurrency(totals.openingDebit) }}</strong>
          </td>
          <td>
            <strong>{{ formatCurrency(totals.openingCredit) }}</strong>
          </td>
          <td>
            <strong>{{ formatCurrency(totals.movementDebit) }}</strong>
          </td>
          <td>
            <strong>{{ formatCurrency(totals.movementCredit) }}</strong>
          </td>
          <td>
            <strong>{{ formatCurrency(totals.endingDebit) }}</strong>
          </td>
          <td>
            <strong>{{ formatCurrency(totals.endingCredit) }}</strong>
          </td>
        </template>
      </DataTable>
    </div>

    <!-- Initial State -->
    <div
      v-else-if="!loading && !error"
      class="tb-card tb-empty-state"
    >
      <div class="tb-empty-state__icon">
        <i
          class="bi bi-calculator"
          aria-hidden="true"
        />
      </div>

      <h2>Laporan Neraca Saldo</h2>
      <p>
        Pilih periode tanggal dan klik Tampilkan untuk melihat laporan
        neraca saldo.
      </p>
    </div>
  </section>
</template>

<style scoped>
.trial-balance-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.trial-balance-header h1 {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.trial-balance-header p {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.tb-card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.tb-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.tb-card__header h2,
.tb-reconciliation__header h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 700;
}

.tb-card__header p,
.tb-reconciliation__header p {
  margin: 5px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
}

.tb-filter-card {
  overflow: visible;
}

.tb-filter {
  display: grid;
  grid-template-columns: repeat(2, minmax(150px, 1fr)) auto;
  align-items: end;
  gap: 14px;
  padding: 18px;
}

.tb-filter__field {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
}

.tb-filter__field label {
  color: var(--color-text);
  font-size: 12px;
  font-weight: 600;
}

.tb-filter__field input {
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

.tb-filter__field input:focus {
  border-color: var(--color-primary);
  outline: 2px solid color-mix(in srgb, var(--color-primary) 15%, transparent);
}

.tb-filter__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.tb-period-info {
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

.tb-period-info > div {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.tb-period-info span {
  color: var(--color-text-muted);
  font-size: 11px;
}

.tb-period-info strong {
  color: var(--color-text);
  font-size: 13px;
}

.tb-period-info__badge {
  padding: 5px 10px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-background);
  font-weight: 600;
}

.tb-summary {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
}

.tb-summary__item {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
  padding: 18px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.tb-summary__item span {
  color: var(--color-text-muted);
  font-size: 12px;
}

.tb-summary__item strong {
  overflow-wrap: anywhere;
  color: var(--color-text);
  font-size: 16px;
  font-weight: 700;
}

.tb-summary__debit {
  color: var(--color-primary) !important;
}

.tb-summary__credit {
  color: #b42318 !important;
}

.tb-reconciliation {
  padding: 18px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.tb-reconciliation__grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
  margin-top: 16px;
}

.tb-reconciliation__item {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.tb-reconciliation__item span {
  color: var(--color-text-muted);
  font-size: 12px;
}

.tb-reconciliation__item strong {
  color: var(--color-text);
  font-size: 15px;
  font-variant-numeric: tabular-nums;
}

.tb-number {
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.tb-account-code {
  white-space: nowrap;
  color: var(--color-text);
}

.tb-total {
  display: grid;
  grid-template-columns: 110px 220px repeat(6, 155px);
  gap: 0;
  min-width: max-content;
  padding: 15px 12px;
  border-top: 2px solid var(--color-border);
  background: var(--color-background);
  color: var(--color-text);
  font-size: 12px;
  text-align: right;
}

.tb-total strong:first-child {
  text-align: left;
}

.tb-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 48px 20px;
  text-align: center;
}

.tb-empty-state__icon {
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

.tb-empty-state h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 700;
}

.tb-empty-state p {
  max-width: 420px;
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
  line-height: 1.6;
}

@media (max-width: 900px) {
  .tb-filter {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .tb-filter__actions {
    grid-column: 1 / -1;
  }

  .tb-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .tb-reconciliation__grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 576px) {
  .trial-balance-header h1 {
    font-size: 21px;
  }

  .tb-filter,
  .tb-summary {
    grid-template-columns: 1fr;
  }

  .tb-filter__actions {
    grid-column: auto;
  }

  .tb-card__header {
    align-items: flex-start;
    flex-direction: column;
  }

  .tb-period-info {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
