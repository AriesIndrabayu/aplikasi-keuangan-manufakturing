import {
  computed,
  onMounted,
  onUnmounted,
  ref,
  watch,
} from "vue";

import accountPayableService from
  "../../services/api/account-payable.service";

import vendorService from
  "../../services/api/vendor.service";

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
  fallback = "Terjadi kesalahan saat memproses Monitoring Hutang.",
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
    total_posted_bills: 0,
    total_bill_amount: "0.00",
    total_allocated_amount: "0.00",
    total_outstanding_amount: "0.00",

    paid_bill_count: 0,
    not_due_bill_count: 0,
    due_today_bill_count: 0,
    overdue_bill_count: 0,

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

export function useApMonitoring() {
  // ---------------------------------------------------
  // STATE
  // ---------------------------------------------------

  const monitoringItems = ref([]);
  const vendors = ref([]);

  const search = ref("");
  const monitoringStatusFilter = ref("");
  const vendorFilter = ref("");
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
      description: "Tagihan telah dibayar penuh",
      color: "success",
    },
    {
      key: "not_due",
      label: "Belum Jatuh Tempo",
      description: "Tagihan belum jatuh tempo",
      color: "primary",
    },
    {
      key: "due_today",
      label: "Jatuh Tempo Hari Ini",
      description: "Tagihan jatuh tempo pada tanggal acuan",
      color: "warning",
    },
    {
      key: "overdue",
      label: "Terlambat",
      description: "Tagihan telah melewati jatuh tempo",
      color: "danger",
    },
  ];

  // ---------------------------------------------------
  // COMPUTED
  // ---------------------------------------------------

  const vendorMap = computed(() =>
    new Map(
      vendors.value.map((vendor) => [
        Number(vendor.id),
        vendor,
      ]),
    ),
  );

  function getVendorName(item) {
    const embeddedName =
      item.vendor?.name ||
      item.vendor_name;

    if (embeddedName) return embeddedName;

    const vendor = vendorMap.value.get(
      Number(item.vendor_id),
    );

    return vendor?.name || `Supplier #${item.vendor_id}`;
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

  const vendorOptions = computed(() =>
    [...vendors.value].sort((a, b) =>
      String(a.name ?? "").localeCompare(
        String(b.name ?? ""),
      ),
    ),
  );

  const totalBillAmount = computed(() =>
    Number(summary.value.total_bill_amount || 0),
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
      count: Number(summary.value.paid_bill_count || 0),
      amount: null,
      color: "success",
    },
    {
      key: "not_due",
      label: "Belum Jatuh Tempo",
      count: Number(summary.value.not_due_bill_count || 0),
      amount: Number(summary.value.not_due_amount || 0),
      color: "primary",
    },
    {
      key: "due_today",
      label: "Jatuh Tempo Hari Ini",
      count: Number(summary.value.due_today_bill_count || 0),
      amount: Number(summary.value.due_today_amount || 0),
      color: "warning",
    },
    {
      key: "overdue",
      label: "Terlambat",
      count: Number(summary.value.overdue_bill_count || 0),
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

  async function fetchVendors() {
    masterLoading.value = true;
    masterErrorMessage.value = "";

    try {
      const result = await fetchAllPages((page) =>
        vendorService.getVendors({
          page,
          per_page: API_PER_PAGE,
        }),
      );

      vendors.value = result.rows;
    } catch (error) {
      masterErrorMessage.value = getErrorMessage(
        error,
        "Gagal memuat master supplier.",
      );
    } finally {
      masterLoading.value = false;
    }
  }

  // ---------------------------------------------------
  // FETCH MONITORING
  // ---------------------------------------------------

  async function fetchMonitoring() {
    const requestId = ++requestSequence;

    loading.value = true;
    errorMessage.value = "";

    try {
      const result = await fetchAllPages((page) =>
        accountPayableService.getMonitoring({
          as_of_date: asOfDate.value,
          vendor_id: vendorFilter.value || undefined,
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
          "Gagal memuat Monitoring Hutang.",
        );
      }
    } finally {
      if (requestId === requestSequence) {
        loading.value = false;
      }
    }
  }

  // ---------------------------------------------------
  // REFRESH
  // ---------------------------------------------------

  async function refresh() {
    await Promise.all([
      fetchMonitoring(),
      fetchVendors(),
    ]);
  }

  // ---------------------------------------------------
  // FILTER
  // ---------------------------------------------------

  function handleSearch() {
    currentPage.value = 1;
    fetchMonitoring();
  }

  function handleAsOfDateChange() {
    currentPage.value = 1;
    fetchMonitoring();
  }

  function handleVendorChange(vendorId) {
    vendorFilter.value = String(vendorId ?? "");
    currentPage.value = 1;

    fetchMonitoring();
  }

  function selectMonitoringStatus(status) {
    monitoringStatusFilter.value =
      monitoringStatusFilter.value === status ? "" : status;

    currentPage.value = 1;
    fetchMonitoring();
  }

  function handleMonitoringStatusChange(status) {
    monitoringStatusFilter.value = String(status ?? "");
    currentPage.value = 1;

    fetchMonitoring();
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
    vendorFilter.value = "";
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
    vendors,
    vendorMap,
    getVendorName,

    search,
    monitoringStatusFilter,
    vendorFilter,
    asOfDate,

    currentPage,
    perPage,
    totalItems,
    totalPages,
    firstItem,
    lastItem,

    paginatedItems,
    vendorOptions,

    summary,
    responseMeta,
    totalBillAmount,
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
    fetchVendors,
    refresh,

    handleSearch,
    handleAsOfDateChange,
    handleVendorChange,
    handleMonitoringStatusChange,
    selectMonitoringStatus,

    changePage,
    changePerPage,
    resetFilters,
  };
}
