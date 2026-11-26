import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import budgetService from "../../services/api/budget.service";

const DEFAULT_PER_PAGE = 10;
const API_PER_PAGE = 100;

function getData(response) {
  return Array.isArray(response?.data) ? response.data : [];
}

function getErrorMessage(
  error,
  fallback = "Terjadi kesalahan saat memproses data Budget.",
) {
  return (
    error?.response?.data?.error?.message ||
    error?.response?.data?.message ||
    error?.message ||
    fallback
  );
}

async function fetchAllPages(fetchPage) {
  const firstResponse = await fetchPage(1);
  const rows = [...getData(firstResponse)];
  const lastPage = Number(firstResponse?.meta?.pagination?.last_page || 1);

  for (let page = 2; page <= lastPage; page += 1) {
    const response = await fetchPage(page);
    rows.push(...getData(response));
  }

  return rows;
}

export function useBudgets() {
  const budgets = ref([]);
  const trashedBudgets = ref([]);
  const fiscalYears = ref([]);

  const search = ref("");
  const statusFilter = ref("");
  const fiscalYearFilter = ref("");

  const currentPage = ref(1);
  const perPage = ref(DEFAULT_PER_PAGE);
  const showTrashed = ref(false);

  const loading = ref(false);
  const actionLoading = ref(false);
  const errorMessage = ref("");

  let requestSequence = 0;

  const fiscalYearMap = computed(
    () => new Map(fiscalYears.value.map((year) => [Number(year.id), year])),
  );

  const currentBudgets = computed(() =>
    showTrashed.value ? trashedBudgets.value : budgets.value,
  );

  const budgetsWithFiscalYear = computed(() =>
    currentBudgets.value.map((budget) => {
      const fiscalYear = fiscalYearMap.value.get(Number(budget.fiscal_year_id));

      return {
        ...budget,
        fiscal_year: fiscalYear ?? null,
        fiscal_year_name:
          fiscalYear?.name ||
          fiscalYear?.code ||
          `Tahun Fiskal #${budget.fiscal_year_id}`,
      };
    }),
  );

  const filteredBudgets = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    return budgetsWithFiscalYear.value.filter((budget) => {
      const matchesSearch =
        !keyword ||
        [budget.code, budget.name, budget.fiscal_year_name, budget.status].some(
          (value) =>
            String(value ?? "")
              .toLowerCase()
              .includes(keyword),
        );

      const matchesStatus =
        !statusFilter.value || budget.status === statusFilter.value;

      const matchesFiscalYear =
        !fiscalYearFilter.value ||
        Number(budget.fiscal_year_id) === Number(fiscalYearFilter.value);

      return matchesSearch && matchesStatus && matchesFiscalYear;
    });
  });

  const totalItems = computed(() => filteredBudgets.value.length);

  const totalPages = computed(() =>
    Math.max(1, Math.ceil(totalItems.value / perPage.value)),
  );

  const paginatedBudgets = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;
    return filteredBudgets.value.slice(start, start + perPage.value);
  });

  const pagination = computed(() => ({
    current_page: currentPage.value,
    per_page: perPage.value,
    total: totalItems.value,
    last_page: totalPages.value,
  }));

  const firstItem = computed(() =>
    totalItems.value ? (currentPage.value - 1) * perPage.value + 1 : 0,
  );

  const lastItem = computed(() =>
    Math.min(currentPage.value * perPage.value, totalItems.value),
  );

  async function fetchBudgets() {
    const requestId = ++requestSequence;
    loading.value = true;
    errorMessage.value = "";

    try {
      const rows = await fetchAllPages((page) =>
        budgetService.getBudgets({
          page,
          per_page: API_PER_PAGE,
        }),
      );

      if (requestId === requestSequence) {
        budgets.value = rows;
      }
    } catch (error) {
      if (requestId === requestSequence) {
        errorMessage.value = getErrorMessage(
          error,
          "Gagal memuat daftar anggaran.",
        );
      }
    } finally {
      if (requestId === requestSequence) {
        loading.value = false;
      }
    }
  }

  async function fetchTrashedBudgets() {
    const requestId = ++requestSequence;
    loading.value = true;
    errorMessage.value = "";

    try {
      const rows = await fetchAllPages((page) =>
        budgetService.getTrashedBudgets({
          page,
          per_page: API_PER_PAGE,
        }),
      );

      if (requestId === requestSequence) {
        trashedBudgets.value = rows;
      }
    } catch (error) {
      if (requestId === requestSequence) {
        errorMessage.value = getErrorMessage(
          error,
          "Gagal memuat anggaran terhapus.",
        );
      }
    } finally {
      if (requestId === requestSequence) {
        loading.value = false;
      }
    }
  }

  async function loadCurrentView() {
    return showTrashed.value ? fetchTrashedBudgets() : fetchBudgets();
  }

  async function fetchFiscalYears() {
    try {
      const response = await budgetService.getFiscalYears({
        page: 1,
        per_page: API_PER_PAGE,
      });

      fiscalYears.value = getData(response);
    } catch (error) {
      errorMessage.value = getErrorMessage(
        error,
        "Gagal memuat daftar tahun fiskal.",
      );
    }
  }

  async function refresh() {
    await Promise.all([loadCurrentView(), fetchFiscalYears()]);
  }

  // Detail: hasil response dikembalikan agar view dapat mengelola modal/detail.
  async function fetchBudget(id) {
    errorMessage.value = "";

    try {
      return await budgetService.getBudget(id);
    } catch (error) {
      errorMessage.value = getErrorMessage(
        error,
        "Gagal memuat detail anggaran.",
      );
      throw error;
    }
  }

  async function runAction(action, fallbackMessage) {
    actionLoading.value = true;
    errorMessage.value = "";

    try {
      const response = await action();
      await loadCurrentView();
      return response;
    } catch (error) {
      errorMessage.value = getErrorMessage(error, fallbackMessage);
      throw error;
    } finally {
      actionLoading.value = false;
    }
  }

  // Tambah anggaran.
  async function createBudget(payload) {
    return runAction(
      () => budgetService.createBudget(payload),
      "Gagal menambahkan anggaran.",
    );
  }

  // Edit anggaran.
  async function updateBudget(id, payload) {
    return runAction(
      () => budgetService.updateBudget(id, payload),
      "Gagal memperbarui anggaran.",
    );
  }

  // Soft delete: data masuk ke tab Anggaran Terhapus.
  async function deleteBudget(id) {
    return runAction(
      () => budgetService.deleteBudget(id),
      "Gagal menghapus anggaran.",
    );
  }

  // Restore: data dikembalikan ke daftar anggaran aktif.
  async function restoreBudget(id) {
    return runAction(
      () => budgetService.restoreBudget(id),
      "Gagal memulihkan anggaran.",
    );
  }

  // Force delete: penghapusan permanen.
  async function forceDeleteBudget(id) {
    return runAction(
      () => budgetService.forceDeleteBudget(id),
      "Gagal menghapus anggaran secara permanen.",
    );
  }

  function changePage(nextPage) {
    const next = Number(nextPage);

    if (
      !Number.isInteger(next) ||
      next < 1 ||
      next > totalPages.value ||
      next === currentPage.value
    ) {
      return;
    }

    currentPage.value = next;
  }

  function changePerPage(value) {
    const next = Number(value);

    if (!Number.isInteger(next) || next < 1 || next === perPage.value) {
      return;
    }

    perPage.value = next;
    currentPage.value = 1;
  }

  function changeView(value) {
    const nextShowTrashed = value === "trashed";

    if (showTrashed.value === nextShowTrashed) return;

    showTrashed.value = nextShowTrashed;
    currentPage.value = 1;
    loadCurrentView();
  }

  function resetFilters() {
    search.value = "";
    statusFilter.value = "";
    fiscalYearFilter.value = "";
    currentPage.value = 1;
  }

  watch([search, statusFilter, fiscalYearFilter], () => {
    currentPage.value = 1;
  });

  watch(totalPages, (value) => {
    if (currentPage.value > value) {
      currentPage.value = value;
    }
  });

  onMounted(refresh);

  onUnmounted(() => {
    requestSequence += 1;
  });

  return {
    budgets,
    trashedBudgets,
    budgetsWithFiscalYear,
    filteredBudgets,
    paginatedBudgets,
    fiscalYears,

    search,
    statusFilter,
    fiscalYearFilter,
    showTrashed,

    currentPage,
    perPage,
    totalItems,
    totalPages,
    pagination,
    firstItem,
    lastItem,

    loading,
    actionLoading,
    errorMessage,

    fetchBudgets,
    fetchTrashedBudgets,
    fetchFiscalYears,
    fetchBudget,
    loadCurrentView,
    refresh,

    createBudget,
    updateBudget,
    deleteBudget,
    restoreBudget,
    forceDeleteBudget,

    changePage,
    changePerPage,
    changeView,
    resetFilters,
  };
}
