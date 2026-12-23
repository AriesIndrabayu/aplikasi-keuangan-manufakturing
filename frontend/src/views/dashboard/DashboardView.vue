<script setup>
import { computed } from "vue";
import { useDashboard } from "../../composables/useDashboard";

const {
  dateFrom,
  dateTo,
  hasValidPeriod,
  cashBank,
  accountsReceivable,
  accountsPayable,
  financialReports,
  loading,
  error,
  applyFilter,
  resetFilter,
  refresh,
} = useDashboard();

// =====================================================
// FORMATTERS
// =====================================================

const currencyFormatter = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
});

function formatCurrency(value) {
  const amount = Number(value ?? 0);

  if (!Number.isFinite(amount)) return "—";

  return currencyFormatter.format(amount);
}

function formatDate(value) {
  if (!value) return "—";

  const date = new Date(`${value}T00:00:00`);

  if (Number.isNaN(date.getTime())) return value;

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "long",
    year: "numeric",
  }).format(date);
}


// =====================================================
// COMPUTED
// =====================================================

const cashBankAccounts = computed(
  () => cashBank.value?.accounts ?? [],
);

const cashBankTotal = computed(() => {
  return cashBankAccounts.value.reduce(
    (total, account) =>
      total + Number(account.closing_balance || 0),
    0,
  );
});

const receivableOutstanding = computed(
  () =>
    accountsReceivable.value?.outstanding
      ?.total_outstanding_amount ?? null,
);

const receivableAging = computed(
  () => accountsReceivable.value?.aging ?? null,
);

const payableOutstanding = computed(
  () =>
    accountsPayable.value?.outstanding
      ?.total_outstanding_amount ?? null,
);

const payableAging = computed(
  () => accountsPayable.value?.aging ?? null,
);

const balanceSheetAccounts = computed(
  () => financialReports.value?.balance_sheet ?? [],
);

const incomeStatementAccounts = computed(
  () => financialReports.value?.income_statement ?? [],
);

const cashSummaryAccounts = computed(
  () => financialReports.value?.cash_summary ?? [],
);

const balanceSheetTotals = computed(() => {
  const totals = {
    asset: 0,
    liability: 0,
    equity: 0,
  };

  balanceSheetAccounts.value.forEach((account) => {
    const type = account.account_type;

    if (Object.hasOwn(totals, type)) {
      totals[type] += Number(account.balance || 0);
    }
  });

  return totals;
});

const incomeStatementTotals = computed(() => {
  const totals = {
    revenue: 0,
    expense: 0,
  };

  incomeStatementAccounts.value.forEach((account) => {
    const type = account.account_type;

    if (Object.hasOwn(totals, type)) {
      totals[type] += Number(account.balance || 0);
    }
  });

  return {
    ...totals,
    netProfit: totals.revenue - totals.expense,
  };
});

const cashSummaryTotals = computed(() => {
  return cashSummaryAccounts.value.reduce(
    (totals, account) => {
      totals.cashIn += Number(account.cash_in || 0);
      totals.cashOut += Number(account.cash_out || 0);
      totals.closingBalance += Number(
        account.closing_balance || 0,
      );

      return totals;
    },
    {
      cashIn: 0,
      cashOut: 0,
      closingBalance: 0,
    },
  );
});

const agingBuckets = [
  { key: "not_due", label: "Belum jatuh tempo" },
  { key: "1_30_days", label: "1–30 hari" },
  { key: "31_60_days", label: "31–60 hari" },
  { key: "61_90_days", label: "61–90 hari" },
  { key: "over_90_days", label: "Lebih dari 90 hari" },
];
</script>

<template>
  <div class="dashboard">
    <!-- HEADER -->
    <div class="dashboard__header">
      <div>
        <h1>Dashboard</h1>
        <p>Ringkasan informasi keuangan perusahaan.</p>
      </div>

      <button
        type="button"
        class="button button--secondary"
        :disabled="loading"
        @click="refresh"
      >
        <i class="bi bi-arrow-clockwise" />
        Refresh
      </button>
    </div>

    <!-- FILTER -->
    <section class="panel dashboard__filter">
      <div class="filter-field">
        <label for="date-from">Tanggal Mulai</label>
        <input
          id="date-from"
          v-model="dateFrom"
          type="date"
          :max="dateTo || undefined"
        >
      </div>

      <div class="filter-field">
        <label for="date-to">Tanggal Akhir</label>
        <input
          id="date-to"
          v-model="dateTo"
          type="date"
          :min="dateFrom || undefined"
        >
      </div>

      <div class="filter-actions">
        <button
          type="button"
          class="button button--primary"
          :disabled="loading || !hasValidPeriod"
          @click="applyFilter"
        >
          <i class="bi bi-search" />
          Tampilkan
        </button>

        <button
          type="button"
          class="button button--secondary"
          :disabled="loading"
          @click="resetFilter"
        >
          Reset
        </button>
      </div>
    </section>

    <div class="dashboard__period">
      Periode:
      <strong>{{ formatDate(dateFrom) }}</strong>
      sampai
      <strong>{{ formatDate(dateTo) }}</strong>
    </div>

    <!-- ERROR -->
    <div
      v-if="error"
      class="alert alert--danger"
      role="alert"
    >
      <i class="bi bi-exclamation-circle" />
      {{ error }}
      <button
        type="button"
        class="alert__retry"
        @click="refresh"
      >
        Coba lagi
      </button>
    </div>

    <!-- LOADING -->
    <div
      v-if="loading"
      class="loading-state"
      role="status"
    >
      <span class="spinner" />
      <span>Memuat Dashboard...</span>
    </div>

    <template v-else>
      <!-- MAIN SUMMARY -->
      <section class="summary-grid">
        <article
          v-if="cashBank"
          class="summary-card"
        >
          <div class="summary-card__icon summary-card__icon--blue">
            <i class="bi bi-bank" />
          </div>
          <div>
            <span class="summary-card__label">Total Kas & Bank</span>
            <strong class="summary-card__value">
              {{ formatCurrency(cashBankTotal) }}
            </strong>
            <small>{{ cashBankAccounts.length }} rekening</small>
          </div>
        </article>

        <article
          v-if="accountsReceivable?.outstanding"
          class="summary-card"
        >
          <div class="summary-card__icon summary-card__icon--green">
            <i class="bi bi-cash-stack" />
          </div>
          <div>
            <span class="summary-card__label">Piutang Outstanding</span>
            <strong class="summary-card__value">
              {{ formatCurrency(receivableOutstanding) }}
            </strong>
            <small>Accounts Receivable</small>
          </div>
        </article>

        <article
          v-if="accountsPayable?.outstanding"
          class="summary-card"
        >
          <div class="summary-card__icon summary-card__icon--orange">
            <i class="bi bi-receipt" />
          </div>
          <div>
            <span class="summary-card__label">Utang Outstanding</span>
            <strong class="summary-card__value">
              {{ formatCurrency(payableOutstanding) }}
            </strong>
            <small>Accounts Payable</small>
          </div>
        </article>
      </section>

      <!-- CASH & BANK -->
      <section
        v-if="cashBank"
        class="panel dashboard-section"
      >
        <div class="section-heading">
          <div>
            <h2>Kas & Bank</h2>
            <p>Posisi saldo rekening berdasarkan periode terpilih.</p>
          </div>
          <span class="section-count">
            {{ cashBankAccounts.length }} rekening
          </span>
        </div>

        <div
          v-if="cashBankAccounts.length"
          class="table-wrapper"
        >
          <table>
            <thead>
              <tr>
                <th>Rekening</th>
                <th>Nama Bank</th>
                <th class="text-right">
                  Saldo Awal
                </th>
                <th class="text-right">
                  Debit
                </th>
                <th class="text-right">
                  Kredit
                </th>
                <th class="text-right">
                  Saldo Akhir
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(account, index) in cashBankAccounts"
                :key="account.cash_bank_account_id || index"
              >
                <td>
                  <strong>
                    {{ account.account_name || account.coa_name || "—" }}
                  </strong>
                  <small class="table-subtitle">
                    {{ account.account_code || account.coa_code || "" }}
                  </small>
                </td>
                <td>
                  {{ account.bank_name || account.account_category || "—" }}
                </td>
                <td class="text-right">
                  {{ formatCurrency(account.opening_balance) }}
                </td>
                <td class="text-right">
                  {{ formatCurrency(account.period_debit) }}
                </td>
                <td class="text-right">
                  {{ formatCurrency(account.period_credit) }}
                </td>
                <td class="text-right">
                  <strong>{{ formatCurrency(account.closing_balance) }}</strong>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <p
          v-else
          class="empty-state"
        >
          Belum ada data rekening Kas & Bank.
        </p>
      </section>

      <!-- RECEIVABLE & PAYABLE -->
      <div class="two-column-grid">
        <section
          v-if="accountsReceivable"
          class="panel dashboard-section"
        >
          <div class="section-heading">
            <div>
              <h2>Piutang Usaha</h2>
              <p>Accounts Receivable</p>
            </div>
          </div>

          <div
            v-if="accountsReceivable.outstanding"
            class="outstanding-highlight"
          >
            <span>Total Outstanding</span>
            <strong>{{ formatCurrency(receivableOutstanding) }}</strong>
            <small>
              Total invoice:
              {{
                formatCurrency(
                  accountsReceivable.outstanding.total_invoice_amount,
                )
              }}
            </small>
          </div>

          <div
            v-if="receivableAging"
            class="aging-list"
          >
            <h3>Umur Piutang</h3>
            <div
              v-for="bucket in agingBuckets"
              :key="bucket.key"
              class="aging-row"
            >
              <span>{{ bucket.label }}</span>
              <strong>
                {{ formatCurrency(receivableAging[bucket.key]) }}
              </strong>
            </div>
          </div>

          <p
            v-if="!accountsReceivable.outstanding && !receivableAging"
            class="empty-state"
          >
            Data piutang tidak tersedia.
          </p>
        </section>

        <section
          v-if="accountsPayable"
          class="panel dashboard-section"
        >
          <div class="section-heading">
            <div>
              <h2>Utang Usaha</h2>
              <p>Accounts Payable</p>
            </div>
          </div>

          <div
            v-if="accountsPayable.outstanding"
            class="outstanding-highlight"
          >
            <span>Total Outstanding</span>
            <strong>{{ formatCurrency(payableOutstanding) }}</strong>
            <small>
              Total tagihan:
              {{
                formatCurrency(
                  accountsPayable.outstanding.total_bill_amount,
                )
              }}
            </small>
          </div>

          <div
            v-if="payableAging"
            class="aging-list"
          >
            <h3>Umur Utang</h3>
            <div
              v-for="bucket in agingBuckets"
              :key="bucket.key"
              class="aging-row"
            >
              <span>{{ bucket.label }}</span>
              <strong>
                {{ formatCurrency(payableAging[bucket.key]) }}
              </strong>
            </div>
          </div>

          <p
            v-if="!accountsPayable.outstanding && !payableAging"
            class="empty-state"
          >
            Data utang tidak tersedia.
          </p>
        </section>
      </div>

      <!-- FINANCIAL REPORTS -->
      <section
        v-if="financialReports"
        class="panel dashboard-section"
      >
        <div class="section-heading">
          <div>
            <h2>Ringkasan Laporan Keuangan</h2>
            <p>Informasi berdasarkan laporan keuangan yang tersedia.</p>
          </div>
        </div>

        <div class="report-summary-grid">
          <article
            v-if="financialReports.balance_sheet"
            class="report-summary-card"
          >
            <h3><i class="bi bi-columns-gap" /> Neraca</h3>

            <div class="report-metric">
              <span>Total Aset</span>
              <strong>
                {{ formatCurrency(balanceSheetTotals.asset) }}
              </strong>
            </div>

            <div class="report-metric">
              <span>Total Liabilitas</span>
              <strong>
                {{ formatCurrency(balanceSheetTotals.liability) }}
              </strong>
            </div>

            <div class="report-metric">
              <span>Total Ekuitas</span>
              <strong>
                {{ formatCurrency(balanceSheetTotals.equity) }}
              </strong>
            </div>
          </article>

          <article
            v-if="financialReports.income_statement"
            class="report-summary-card"
          >
            <h3><i class="bi bi-graph-up-arrow" /> Laba Rugi</h3>

            <div class="report-metric">
              <span>Pendapatan</span>
              <strong>
                {{ formatCurrency(incomeStatementTotals.revenue) }}
              </strong>
            </div>

            <div class="report-metric">
              <span>Beban</span>
              <strong>
                {{ formatCurrency(incomeStatementTotals.expense) }}
              </strong>
            </div>

            <div class="report-metric report-metric--total">
              <span>Laba / Rugi Bersih</span>
              <strong>
                {{ formatCurrency(incomeStatementTotals.netProfit) }}
              </strong>
            </div>
          </article>

          <article
            v-if="financialReports.cash_summary"
            class="report-summary-card"
          >
            <h3><i class="bi bi-arrow-left-right" /> Ringkasan Kas</h3>

            <div class="report-metric">
              <span>Cash In</span>
              <strong>
                {{ formatCurrency(cashSummaryTotals.cashIn) }}
              </strong>
            </div>

            <div class="report-metric">
              <span>Cash Out</span>
              <strong>
                {{ formatCurrency(cashSummaryTotals.cashOut) }}
              </strong>
            </div>

            <div class="report-metric report-metric--total">
              <span>Closing Balance</span>
              <strong>
                {{ formatCurrency(cashSummaryTotals.closingBalance) }}
              </strong>
            </div>
          </article>
        </div>
      </section>

      <div
        v-if="
          !cashBank &&
            !accountsReceivable &&
            !accountsPayable &&
            !financialReports
        "
        class="empty-state empty-state--page"
      >
        Data Dashboard belum tersedia atau akun tidak memiliki akses
        ke bagian laporan.
      </div>
    </template>
  </div>
</template>

<style scoped>
.dashboard {
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding-bottom: 28px;
  color: var(--color-text, #1e293b);
}

.dashboard__header,
.section-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.dashboard__header h1 {
  margin: 0 0 5px;
  font-size: 24px;
  font-weight: 700;
}

.dashboard__header p,
.section-heading p {
  margin: 0;
  color: var(--color-text-muted, #64748b);
  font-size: 13px;
}

.panel {
  padding: 20px;
  background: var(--color-surface, #fff);
  border: 1px solid var(--color-border, #e2e8f0);
  border-radius: var(--radius-lg, 12px);
}

.dashboard__filter {
  display: flex;
  align-items: end;
  flex-wrap: wrap;
  gap: 14px;
}

.filter-field {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 190px;
}

.filter-field label {
  font-size: 12px;
  font-weight: 600;
}

.filter-field input {
  min-height: 38px;
  padding: 7px 10px;
  color: inherit;
  background: var(--color-surface, #fff);
  border: 1px solid var(--color-border, #cbd5e1);
  border-radius: 7px;
}

.filter-actions {
  display: flex;
  gap: 8px;
}

.button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  min-height: 38px;
  padding: 8px 14px;
  border: 1px solid transparent;
  border-radius: 7px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 600;
}

.button:disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.button--primary {
  color: #fff;
  background: var(--color-primary, #2563eb);
}

.button--secondary {
  color: var(--color-text, #334155);
  background: var(--color-surface, #fff);
  border-color: var(--color-border, #cbd5e1);
}

.dashboard__period {
  margin-top: -10px;
  color: var(--color-text-muted, #64748b);
  font-size: 12px;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.summary-card {
  display: flex;
  align-items: center;
  gap: 14px;
  min-width: 0;
  padding: 20px;
  background: var(--color-surface, #fff);
  border: 1px solid var(--color-border, #e2e8f0);
  border-radius: var(--radius-lg, 12px);
}

.summary-card__icon {
  display: flex;
  flex: 0 0 44px;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border-radius: 10px;
  font-size: 20px;
}

.summary-card__icon--blue {
  color: #2563eb;
  background: #dbeafe;
}

.summary-card__icon--green {
  color: #15803d;
  background: #dcfce7;
}

.summary-card__icon--orange {
  color: #c2410c;
  background: #ffedd5;
}

.summary-card__label,
.summary-card small {
  display: block;
  color: var(--color-text-muted, #64748b);
  font-size: 12px;
}

.summary-card__value {
  display: block;
  margin: 5px 0;
  font-size: 19px;
  overflow-wrap: anywhere;
}

.dashboard-section {
  min-width: 0;
}

.section-heading {
  margin-bottom: 18px;
}

.section-heading h2 {
  margin: 0 0 5px;
  font-size: 17px;
}

.section-count {
  padding: 5px 9px;
  color: var(--color-text-muted, #64748b);
  background: var(--color-background, #f1f5f9);
  border-radius: 20px;
  font-size: 11px;
}

.table-wrapper {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
  white-space: nowrap;
}

th,
td {
  padding: 11px 12px;
  border-bottom: 1px solid var(--color-border, #e2e8f0);
}

th {
  color: var(--color-text-muted, #64748b);
  background: var(--color-background, #f8fafc);
  font-weight: 600;
  text-align: left;
}

.text-right {
  text-align: right;
}

.table-subtitle {
  display: block;
  margin-top: 3px;
  color: var(--color-text-muted, #64748b);
  font-size: 11px;
}

.two-column-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
  align-items: start;
}

.outstanding-highlight {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 15px;
  background: var(--color-background, #f8fafc);
  border-radius: 9px;
}

.outstanding-highlight span,
.outstanding-highlight small {
  color: var(--color-text-muted, #64748b);
  font-size: 12px;
}

.outstanding-highlight strong {
  font-size: 21px;
  overflow-wrap: anywhere;
}

.aging-list {
  margin-top: 18px;
}

.aging-list h3 {
  margin: 0 0 8px;
  font-size: 13px;
}

.aging-row,
.report-metric {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding: 9px 0;
  border-bottom: 1px solid var(--color-border, #e2e8f0);
  font-size: 12px;
}

.aging-row span,
.report-metric span {
  color: var(--color-text-muted, #64748b);
}

.aging-row strong,
.report-metric strong {
  text-align: right;
}

.report-summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
}

.report-summary-card {
  min-width: 0;
  padding: 15px;
  border: 1px solid var(--color-border, #e2e8f0);
  border-radius: 9px;
}

.report-summary-card h3 {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 12px;
  font-size: 14px;
}

.report-summary-card h3 i {
  color: var(--color-primary, #2563eb);
}

.report-metric--total {
  margin-top: 4px;
  border-bottom: 0;
  font-weight: 700;
}

.empty-state {
  margin: 0;
  padding: 24px 12px;
  color: var(--color-text-muted, #64748b);
  text-align: center;
  font-size: 13px;
}

.empty-state--page {
  padding: 40px 20px;
  background: var(--color-surface, #fff);
  border: 1px dashed var(--color-border, #cbd5e1);
  border-radius: 10px;
}

.alert {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  padding: 12px 14px;
  border: 1px solid;
  border-radius: 8px;
  font-size: 13px;
}

.alert--danger {
  color: #b91c1c;
  background: #fef2f2;
  border-color: #fecaca;
}

.alert__retry {
  margin-left: auto;
  padding: 5px 10px;
  color: inherit;
  background: transparent;
  border: 1px solid currentColor;
  border-radius: 6px;
  cursor: pointer;
}

.loading-state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  min-height: 180px;
  color: var(--color-text-muted, #64748b);
  font-size: 13px;
}

.spinner {
  width: 20px;
  height: 20px;
  border: 2px solid var(--color-border, #cbd5e1);
  border-top-color: var(--color-primary, #2563eb);
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 900px) {
  .summary-grid,
  .report-summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .two-column-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) {
  .dashboard__header {
    align-items: flex-start;
  }

  .dashboard__filter {
    align-items: stretch;
    flex-direction: column;
  }

  .filter-field {
    min-width: 0;
  }

  .filter-actions {
    width: 100%;
  }

  .filter-actions .button {
    flex: 1;
  }

  .summary-grid,
  .report-summary-grid {
    grid-template-columns: 1fr;
  }

  .summary-card {
    padding: 15px;
  }

  .summary-card__value {
    font-size: 17px;
  }

  .panel {
    padding: 15px;
  }
}
</style>
