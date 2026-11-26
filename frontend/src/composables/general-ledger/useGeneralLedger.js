import { computed, onMounted, ref, watch } from "vue";

import generalLedgerService from "../../services/api/general-ledger.service";
import { getApiErrorMessage } from "../../utils/apiError";

export function useGeneralLedger() {
  // =====================================================
  // ACCOUNTS
  // =====================================================

  const accounts = ref([]);
  const selectedAccountId = ref("");

  const loadingAccounts = ref(false);
  const accountsError = ref("");

  // =====================================================
  // FILTER
  // =====================================================

  const dateFrom = ref("");
  const dateTo = ref("");

  const transactionSearch = ref("");

  // =====================================================
  // SUMMARY
  // =====================================================

  const summary = ref(null);

  const loadingSummary = ref(false);
  const summaryError = ref("");

  // =====================================================
  // TRANSACTIONS
  // =====================================================

  const transactions = ref([]);

  const page = ref(1);
  const perPage = ref(15);

  const loadingTransactions = ref(false);
  const transactionsError = ref("");

  const pagination = ref({
    current_page: 1,
    per_page: 15,
    total: 0,
    last_page: 1,
  });

  // =====================================================
  // COMPUTED
  // =====================================================

  const selectedAccount = computed(
    () =>
      accounts.value.find(
        (account) => String(account.id) === String(selectedAccountId.value),
      ) ?? null,
  );

  const firstItem = computed(() =>
    pagination.value.total
      ? (pagination.value.current_page - 1) * pagination.value.per_page + 1
      : 0,
  );

  const lastItem = computed(() =>
    Math.min(
      pagination.value.current_page * pagination.value.per_page,
      pagination.value.total,
    ),
  );

  const hasSelectedAccount = computed(() => Boolean(selectedAccountId.value));

  const hasValidPeriod = computed(() => {
    if (!dateFrom.value || !dateTo.value) {
      return false;
    }

    return dateFrom.value <= dateTo.value;
  });

  // =====================================================
  // LOAD ACCOUNTS
  // =====================================================

  async function loadAccounts() {
    loadingAccounts.value = true;
    accountsError.value = "";

    try {
      const response = await generalLedgerService.getAccounts({
        page: 1,
        per_page: 100,
      });

      accounts.value = response.data ?? [];
    } catch (error) {
      accounts.value = [];

      accountsError.value = getApiErrorMessage(
        error,
        "Daftar akun gagal dimuat. Silakan coba kembali.",
      );
    } finally {
      loadingAccounts.value = false;
    }
  }

  // =====================================================
  // LOAD SUMMARY
  // =====================================================

  async function loadSummary() {
    if (!hasSelectedAccount.value || !hasValidPeriod.value) {
      summary.value = null;
      return;
    }

    loadingSummary.value = true;
    summaryError.value = "";

    try {
      const response = await generalLedgerService.getAccountSummary(
        selectedAccountId.value,
        {
          date_from: dateFrom.value,
          date_to: dateTo.value,
        },
      );

      summary.value = response.data ?? null;
    } catch (error) {
      summary.value = null;

      summaryError.value = getApiErrorMessage(
        error,
        "Ringkasan buku besar gagal dimuat.",
      );
    } finally {
      loadingSummary.value = false;
    }
  }

  // =====================================================
  // LOAD TRANSACTIONS
  // =====================================================

  async function loadTransactions() {
    if (!hasSelectedAccount.value || !hasValidPeriod.value) {
      transactions.value = [];
      return;
    }

    loadingTransactions.value = true;
    transactionsError.value = "";

    try {
      const response = await generalLedgerService.getAccountTransactions(
        selectedAccountId.value,
        {
          date_from: dateFrom.value,
          date_to: dateTo.value,
          page: page.value,
          per_page: perPage.value,
          search: transactionSearch.value.trim(),
        },
      );

      transactions.value = response.data ?? [];

      const meta = response.meta?.pagination ?? {};

      pagination.value = {
        current_page: Number(meta.current_page ?? page.value),
        per_page: Number(meta.per_page ?? perPage.value),
        total: Number(meta.total ?? transactions.value.length),
        last_page: Number(meta.last_page ?? 1),
      };

      page.value = pagination.value.current_page;
      perPage.value = pagination.value.per_page;
    } catch (error) {
      transactions.value = [];

      transactionsError.value = getApiErrorMessage(
        error,
        "Transaksi buku besar gagal dimuat.",
      );
    } finally {
      loadingTransactions.value = false;
    }
  }

  // =====================================================
  // SELECT ACCOUNT
  // =====================================================

  async function selectAccount(accountId) {
    selectedAccountId.value = accountId;

    page.value = 1;

    summary.value = null;
    transactions.value = [];

    if (!accountId || !hasValidPeriod.value) {
      return;
    }

    await Promise.all([loadSummary(), loadTransactions()]);
  }

  // =====================================================
  // APPLY FILTER
  // =====================================================

  async function applyFilter() {
    if (!hasSelectedAccount.value || !hasValidPeriod.value) {
      summaryError.value = "Pilih akun dan rentang tanggal yang valid.";

      return;
    }

    page.value = 1;

    await Promise.all([loadSummary(), loadTransactions()]);
  }

  // =====================================================
  // PAGINATION
  // =====================================================

  async function changePage(nextPage) {
    if (
      nextPage < 1 ||
      nextPage > pagination.value.last_page ||
      nextPage === page.value
    ) {
      return;
    }

    page.value = nextPage;

    await loadTransactions();
  }

  async function changePerPage(value) {
    const nextValue = Number(value);

    if (
      !Number.isInteger(nextValue) ||
      nextValue < 1 ||
      nextValue === perPage.value
    ) {
      return;
    }

    perPage.value = nextValue;
    page.value = 1;

    await loadTransactions();
  }

  // =====================================================
  // SEARCH
  // =====================================================

  watch(transactionSearch, () => {
    page.value = 1;
    loadTransactions();
  });

  // =====================================================
  // INITIALIZATION
  // =====================================================

  onMounted(() => {
    loadAccounts();
  });

  // =====================================================
  // RETURN
  // =====================================================

  return {
    // Accounts
    accounts,
    selectedAccountId,
    selectedAccount,
    loadingAccounts,
    accountsError,
    loadAccounts,

    // Filter
    dateFrom,
    dateTo,
    transactionSearch,
    hasValidPeriod,

    // Summary
    summary,
    loadingSummary,
    summaryError,
    loadSummary,

    // Transactions
    transactions,
    loadingTransactions,
    transactionsError,
    pagination,

    // Computed pagination
    firstItem,
    lastItem,

    // Actions
    selectAccount,
    applyFilter,
    loadTransactions,
    changePage,
    changePerPage,

    // State
    page,
    perPage,
    hasSelectedAccount,
  };
}
