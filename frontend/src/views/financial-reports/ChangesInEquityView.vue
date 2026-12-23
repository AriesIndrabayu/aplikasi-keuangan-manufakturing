<script setup>
import { computed } from "vue";

import { useChangesInEquity } from "../../composables/financial-reports/useChangesInEquity";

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
  exportChangesInEquity,
} = useChangesInEquity();

const columns = [
  { key: "account_code", label: "Kode Akun", width: "150px" },
  { key: "account_name", label: "Komponen Ekuitas", width: "280px" },
  { key: "opening_balance", label: "Saldo Awal", width: "160px" },
  { key: "total_debit", label: "Debit", width: "150px" },
  { key: "total_credit", label: "Kredit", width: "150px" },
  { key: "period_movement", label: "Perubahan", width: "160px" },
  { key: "closing_balance", label: "Saldo Akhir", width: "160px" },
];

const periodLabel = computed(() => {
  if (!dateFrom.value || !dateTo.value) return "";

  return `${formatDate(dateFrom.value)} - ${formatDate(dateTo.value)}`;
});

function formatCurrency(value) {
  const amount = String(value ?? "0");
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
    day: "2-digit",
    month: "long",
    year: "numeric",
  }).format(date);
}

function isProfitLossRow(row) {
  return row.account_code === "NET-PROFIT-LOSS";
}
</script>

<template>
  <section class="changes-equity-page">
    <header class="ce-header">
      <div>
        <h1>Perubahan Ekuitas</h1>
        <p>
          Laporan yang menyajikan perubahan ekuitas perusahaan selama periode
          tertentu, termasuk saldo awal, mutasi akun ekuitas, dan laba/rugi
          periode berjalan.
        </p>
      </div>

      <div class="ce-header__actions">
        <AppButton
          variant="danger"
          :loading="exportingPdf"
          :disabled="loading || exportingPdf || exportingExcel || !hasSearched"
          @click="exportChangesInEquity('pdf')"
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
          @click="exportChangesInEquity('excel')"
        >
          <i
            class="bi bi-file-earmark-excel"
            aria-hidden="true"
          />
          Export Excel
        </AppButton>
      </div>
    </header>

    <div class="ce-card ce-filter-card">
      <div class="ce-card__header">
        <div>
          <h2>Filter Laporan</h2>
          <p>Tentukan periode laporan perubahan ekuitas.</p>
        </div>
      </div>

      <div class="ce-filter">
        <div class="ce-filter__field">
          <label for="ce-date-from">Tanggal Mulai</label>
          <input
            id="ce-date-from"
            v-model="dateFrom"
            type="date"
            :disabled="loading"
          >
        </div>

        <div class="ce-filter__field">
          <label for="ce-date-to">Tanggal Akhir</label>
          <input
            id="ce-date-to"
            v-model="dateTo"
            type="date"
            :disabled="loading"
          >
        </div>

        <div class="ce-filter__actions">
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
      title="Laporan perubahan ekuitas gagal dimuat"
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

    <template v-if="(hasSearched && !error) || loading">
      <div class="ce-period-info">
        <div>
          <span>Periode Laporan</span>
          <strong>{{ periodLabel }}</strong>
        </div>
        <span class="ce-period-info__badge">Changes in Equity</span>
      </div>

      <div class="ce-summary">
        <div class="ce-summary__item">
          <span>Saldo Awal Ekuitas</span>
          <strong>{{ loading ? "Memuat..." : formatCurrency(totals.openingBalance) }}</strong>
        </div>

        <div class="ce-summary__item">
          <span>Total Debit</span>
          <strong>{{ loading ? "Memuat..." : formatCurrency(totals.totalDebit) }}</strong>
        </div>

        <div class="ce-summary__item">
          <span>Total Kredit</span>
          <strong>{{ loading ? "Memuat..." : formatCurrency(totals.totalCredit) }}</strong>
        </div>

        <div class="ce-summary__item ce-summary__closing">
          <span>Saldo Akhir Ekuitas</span>
          <strong>{{ loading ? "Memuat..." : formatCurrency(totals.closingBalance) }}</strong>
        </div>
      </div>

      <div class="ce-card">
        <div class="ce-card__header">
          <div>
            <h2>Rincian Perubahan Ekuitas</h2>
            <p>{{ accounts.length }} komponen ekuitas.</p>
          </div>
        </div>

        <DataTable
          :columns="columns"
          :rows="accounts"
          :loading="loading"
          empty-title="Data perubahan ekuitas tidak ditemukan"
          empty-message="Tidak ada mutasi akun ekuitas pada periode yang dipilih."
          min-width="1120px"
        >
          <template #cell-account_code="{ row }">
            <strong class="ce-account-code">
              {{ row.account_code || "-" }}
            </strong>
            <span
              v-if="isProfitLossRow(row)"
              class="ce-synthetic-label"
            >
              Komponen laporan
            </span>
          </template>

          <template #cell-account_name="{ row }">
            <span>{{ row.account_name }}</span>
          </template>

          <template #cell-opening_balance="{ row }">
            <span class="ce-number">{{ formatCurrency(row.opening_balance) }}</span>
          </template>

          <template #cell-total_debit="{ row }">
            <span class="ce-number">{{ formatCurrency(row.total_debit) }}</span>
          </template>

          <template #cell-total_credit="{ row }">
            <span class="ce-number">{{ formatCurrency(row.total_credit) }}</span>
          </template>

          <template #cell-period_movement="{ row }">
            <strong class="ce-number">{{ formatCurrency(row.period_movement) }}</strong>
          </template>

          <template #cell-closing_balance="{ row }">
            <strong class="ce-number">{{ formatCurrency(row.closing_balance) }}</strong>
          </template>

          <template #footer>
            <td />
            <td><strong>Total</strong></td>
            <td><strong>{{ formatCurrency(totals.openingBalance) }}</strong></td>
            <td><strong>{{ formatCurrency(totals.totalDebit) }}</strong></td>
            <td><strong>{{ formatCurrency(totals.totalCredit) }}</strong></td>
            <td><strong>{{ formatCurrency(totals.periodMovement) }}</strong></td>
            <td><strong>{{ formatCurrency(totals.closingBalance) }}</strong></td>
          </template>
        </DataTable>
      </div>

      <div
        v-if="accounts.some(isProfitLossRow)"
        class="ce-note"
      >
        <strong>Laba/Rugi Periode Berjalan</strong>
        <p>
          Nilai laba/rugi periode berjalan ditampilkan sebagai komponen laporan
          sintetis dan bukan akun COA. Komponen ini berasal dari hasil laporan
          Laba Rugi untuk periode yang dipilih.
        </p>
      </div>
    </template>

    <div
      v-else-if="!hasSearched && !loading && !error"
      class="ce-card ce-empty-state"
    >
      <div class="ce-empty-state__icon">
        <i
          class="bi bi-graph-up-arrow"
          aria-hidden="true"
        />
      </div>
      <h2>Perubahan Ekuitas</h2>
      <p>
        Pilih periode tanggal dan klik Tampilkan untuk melihat saldo awal,
        mutasi ekuitas, laba/rugi periode berjalan, dan saldo akhir ekuitas.
      </p>
    </div>
  </section>
</template>

<style scoped>
.changes-equity-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.ce-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
}

.ce-header__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.ce-header h1 {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.ce-header p {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.ce-card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.ce-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.ce-card__header h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 700;
}

.ce-card__header p {
  margin: 5px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
}

.ce-filter-card {
  overflow: visible;
}

.ce-filter {
  display: grid;
  grid-template-columns: minmax(180px, 1fr) minmax(180px, 1fr) auto;
  align-items: end;
  gap: 14px;
  padding: 18px;
}

.ce-filter__field {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
}

.ce-filter__field label {
  color: var(--color-text);
  font-size: 12px;
  font-weight: 600;
}

.ce-filter__field input {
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

.ce-filter__field input:focus {
  border-color: var(--color-primary);
  outline: 2px solid color-mix(in srgb, var(--color-primary) 15%, transparent);
}

.ce-filter__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.ce-period-info {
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

.ce-period-info > div {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.ce-period-info span {
  color: var(--color-text-muted);
  font-size: 11px;
}

.ce-period-info strong {
  color: var(--color-text);
  font-size: 13px;
}

.ce-period-info__badge {
  padding: 5px 10px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-background);
  font-weight: 600;
}

.ce-summary {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

.ce-summary__item {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
  padding: 18px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.ce-summary__item span {
  color: var(--color-text-muted);
  font-size: 12px;
}

.ce-summary__item strong {
  overflow-wrap: anywhere;
  color: var(--color-text);
  font-size: 17px;
  font-weight: 700;
}

.ce-summary__closing {
  border-color: var(--color-primary);
}

.ce-number {
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.ce-account-code {
  display: block;
  white-space: nowrap;
  color: var(--color-text);
}

.ce-synthetic-label {
  display: inline-block;
  margin-top: 4px;
  color: var(--color-text-muted);
  font-size: 10px;
}

.ce-note {
  padding: 14px 18px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
  color: var(--color-text);
  font-size: 12px;
  line-height: 1.6;
}

.ce-note strong {
  font-size: 13px;
}

.ce-note p {
  margin: 5px 0 0;
  color: var(--color-text-muted);
}

.ce-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 48px 20px;
  text-align: center;
}

.ce-empty-state__icon {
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

.ce-empty-state h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 700;
}

.ce-empty-state p {
  max-width: 480px;
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
  line-height: 1.6;
}

@media (max-width: 1100px) {
  .ce-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 800px) {
  .ce-filter {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .ce-filter__actions {
    grid-column: 1 / -1;
  }
}

@media (max-width: 576px) {
  .ce-header h1 {
    font-size: 21px;
  }

  .ce-filter,
  .ce-summary {
    grid-template-columns: 1fr;
  }

  .ce-filter__actions {
    grid-column: auto;
  }

  .ce-card__header,
  .ce-period-info {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
