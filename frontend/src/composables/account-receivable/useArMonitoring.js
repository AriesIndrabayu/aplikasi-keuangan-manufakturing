
import {
  computed,
  onMounted,
  onUnmounted,
  ref,
  watch,
} from "vue";

import accountReceivableService from
  "../../services/api/account-receivable.service";
import customerService from
  "../../services/api/customer.service";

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
  fallback = "Terjadi kesalahan saat memproses Monitoring Piutang.",
) {
  return (
    error?.response?.data?.error?.message ||
    error?.response?.data?.message ||
    error?.message ||
    fallback
  );
}

function getTodayLocal() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, "0");
  const day = String(now.getDate()).padStart(2, "0");

  return `${year}-${month}-${day}`;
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

  return {
    rows,
    meta: firstResponse?.meta ?? {},
  };
}

function createEmptySummary() {
  return {
    total_posted_invoices: 0,
    total_invoice_amount: "0.00",
    total_allocated_amount: "0.00",
    total_outstanding_amount: "0.00",

    paid_invoice_count: 0,
    not_due_invoice_count: 0,
    due_today_invoice_count: 0,
    overdue_invoice_count: 0,

    not_due_amount: "0.00",
    due_today_amount: "0.00",
    overdue_amount: "0.00",
  };
}

function mergeSummary(meta) {
  return {
    ...createEmptySummary(),
    ...(meta?.summary || {}),
  };
}

// =====================================================
// COMPOSABLE
// =====================================================

export function useArMonitoring() {
  // ---------------------------------------------------
  // STATE
  // ---------------------------------------------------

  const monitoringItems = ref([]);
  const customers = ref([]);

  const search = ref("");
  const monitoringStatusFilter = ref("");
  const customerFilter = ref("");
  const asOfDate = ref(getTodayLocal());

  const currentPage = ref(1);
  const perPage = ref(DEFAULT_PER_PAGE);

  const loading = ref(false);
  const masterLoading = ref(false);

  const errorMessage = ref("");
  const masterErrorMessage = ref("");

  const summary = ref(createEmptySummary());
  const responseMeta = ref({});

  let requestSequence = 0;
  let searchDebounce = null;

  // ---------------------------------------------------
  // STATUS OPTIONS
  // ---------------------------------------------------

  const monitoringStatuses = [
    {
      key: "paid",
      label: "Lunas",
      description: "Invoice telah dibayar penuh",
      color: "success",
    },
    {
      key: "not_due",
      label: "Belum Jatuh Tempo",
      description: "Invoice belum jatuh tempo",
      color: "primary",
    },
    {
      key: "due_today",
      label: "Jatuh Tempo Hari Ini",
      description: "Invoice jatuh tempo pada tanggal acuan",
      color: "warning",
    },
    {
      key: "overdue",
      label: "Terlambat",
      description: "Invoice telah melewati jatuh tempo",
      color: "danger",
    },
  ];

  // ---------------------------------------------------
  // COMPUTED
  // ---------------------------------------------------

  const customerMap = computed(() =>
    new Map(
      customers.value.map((customer) => [
        Number(customer.id),
        customer,
      ]),
    ),
  );

  function getCustomerName(item) {
    const embeddedName =
      item.customer?.name ||
      item.customer_name;

    if (embeddedName) return embeddedName;

    const customer = customerMap.value.get(
      Number(item.customer_id),
    );

    return customer?.name || `Customer #${item.customer_id}`;
  }

  const totalItems = computed(
    () => monitoringItems.value.length,
  );

  const totalPages = computed(() =>
    Math.max(
      1,
      Math.ceil(totalItems.value / perPage.value),
    ),
  );

  const paginatedItems = computed(() => {
    const start =
      (currentPage.value - 1) * perPage.value;

    return monitoringItems.value.slice(
      start,
      start + perPage.value,
    );
  });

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

  const customerOptions = computed(() =>
    [...customers.value].sort((a, b) =>
      String(a.name ?? "").localeCompare(
        String(b.name ?? ""),
      ),
    ),
  );

  const totalInvoiceAmount = computed(() =>
    Number(summary.value.total_invoice_amount || 0),
  );

  const totalAllocatedAmount = computed(() =>
    Number(summary.value.total_allocated_amount || 0),
  );

  const totalOutstanding = computed(() =>
    Number(summary.value.total_outstanding_amount || 0),
  );

  const monitoringCards = computed(() => [
    {
      key: "paid",
      label: "Lunas",
      count: Number(summary.value.paid_invoice_count || 0),
      amount: null,
      color: "success",
    },
    {
      key: "not_due",
      label: "Belum Jatuh Tempo",
      count: Number(summary.value.not_due_invoice_count || 0),
      amount: Number(summary.value.not_due_amount || 0),
      color: "primary",
    },
    {
      key: "due_today",
      label: "Jatuh Tempo Hari Ini",
      count: Number(summary.value.due_today_invoice_count || 0),
      amount: Number(summary.value.due_today_amount || 0),
      color: "warning",
    },
    {
      key: "overdue",
      label: "Terlambat",
      count: Number(summary.value.overdue_invoice_count || 0),
      amount: Number(summary.value.overdue_amount || 0),
      color: "danger",
    },
  ]);

  const monitoringStatusLabel = computed(() => {
    const status = monitoringStatusFilter.value;

    if (!status) return "Semua Status";

    return (
      monitoringStatuses.find((item) => item.key === status)?.label ||
      status
    );
  });

  // ---------------------------------------------------
  // FETCH MASTER DATA
  // ---------------------------------------------------

  async function fetchCustomers() {
    masterLoading.value = true;
    masterErrorMessage.value = "";

    try {
      const firstResponse =
        await customerService.getCustomers({
          page: 1,
          per_page: API_PER_PAGE,
        });

      const rows = [...getData(firstResponse)];

      const lastPage = Number(
        firstResponse?.meta?.pagination?.last_page || 1,
      );

      for (let page = 2; page <= lastPage; page += 1) {
        const response =
          await customerService.getCustomers({
            page,
            per_page: API_PER_PAGE,
          });

        rows.push(...getData(response));
      }

      customers.value = rows;
    } catch (error) {
      masterErrorMessage.value = getErrorMessage(
        error,
        "Gagal memuat master customer.",
      );
    } finally {
      masterLoading.value = false;
    }
  }

  // ---------------------------------------------------
  // FETCH MONITORING ALL CUSTOMERS
  // ---------------------------------------------------

  async function fetchMonitoring() {
    const requestId = ++requestSequence;

    loading.value = true;
    errorMessage.value = "";

    try {
      const result = await fetchAllPages((page) =>
        accountReceivableService.getMonitoring({
          as_of_date: asOfDate.value,
          search: search.value.trim() || undefined,
          monitoring_status:
            monitoringStatusFilter.value || undefined,
          page,
          per_page: API_PER_PAGE,
        }),
      );

      if (requestId !== requestSequence) return;

      monitoringItems.value = result.rows;
      responseMeta.value = result.meta;
      summary.value = mergeSummary(result.meta);

      currentPage.value = 1;
    } catch (error) {
      if (requestId === requestSequence) {
        errorMessage.value = getErrorMessage(
          error,
          "Gagal memuat Monitoring Piutang.",
        );
      }
    } finally {
      if (requestId === requestSequence) {
        loading.value = false;
      }
    }
  }

  // ---------------------------------------------------
  // FETCH MONITORING ONE CUSTOMER
  // ---------------------------------------------------

  async function fetchCustomerMonitoring(
    customerId = customerFilter.value,
  ) {
    const normalizedCustomerId =
      String(customerId ?? "").trim();

    if (!normalizedCustomerId) {
      await fetchMonitoring();
      return;
    }

    const requestId = ++requestSequence;

    loading.value = true;
    errorMessage.value = "";

    try {
      const result = await fetchAllPages((page) =>
        accountReceivableService.getCustomerMonitoring(
          normalizedCustomerId,
          {
            as_of_date: asOfDate.value,
            search: search.value.trim() || undefined,
            monitoring_status:
              monitoringStatusFilter.value || undefined,
            page,
            per_page: API_PER_PAGE,
          },
        ),
      );

      if (requestId !== requestSequence) return;

      monitoringItems.value = result.rows;
      responseMeta.value = result.meta;
      summary.value = mergeSummary(result.meta);

      customerFilter.value = normalizedCustomerId;
      currentPage.value = 1;
    } catch (error) {
      if (requestId === requestSequence) {
        errorMessage.value = getErrorMessage(
          error,
          "Gagal memuat Monitoring Customer.",
        );
      }
    } finally {
      if (requestId === requestSequence) {
        loading.value = false;
      }
    }
  }

  // ---------------------------------------------------
  // FETCH CURRENT SCOPE
  // ---------------------------------------------------

  async function fetchCurrentMonitoring() {
    if (customerFilter.value) {
      await fetchCustomerMonitoring(customerFilter.value);
    } else {
      await fetchMonitoring();
    }
  }

  async function refresh() {
    await Promise.all([
      fetchCurrentMonitoring(),
      fetchCustomers(),
    ]);
  }

  // ---------------------------------------------------
  // FILTER
  // ---------------------------------------------------

  function handleSearch() {
    currentPage.value = 1;
    fetchCurrentMonitoring();
  }

  function handleAsOfDateChange() {
    currentPage.value = 1;
    fetchCurrentMonitoring();
  }

  function handleCustomerChange(customerId) {
    customerFilter.value = String(customerId ?? "");
    currentPage.value = 1;

    if (customerFilter.value) {
      fetchCustomerMonitoring(customerFilter.value);
    } else {
      fetchMonitoring();
    }
  }

  function selectMonitoringStatus(status) {
    monitoringStatusFilter.value =
      monitoringStatusFilter.value === status ? "" : status;

    currentPage.value = 1;
    fetchCurrentMonitoring();
  }

  function handleMonitoringStatusChange(status) {
    monitoringStatusFilter.value = String(status ?? "");
    currentPage.value = 1;
    fetchCurrentMonitoring();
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
  // RESET
  // ---------------------------------------------------

  function resetFilters() {
    search.value = "";
    monitoringStatusFilter.value = "";
    customerFilter.value = "";
    asOfDate.value = getTodayLocal();
    currentPage.value = 1;

    fetchMonitoring();
  }

  // ---------------------------------------------------
  // WATCHERS
  // ---------------------------------------------------

  watch(search, () => {
    if (searchDebounce) {
      clearTimeout(searchDebounce);
    }

    searchDebounce = setTimeout(() => {
      handleSearch();
    }, 350);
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

    if (searchDebounce) {
      clearTimeout(searchDebounce);
    }
  });

  // ---------------------------------------------------
  // RETURN
  // ---------------------------------------------------

  return {
    monitoringItems,
    customers,
    customerMap,
    getCustomerName,

    search,
    monitoringStatusFilter,
    customerFilter,
    asOfDate,

    currentPage,
    perPage,
    totalItems,
    totalPages,
    firstItem,
    lastItem,

    paginatedItems,
    customerOptions,

    summary,
    responseMeta,
    totalInvoiceAmount,
    totalAllocatedAmount,
    totalOutstanding,
    monitoringCards,
    monitoringStatuses,
    monitoringStatusLabel,

    loading,
    masterLoading,
    errorMessage,
    masterErrorMessage,

    fetchMonitoring,
    fetchCustomerMonitoring,
    fetchCurrentMonitoring,
    fetchCustomers,
    refresh,

    handleSearch,
    handleAsOfDateChange,
    handleCustomerChange,
    handleMonitoringStatusChange,
    selectMonitoringStatus,

    changePage,
    changePerPage,
    resetFilters,
  };
}
