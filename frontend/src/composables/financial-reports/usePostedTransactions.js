
import { computed, ref } from "vue";

import financialReportsService from "../../services/api/financial-reports.service";
import { getApiErrorMessage } from "../../utils/apiError";

// =====================================================
// COMPOSABLE
// =====================================================

export function usePostedTransactions() {
  // =====================================================
  // FILTER
  // =====================================================

  const dateFrom = ref("");
  const dateTo = ref("");
  const search = ref("");

  // =====================================================
  // DATA
  // =====================================================

  const transactions = ref([]);

  const pagination = ref({
    currentPage: 1,
    perPage: 100,
    total: 0,
    lastPage: 1,
  });

  // =====================================================
  // STATUS
  // =====================================================

  const loading = ref(false);
  const error = ref("");
  const hasSearched = ref(false);

  // =====================================================
  // COMPUTED
  // =====================================================

  const hasValidPeriod = computed(() => {
    return Boolean(
      dateFrom.value &&
      dateTo.value &&
      dateFrom.value <= dateTo.value,
    );
  });

  const totalDebit = computed(() => {
    return transactions.value.reduce(
      (total, row) => total + Number(row.debit || 0),
      0,
    );
  });

  const totalCredit = computed(() => {
    return transactions.value.reduce(
      (total, row) => total + Number(row.credit || 0),
      0,
    );
  });

  const paginationInfo = computed(() => {
    const { currentPage, perPage, total } = pagination.value;

    if (total === 0) {
      return {
        from: 0,
        to: 0,
        total: 0,
      };
    }

    return {
      from: (currentPage - 1) * perPage + 1,
      to: Math.min(currentPage * perPage, total),
      total,
    };
  });

  // =====================================================
  // LOAD TRANSACTIONS
  // =====================================================

  async function fetchTransactions(page = 1) {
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
      const params = {
        date_from: dateFrom.value,
        date_to: dateTo.value,
        page,
        per_page: pagination.value.perPage,
      };

      if (search.value.trim()) {
        params.search = search.value.trim();
      }

      const response =
        await financialReportsService.getPostedTransactions(params);

      const result = response.data ?? {};

      transactions.value = result.data ?? [];

      pagination.value = {
        currentPage: result.current_page ?? page,
        perPage: result.per_page ?? pagination.value.perPage,
        total: result.total ?? 0,
        lastPage: result.last_page ?? 1,
      };
    } catch (err) {
      transactions.value = [];

      pagination.value = {
        ...pagination.value,
        total: 0,
        lastPage: 1,
      };

      error.value = getApiErrorMessage(
        err,
        "Daftar transaksi terposting gagal dimuat.",
      );
    } finally {
      loading.value = false;
    }
  }

  // =====================================================
  // APPLY FILTER
  // =====================================================

  async function applyFilter() {
    pagination.value.currentPage = 1;
    await fetchTransactions(1);
  }

  // =====================================================
  // PAGINATION
  // =====================================================

  async function goToPage(page) {
    if (
      loading.value ||
      page < 1 ||
      page > pagination.value.lastPage ||
      page === pagination.value.currentPage
    ) {
      return;
    }

    await fetchTransactions(page);
  }

  async function changePerPage(value) {
    const perPage = Number(value);

    if (!Number.isInteger(perPage) || perPage < 1) {
      return;
    }

    pagination.value.perPage = perPage;
    pagination.value.currentPage = 1;

    await fetchTransactions(1);
  }

  // =====================================================
  // RESET FILTER
  // =====================================================

  function resetFilter() {
    dateFrom.value = "";
    dateTo.value = "";
    search.value = "";

    transactions.value = [];

    pagination.value = {
      currentPage: 1,
      perPage: 100,
      total: 0,
      lastPage: 1,
    };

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
    search,
    hasValidPeriod,

    // Data
    transactions,
    totalDebit,
    totalCredit,

    // Pagination
    pagination,
    paginationInfo,

    // Status
    loading,
    error,
    hasSearched,

    // Actions
    fetchTransactions,
    applyFilter,
    goToPage,
    changePerPage,
    resetFilter,
  };
}
