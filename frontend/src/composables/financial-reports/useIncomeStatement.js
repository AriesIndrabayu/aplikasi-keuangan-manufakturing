import { computed, ref } from "vue";

import financialReportsService from "../../services/api/financial-reports.service";
import { getApiErrorMessage } from "../../utils/apiError";

// =====================================================
// DECIMAL UTILITIES
// =====================================================

function toMinorUnits(value) {
  const amount = String(value ?? "0.00").trim();

  if (!/^-?\d+(\.\d{1,2})?$/.test(amount)) {
    throw new Error(`Format nominal tidak valid: ${amount}`);
  }

  const negative = amount.startsWith("-");
  const normalized = negative ? amount.slice(1) : amount;
  const [integerPart, decimalPart = ""] = normalized.split(".");

  const cents =
    BigInt(integerPart) * 100n +
    BigInt(decimalPart.padEnd(2, "0"));

  return negative ? -cents : cents;
}

function fromMinorUnits(value) {
  const negative = value < 0n;
  const absolute = negative ? -value : value;

  const integerPart = absolute / 100n;
  const decimalPart = String(absolute % 100n).padStart(2, "0");

  return `${negative ? "-" : ""}${integerPart}.${decimalPart}`;
}

// =====================================================
// COMPOSABLE
// =====================================================

export function useIncomeStatement() {
  // =====================================================
  // FILTER
  // =====================================================

  const dateFrom = ref("");
  const dateTo = ref("");

  // =====================================================
  // DATA
  // =====================================================

  const accounts = ref([]);

  // =====================================================
  // STATUS
  // =====================================================

  const loading = ref(false);
  const error = ref("");
  const hasSearched = ref(false);

  // =====================================================
  // COMPUTED ACCOUNT GROUPS
  // =====================================================

  const revenueAccounts = computed(() => {
    return accounts.value.filter(
      (account) => account.account_type === "revenue",
    );
  });

  const expenseAccounts = computed(() => {
    return accounts.value.filter(
      (account) => account.account_type === "expense",
    );
  });

  // =====================================================
  // COMPUTED TOTALS
  // =====================================================

  const totals = computed(() => {
    let revenue = 0n;
    let expenses = 0n;

    revenueAccounts.value.forEach((account) => {
      revenue += toMinorUnits(account.balance);
    });

    expenseAccounts.value.forEach((account) => {
      expenses += toMinorUnits(account.balance);
    });

    const netProfit = revenue - expenses;

    return {
      revenue: fromMinorUnits(revenue),
      expenses: fromMinorUnits(expenses),
      netProfit: fromMinorUnits(netProfit),
    };
  });

  // =====================================================
  // VALIDATION
  // =====================================================

  const hasValidPeriod = computed(() => {
    return Boolean(
      dateFrom.value &&
      dateTo.value &&
      dateFrom.value <= dateTo.value
    );
  });

  // =====================================================
  // LOAD INCOME STATEMENT
  // =====================================================

  async function applyFilter() {
    if (!dateFrom.value || !dateTo.value) {
      error.value = "Tanggal mulai dan tanggal akhir wajib diisi.";
      return;
    }

    if (!hasValidPeriod.value) {
      error.value = "Tanggal mulai tidak boleh melebihi tanggal akhir.";
      return;
    }

    hasSearched.value = true;
    loading.value = true;
    error.value = "";

    try {
      const response = await financialReportsService.getIncomeStatement({
        date_from: dateFrom.value,
        date_to: dateTo.value,
      });

      accounts.value = response.data ?? [];
    } catch (err) {
      accounts.value = [];

      error.value = getApiErrorMessage(
        err,
        "Laporan laba rugi gagal dimuat.",
      );
    } finally {
      loading.value = false;
    }
  }

  // =====================================================
  // RESET FILTER
  // =====================================================

  function resetFilter() {
    dateFrom.value = "";
    dateTo.value = "";

    accounts.value = [];
    error.value = "";
    hasSearched.value = false;
  }

  // =====================================================
  // RETURN
  // =====================================================

  return {
    // Filter
    dateFrom,
    dateTo,
    hasValidPeriod,

    // Data
    accounts,
    revenueAccounts,
    expenseAccounts,
    totals,

    // Status
    loading,
    error,
    hasSearched,

    // Actions
    applyFilter,
    resetFilter,
  };
}
