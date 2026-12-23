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

export function useBalanceSheet() {
  // =====================================================
  // FILTER
  // =====================================================

  const asOfDate = ref("");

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

  const assetAccounts = computed(() => {
    return accounts.value.filter(
      (account) => account.account_type === "asset",
    );
  });

  const liabilityAccounts = computed(() => {
    return accounts.value.filter(
      (account) => account.account_type === "liability",
    );
  });

  const equityAccounts = computed(() => {
    return accounts.value.filter(
      (account) => account.account_type === "equity",
    );
  });

  // =====================================================
  // COMPUTED TOTALS
  // =====================================================

  const totals = computed(() => {
    function sumBalances(items) {
      return items.reduce(
        (total, account) => total + toMinorUnits(account.balance),
        0n,
      );
    }

    const assets = sumBalances(assetAccounts.value);
    const liabilities = sumBalances(liabilityAccounts.value);
    const equity = sumBalances(equityAccounts.value);
    const liabilitiesAndEquity = liabilities + equity;

    return {
      assets: fromMinorUnits(assets),
      liabilities: fromMinorUnits(liabilities),
      equity: fromMinorUnits(equity),
      liabilitiesAndEquity: fromMinorUnits(liabilitiesAndEquity),
      difference: fromMinorUnits(assets - liabilitiesAndEquity),
    };
  });

  // =====================================================
  // VALIDATION
  // =====================================================

  const hasValidDate = computed(() => {
    return Boolean(asOfDate.value);
  });

  // =====================================================
  // LOAD BALANCE SHEET
  // =====================================================

  async function applyFilter() {
    if (!hasValidDate.value) {
      error.value = "Tanggal posisi laporan wajib diisi.";
      return;
    }

    hasSearched.value = true;
    loading.value = true;
    error.value = "";

    try {
      const response = await financialReportsService.getBalanceSheet({
        as_of_date: asOfDate.value,
      });

      accounts.value = response.data ?? [];
    } catch (err) {
      accounts.value = [];

      error.value = getApiErrorMessage(
        err,
        "Laporan neraca gagal dimuat.",
      );
    } finally {
      loading.value = false;
    }
  }

  // =====================================================
  // RESET FILTER
  // =====================================================

  function resetFilter() {
    asOfDate.value = "";
    accounts.value = [];
    error.value = "";
    hasSearched.value = false;
  }

  async function exportBalanceSheet(format) {
    if (!hasValidDate.value) {
      exportError.value = "Tanggal posisi laporan wajib diisi.";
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
      const response = await financialReportsService.exportBalanceSheet(
        format,
        {
          as_of_date: asOfDate.value,
        },
      );

      const blobUrl = window.URL.createObjectURL(response.data);
      const link = document.createElement("a");

      link.href = blobUrl;
      link.download = `balance-sheet-${asOfDate.value}.${isPdf ? "pdf" : "xlsx"}`;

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
        `Gagal mengunduh laporan Balance Sheet ${format.toUpperCase()}.`,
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
    asOfDate,
    hasValidDate,

    // Data
    accounts,
    assetAccounts,
    liabilityAccounts,
    equityAccounts,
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
    exportBalanceSheet,
  };
}
