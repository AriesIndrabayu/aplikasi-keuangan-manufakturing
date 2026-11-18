import { computed, onMounted, onUnmounted, ref, watch } from "vue";

import cashBankTransactionService from "../../services/api/cash-bank-transaction.service";

export function useCashBankTransactions() {
  // =========================================================
  // DATA
  // =========================================================

  const transactions = ref([]);

  // =========================================================
  // FILTER
  // =========================================================

  const search = ref("");
  const transactionType = ref("");
  const status = ref("");

  // false = transaksi aktif
  // true  = transaksi terhapus
  const showTrashed = ref(false);

  // =========================================================
  // PAGINATION
  // =========================================================

  const page = ref(1);
  const perPage = ref(15);

  const pagination = ref({
    current_page: 1,
    per_page: 15,
    total: 0,
    last_page: 1,
  });

  // =========================================================
  // LOADING DAN ERROR
  // =========================================================

  const loading = ref(false);
  const error = ref("");

  // Jumlah seluruh transaksi terhapus untuk badge tab
  const trashedCount = ref(0);

  const searchTimer = ref(null);

  // =========================================================
  // TABLE ROWS
  // =========================================================

  const tableRows = computed(() =>
    transactions.value.map((transaction, index) => ({
      ...transaction,
      number:
        (pagination.value.current_page - 1) * pagination.value.per_page +
        index +
        1,
    })),
  );

  // =========================================================
  // INFORMASI PAGINATION
  // =========================================================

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

  // =========================================================
  // LOAD TRANSACTIONS
  // =========================================================

  async function loadTransactions() {
    loading.value = true;
    error.value = "";

    try {
      const params = {
        page: page.value,
        per_page: perPage.value,
        search: search.value.trim(),
      };

      let response;

      if (showTrashed.value) {
        // Mengambil transaksi yang sudah di-soft-delete
        response =
          await cashBankTransactionService.getTrashedCashBankTransactions(
            params,
          );
      } else {
        // Filter hanya berlaku untuk transaksi aktif
        if (transactionType.value) {
          params.transaction_type = transactionType.value;
        }

        if (status.value) {
          params.status = status.value;
        }

        response =
          await cashBankTransactionService.getCashBankTransactions(params);
      }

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
    } catch (err) {
      transactions.value = [];

      error.value =
        err.response?.data?.message ||
        err.message ||
        "Gagal mengambil data transaksi Cash Bank.";
    } finally {
      loading.value = false;
    }
  }

  // =========================================================
  // LOAD TRASHED COUNT
  // =========================================================

  async function loadTrashedCount() {
    try {
      const response =
        await cashBankTransactionService.getTrashedCashBankTransactions({
          page: 1,
          per_page: 1,
        });

      trashedCount.value = Number(
        response.meta?.pagination?.total ?? response.data?.length ?? 0,
      );
    } catch (err) {
      // Kegagalan mengambil badge tidak mengganggu daftar utama.
      console.error("Gagal mengambil jumlah transaksi terhapus.", err);
    }
  }

  // =========================================================
  // PAGINATION ACTIONS
  // =========================================================

  function changePage(nextPage) {
    if (
      nextPage < 1 ||
      nextPage > pagination.value.last_page ||
      nextPage === page.value
    ) {
      return;
    }

    page.value = nextPage;
    loadTransactions();
  }

  function changePerPage(value) {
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

    loadTransactions();
  }

  // =========================================================
  // CHANGE VIEW
  // =========================================================

  function changeView(trashed) {
    if (showTrashed.value === trashed) return;

    showTrashed.value = trashed;
    page.value = 1;

    loadTransactions();
  }

  // =========================================================
  // REFRESH DATA
  // =========================================================

  async function refreshData() {
    await Promise.all([loadTransactions(), loadTrashedCount()]);
  }

  // =========================================================
  // RESET FILTER
  // =========================================================

  function resetFilters() {
    search.value = "";
    transactionType.value = "";
    status.value = "";
    page.value = 1;

    // Watcher akan memuat ulang data jika filter berubah.
    // Jika filter memang sudah kosong, tetap lakukan refresh.
    clearTimeout(searchTimer.value);

    if (!search.value && !transactionType.value && !status.value) {
      loadTransactions();
    }
  }

  // =========================================================
  // SEARCH DAN FILTER WATCHER
  // =========================================================

  watch([search, transactionType, status], () => {
    clearTimeout(searchTimer.value);

    searchTimer.value = setTimeout(() => {
      page.value = 1;
      loadTransactions();
    }, 350);
  });

  // =========================================================
  // INITIAL LOAD
  // =========================================================

  onMounted(() => {
    loadTransactions();
    loadTrashedCount();
  });

  // =========================================================
  // CLEANUP
  // =========================================================

  onUnmounted(() => {
    clearTimeout(searchTimer.value);
  });

  // =========================================================
  // RETURN
  // =========================================================

  return {
    transactions,
    tableRows,

    search,
    transactionType,
    status,
    showTrashed,

    page,
    perPage,
    pagination,

    firstItem,
    lastItem,

    loading,
    error,
    trashedCount,

    loadTransactions,
    loadTrashedCount,
    changePage,
    changePerPage,
    changeView,
    refreshData,
    resetFilters,

    // Alias untuk kompatibilitas dengan View versi sebelumnya.
    currentPage: page,
    loadTrashedTransactions: loadTransactions,
  };
}
