import { computed, ref } from "vue";

import financialReportsService from "../../services/api/financial-reports.service";
import { getApiErrorMessage } from "../../utils/apiError";

// Menggunakan satuan sen agar penjumlahan nominal akurat.
function toMinorUnits(value) {
  const amount = String(value ?? "0").trim();

  if (!/^-?\d+(\.\d{1,2})?$/.test(amount)) {
    throw new Error(`Format nominal tidak valid: ${amount}`);
  }

  const negative = amount.startsWith("-");
  const normalized = negative ? amount.slice(1) : amount;
  const [integerPart, decimalPart = ""] = normalized.split(".");
  const cents =
    BigInt(integerPart || "0") * 100n +
    BigInt(decimalPart.padEnd(2, "0"));

  return negative ? -cents : cents;
}

function fromMinorUnits(value) {
  const negative = value < 0n;
  const absolute = negative ? -value : value;

  return `${negative ? "-" : ""}${absolute / 100n}.${String(
    absolute % 100n,
  ).padStart(2, "0")}`;
}

function sumField(rows, field) {
  return rows.reduce(
    (total, row) => total + toMinorUnits(row[field]),
    0n,
  );
}

export function useChangesInEquity() {
  const dateFrom = ref("");
  const dateTo = ref("");

  const accounts = ref([]);

  const loading = ref(false);
  const error = ref("");
  const hasSearched = ref(false);

  const exportingPdf = ref(false);
  const exportingExcel = ref(false);
  const exportError = ref("");

  const hasValidPeriod = computed(() => {
    return Boolean(
      dateFrom.value &&
      dateTo.value &&
      dateFrom.value <= dateTo.value,
    );
  });

  const totals = computed(() => ({
    openingBalance: fromMinorUnits(sumField(accounts.value, "opening_balance")),
    totalDebit: fromMinorUnits(sumField(accounts.value, "total_debit")),
    totalCredit: fromMinorUnits(sumField(accounts.value, "total_credit")),
    periodMovement: fromMinorUnits(sumField(accounts.value, "period_movement")),
    closingBalance: fromMinorUnits(sumField(accounts.value, "closing_balance")),
  }));

  const profitLossRows = computed(() =>
    accounts.value.filter(
      (row) => row.account_code === "NET-PROFIT-LOSS",
    ),
  );

  const coaRows = computed(() =>
    accounts.value.filter(
      (row) => row.account_code !== "NET-PROFIT-LOSS",
    ),
  );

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
      const response = await financialReportsService.getChangesInEquity({
        date_from: dateFrom.value,
        date_to: dateTo.value,
      });

      accounts.value = Array.isArray(response.data) ? response.data : [];
    } catch (err) {
      accounts.value = [];
      error.value = getApiErrorMessage(
        err,
        "Laporan perubahan ekuitas gagal dimuat.",
      );
    } finally {
      loading.value = false;
    }
  }

  function resetFilter() {
    dateFrom.value = "";
    dateTo.value = "";
    accounts.value = [];
    error.value = "";
    hasSearched.value = false;
  }

  async function exportChangesInEquity(format) {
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
        await financialReportsService.exportChangesInEquity(format, {
          date_from: dateFrom.value,
          date_to: dateTo.value,
        });

      const blobUrl = window.URL.createObjectURL(response.data);
      const link = document.createElement("a");

      link.href = blobUrl;
      link.download =
        `changes-in-equity-${dateFrom.value}-${dateTo.value}.${isPdf ? "pdf" : "xlsx"}`;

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
        `Gagal mengunduh laporan Changes in Equity ${format.toUpperCase()}.`,
      );
    } finally {
      exportState.value = false;
    }
  }

  return {
    dateFrom,
    dateTo,
    hasValidPeriod,
    accounts,
    coaRows,
    profitLossRows,
    totals,
    loading,
    error,
    hasSearched,
    applyFilter,
    resetFilter,

    // export
    exportingPdf,
    exportingExcel,
    exportError,
    exportChangesInEquity,
  };
}
