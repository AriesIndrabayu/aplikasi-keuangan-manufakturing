
import {
  computed,
  onMounted,
  onUnmounted,
  ref,
  watch,
} from "vue";

import accountReceivableService from
  "../../services/api/account-receivable.service";

const DEFAULT_PER_PAGE = 10;
const API_PER_PAGE = 100;

// =====================================================
// HELPERS
// =====================================================

function getData(response) {
  return Array.isArray(response?.data) ? response.data : [];
}

function getErrorMessage(
  error,
  fallback = "Terjadi kesalahan saat memproses Invoice Piutang.",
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

  const lastPage = Number(
    firstResponse?.meta?.pagination?.last_page || 1,
  );

  for (let page = 2; page <= lastPage; page += 1) {
    const response = await fetchPage(page);
    rows.push(...getData(response));
  }

  return rows;
}

// =====================================================
// COMPOSABLE
// =====================================================

export function useArInvoices() {
  // ---------------------------------------------------
  // STATE
  // ---------------------------------------------------

  const invoices = ref([]);

  const search = ref("");
  const statusFilter = ref("");

  const currentPage = ref(1);
  const perPage = ref(DEFAULT_PER_PAGE);

  const loading = ref(false);
  const actionLoading = ref(false);
  const errorMessage = ref("");

  let requestSequence = 0;

  // ---------------------------------------------------
  // COMPUTED
  // ---------------------------------------------------

  const filteredInvoices = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    return invoices.value.filter((invoice) => {
      const matchesSearch =
        !keyword ||
        [
          invoice.invoice_number,
          invoice.status,
          invoice.invoice_date,
          invoice.due_date,
          invoice.customer_id,
        ].some((value) =>
          String(value ?? "")
            .toLowerCase()
            .includes(keyword),
        );

      const matchesStatus =
        !statusFilter.value ||
        invoice.status === statusFilter.value;

      return matchesSearch && matchesStatus;
    });
  });

  const totalItems = computed(
    () => filteredInvoices.value.length,
  );

  const totalPages = computed(() =>
    Math.max(
      1,
      Math.ceil(totalItems.value / perPage.value),
    ),
  );

  const paginatedInvoices = computed(() => {
    const start =
      (currentPage.value - 1) * perPage.value;

    return filteredInvoices.value.slice(
      start,
      start + perPage.value,
    );
  });

  const pagination = computed(() => ({
    current_page: currentPage.value,
    per_page: perPage.value,
    total: totalItems.value,
    last_page: totalPages.value,
  }));

  const firstItem = computed(() =>
    totalItems.value
      ? (currentPage.value - 1) * perPage.value + 1
      : 0,
  );

  const lastItem = computed(() =>
    Math.min(
      currentPage.value * perPage.value,
      totalItems.value,
    ),
  );

  // ---------------------------------------------------
  // FETCH DATA
  // ---------------------------------------------------

  async function fetchInvoices() {
    const requestId = ++requestSequence;

    loading.value = true;
    errorMessage.value = "";

    try {
      const rows = await fetchAllPages((page) =>
        accountReceivableService.getInvoices({
          page,
          per_page: API_PER_PAGE,
        }),
      );

      if (requestId === requestSequence) {
        invoices.value = rows;
      }
    } catch (error) {
      if (requestId === requestSequence) {
        errorMessage.value = getErrorMessage(
          error,
          "Gagal memuat daftar Invoice Customer.",
        );
      }
    } finally {
      if (requestId === requestSequence) {
        loading.value = false;
      }
    }
  }

  async function refresh() {
    await fetchInvoices();
  }

  // ---------------------------------------------------
  // FETCH DETAIL
  // ---------------------------------------------------

  async function fetchInvoice(id) {
    errorMessage.value = "";

    try {
      return await accountReceivableService.getInvoice(id);
    } catch (error) {
      errorMessage.value = getErrorMessage(
        error,
        "Gagal memuat detail Invoice Customer.",
      );

      throw error;
    }
  }

  // ---------------------------------------------------
  // ACTION HANDLER
  // ---------------------------------------------------

  async function runAction(action, fallbackMessage) {
    actionLoading.value = true;
    errorMessage.value = "";

    try {
      const response = await action();

      await fetchInvoices();

      return response;
    } catch (error) {
      errorMessage.value = getErrorMessage(
        error,
        fallbackMessage,
      );

      throw error;
    } finally {
      actionLoading.value = false;
    }
  }

  // ---------------------------------------------------
  // CREATE
  // ---------------------------------------------------

  async function createInvoice(payload) {
    return runAction(
      () =>
        accountReceivableService.createInvoice(payload),
      "Gagal membuat Invoice Customer.",
    );
  }

  // ---------------------------------------------------
  // UPDATE
  // ---------------------------------------------------

  async function updateInvoice(id, payload) {
    return runAction(
      () =>
        accountReceivableService.updateInvoice(
          id,
          payload,
        ),
      "Gagal memperbarui Invoice Customer.",
    );
  }

  // ---------------------------------------------------
  // DELETE
  // ---------------------------------------------------

  async function deleteInvoice(id) {
    return runAction(
      () =>
        accountReceivableService.deleteInvoice(id),
      "Gagal menghapus Invoice Customer.",
    );
  }

  // ---------------------------------------------------
  // POSTING
  // ---------------------------------------------------

  async function postInvoice(id) {
    return runAction(
      () =>
        accountReceivableService.postInvoice(id),
      "Gagal melakukan posting Invoice Customer.",
    );
  }

  // ---------------------------------------------------
  // OUTSTANDING DETAIL
  // ---------------------------------------------------

  async function fetchInvoiceOutstanding(id) {
    errorMessage.value = "";

    try {
      return await accountReceivableService
        .getInvoiceOutstanding(id);
    } catch (error) {
      errorMessage.value = getErrorMessage(
        error,
        "Gagal memuat outstanding Invoice Customer.",
      );

      throw error;
    }
  }

  // ---------------------------------------------------
  // PAGINATION
  // ---------------------------------------------------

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

    if (
      !Number.isInteger(next) ||
      next < 1 ||
      next === perPage.value
    ) {
      return;
    }

    perPage.value = next;
    currentPage.value = 1;
  }

  // ---------------------------------------------------
  // FILTER
  // ---------------------------------------------------

  function resetFilters() {
    search.value = "";
    statusFilter.value = "";
    currentPage.value = 1;
  }

  watch([search, statusFilter], () => {
    currentPage.value = 1;
  });

  watch(totalPages, (value) => {
    if (currentPage.value > value) {
      currentPage.value = value;
    }
  });

  // ---------------------------------------------------
  // LIFECYCLE
  // ---------------------------------------------------

  onMounted(refresh);

  onUnmounted(() => {
    requestSequence += 1;
  });

  // ---------------------------------------------------
  // RETURN
  // ---------------------------------------------------

  return {
    // State
    invoices,

    // Filters
    search,
    statusFilter,

    // Pagination
    currentPage,
    perPage,
    totalItems,
    totalPages,
    pagination,
    firstItem,
    lastItem,

    // Computed data
    filteredInvoices,
    paginatedInvoices,

    // Loading & error
    loading,
    actionLoading,
    errorMessage,

    // Fetch
    fetchInvoices,
    fetchInvoice,
    fetchInvoiceOutstanding,
    refresh,

    // Actions
    createInvoice,
    updateInvoice,
    deleteInvoice,
    postInvoice,

    // Controls
    changePage,
    changePerPage,
    resetFilters,
  };
}
