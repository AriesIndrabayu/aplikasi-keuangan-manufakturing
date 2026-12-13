
import { computed, ref } from "vue";

import generalLedgerService from "../../services/api/general-ledger.service";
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

  const cents = BigInt(integerPart) * 100n +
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

export function useTrialBalance() {
  // =====================================================
  // FILTER
  // =====================================================

  const dateFrom = ref("");
  const dateTo = ref("");

  // =====================================================
  // DATA
  // =====================================================

  const period = ref(null);
  const accounts = ref([]);

  // =====================================================
  // STATUS
  // =====================================================

  const loading = ref(false);
  const error = ref("");

  // =====================================================
  // COMPUTED TOTALS
  // =====================================================

  const totals = computed(() => {
    if (!period.value) {
      return null;
    }

    const result = {
      openingDebit: 0n,
      openingCredit: 0n,
      movementDebit: 0n,
      movementCredit: 0n,
      endingDebit: 0n,
      endingCredit: 0n,
    };

    accounts.value.forEach((account) => {
      result.openingDebit += toMinorUnits(account.opening_debit);
      result.openingCredit += toMinorUnits(account.opening_credit);
      result.movementDebit += toMinorUnits(account.movement_debit);
      result.movementCredit += toMinorUnits(account.movement_credit);
      result.endingDebit += toMinorUnits(account.ending_debit);
      result.endingCredit += toMinorUnits(account.ending_credit);
    });

    return {
      openingDebit: fromMinorUnits(result.openingDebit),
      openingCredit: fromMinorUnits(result.openingCredit),
      movementDebit: fromMinorUnits(result.movementDebit),
      movementCredit: fromMinorUnits(result.movementCredit),
      endingDebit: fromMinorUnits(result.endingDebit),
      endingCredit: fromMinorUnits(result.endingCredit),
    };
  });

  // =====================================================
  // COMPUTED DIFFERENCES
  // =====================================================

  const differences = computed(() => {
    if (!totals.value) {
      return null;
    }

    return {
      opening: fromMinorUnits(
        toMinorUnits(totals.value.openingDebit) -
        toMinorUnits(totals.value.openingCredit),
      ),

      movement: fromMinorUnits(
        toMinorUnits(totals.value.movementDebit) -
        toMinorUnits(totals.value.movementCredit),
      ),

      ending: fromMinorUnits(
        toMinorUnits(totals.value.endingDebit) -
        toMinorUnits(totals.value.endingCredit),
      ),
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
  // LOAD TRIAL BALANCE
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

    loading.value = true;
    error.value = "";

    try {
      const response = await generalLedgerService.getTrialBalance({
        date_from: dateFrom.value,
        date_to: dateTo.value,
      });

      const data = response.data ?? {};

      period.value = data.period ?? null;
      accounts.value = data.accounts ?? [];
    } catch (err) {
      period.value = null;
      accounts.value = [];

      error.value = getApiErrorMessage(
        err,
        "Laporan neraca saldo gagal dimuat.",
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

    period.value = null;
    accounts.value = [];

    error.value = "";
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
    period,
    accounts,
    totals,
    differences,

    // Status
    loading,
    error,

    // Actions
    applyFilter,
    resetFilter,
  };
}
