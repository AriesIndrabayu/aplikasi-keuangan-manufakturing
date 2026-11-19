import { computed, onMounted, ref } from "vue";
import cashBankBalanceService from "../../services/api/cash-bank-balance.service";

function getCurrentMonthRange() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, "0");

  return {
    date_from: `${year}-${month}-01`,
    date_to: new Date(year, now.getMonth() + 1, 0).toLocaleDateString("en-CA"),
  };
}

export function useCashBankBalances() {
  const initialRange = getCurrentMonthRange();

  const dateFrom = ref(initialRange.date_from);
  const dateTo = ref(initialRange.date_to);

  const balances = ref([]);
  const loading = ref(false);
  const error = ref("");

  const totalOpeningBalance = computed(() =>
    balances.value.reduce(
      (total, item) => total + Number(item.opening_balance ?? 0),
      0,
    ),
  );

  const totalDebit = computed(() =>
    balances.value.reduce(
      (total, item) => total + Number(item.period_debit ?? 0),
      0,
    ),
  );

  const totalCredit = computed(() =>
    balances.value.reduce(
      (total, item) => total + Number(item.period_credit ?? 0),
      0,
    ),
  );

  const totalClosingBalance = computed(() =>
    balances.value.reduce(
      (total, item) => total + Number(item.closing_balance ?? 0),
      0,
    ),
  );

  async function loadBalances() {
    error.value = "";

    if (!dateFrom.value || !dateTo.value) {
      error.value = "Tanggal awal dan tanggal akhir wajib diisi.";
      return;
    }

    if (dateFrom.value > dateTo.value) {
      error.value = "Tanggal awal tidak boleh melebihi tanggal akhir.";
      return;
    }

    loading.value = true;

    try {
      const response = await cashBankBalanceService.getCashBankBalances({
        date_from: dateFrom.value,
        date_to: dateTo.value,
      });

      balances.value = response.data ?? [];
    } catch (err) {
      balances.value = [];

      error.value =
        err.response?.data?.error?.message ||
        err.response?.data?.message ||
        err.message ||
        "Gagal mengambil saldo kas dan bank.";
    } finally {
      loading.value = false;
    }
  }

  function resetPeriod() {
    const range = getCurrentMonthRange();

    dateFrom.value = range.date_from;
    dateTo.value = range.date_to;

    loadBalances();
  }

  onMounted(loadBalances);

  return {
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
  };
}
