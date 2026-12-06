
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
  fallback = "Terjadi kesalahan saat memproses Outstanding Piutang.",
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
    unpaid_invoice_count: 0,
  };
}

function mergeSummary(meta, rows) {
  const result = {
    ...createEmptySummary(),
    ...(meta?.summary || {}),
  };

  // Customer endpoint summary does not currently include status buckets.
  // Derive these aggregates from the complete fetched row set.
  const summaryFields = [
    "not_due_invoice_count",
    "due_today_invoice_count",
    "overdue_invoice_count",
    "not_due_amount",
    "due_today_amount",
    "overdue_amount",
  ];

  const hasStatusSummary = summaryFields.every(
    (field) => Object.hasOwn(meta?.summary || {}, field),
  );

  if (!hasStatusSummary) {
    const buckets = {
      not_due: { count: 0, amount: 0 },
      due_today: { count: 0, amount: 0 },
      overdue: { count: 0, amount: 0 },
    };

    rows.forEach((item) => {
      const bucket = buckets[item.due_status];

      if (!bucket) return;

      bucket.count += 1;
      bucket.amount += Number(item.outstanding_amount || 0);
    });

    result.not_due_invoice_count = buckets.not_due.count;
    result.due_today_invoice_count = buckets.due_today.count;
    result.overdue_invoice_count = buckets.overdue.count;

    result.not_due_amount = buckets.not_due.amount.toFixed(2);
    result.due_today_amount = buckets.due_today.amount.toFixed(2);
    result.overdue_amount = buckets.overdue.amount.toFixed(2);
  }

  return result;
}

// =====================================================
// COMPOSABLE
// =====================================================

export function useArOutstanding() {
  // ---------------------------------------------------
  // STATE
  // ---------------------------------------------------

  const outstandingItems = ref([]);
  const customers = ref([]);

  const search = ref("");
  const statusFilter = ref("");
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

  // Invoice detail modal state
  const showInvoiceDetail = ref(false);
  const detailLoading = ref(false);
  const detailErrorMessage = ref("");
  const invoiceOutstanding = ref(null);
  const selectedInvoice = ref(null);

  let requestSequence = 0;
  let detailRequestSequence = 0;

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
    const keyword = search.value.trim().toLowerCase();

    return outstandingItems.value.filter((item) => {
      const customerName = getCustomerName(item);

      const matchesSearch =
        !keyword ||
        [
          item.invoice_number,
          item.invoice_id,
          item.customer_id,
          customerName,
          item.invoice_date,
          item.due_date,
          item.due_status,
          item.days_overdue,
        ].some((value) =>
          String(value ?? "").toLowerCase().includes(keyword),
        );

      const matchesStatus =
        !statusFilter.value ||
        item.due_status === statusFilter.value;

      const matchesCustomer =
        !customerFilter.value ||
        Number(item.customer_id) === Number(customerFilter.value);

      return matchesSearch && matchesStatus && matchesCustomer;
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

  // Load all customers so the selector remains usable.
  const customerOptions = computed(() =>
    [...customers.value].sort((a, b) =>
      String(a.name ?? "").localeCompare(
        String(b.name ?? ""),
      ),
    ),
  );

  const totalOutstanding = computed(() =>
    Number(summary.value.total_outstanding_amount || 0),
  );

  const totalInvoiceAmount = computed(() =>
    Number(summary.value.total_invoice_amount || 0),
  );

  const totalAllocated = computed(() =>
    Number(summary.value.total_allocated_amount || 0),
  );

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
  // FETCH OUTSTANDING ALL CUSTOMERS
  // ---------------------------------------------------

  async function fetchOutstanding() {
    const requestId = ++requestSequence;

    loading.value = true;
    errorMessage.value = "";

    try {
      const result = await fetchAllPages((page) =>
        accountReceivableService.getOutstanding({
          as_of_date: asOfDate.value,
          page,
          per_page: API_PER_PAGE,
        }),
      );

      if (requestId !== requestSequence) return;

      outstandingItems.value = result.rows;
      responseMeta.value = result.meta;

      summary.value = mergeSummary(
        result.meta,
        result.rows,
      );

      customerFilter.value = "";
      currentPage.value = 1;
    } catch (error) {
      if (requestId === requestSequence) {
        errorMessage.value = getErrorMessage(
          error,
          "Gagal memuat Outstanding Piutang.",
        );
      }
    } finally {
      if (requestId === requestSequence) {
        loading.value = false;
      }
    }
  }

  // ---------------------------------------------------
  // FETCH OUTSTANDING ONE CUSTOMER
  // ---------------------------------------------------

  async function fetchCustomerOutstanding(
    customerId = customerFilter.value,
  ) {
    const normalizedCustomerId =
      String(customerId ?? "").trim();

    if (!normalizedCustomerId) {
      await fetchOutstanding();
      return;
    }

    const requestId = ++requestSequence;

    loading.value = true;
    errorMessage.value = "";

    try {
      const result = await fetchAllPages((page) =>
        accountReceivableService.getCustomerOutstanding(
          normalizedCustomerId,
          {
            as_of_date: asOfDate.value,
            page,
            per_page: API_PER_PAGE,
          },
        ),
      );

      if (requestId !== requestSequence) return;

      outstandingItems.value = result.rows;
      responseMeta.value = result.meta;

      summary.value = mergeSummary(
        result.meta,
        result.rows,
      );

      customerFilter.value = normalizedCustomerId;
      currentPage.value = 1;
    } catch (error) {
      if (requestId === requestSequence) {
        errorMessage.value = getErrorMessage(
          error,
          "Gagal memuat Outstanding Customer.",
        );
      }
    } finally {
      if (requestId === requestSequence) {
        loading.value = false;
      }
    }
  }

  // ---------------------------------------------------
  // FETCH OUTSTANDING ONE INVOICE
  // ---------------------------------------------------

  async function fetchInvoiceOutstanding(
    invoiceId,
    invoiceRow = null,
  ) {
    if (!invoiceId) return;

    const requestId = ++detailRequestSequence;

    selectedInvoice.value =
      invoiceRow || { invoice_id: invoiceId };

    invoiceOutstanding.value = null;
    detailErrorMessage.value = "";
    showInvoiceDetail.value = true;
    detailLoading.value = true;

    try {
      const response =
        await accountReceivableService.getInvoiceOutstanding(
          invoiceId,
        );

      if (requestId !== detailRequestSequence) return;

      // Endpoint invoice returns one object, not an array.
      invoiceOutstanding.value = response?.data ?? null;

      if (!invoiceOutstanding.value) {
        detailErrorMessage.value =
          "Data outstanding invoice tidak ditemukan.";
      }
    } catch (error) {
      if (requestId === detailRequestSequence) {
        detailErrorMessage.value = getErrorMessage(
          error,
          "Gagal memuat detail Outstanding Invoice.",
        );
      }
    } finally {
      if (requestId === detailRequestSequence) {
        detailLoading.value = false;
      }
    }
  }

  function closeInvoiceDetail() {
    detailRequestSequence += 1;

    showInvoiceDetail.value = false;
    detailLoading.value = false;
    detailErrorMessage.value = "";
    invoiceOutstanding.value = null;
    selectedInvoice.value = null;
  }

  // ---------------------------------------------------
  // FETCH CURRENT SCOPE
  // ---------------------------------------------------

  async function fetchCurrentOutstanding() {
    if (customerFilter.value) {
      await fetchCustomerOutstanding(
        customerFilter.value,
      );
    } else {
      await fetchOutstanding();
    }
  }

  async function refresh() {
    await Promise.all([
      fetchCurrentOutstanding(),
      fetchCustomers(),
    ]);
  }

  // ---------------------------------------------------
  // FILTER & PAGINATION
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

  function resetFilters() {
    search.value = "";
    statusFilter.value = "";
    customerFilter.value = "";
    asOfDate.value = getTodayLocal();
    currentPage.value = 1;

    fetchOutstanding();
  }

  // ---------------------------------------------------
  // WATCHERS
  // ---------------------------------------------------

  watch(
    [search, statusFilter],
    () => {
      currentPage.value = 1;
    },
  );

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
    detailRequestSequence += 1;
  });

  // ---------------------------------------------------
  // RETURN
  // ---------------------------------------------------

  return {
    outstandingItems,
    customers,
    customerMap,
    getCustomerName,

    search,
    statusFilter,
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
    totalInvoiceAmount,
    totalAllocated,

    loading,
    masterLoading,
    errorMessage,
    masterErrorMessage,

    showInvoiceDetail,
    detailLoading,
    detailErrorMessage,
    invoiceOutstanding,
    selectedInvoice,

    fetchOutstanding,
    fetchCustomerOutstanding,
    fetchInvoiceOutstanding,
    fetchCurrentOutstanding,
    fetchCustomers,
    refresh,
    closeInvoiceDetail,

    changePage,
    changePerPage,
    resetFilters,
  };
}
