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

  const exportingPdf = ref(false);
  const exportingExcel = ref(false);
  const exportError = ref("");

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

  async function exportIncomeStatement(format) {
    if (!hasValidPeriod.value) {
      exportError.value =
        "Tanggal mulai dan tanggal akhir wajib diisi dengan periode yang valid.";
      return;
    }

    const isPdf = format === "pdf";

    if (!isPdf && format !== "excel") {
      return;
    }

    const exportState = isPdf ? exportingPdf : exportingExcel;

    if (exportState.value) return;

    exportState.value = true;
    exportError.value = "";

    try {
      const response =
        await financialReportsService.exportIncomeStatement(format, {
          date_from: dateFrom.value,
          date_to: dateTo.value,
        });

      const blobUrl = window.URL.createObjectURL(response.data);
      const link = document.createElement("a");

      link.href = blobUrl;
      link.download =
        `income-statement-${dateFrom.value}-${dateTo.value}.${isPdf ? "pdf" : "xlsx"}`;

      document.body.appendChild(link);
      link.click();
      link.remove();

      window.setTimeout(() => {
        window.URL.revokeObjectURL(blobUrl);
      }, 1000);
    } catch (err) {
      if (err.response?.data instanceof Blob) {
        try {
          const errorData = await err.response.data.text();
          err.response.data = JSON.parse(errorData);
        } catch {
          // Pertahankan error asli jika respons bukan JSON.
        }
      }

      exportError.value = getApiErrorMessage(
        err,
        `Gagal mengunduh laporan Income Statement ${format.toUpperCase()}.`,
      );
    } finally {
      exportState.value = false;
    }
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

    // Export
    exportingPdf,
    exportingExcel,
    exportError,
    exportIncomeStatement,
  };
}
