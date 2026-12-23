<script setup>
import { computed } from "vue";

import { useCashSummary } from "../../composables/financial-reports/useCashSummary";
import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";

const {
  dateFrom,
  dateTo,
  accounts,
  totals,
  loading,
  error,
  hasSearched,
  exportingPdf,
  exportingExcel,
  exportError,
  applyFilter,
  resetFilter,
  exportCashSummary,
} = useCashSummary();

const columns = [
  { key: "account_code", label: "Kode Kas/Bank", width: "130px" },
  { key: "account_name", label: "Nama Akun", width: "210px" },
  { key: "opening_balance", label: "Saldo Awal", width: "155px" },
  { key: "cash_in", label: "Cash In", width: "155px" },
  { key: "cash_out", label: "Cash Out", width: "155px" },
  { key: "transfer_in", label: "Transfer In", width: "155px" },
  { key: "transfer_out", label: "Transfer Out", width: "155px" },
  { key: "closing_balance", label: "Saldo Akhir", width: "155px" },
];

const periodLabel = computed(() => (
  dateFrom.value && dateTo.value
    ? `${formatDate(dateFrom.value)} - ${formatDate(dateTo.value)}`
    : ""
));

function formatCurrency(value) {
  const amount = String(value ?? "0.00");
  const negative = amount.startsWith("-");
  const normalized = negative ? amount.slice(1) : amount;
  const [integerPart = "0", decimalPart = "00"] = normalized.split(".");
  const formattedInteger = new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 0,
  }).format(BigInt(integerPart || "0"));

  return `${negative ? "-" : ""}Rp ${formattedInteger},${decimalPart.padEnd(2, "0").slice(0, 2)}`;
}

function formatDate(value) {
  if (!value) return "-";
  const date = new Date(`${value}T00:00:00`);
  if (Number.isNaN(date.getTime())) return value;

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit", month: "long", year: "numeric",
  }).format(date);
}
</script>

<template>
  <section class="cash-summary-page">
    <header class="cs-header">
      <div>
        <h1>Ringkasan Kas</h1>
        <p>
          Laporan saldo dan pergerakan kas serta bank, termasuk penerimaan,
          pengeluaran, dan transfer antar akun kas/bank.
        </p>
      </div>

      <div class="cs-header__actions">
        <AppButton
          variant="danger"
          :loading="exportingPdf"
          :disabled="loading || exportingPdf || exportingExcel || !hasSearched"
          @click="exportCashSummary('pdf')"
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
          @click="exportCashSummary('excel')"
        >
          <i
            class="bi bi-file-earmark-excel"
            aria-hidden="true"
          />
          Export Excel
        </AppButton>
      </div>
    </header>

    <div class="cs-card cs-filter-card">
      <div class="cs-card__header">
        <div>
          <h2>Filter Laporan</h2>
          <p>Tentukan periode ringkasan kas yang ingin ditampilkan.</p>
        </div>
      </div>

      <div class="cs-filter">
        <div class="cs-filter__field">
          <label for="cs-date-from">Tanggal Mulai</label>
          <input
            id="cs-date-from"
            v-model="dateFrom"
            type="date"
            :disabled="loading"
          >
        </div>
        <div class="cs-filter__field">
          <label for="cs-date-to">Tanggal Akhir</label>
          <input
            id="cs-date-to"
            v-model="dateTo"
            type="date"
            :disabled="loading"
          >
        </div>
        <div class="cs-filter__actions">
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

    <AppAlert
      v-if="error"
      type="error"
      title="Laporan ringkasan kas gagal dimuat"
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

    <div
      v-if="(hasSearched && !error) || loading"
      class="cs-period-info"
    >
      <div>
        <span>Periode Laporan</span>
        <strong>{{ periodLabel }}</strong>
      </div>
      <span class="cs-period-info__badge">Cash Summary</span>
    </div>

    <div
      v-if="(hasSearched && !error) || loading"
      class="cs-summary"
    >
      <div class="cs-summary__item">
        <span>Saldo Awal</span>
        <strong>{{ loading ? "Memuat..." : formatCurrency(totals.openingBalance) }}</strong>
      </div>
      <div class="cs-summary__item">
        <span>Total Cash In</span>
        <strong>{{ loading ? "Memuat..." : formatCurrency(totals.cashIn) }}</strong>
      </div>
      <div class="cs-summary__item">
        <span>Total Cash Out</span>
        <strong>{{ loading ? "Memuat..." : formatCurrency(totals.cashOut) }}</strong>
      </div>
      <div class="cs-summary__item">
        <span>Total Transfer In</span>
        <strong>{{ loading ? "Memuat..." : formatCurrency(totals.transferIn) }}</strong>
      </div>
      <div class="cs-summary__item">
        <span>Total Transfer Out</span>
        <strong>{{ loading ? "Memuat..." : formatCurrency(totals.transferOut) }}</strong>
      </div>
      <div class="cs-summary__item cs-summary__closing">
        <span>Saldo Akhir</span>
        <strong>{{ loading ? "Memuat..." : formatCurrency(totals.closingBalance) }}</strong>
      </div>
    </div>

    <div
      v-if="(hasSearched && !error) || loading"
      class="cs-card"
    >
      <div class="cs-card__header">
        <div>
          <h2>Rincian Kas dan Bank</h2>
          <p>{{ accounts.length }} akun kas/bank.</p>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="accounts"
        :loading="loading"
        empty-title="Data kas/bank tidak ditemukan"
        empty-message="Tidak ada akun kas/bank pada periode yang dipilih."
        min-width="1220px"
      >
        <template #cell-account_code="{ row }">
          <strong class="cs-account-code">{{ row.account_code }}</strong>
        </template>
        <template #cell-account_name="{ row }">
          <div class="cs-account-name">
            <strong>{{ row.account_name }}</strong>
            <small>
              {{ row.account_category === "bank" ? row.bank_name : "Kas" }}
              <span v-if="row.account_number"> · {{ row.account_number }}</span>
            </small>
          </div>
        </template>
        <template #cell-opening_balance="{ row }">
          <span class="cs-number">{{ formatCurrency(row.opening_balance) }}</span>
        </template>
        <template #cell-cash_in="{ row }">
          <span class="cs-number">{{ formatCurrency(row.cash_in) }}</span>
        </template>
        <template #cell-cash_out="{ row }">
          <span class="cs-number">{{ formatCurrency(row.cash_out) }}</span>
        </template>
        <template #cell-transfer_in="{ row }">
          <span class="cs-number">{{ formatCurrency(row.transfer_in) }}</span>
        </template>
        <template #cell-transfer_out="{ row }">
          <span class="cs-number">{{ formatCurrency(row.transfer_out) }}</span>
        </template>
        <template #cell-closing_balance="{ row }">
          <strong class="cs-number">{{ formatCurrency(row.closing_balance) }}</strong>
        </template>
        <template #footer>
          <td />
          <td><strong>Total</strong></td>
          <td><strong>{{ formatCurrency(totals.openingBalance) }}</strong></td>
          <td><strong>{{ formatCurrency(totals.cashIn) }}</strong></td>
          <td><strong>{{ formatCurrency(totals.cashOut) }}</strong></td>
          <td><strong>{{ formatCurrency(totals.transferIn) }}</strong></td>
          <td><strong>{{ formatCurrency(totals.transferOut) }}</strong></td>
          <td><strong>{{ formatCurrency(totals.closingBalance) }}</strong></td>
        </template>
      </DataTable>
    </div>

    <div
      v-else-if="!hasSearched && !loading && !error"
      class="cs-card cs-empty-state"
    >
      <div class="cs-empty-state__icon">
        <i
          class="bi bi-cash-stack"
          aria-hidden="true"
        />
      </div>
      <h2>Ringkasan Kas</h2>
      <p>
        Pilih periode tanggal dan klik Tampilkan untuk melihat saldo awal,
        penerimaan, pengeluaran, transfer, dan saldo akhir kas/bank.
      </p>
    </div>
  </section>
</template>

<style scoped>
.cash-summary-page { display: flex; flex-direction: column; gap: 20px; min-width: 0; }
.cs-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
}

.cs-header__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.cs-header h1 { margin: 0; color: var(--color-text); font-size: 24px; font-weight: 700; }
.cs-header p { margin: 8px 0 0; color: var(--color-text-muted); font-size: 13px; line-height: 1.6; }
.cs-card { min-width: 0; overflow: hidden; border: 1px solid var(--color-border); border-radius: var(--radius-lg); background: var(--color-surface); }
.cs-card__header { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 18px; border-bottom: 1px solid var(--color-border); }
.cs-card__header h2 { margin: 0; color: var(--color-text); font-size: 15px; font-weight: 700; }
.cs-card__header p { margin: 5px 0 0; color: var(--color-text-muted); font-size: 12px; }
.cs-filter-card { overflow: visible; }
.cs-filter { display: grid; grid-template-columns: repeat(2, minmax(150px, 1fr)) auto; align-items: end; gap: 14px; padding: 18px; }
.cs-filter__field { display: flex; flex-direction: column; gap: 7px; min-width: 0; }
.cs-filter__field label { color: var(--color-text); font-size: 12px; font-weight: 600; }
.cs-filter__field input { width: 100%; min-height: 38px; padding: 8px 10px; border: 1px solid var(--color-border); border-radius: var(--radius-md); background: var(--color-surface); color: var(--color-text); font: inherit; font-size: 13px; }
.cs-filter__field input:focus { border-color: var(--color-primary); outline: 2px solid color-mix(in srgb, var(--color-primary) 15%, transparent); }
.cs-filter__actions { display: flex; flex-wrap: wrap; gap: 8px; }
.cs-period-info { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 18px; border: 1px solid var(--color-border); border-radius: var(--radius-lg); background: var(--color-surface); }
.cs-period-info > div { display: flex; flex-direction: column; gap: 5px; }
.cs-period-info span { color: var(--color-text-muted); font-size: 11px; }
.cs-period-info strong { color: var(--color-text); font-size: 13px; }
.cs-period-info__badge { padding: 5px 10px; border: 1px solid var(--color-border); border-radius: var(--radius-md); background: var(--color-background); font-weight: 600; }
.cs-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
.cs-summary__item { display: flex; flex-direction: column; gap: 12px; min-width: 0; padding: 18px; border: 1px solid var(--color-border); border-radius: var(--radius-lg); background: var(--color-surface); }
.cs-summary__item span { color: var(--color-text-muted); font-size: 12px; }
.cs-summary__item strong { overflow-wrap: anywhere; color: var(--color-text); font-size: 17px; font-weight: 700; }
.cs-summary__closing { border-color: var(--color-primary); }
.cs-account-code { white-space: nowrap; color: var(--color-text); }
.cs-account-name { display: flex; flex-direction: column; gap: 4px; }
.cs-account-name small { color: var(--color-text-muted); font-size: 11px; }
.cs-number { white-space: nowrap; font-variant-numeric: tabular-nums; }
.cs-empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 48px 20px; text-align: center; }
.cs-empty-state__icon { display: grid; width: 52px; height: 52px; margin-bottom: 14px; place-items: center; border-radius: 50%; background: var(--color-background); color: var(--color-primary); font-size: 23px; }
.cs-empty-state h2 { margin: 0; color: var(--color-text); font-size: 15px; font-weight: 700; }
.cs-empty-state p { max-width: 460px; margin: 8px 0 0; color: var(--color-text-muted); font-size: 12px; line-height: 1.6; }
@media (max-width: 950px) {
  .cs-filter { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .cs-filter__actions { grid-column: 1 / -1; }
  .cs-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 576px) {
  .cs-header h1 { font-size: 21px; }
  .cs-filter, .cs-summary { grid-template-columns: 1fr; }
  .cs-filter__actions { grid-column: auto; }
  .cs-card__header, .cs-period-info { align-items: flex-start; flex-direction: column; }
}
</style>
