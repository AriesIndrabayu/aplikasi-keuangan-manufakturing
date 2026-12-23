<script setup>
import { computed } from "vue";

import { useIncomeStatement } from "../../composables/financial-reports/useIncomeStatement";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";

const {
  dateFrom,
  dateTo,
  revenueAccounts,
  expenseAccounts,
  totals,
  loading,
  error,
  hasSearched,
  applyFilter,
  resetFilter,

  exportingPdf,
  exportingExcel,
  exportError,
  exportIncomeStatement,
} = useIncomeStatement();

const columns = [
  { key: "account_code", label: "Kode Akun", width: "120px" },
  { key: "account_name", label: "Nama Akun", width: "260px" },
  { key: "total_debit", label: "Total Debit", width: "160px" },
  { key: "total_credit", label: "Total Kredit", width: "160px" },
  { key: "balance", label: "Saldo", width: "160px" },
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
</script>

<template>
  <section class="income-statement-page">
    <header class="income-statement-header">
      <div>
        <h1>Laporan Laba Rugi (Income Statement)</h1>
        <p>
          Laporan pendapatan, beban, serta laba atau rugi perusahaan
          dalam periode tertentu.
        </p>
      </div>
      <div class="income-statement-header__actions">
        <AppButton
          variant="danger"
          :loading="exportingPdf"
          :disabled="loading || exportingPdf || exportingExcel || !hasSearched"
          @click="exportIncomeStatement('pdf')"
        >
          <i
            class="bi bi-file-earmark-pdf"
            aria-hidden="true"
          />
          Export PDF
        </AppButton>

        <AppButton
          variant="success"
          :loading="exportingExcel"
          :disabled="loading || exportingPdf || exportingExcel || !hasSearched"
          @click="exportIncomeStatement('excel')"
        >
          <i
            class="bi bi-file-earmark-excel"
            aria-hidden="true"
          />
          Export Excel
        </AppButton>
      </div>
    </header>

    <!-- Filter Periode -->
    <div class="is-card is-filter-card">
      <div class="is-card__header">
        <div>
          <h2>Filter Periode</h2>
          <p>Tentukan rentang tanggal laporan laba rugi.</p>
        </div>
      </div>

      <div class="is-filter">
        <div class="is-filter__field">
          <label for="is-date-from">Tanggal Mulai</label>
          <input
            id="is-date-from"
            v-model="dateFrom"
            type="date"
            :disabled="loading"
          >
        </div>

        <div class="is-filter__field">
          <label for="is-date-to">Tanggal Akhir</label>
          <input
            id="is-date-to"
            v-model="dateTo"
            type="date"
            :disabled="loading"
          >
        </div>

        <div class="is-filter__actions">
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
      title="Laporan laba rugi gagal dimuat"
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
      class="is-period-info"
    >
      <div>
        <span>Periode Laporan</span>
        <strong>{{ periodLabel }}</strong>
      </div>

      <span class="is-period-info__badge">Income Statement</span>
    </div>

    <!-- Summary -->
    <div
      v-if="(hasSearched && !error) || loading"
      class="is-summary"
    >
      <div class="is-summary__item">
        <span>Total Pendapatan Bersih</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.revenue) }}
        </strong>
      </div>

      <div class="is-summary__item">
        <span>Total Beban</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.expenses) }}
        </strong>
      </div>

      <div class="is-summary__item is-summary__profit">
        <span>Laba / (Rugi) Bersih</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.netProfit) }}
        </strong>
      </div>
    </div>

    <!-- Revenue Table -->
    <div
      v-if="(hasSearched && !error) || loading"
      class="is-card"
    >
      <div class="is-card__header">
        <div>
          <h2>Pendapatan</h2>
          <p>{{ revenueAccounts.length }} akun pendapatan.</p>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="revenueAccounts"
        :loading="loading"
        empty-title="Data pendapatan tidak ditemukan"
        empty-message="Tidak ada akun pendapatan pada periode ini."
      >
        <template #cell-account_code="{ row }">
          <strong class="is-account-code">
            {{ row.account_code }}
          </strong>
        </template>

        <template #cell-account_name="{ row }">
          <span>{{ row.account_name }}</span>
        </template>

        <template #cell-total_debit="{ row }">
          <span class="is-number">
            {{ formatCurrency(row.total_debit) }}
          </span>
        </template>

        <template #cell-total_credit="{ row }">
          <span class="is-number">
            {{ formatCurrency(row.total_credit) }}
          </span>
        </template>

        <template #cell-balance="{ row }">
          <strong class="is-number">
            {{ formatCurrency(row.balance) }}
          </strong>
        </template>

        <template #footer>
          <td />
          <td>
            <strong>Total Pendapatan</strong>
          </td>
          <td />
          <td />
          <td>
            <strong>{{ formatCurrency(totals.revenue) }}</strong>
          </td>
        </template>
      </DataTable>
    </div>

    <!-- Expense Table -->
    <div
      v-if="(hasSearched && !error) || loading"
      class="is-card"
    >
      <div class="is-card__header">
        <div>
          <h2>Beban</h2>
          <p>{{ expenseAccounts.length }} akun beban.</p>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="expenseAccounts"
        :loading="loading"
        empty-title="Data beban tidak ditemukan"
        empty-message="Tidak ada akun beban pada periode ini."
      >
        <template #cell-account_code="{ row }">
          <strong class="is-account-code">
            {{ row.account_code }}
          </strong>
        </template>

        <template #cell-account_name="{ row }">
          <span>{{ row.account_name }}</span>
        </template>

        <template #cell-total_debit="{ row }">
          <span class="is-number">
            {{ formatCurrency(row.total_debit) }}
          </span>
        </template>

        <template #cell-total_credit="{ row }">
          <span class="is-number">
            {{ formatCurrency(row.total_credit) }}
          </span>
        </template>

        <template #cell-balance="{ row }">
          <strong class="is-number">
            {{ formatCurrency(row.balance) }}
          </strong>
        </template>

        <template #footer>
          <td />
          <td>
            <strong>Total Beban</strong>
          </td>
          <td />
          <td />
          <td>
            <strong>{{ formatCurrency(totals.expenses) }}</strong>
          </td>
        </template>
      </DataTable>
    </div>

    <!-- Initial State -->
    <div
      v-else-if="!hasSearched && !loading && !error"
      class="is-card is-empty-state"
    >
      <div class="is-empty-state__icon">
        <i
          class="bi bi-graph-up"
          aria-hidden="true"
        />
      </div>

      <h2>Laporan Laba Rugi</h2>
      <p>
        Pilih periode tanggal dan klik Tampilkan untuk melihat
        laporan pendapatan dan beban perusahaan.
      </p>
    </div>
  </section>
</template>

<style scoped>
.income-statement-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.income-statement-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
}

.income-statement-header__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.income-statement-header h1 {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.income-statement-header p {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.is-card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.is-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.is-card__header h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 700;
}

.is-card__header p {
  margin: 5px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
}

.is-filter-card {
  overflow: visible;
}

.is-filter {
  display: grid;
  grid-template-columns: repeat(2, minmax(150px, 1fr)) auto;
  align-items: end;
  gap: 14px;
  padding: 18px;
}

.is-filter__field {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
}

.is-filter__field label {
  color: var(--color-text);
  font-size: 12px;
  font-weight: 600;
}

.is-filter__field input {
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

.is-filter__field input:focus {
  border-color: var(--color-primary);
  outline: 2px solid color-mix(in srgb, var(--color-primary) 15%, transparent);
}

.is-filter__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.is-period-info {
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

.is-period-info > div {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.is-period-info span {
  color: var(--color-text-muted);
  font-size: 11px;
}

.is-period-info strong {
  color: var(--color-text);
  font-size: 13px;
}

.is-period-info__badge {
  padding: 5px 10px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-background);
  font-weight: 600;
}

.is-summary {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
}

.is-summary__item {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
  padding: 18px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.is-summary__item span {
  color: var(--color-text-muted);
  font-size: 12px;
}

.is-summary__item strong {
  overflow-wrap: anywhere;
  color: var(--color-text);
  font-size: 17px;
  font-weight: 700;
}

.is-summary__profit {
  border-color: var(--color-primary);
}

.is-number {
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.is-account-code {
  white-space: nowrap;
  color: var(--color-text);
}

.is-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 48px 20px;
  text-align: center;
}

.is-empty-state__icon {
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

.is-empty-state h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 700;
}

.is-empty-state p {
  max-width: 420px;
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
  line-height: 1.6;
}

@media (max-width: 900px) {
  .is-filter {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .is-filter__actions {
    grid-column: 1 / -1;
  }

  .is-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 576px) {
  .income-statement-header h1 {
    font-size: 21px;
  }

  .is-filter,
  .is-summary {
    grid-template-columns: 1fr;
  }

  .is-filter__actions {
    grid-column: auto;
  }

  .is-card__header {
    align-items: flex-start;
    flex-direction: column;
  }

  .is-period-info {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>