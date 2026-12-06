
import {
  computed,
  onMounted,
  onUnmounted,
  ref,
  watch,
} from "vue";

import accountReceivableService from "../../services/api/account-receivable.service";
import customerService from "../../services/api/customer.service";
import cashBankAccountService from "../../services/api/cash-bank-account.service";

const DEFAULT_PER_PAGE = 10;
const API_PER_PAGE = 100;

function getData(response) {
  return Array.isArray(response?.data) ? response.data : [];
}

function getErrorMessage(
  error,
  fallback = "Terjadi kesalahan saat memproses Penerimaan Customer.",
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
    rows.push(...getData(await fetchPage(page)));
  }

  return rows;
}

export function useArReceipts() {
  const receipts = ref([]);
  const customers = ref([]);
  const cashBankAccounts = ref([]);
  const invoices = ref([]);

  const search = ref("");
  const statusFilter = ref("");
  const currentPage = ref(1);
  const perPage = ref(DEFAULT_PER_PAGE);

  const loading = ref(false);
  const masterLoading = ref(false);
  const actionLoading = ref(false);
  const errorMessage = ref("");
  const masterErrorMessage = ref("");

  let requestSequence = 0;

  const customerMap = computed(() =>
    new Map(
      customers.value.map((item) => [Number(item.id), item]),
    ),
  );

  const cashBankAccountMap = computed(() =>
    new Map(
      cashBankAccounts.value.map((item) => [Number(item.id), item]),
    ),
  );

  const filteredReceipts = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    return receipts.value.filter((receipt) => {
      const customer = customerMap.value.get(
        Number(receipt.customer_id),
      );

      const account = cashBankAccountMap.value.get(
        Number(receipt.cash_bank_account_id),
      );

      const matchesSearch =
        !keyword ||
        [
          receipt.receipt_number,
          receipt.reference_number,
          receipt.payment_method,
          receipt.status,
          customer?.name,
          account?.account_name,
          account?.name,
        ].some((value) =>
          String(value ?? "").toLowerCase().includes(keyword),
        );

      const matchesStatus =
        !statusFilter.value ||
        receipt.status === statusFilter.value;

      return matchesSearch && matchesStatus;
    });
  });

  const totalItems = computed(
    () => filteredReceipts.value.length,
  );

  const totalPages = computed(() =>
    Math.max(1, Math.ceil(totalItems.value / perPage.value)),
  );

  const paginatedReceipts = computed(() => {
    const start =
      (currentPage.value - 1) * perPage.value;

    return filteredReceipts.value.slice(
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

  const totalReceiptAmount = computed(() =>
    receipts.value
        .filter((item) => item.status === "posted")
        .reduce(
        (sum, item) => sum + Number(item.amount || 0),
        0,
        ),
    );


  const draftCount = computed(() =>
    receipts.value.filter(
      (item) => item.status === "draft",
    ).length,
  );

  const postedCount = computed(() =>
    receipts.value.filter(
      (item) => item.status === "posted",
    ).length,
  );

  async function fetchReceipts({ throwOnError = false } = {}) {
    const requestId = ++requestSequence;

    loading.value = true;
    errorMessage.value = "";

    try {
      const rows = await fetchAllPages((page) =>
        accountReceivableService.getReceipts({
          page,
          per_page: API_PER_PAGE,
        }),
      );

      if (requestId === requestSequence) {
        receipts.value = rows;
      }
    } catch (error) {
      if (requestId === requestSequence) {
        errorMessage.value = getErrorMessage(
          error,
          "Gagal memuat daftar Penerimaan Customer.",
        );
      }

      if (throwOnError) {
        throw error;
      }

      return null;

    } finally {
      if (requestId === requestSequence) {
        loading.value = false;
      }
    }
  }

  async function fetchMasterData() {
    masterLoading.value = true;
    masterErrorMessage.value = "";

    try {
      const [
        customerResponse,
        accountResponse,
      ] = await Promise.all([
        fetchAllPages((page) =>
          customerService.getCustomers({
            page,
            per_page: API_PER_PAGE,
          }),
        ),

        fetchAllPages((page) =>
          cashBankAccountService.getCashBankAccounts({
            page,
            per_page: API_PER_PAGE,
          }),
        ),
      ]);

      customers.value = customerResponse;
      cashBankAccounts.value = accountResponse;
    } catch (error) {
      masterErrorMessage.value = getErrorMessage(
        error,
        "Gagal memuat data Customer atau Akun Kas/Bank.",
      );
    } finally {
      masterLoading.value = false;
    }
  }

  async function refresh() {
    await Promise.all([
      fetchReceipts(),
      fetchMasterData(),
    ]);
  }

  async function fetchReceipt(id) {
    errorMessage.value = "";

    try {
      return await accountReceivableService.getReceipt(id);
    } catch (error) {
      errorMessage.value = getErrorMessage(
        error,
        "Gagal memuat detail Penerimaan Customer.",
      );

      throw error;
    }
  }

  async function fetchPostedInvoices(customerId) {
    if (!customerId) {
      invoices.value = [];
      return [];
    }

    try {
      const rows = await fetchAllPages((page) =>
        accountReceivableService.getInvoices({
          page,
          per_page: API_PER_PAGE,
          customer_id: customerId,
          status: "posted",
        }),
      );

      invoices.value = rows.filter(
        (invoice) =>
          invoice.status === "posted" &&
          Number(invoice.customer_id) === Number(customerId),
      );

      return invoices.value;
    } catch (error) {
      errorMessage.value = getErrorMessage(
        error,
        "Gagal memuat invoice customer.",
      );

      throw error;
    }
  }

  async function runAction(action, fallbackMessage) {
    actionLoading.value = true;
    errorMessage.value = "";

    try {
      return await action();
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

  const createReceipt = (payload) =>
    runAction(
      () => accountReceivableService.createReceipt(payload),
      "Gagal membuat Penerimaan Customer.",
    );

  const updateReceipt = (id, payload) =>
    runAction(
      () => accountReceivableService.updateReceipt(id, payload),
      "Gagal memperbarui Penerimaan Customer.",
    );

  const deleteReceipt = (id) =>
    runAction(
      () => accountReceivableService.deleteReceipt(id),
      "Gagal menghapus Penerimaan Customer.",
    );

  const postReceipt = (id) =>
    runAction(
      () => accountReceivableService.postReceipt(id),
      "Gagal melakukan posting Penerimaan Customer.",
    );

  async function runAllocationAction(
    action,
    fallbackMessage,
  ) {
    actionLoading.value = true;
    errorMessage.value = "";

    try {
      const response = await action();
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

  const createAllocation = (receiptId, payload) =>
    runAllocationAction(
      () =>
        accountReceivableService.createReceiptAllocation(
          receiptId,
          payload,
        ),
      "Gagal membuat alokasi invoice.",
    );

  const updateAllocation = (
    receiptId,
    allocationId,
    payload,
  ) =>
    runAllocationAction(
      () =>
        accountReceivableService.updateReceiptAllocation(
          receiptId,
          allocationId,
          payload,
        ),
      "Gagal memperbarui alokasi invoice.",
    );

  const deleteAllocation = (
    receiptId,
    allocationId,
  ) =>
    runAllocationAction(
      () =>
        accountReceivableService.deleteReceiptAllocation(
          receiptId,
          allocationId,
        ),
      "Gagal menghapus alokasi invoice.",
    );

  function changePage(value) {
    const next = Number(value);

    if (
      Number.isInteger(next) &&
      next >= 1 &&
      next <= totalPages.value
    ) {
      currentPage.value = next;
    }
  }

  function changePerPage(value) {
    const next = Number(value);

    if (Number.isInteger(next) && next > 0) {
      perPage.value = next;
      currentPage.value = 1;
    }
  }

  function resetFilters() {
    search.value = "";
    statusFilter.value = "";
    currentPage.value = 1;
  }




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

  onMounted(refresh);

  onUnmounted(() => {
    requestSequence += 1;
  });

  return {
    receipts,
    customers,
    cashBankAccounts,
    invoices,

    customerMap,
    cashBankAccountMap,

    search,
    statusFilter,
    currentPage,
    perPage,

    totalItems,
    totalPages,
    firstItem,
    lastItem,

    totalReceiptAmount,
    draftCount,
    postedCount,

    filteredReceipts,
    paginatedReceipts,

    loading,
    masterLoading,
    actionLoading,

    errorMessage,
    masterErrorMessage,

    fetchReceipts,
    fetchMasterData,
    fetchReceipt,
    fetchPostedInvoices,
    refresh,

    createReceipt,
    updateReceipt,
    deleteReceipt,
    postReceipt,

    createAllocation,
    updateAllocation,
    deleteAllocation,

    changePage,
    changePerPage,
    resetFilters,
  };
}
