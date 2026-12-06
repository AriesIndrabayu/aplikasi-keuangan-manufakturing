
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
  fallback = "Terjadi kesalahan saat memproses Aging Piutang.",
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
    total_invoice: 0,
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

export function useArAging() {
  // ---------------------------------------------------
  // STATE
  // ---------------------------------------------------

  const agingItems = ref([]);
  const customers = ref([]);

  const search = ref("");
  const agingBucketFilter = ref("");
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

  const filteredItems = computed(() => {
    return agingItems.value.filter((item) => {
      return (
        !agingBucketFilter.value ||
        item.aging_bucket === agingBucketFilter.value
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

  const customerOptions = computed(() =>
    [...customers.value].sort((a, b) =>
      String(a.name ?? "").localeCompare(
        String(b.name ?? ""),
      ),
    ),
  );

  const totalOutstanding = computed(() =>
    Number(summary.value.total_outstanding || 0),
  );

  const agingBuckets = computed(() => [
    {
      key: "not_due",
      label: "Belum Jatuh Tempo",
      amount: Number(summary.value.not_due || 0),
      color: "success",
    },
    {
      key: "1_30_days",
      label: "1–30 Hari",
      amount: Number(summary.value["1_30_days"] || 0),
      color: "warning",
    },
    {
      key: "31_60_days",
      label: "31–60 Hari",
      amount: Number(summary.value["31_60_days"] || 0),
      color: "orange",
    },
    {
      key: "61_90_days",
      label: "61–90 Hari",
      amount: Number(summary.value["61_90_days"] || 0),
      color: "danger",
    },
    {
      key: "over_90_days",
      label: "Lebih dari 90 Hari",
      amount: Number(summary.value.over_90_days || 0),
      color: "dark",
    },
  ]);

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
  // FETCH AGING ALL CUSTOMERS
  // ---------------------------------------------------

  async function fetchAging() {
    const requestId = ++requestSequence;

    loading.value = true;
    errorMessage.value = "";

    try {
      const result = await fetchAllPages((page) =>
        accountReceivableService.getAging({
          as_of_date: asOfDate.value,
          search: search.value.trim() || undefined,
          page,
          per_page: API_PER_PAGE,
        }),
      );

      if (requestId !== requestSequence) return;

      agingItems.value = result.rows;
      responseMeta.value = result.meta;
      summary.value = mergeSummary(result.meta);
      customerFilter.value = "";
      currentPage.value = 1;
    } catch (error) {
      if (requestId === requestSequence) {
        errorMessage.value = getErrorMessage(
          error,
          "Gagal memuat Aging Piutang.",
        );
      }
    } finally {
      if (requestId === requestSequence) {
        loading.value = false;
      }
    }
  }

  // ---------------------------------------------------
  // FETCH AGING ONE CUSTOMER
  // ---------------------------------------------------

  async function fetchCustomerAging(
    customerId = customerFilter.value,
  ) {
    const normalizedCustomerId =
      String(customerId ?? "").trim();

    if (!normalizedCustomerId) {
      await fetchAging();
      return;
    }

    const requestId = ++requestSequence;

    loading.value = true;
    errorMessage.value = "";

    try {
      const result = await fetchAllPages((page) =>
        accountReceivableService.getCustomerAging(
          normalizedCustomerId,
          {
            as_of_date: asOfDate.value,
            search: search.value.trim() || undefined,
            page,
            per_page: API_PER_PAGE,
          },
        ),
      );

      if (requestId !== requestSequence) return;

      agingItems.value = result.rows;
      responseMeta.value = result.meta;
      summary.value = mergeSummary(result.meta);
      customerFilter.value = normalizedCustomerId;
      currentPage.value = 1;
    } catch (error) {
      if (requestId === requestSequence) {
        errorMessage.value = getErrorMessage(
          error,
          "Gagal memuat Aging Customer.",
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

  async function fetchCurrentAging() {
    if (customerFilter.value) {
      await fetchCustomerAging(customerFilter.value);
    } else {
      await fetchAging();
    }
  }

  async function refresh() {
    await Promise.all([
      fetchCurrentAging(),
      fetchCustomers(),
    ]);
  }

  // ---------------------------------------------------
  // FILTER & PAGINATION
  // ---------------------------------------------------

  function handleSearch() {
    currentPage.value = 1;
    fetchCurrentAging();
  }

  function handleAsOfDateChange() {
    currentPage.value = 1;
    fetchCurrentAging();
  }

  function handleCustomerChange(customerId) {
    customerFilter.value = String(customerId ?? "");
    currentPage.value = 1;

    if (customerFilter.value) {
      fetchCustomerAging(customerFilter.value);
    } else {
      fetchAging();
    }
  }

  function selectAgingBucket(bucket) {
    agingBucketFilter.value =
      agingBucketFilter.value === bucket ? "" : bucket;

    currentPage.value = 1;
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

  function resetFilters() {
    search.value = "";
    agingBucketFilter.value = "";
    customerFilter.value = "";
    asOfDate.value = getTodayLocal();
    currentPage.value = 1;

    fetchAging();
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
    agingItems,
    customers,
    customerMap,
    getCustomerName,

    search,
    agingBucketFilter,
    customerFilter,
    asOfDate,

    currentPage,
    perPage,
    totalItems,
    totalPages,
    firstItem,
    lastItem,

    filteredItems,
    paginatedItems,
    customerOptions,

    summary,
    responseMeta,
    totalOutstanding,
    agingBuckets,

    loading,
    masterLoading,
    errorMessage,
    masterErrorMessage,

    fetchAging,
    fetchCustomerAging,
    fetchCurrentAging,
    fetchCustomers,
    refresh,

    handleSearch,
    handleAsOfDateChange,
    handleCustomerChange,
    selectAgingBucket,

    changePage,
    changePerPage,
    resetFilters,
  };
}
