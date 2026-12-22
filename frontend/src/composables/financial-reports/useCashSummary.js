import { computed, ref } from "vue";

import financialReportsService from "../../services/api/financial-reports.service";
import { getApiErrorMessage } from "../../utils/apiError";

// Gunakan satuan sen agar penjumlahan nominal tidak bergantung
// pada presisi floating point JavaScript.

function toMinorUnits(value) {
  const amount = String(value ?? "0").trim();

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

export function useCashSummary() {
  const dateFrom = ref("");
  const dateTo = ref("");

  const accounts = ref([]);

  const loading = ref(false);
  const error = ref("");
  const hasSearched = ref(false);

  const hasValidPeriod = computed(() => {
    return Boolean(
      dateFrom.value &&
      dateTo.value &&
      dateFrom.value <= dateTo.value,
    );
  });

  const totals = computed(() => ({
    openingBalance: fromMinorUnits(sumField(accounts.value, "opening_balance")),
    cashIn: fromMinorUnits(sumField(accounts.value, "cash_in")),
    cashOut: fromMinorUnits(sumField(accounts.value, "cash_out")),
    transferIn: fromMinorUnits(sumField(accounts.value, "transfer_in")),
    transferOut: fromMinorUnits(sumField(accounts.value, "transfer_out")),
    closingBalance: fromMinorUnits(sumField(accounts.value, "closing_balance")),
  }));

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
      const response = await financialReportsService.getCashSummary({
        date_from: dateFrom.value,
        date_to: dateTo.value,
      });

      accounts.value = response.data ?? [];
    } catch (err) {
      accounts.value = [];
      error.value = getApiErrorMessage(
        err,
        "Laporan ringkasan kas gagal dimuat.",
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

  return {
    dateFrom,
    dateTo,
    hasValidPeriod,
    accounts,
    totals,
    loading,
    error,
    hasSearched,
    applyFilter,
    resetFilter,
  };
}
