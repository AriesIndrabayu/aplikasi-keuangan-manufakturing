<script setup>
import { computed } from "vue";

import { useBalanceSheet } from "../../composables/financial-reports/useBalanceSheet";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";

const {
  asOfDate,
  assetAccounts,
  liabilityAccounts,
  equityAccounts,
  totals,
  loading,
  error,
  hasSearched,
  applyFilter,
  resetFilter,

  exportingPdf,
  exportingExcel,
  exportError,
  exportBalanceSheet,
} = useBalanceSheet();

const columns = [
  { key: "account_code", label: "Kode Akun", width: "120px" },
  { key: "account_name", label: "Nama Akun", width: "260px" },
  { key: "total_debit", label: "Total Debit", width: "160px" },
  { key: "total_credit", label: "Total Kredit", width: "160px" },
  { key: "balance", label: "Saldo", width: "160px" },
];

const dateLabel = computed(() => {
  if (!asOfDate.value) return "";

  return formatDate(asOfDate.value);
});

const hasDifference = computed(() => {
  return totals.value.difference !== "0.00";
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
  <section class="balance-sheet-page">
    <header class="bs-header">
      <div>
        <h1>Balance Sheet</h1>
        <p>
          Laporan posisi keuangan perusahaan yang menyajikan aset,
          liabilitas, dan ekuitas pada tanggal tertentu.
        </p>
      </div>

      <div class="bs-header__actions">
        <AppButton
          variant="danger"
          :loading="exportingPdf"
          :disabled="loading || exportingPdf || exportingExcel || !hasSearched"
          @click="exportBalanceSheet('pdf')"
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
          @click="exportBalanceSheet('excel')"
        >
          <i
            class="bi bi-file-earmark-excel"
            aria-hidden="true"
          />
          Export Excel
        </AppButton>
      </div>
    </header>

    <!-- Filter -->
    <div class="bs-card bs-filter-card">
      <div class="bs-card__header">
        <div>
          <h2>Filter Laporan</h2>
          <p>Tentukan tanggal posisi laporan neraca yang ingin ditampilkan.</p>
        </div>
      </div>

      <div class="bs-filter">
        <div class="bs-filter__field">
          <label for="bs-as-of-date">Tanggal Posisi</label>
          <input
            id="bs-as-of-date"
            v-model="asOfDate"
            type="date"
            :disabled="loading"
          >
        </div>

        <div class="bs-filter__actions">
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
      title="Laporan neraca gagal dimuat"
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
      class="bs-period-info"
    >
      <div>
        <span>Tanggal Posisi Laporan</span>
        <strong>{{ dateLabel }}</strong>
      </div>

      <span class="bs-period-info__badge">Balance Sheet</span>
    </div>

    <!-- Summary -->
    <div
      v-if="(hasSearched && !error) || loading"
      class="bs-summary"
    >
      <div class="bs-summary__item">
        <span>Total Aset</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.assets) }}
        </strong>
      </div>

      <div class="bs-summary__item">
        <span>Total Liabilitas</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.liabilities) }}
        </strong>
      </div>

      <div class="bs-summary__item">
        <span>Total Ekuitas</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.equity) }}
        </strong>
      </div>

      <div
        class="bs-summary__item"
        :class="{ 'bs-summary__difference': hasDifference }"
      >
        <span>Selisih Neraca</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.difference) }}
        </strong>
      </div>
    </div>

    <!-- Balance Difference Information -->
    <div
      v-if="hasSearched && !error && !loading && hasDifference"
      class="bs-difference-info"
    >
      <strong>Neraca belum seimbang.</strong>
      <span>
        Terdapat selisih antara total aset dan total liabilitas ditambah
        ekuitas. Periksa pencatatan dan penyajian laporan keuangan.
      </span>
    </div>

    <!-- Asset Table -->
    <div
      v-if="(hasSearched && !error) || loading"
      class="bs-card"
    >
      <div class="bs-card__header">
        <div>
          <h2>Aset</h2>
          <p>{{ assetAccounts.length }} akun aset.</p>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="assetAccounts"
        :loading="loading"
        empty-title="Data aset tidak ditemukan"
        empty-message="Tidak ada akun aset pada tanggal posisi ini."
        min-width="900px"
      >
        <template #cell-account_code="{ row }">
          <strong class="bs-account-code">
            {{ row.account_code }}
          </strong>
        </template>

        <template #cell-account_name="{ row }">
          <span>{{ row.account_name }}</span>
        </template>

        <template #cell-total_debit="{ row }">
          <span class="bs-number">
            {{ formatCurrency(row.total_debit) }}
          </span>
        </template>

        <template #cell-total_credit="{ row }">
          <span class="bs-number">
            {{ formatCurrency(row.total_credit) }}
          </span>
        </template>

        <template #cell-balance="{ row }">
          <strong class="bs-number">
            {{ formatCurrency(row.balance) }}
          </strong>
        </template>

        <template #footer>
          <td />
          <td>
            <strong>Total Aset</strong>
          </td>
          <td />
          <td />
          <td>
            <strong>{{ formatCurrency(totals.assets) }}</strong>
          </td>
        </template>
      </DataTable>
    </div>

    <!-- Liability Table -->
    <div
      v-if="(hasSearched && !error) || loading"
      class="bs-card"
    >
      <div class="bs-card__header">
        <div>
          <h2>Liabilitas</h2>
          <p>{{ liabilityAccounts.length }} akun liabilitas.</p>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="liabilityAccounts"
        :loading="loading"
        empty-title="Data liabilitas tidak ditemukan"
        empty-message="Tidak ada akun liabilitas pada tanggal posisi ini."
        min-width="900px"
      >
        <template #cell-account_code="{ row }">
          <strong class="bs-account-code">
            {{ row.account_code }}
          </strong>
        </template>

        <template #cell-account_name="{ row }">
          <span>{{ row.account_name }}</span>
        </template>

        <template #cell-total_debit="{ row }">
          <span class="bs-number">
            {{ formatCurrency(row.total_debit) }}
          </span>
        </template>

        <template #cell-total_credit="{ row }">
          <span class="bs-number">
            {{ formatCurrency(row.total_credit) }}
          </span>
        </template>

        <template #cell-balance="{ row }">
          <strong class="bs-number">
            {{ formatCurrency(row.balance) }}
          </strong>
        </template>

        <template #footer>
          <td />
          <td>
            <strong>Total Liabilitas</strong>
          </td>
          <td />
          <td />
          <td>
            <strong>{{ formatCurrency(totals.liabilities) }}</strong>
          </td>
        </template>
      </DataTable>
    </div>

    <!-- Equity Table -->
    <div
      v-if="(hasSearched && !error) || loading"
      class="bs-card"
    >
      <div class="bs-card__header">
        <div>
          <h2>Ekuitas</h2>
          <p>{{ equityAccounts.length }} akun ekuitas.</p>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="equityAccounts"
        :loading="loading"
        empty-title="Data ekuitas tidak ditemukan"
        empty-message="Tidak ada akun ekuitas pada tanggal posisi ini."
        min-width="900px"
      >
        <template #cell-account_code="{ row }">
          <strong class="bs-account-code">
            {{ row.account_code }}
          </strong>
        </template>

        <template #cell-account_name="{ row }">
          <span>{{ row.account_name }}</span>
        </template>

        <template #cell-total_debit="{ row }">
          <span class="bs-number">
            {{ formatCurrency(row.total_debit) }}
          </span>
        </template>

        <template #cell-total_credit="{ row }">
          <span class="bs-number">
            {{ formatCurrency(row.total_credit) }}
          </span>
        </template>

        <template #cell-balance="{ row }">
          <strong class="bs-number">
            {{ formatCurrency(row.balance) }}
          </strong>
        </template>

        <template #footer>
          <td />
          <td>
            <strong>Total Ekuitas</strong>
          </td>
          <td />
          <td />
          <td>
            <strong>{{ formatCurrency(totals.equity) }}</strong>
          </td>
        </template>
      </DataTable>
    </div>

    <!-- Liabilities and Equity Summary -->
    <div
      v-if="(hasSearched && !error) || loading"
      class="bs-total-card"
    >
      <div>
        <span>Total Liabilitas dan Ekuitas</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.liabilitiesAndEquity) }}
        </strong>
      </div>

      <div>
        <span>Total Aset</span>
        <strong>
          {{ loading ? "Memuat..." : formatCurrency(totals.assets) }}
        </strong>
      </div>
    </div>

    <!-- Initial State -->
    <div
      v-else-if="!hasSearched && !loading && !error"
      class="bs-card bs-empty-state"
    >
      <div class="bs-empty-state__icon">
        <i
          class="bi bi-clipboard-data"
          aria-hidden="true"
        />
      </div>

      <h2>Balance Sheet</h2>
      <p>
        Pilih tanggal posisi dan klik Tampilkan untuk melihat
        laporan aset, liabilitas, dan ekuitas perusahaan.
      </p>
    </div>
  </section>
</template>

<style scoped>
.balance-sheet-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.bs-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
}

.bs-header__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.bs-header h1 {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.bs-header p {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.bs-card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.bs-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.bs-card__header h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 700;
}

.bs-card__header p {
  margin: 5px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
}

.bs-filter-card {
  overflow: visible;
}

.bs-filter {
  display: grid;
  grid-template-columns: minmax(200px, 1fr) auto;
  align-items: end;
  gap: 14px;
  padding: 18px;
}

.bs-filter__field {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
}

.bs-filter__field label {
  color: var(--color-text);
  font-size: 12px;
  font-weight: 600;
}

.bs-filter__field input {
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

.bs-filter__field input:focus {
  border-color: var(--color-primary);
  outline: 2px solid color-mix(in srgb, var(--color-primary) 15%, transparent);
}

.bs-filter__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.bs-period-info {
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

.bs-period-info > div {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.bs-period-info span {
  color: var(--color-text-muted);
  font-size: 11px;
}

.bs-period-info strong {
  color: var(--color-text);
  font-size: 13px;
}

.bs-period-info__badge {
  padding: 5px 10px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-background);
  font-weight: 600;
}

.bs-summary {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

.bs-summary__item {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
  padding: 18px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.bs-summary__item span {
  color: var(--color-text-muted);
  font-size: 12px;
}

.bs-summary__item strong {
  overflow-wrap: anywhere;
  color: var(--color-text);
  font-size: 17px;
  font-weight: 700;
}

.bs-summary__difference {
  border-color: var(--color-danger, #dc3545);
}

.bs-difference-info {
  display: flex;
  flex-direction: column;
  gap: 5px;
  padding: 14px 18px;
  border: 1px solid #f1aeb5;
  border-radius: var(--radius-lg);
  background: #f8d7da;
  color: #842029;
  font-size: 12px;
  line-height: 1.6;
}

.bs-difference-info strong {
  font-size: 13px;
}

.bs-account-code {
  white-space: nowrap;
  color: var(--color-text);
}

.bs-number {
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.bs-total-card {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.bs-total-card > div {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.bs-total-card span {
  color: var(--color-text-muted);
  font-size: 12px;
}

.bs-total-card strong {
  color: var(--color-text);
  font-size: 17px;
  font-weight: 700;
}

.bs-empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 48px 20px;
  text-align: center;
}

.bs-empty-state__icon {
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

.bs-empty-state h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 700;
}

.bs-empty-state p {
  max-width: 420px;
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
  line-height: 1.6;
}

@media (max-width: 1000px) {
  .bs-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 700px) {
  .bs-filter {
    grid-template-columns: 1fr;
  }

  .bs-filter__actions {
    grid-column: auto;
  }
}

@media (max-width: 576px) {
  .bs-header h1 {
    font-size: 21px;
  }

  .bs-summary {
    grid-template-columns: 1fr;
  }

  .bs-card__header {
    align-items: flex-start;
    flex-direction: column;
  }

  .bs-period-info {
    align-items: flex-start;
    flex-direction: column;
  }

  .bs-total-card {
    flex-direction: column;
  }
}
</style>
