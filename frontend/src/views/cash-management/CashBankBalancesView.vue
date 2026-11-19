<script setup>
import { computed } from "vue";

import { useAuthStore } from "../../stores/auth.store";
import { useCashBankBalances } from "../../composables/cash-bank-balance/useCashBankBalances";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";

const authStore = useAuthStore();

const {
  dateFrom,
  dateTo,
  balances,
  loading,
  error,
  totalOpeningBalance,
  totalDebit,
  totalCredit,
  totalClosingBalance,
  loadBalances,
  resetPeriod,
} = useCashBankBalances();

const canView = computed(() =>
  authStore.hasPermission("cash_bank_balances.view"),
);

const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "account_code", label: "Kode Rekening", width: "130px" },
  { key: "account_name", label: "Nama Rekening" },
  { key: "account_category", label: "Kategori", width: "110px" },
  { key: "coa_code", label: "Kode COA", width: "100px" },
  { key: "opening_balance", label: "Saldo Awal", width: "150px" },
  { key: "period_debit", label: "Debit", width: "150px" },
  { key: "period_credit", label: "Kredit", width: "150px" },
  { key: "net_movement", label: "Mutasi Bersih", width: "150px" },
  { key: "closing_balance", label: "Saldo Akhir", width: "160px" },
];

const tableRows = computed(() =>
  balances.value.map((item, index) => ({
    ...item,
    number: index + 1,
  })),
);

function formatCurrency(value) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  }).format(Number(value ?? 0));
}

function formatCategory(value) {
  return value === "cash" ? "Kas" : value === "bank" ? "Bank" : value;
}
</script>

<template>
  <section class="cbb-page">
    <header class="cbb-header">
      <div>
        <h1>Cash Bank Balances</h1>
        <p>
          Pantau saldo awal, mutasi, dan saldo akhir seluruh rekening kas dan
          bank.
        </p>
      </div>

      <AppButton
        variant="secondary"
        icon="arrow-clockwise"
        :disabled="loading"
        @click="loadBalances"
      >
        Refresh
      </AppButton>
    </header>

    <AppAlert v-if="!canView" type="error" title="Akses ditolak">
      Anda tidak memiliki izin untuk melihat saldo kas dan bank.
    </AppAlert>

    <template v-else>
      <AppAlert
        v-if="error"
        type="error"
        title="Data saldo gagal dimuat"
        dismissible
      >
        {{ error }}
      </AppAlert>

      <div class="cbb-card">
        <div class="cbb-toolbar">
          <div class="cbb-date-filter">
            <div>
              <label for="date-from">Tanggal Awal</label>
              <input
                id="date-from"
                v-model="dateFrom"
                type="date"
                :disabled="loading"
              />
            </div>

            <div>
              <label for="date-to">Tanggal Akhir</label>
              <input
                id="date-to"
                v-model="dateTo"
                type="date"
                :disabled="loading"
              />
            </div>

            <AppButton :disabled="loading" @click="loadBalances">
              Tampilkan
            </AppButton>

            <AppButton
              variant="secondary"
              :disabled="loading"
              @click="resetPeriod"
            >
              Reset
            </AppButton>
          </div>
        </div>

        <div class="cbb-summary">
          <div class="cbb-summary-item">
            <span>Total Saldo Awal</span>
            <strong>{{ formatCurrency(totalOpeningBalance) }}</strong>
          </div>

          <div class="cbb-summary-item">
            <span>Total Debit</span>
            <strong>{{ formatCurrency(totalDebit) }}</strong>
          </div>

          <div class="cbb-summary-item">
            <span>Total Kredit</span>
            <strong>{{ formatCurrency(totalCredit) }}</strong>
          </div>

          <div class="cbb-summary-item">
            <span>Total Saldo Akhir</span>
            <strong>{{ formatCurrency(totalClosingBalance) }}</strong>
          </div>
        </div>

        <DataTable
          :columns="columns"
          :rows="tableRows"
          :loading="loading"
          empty-title="Saldo kas dan bank tidak ditemukan"
          empty-message="Tidak ada rekening atau transaksi pada periode yang dipilih."
        >
          <template #cell-account_category="{ row }">
            {{ formatCategory(row.account_category) }}
          </template>

          <template #cell-opening_balance="{ row }">
            {{ formatCurrency(row.opening_balance) }}
          </template>

          <template #cell-period_debit="{ row }">
            {{ formatCurrency(row.period_debit) }}
          </template>

          <template #cell-period_credit="{ row }">
            {{ formatCurrency(row.period_credit) }}
          </template>

          <template #cell-net_movement="{ row }">
            {{ formatCurrency(row.net_movement) }}
          </template>

          <template #cell-closing_balance="{ row }">
            <strong>{{ formatCurrency(row.closing_balance) }}</strong>
          </template>
        </DataTable>
      </div>
    </template>
  </section>
</template>

<style scoped>
.cbb-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.cbb-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.cbb-header h1 {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.cbb-header p {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
}

.cbb-card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.cbb-toolbar {
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.cbb-date-filter {
  display: flex;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 12px;
}

.cbb-date-filter > div {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.cbb-date-filter label {
  color: var(--color-text);
  font-size: 12px;
  font-weight: 600;
}

.cbb-date-filter input {
  padding: 9px 10px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: var(--color-text);
  font: inherit;
  font-size: 13px;
}

.cbb-summary {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.cbb-summary-item {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
  padding: 14px;
  border: 1px solid var(--color-border);
  border-radius: 8px;
}

.cbb-summary-item span {
  color: var(--color-text-muted);
  font-size: 12px;
}

.cbb-summary-item strong {
  color: var(--color-text);
  font-size: 16px;
  overflow-wrap: anywhere;
}

@media (max-width: 900px) {
  .cbb-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .cbb-header {
    flex-direction: column;
  }

  .cbb-summary {
    grid-template-columns: 1fr;
  }

  .cbb-date-filter {
    align-items: stretch;
    flex-direction: column;
  }

  .cbb-date-filter input {
    width: 100%;
    box-sizing: border-box;
  }
}
</style>
