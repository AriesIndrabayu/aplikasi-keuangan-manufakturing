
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

function getLocalDate() {
  const date = new Date();
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");

  return `${year}-${month}-${day}`;
}

function getData(response) {
  const data =
    response?.data?.data ??
    response?.data ??
    response;

  return Array.isArray(data) ? data : [];
}

function getErrorMessage(
  error,
  fallback = "Terjadi kesalahan saat memuat Aging Hutang.",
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
    firstResponse?.meta?.pagination?.last_page ??
    firstResponse?.data?.meta?.pagination?.last_page ??
    firstResponse?.meta?.last_page ??
    1,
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
    total_bill: 0,
    total_outstanding: "0.00",
    not_due: "0.00",
    "1_30_days": "0.00",
    "31_60_days": "0.00",
    "61_90_days": "0.00",
    over_90_days: "0.00",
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

export function useApAging() {
  // ---------------------------------------------------
  // STATE
  // ---------------------------------------------------

  const agingItems = ref([]);
  const vendors = ref([]);

  const search = ref("");
  const vendorFilter = ref("");
  const asOfDate = ref(getLocalDate());
  const agingFilter = ref("");

  const currentPage = ref(1);
  const perPage = ref(DEFAULT_PER_PAGE);

  const loading = ref(false);
  const masterLoading = ref(false);

  const errorMessage = ref("");
  const masterErrorMessage = ref("");

  const responseMeta = ref({});
  const summary = ref(createEmptySummary());

  let requestSequence = 0;

  // ---------------------------------------------------
  // VENDOR HELPERS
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

  const vendorOptions = computed(() =>
    [...vendors.value]
        .sort((a, b) =>
        String(a.name ?? "").localeCompare(
            String(b.name ?? ""),
        ),
        )
        .map((vendor) => ({
        value: vendor.id,
        label: vendor.name,
        })),
    );

  // ---------------------------------------------------
  // FILTERING & PAGINATION
  // ---------------------------------------------------

  const filteredItems = computed(() =>
    agingItems.value.filter((item) =>
      !agingFilter.value ||
      item.aging_bucket === agingFilter.value,
    ),
  );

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

  // ---------------------------------------------------
  // AGING SUMMARY
  // ---------------------------------------------------

  const totalOutstanding = computed(() =>
    Number(summary.value.total_outstanding || 0),
  );

  const statusCards = computed(() => {
  const countByBucket = (bucket) =>
        agingItems.value.filter(
        (item) => item.aging_bucket === bucket,
        ).length;

    return [
        {
        key: "not_due",
        value: "not_due",
        label: "Belum Jatuh Tempo",
        amount: Number(summary.value.not_due || 0),
        count: countByBucket("not_due"),
        },
        {
        key: "1_30_days",
        value: "1_30_days",
        label: "1–30 Hari",
        amount: Number(summary.value["1_30_days"] || 0),
        count: countByBucket("1_30_days"),
        },
        {
        key: "31_60_days",
        value: "31_60_days",
        label: "31–60 Hari",
        amount: Number(summary.value["31_60_days"] || 0),
        count: countByBucket("31_60_days"),
        },
        {
        key: "61_90_days",
        value: "61_90_days",
        label: "61–90 Hari",
        amount: Number(summary.value["61_90_days"] || 0),
        count: countByBucket("61_90_days"),
        },
        {
        key: "over_90_days",
        value: "over_90_days",
        label: "Lebih dari 90 Hari",
        amount: Number(summary.value.over_90_days || 0),
        count: countByBucket("over_90_days"),
        },
    ];
    });

  const agingOptions = [
    { key: "not_due", label: "Belum Jatuh Tempo" },
    { key: "1_30_days", label: "1–30 Hari" },
    { key: "31_60_days", label: "31–60 Hari" },
    { key: "61_90_days", label: "61–90 Hari" },
    { key: "over_90_days", label: "Lebih dari 90 Hari" },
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
  // FETCH AGING
  // ---------------------------------------------------

  async function fetchAging() {
    const requestId = ++requestSequence;

    loading.value = true;
    errorMessage.value = "";

    try {
      const result = await fetchAllPages((page) =>
        accountPayableService.getAging({
          as_of_date: asOfDate.value || undefined,
          vendor_id: vendorFilter.value || undefined,
          search: search.value.trim() || undefined,
          page,
          per_page: API_PER_PAGE,
        }),
      );

      if (requestId !== requestSequence) return;

      agingItems.value = result.rows;
      responseMeta.value = result.meta;
      summary.value = mergeSummary(result.meta);

      currentPage.value = 1;
    } catch (error) {
      if (requestId === requestSequence) {
        errorMessage.value = getErrorMessage(
          error,
          "Gagal memuat Aging Hutang.",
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
    fetchAging();
  }

  function handleVendorChange(vendorId) {
    vendorFilter.value = String(vendorId ?? "");
    currentPage.value = 1;
    fetchAging();
  }

  function handleDateChange(value) {
    asOfDate.value = value || "";
    currentPage.value = 1;
    fetchAging();
  }

  function handleAgingChange(value) {
    agingFilter.value = String(value ?? "");
    currentPage.value = 1;
  }

  function selectAging(bucket) {
    agingFilter.value =
      agingFilter.value === bucket ? "" : bucket;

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
      fetchAging(),
      fetchVendors(),
    ]);
  }

  function resetFilters() {
    search.value = "";
    vendorFilter.value = "";
    agingFilter.value = "";
    asOfDate.value = getLocalDate();
    currentPage.value = 1;

    fetchAging();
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
    agingItems,
    vendors,
    vendorMap,
    getVendorName,

    search,
    vendorFilter,
    asOfDate,
    agingFilter,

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
    responseMeta,
    totalOutstanding,

    statusCards,
    agingOptions,

    loading,
    masterLoading,
    errorMessage,
    masterErrorMessage,

    fetchAging,
    fetchVendors,
    refresh,

    handleSearch,
    handleVendorChange,
    handleDateChange,
    handleAgingChange,
    selectAging,

    changePage,
    changePerPage,
    resetFilters,
  };
}
