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
  fallback = "Terjadi kesalahan saat memproses Outstanding Hutang.",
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
    unpaid_bill_count: 0,
  };
}

function mergeSummary(meta) {
  return {
    ...createEmptySummary(),
    ...(meta?.summary || {}),
  };
}

function createStatusSummary(rows) {
  const result = {
    paid: { count: 0, amount: 0 },
    not_due: { count: 0, amount: 0 },
    due_today: { count: 0, amount: 0 },
    overdue: { count: 0, amount: 0 },
  };

  rows.forEach((item) => {
    const status = item.due_status;

    if (!result[status]) return;

    result[status].count += 1;
    result[status].amount += Number(
      item.outstanding_amount || 0,
    );
  });

  return Object.fromEntries(
    Object.entries(result).map(([key, value]) => [
      key,
      {
        count: value.count,
        amount: value.amount.toFixed(2),
      },
    ]),
  );
}

// =====================================================
// COMPOSABLE
// =====================================================

export function useApOutstanding() {
  // ---------------------------------------------------
  // STATE
  // ---------------------------------------------------

  const outstandingItems = ref([]);
  const vendors = ref([]);

  const search = ref("");
  const vendorFilter = ref("");
  const statusFilter = ref("");

  const currentPage = ref(1);
  const perPage = ref(DEFAULT_PER_PAGE);

  const loading = ref(false);
  const masterLoading = ref(false);

  const errorMessage = ref("");
  const masterErrorMessage = ref("");

  const summary = ref(createEmptySummary());
  const statusSummary = ref(createStatusSummary([]));
  const responseMeta = ref({});

  let requestSequence = 0;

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
    const vendor = vendorMap.value.get(
      Number(item.vendor_id),
    );

    return vendor?.name || `Supplier #${item.vendor_id}`;
  }

  const filteredItems = computed(() => {
    return outstandingItems.value.filter((item) => {
      return (
        !statusFilter.value ||
        item.due_status === statusFilter.value
      );
    });
  });

  const totalItems = computed(
    () => filteredItems.value.length,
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

    return filteredItems.value.slice(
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

  const statusCards = computed(() => [
    {
      key: "paid",
      label: "Lunas",
      count: statusSummary.value.paid.count,
      amount: Number(statusSummary.value.paid.amount),
      color: "success",
    },
    {
      key: "not_due",
      label: "Belum Jatuh Tempo",
      count: statusSummary.value.not_due.count,
      amount: Number(statusSummary.value.not_due.amount),
      color: "primary",
    },
    {
      key: "due_today",
      label: "Jatuh Tempo Hari Ini",
      count: statusSummary.value.due_today.count,
      amount: Number(statusSummary.value.due_today.amount),
      color: "warning",
    },
    {
      key: "overdue",
      label: "Terlambat",
      count: statusSummary.value.overdue.count,
      amount: Number(statusSummary.value.overdue.amount),
      color: "danger",
    },
  ]);

  const statusOptions = [
    { key: "paid", label: "Lunas" },
    { key: "not_due", label: "Belum Jatuh Tempo" },
    { key: "due_today", label: "Jatuh Tempo Hari Ini" },
    { key: "overdue", label: "Terlambat" },
  ];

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
  // FETCH OUTSTANDING
  // ---------------------------------------------------

  async function fetchOutstanding() {
    const requestId = ++requestSequence;

    loading.value = true;
    errorMessage.value = "";

    try {
      const result = await fetchAllPages((page) =>
        accountPayableService.getOutstanding({
          vendor_id: vendorFilter.value || undefined,
          search: search.value.trim() || undefined,
          page,
          per_page: API_PER_PAGE,
        }),
      );

      if (requestId !== requestSequence) return;

      outstandingItems.value = result.rows;
      responseMeta.value = result.meta;
      summary.value = mergeSummary(result.meta);

      statusSummary.value = createStatusSummary(
        result.rows,
      );

      currentPage.value = 1;
    } catch (error) {
      if (requestId === requestSequence) {
        errorMessage.value = getErrorMessage(
          error,
          "Gagal memuat Outstanding Hutang.",
        );
      }
    } finally {
      if (requestId === requestSequence) {
        loading.value = false;
      }
    }
  }

  // ---------------------------------------------------
  // FILTER HANDLERS
  // ---------------------------------------------------

  function handleSearch() {
    currentPage.value = 1;
    fetchOutstanding();
  }

  function handleVendorChange(vendorId) {
    vendorFilter.value = String(vendorId ?? "");
    currentPage.value = 1;
    fetchOutstanding();
  }

  function handleStatusChange(status) {
    statusFilter.value = String(status ?? "");
    currentPage.value = 1;
  }

  function selectStatus(status) {
    statusFilter.value =
      statusFilter.value === status ? "" : status;

    currentPage.value = 1;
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
  // REFRESH & RESET
  // ---------------------------------------------------

  async function refresh() {
    await Promise.all([
      fetchOutstanding(),
      fetchVendors(),
    ]);
  }

  function resetFilters() {
    search.value = "";
    vendorFilter.value = "";
    statusFilter.value = "";
    currentPage.value = 1;

    fetchOutstanding();
  }

  // ---------------------------------------------------
  // WATCHERS
  // ---------------------------------------------------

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
    outstandingItems,
    vendors,
    vendorMap,
    getVendorName,

    search,
    vendorFilter,
    statusFilter,

    currentPage,
    perPage,
    totalItems,
    totalPages,
    firstItem,
    lastItem,

    filteredItems,
    paginatedItems,
    vendorOptions,

    summary,
    statusSummary,
    responseMeta,

    totalBillAmount,
    totalAllocatedAmount,
    totalOutstanding,

    statusCards,
    statusOptions,

    loading,
    masterLoading,
    errorMessage,
    masterErrorMessage,

    fetchOutstanding,
    fetchVendors,
    refresh,

    handleSearch,
    handleVendorChange,
    handleStatusChange,
    selectStatus,

    changePage,
    changePerPage,
    resetFilters,
  };
}
