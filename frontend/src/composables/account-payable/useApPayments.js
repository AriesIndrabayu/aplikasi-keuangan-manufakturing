import { computed, onMounted, onUnmounted, ref, watch } from "vue";

import accountPayableService from "../../services/api/account-payable.service";
import vendorService from "../../services/api/vendor.service";
import cashBankAccountService from "../../services/api/cash-bank-account.service";

const DEFAULT_PER_PAGE = 10;
const API_PER_PAGE = 100;

const getData = (response) =>
  response?.data?.data ?? response?.data ?? response;

const getErrorMessage = (error, fallback = "Terjadi kesalahan.") =>
  error?.response?.data?.error?.message ||
  error?.response?.data?.message ||
  error?.message ||
  fallback;

const fetchAllPages = async (fetchFunction, params = {}) => {
  const firstResponse = await fetchFunction({
    ...params,
    page: 1,
    per_page: API_PER_PAGE,
  });

  const firstData = getData(firstResponse);
  const items = Array.isArray(firstData) ? [...firstData] : [];

  const lastPage =
    firstResponse?.meta?.pagination?.last_page ??
    firstResponse?.meta?.last_page ??
    1;

  if (lastPage > 1) {
    const remainingPages = await Promise.all(
      Array.from({ length: lastPage - 1 }, (_, index) =>
        fetchFunction({
          ...params,
          page: index + 2,
          per_page: API_PER_PAGE,
        }),
      ),
    );

    remainingPages.forEach((response) => {
      const pageData = getData(response);

      if (Array.isArray(pageData)) {
        items.push(...pageData);
      }
    });
  }

  return items;
};

const toNumber = (value) => {
  const number = Number(value);
  return Number.isFinite(number) ? number : 0;
};

const createEmptyFilters = () => ({
  search: "",
  status: "",
  vendor: "",
  dateFrom: "",
  dateTo: "",
});

export function useApPayments() {
  // =========================================================
  // STATE
  // =========================================================

  const payments = ref([]);
  const vendors = ref([]);
  const cashBankAccounts = ref([]);
  const candidateBills = ref([]);

  const selectedPayment = ref(null);

  const filters = ref(createEmptyFilters());

  const currentPage = ref(1);
  const perPage = ref(DEFAULT_PER_PAGE);

  const loading = ref(false);
  const masterLoading = ref(false);
  const detailLoading = ref(false);
  const submitting = ref(false);
  const deleting = ref(false);
  const posting = ref(false);
  const allocationSubmitting = ref(false);
  const allocationDeleting = ref(false);

  const errorMessage = ref("");
  const masterErrorMessage = ref("");
  const detailErrorMessage = ref("");
  const allocationErrorMessage = ref("");

  let requestSequence = 0;
  let detailRequestSequence = 0;
  let billsRequestSequence = 0;
  let searchDebounce = null;

  // =========================================================
  // COMPUTED
  // =========================================================

  const vendorMap = computed(
    () => new Map(vendors.value.map((vendor) => [vendor.id, vendor])),
  );

  const getVendorName = (payment) =>
    payment?.vendor?.name ||
    vendorMap.value.get(payment?.vendor_id)?.name ||
    "-";

  const filteredPayments = computed(() => {
    let result = [...payments.value];

    const keyword = filters.value.search.trim().toLowerCase();

    if (keyword) {
      result = result.filter((payment) => {
        const searchable = [
          payment.payment_number,
          payment.reference_number,
          getVendorName(payment),
          payment.payment_method,
        ]
          .filter(Boolean)
          .join(" ")
          .toLowerCase();

        return searchable.includes(keyword);
      });
    }

    if (filters.value.status) {
      result = result.filter(
        (payment) => payment.status === filters.value.status,
      );
    }

    if (filters.value.vendor) {
      result = result.filter(
        (payment) =>
          String(payment.vendor_id) === String(filters.value.vendor),
      );
    }

    if (filters.value.dateFrom) {
      result = result.filter(
        (payment) => payment.payment_date >= filters.value.dateFrom,
      );
    }

    if (filters.value.dateTo) {
      result = result.filter(
        (payment) => payment.payment_date <= filters.value.dateTo,
      );
    }

    return result;
  });

  const totalItems = computed(() => filteredPayments.value.length);

  const totalPages = computed(() =>
    Math.max(1, Math.ceil(totalItems.value / perPage.value)),
  );

  const paginatedPayments = computed(() => {
    const start = (currentPage.value - 1) * perPage.value;

    return filteredPayments.value.slice(
      start,
      start + perPage.value,
    );
  });

  const firstItem = computed(() =>
    totalItems.value === 0
      ? 0
      : (currentPage.value - 1) * perPage.value + 1,
  );

  const lastItem = computed(() =>
    Math.min(currentPage.value * perPage.value, totalItems.value),
  );

  const vendorOptions = computed(() =>
    vendors.value.map((vendor) => ({
      value: vendor.id,
      label: `${vendor.code} - ${vendor.name}`,
    })),
  );

  const accountOptions = computed(() =>
    cashBankAccounts.value.map((account) => ({
      value: account.id,
      label: `${account.code} - ${account.name}`,
    })),
  );

  const allocatedTotal = computed(() =>
    (selectedPayment.value?.allocations || []).reduce(
      (total, allocation) =>
        total + toNumber(allocation.allocated_amount),
      0,
    ),
  );

  const paymentAmount = computed(() =>
    toNumber(selectedPayment.value?.amount),
  );

  const remainingAmount = computed(() =>
    Math.max(0, paymentAmount.value - allocatedTotal.value),
  );

  const allocationProgress = computed(() =>
    paymentAmount.value > 0
      ? Math.min(100, (allocatedTotal.value / paymentAmount.value) * 100)
      : 0,
  );

  const canPostSelectedPayment = computed(
    () =>
      selectedPayment.value?.status === "draft" &&
      (selectedPayment.value?.allocations || []).length > 0 &&
      allocatedTotal.value === paymentAmount.value,
  );

  const availableBills = computed(() => {
    const allocatedBillIds = new Set(
      (selectedPayment.value?.allocations || []).map(
        (allocation) => Number(allocation.ap_bill_id),
      ),
    );

    return candidateBills.value.filter(
      (bill) => !allocatedBillIds.has(Number(bill.id)),
    );
  });

  // =========================================================
  // MASTER DATA
  // =========================================================

  const fetchVendors = async () => {
    const result = await fetchAllPages(vendorService.getVendors);

    vendors.value = result.filter(
      (vendor) =>
        vendor.is_active === true &&
        ["local", "import"].includes(vendor.vendor_type),
    );
  };

  const fetchCashBankAccounts = async () => {
    const result = await fetchAllPages(
      cashBankAccountService.getCashBankAccounts,
    );

    cashBankAccounts.value = result.filter(
      (account) =>
        account.is_active === true &&
        ["cash", "bank"].includes(account.account_category),
    );
  };

  const fetchMasterData = async () => {
    masterLoading.value = true;
    masterErrorMessage.value = "";

    try {
      await Promise.all([
        fetchVendors(),
        fetchCashBankAccounts(),
      ]);
    } catch (error) {
      masterErrorMessage.value = getErrorMessage(
        error,
        "Gagal mengambil data supplier atau rekening kas/bank.",
      );
    } finally {
      masterLoading.value = false;
    }
  };

  // =========================================================
  // PAYMENT LIST
  // =========================================================

  const fetchPayments = async () => {
    const sequence = ++requestSequence;

    loading.value = true;
    errorMessage.value = "";

    try {
      const result = await fetchAllPages(
        accountPayableService.getPayments,
      );

      if (sequence !== requestSequence) return;

      payments.value = result;
    } catch (error) {
      if (sequence !== requestSequence) return;

      errorMessage.value = getErrorMessage(
        error,
        "Gagal mengambil data pembayaran supplier.",
      );
    } finally {
      if (sequence === requestSequence) {
        loading.value = false;
      }
    }
  };

  const refreshPayments = async () => {
    await Promise.all([
      fetchPayments(),
      fetchMasterData(),
    ]);
  };

  // =========================================================
  // PAYMENT DETAIL
  // =========================================================

  const fetchPaymentDetail = async (paymentId) => {
    const sequence = ++detailRequestSequence;

    detailLoading.value = true;
    detailErrorMessage.value = "";
    allocationErrorMessage.value = "";

    try {
      const response = await accountPayableService.getPayment(paymentId);

      if (sequence !== detailRequestSequence) return null;

      const payment = getData(response);

      selectedPayment.value = payment;

      return payment;
    } catch (error) {
      if (sequence !== detailRequestSequence) return null;

      detailErrorMessage.value = getErrorMessage(
        error,
        "Gagal mengambil detail pembayaran.",
      );

      return null;
    } finally {
      if (sequence === detailRequestSequence) {
        detailLoading.value = false;
      }
    }
  };

  const clearSelection = () => {
    detailRequestSequence++;
    billsRequestSequence++;

    selectedPayment.value = null;
    candidateBills.value = [];

    detailLoading.value = false;
    detailErrorMessage.value = "";
    allocationErrorMessage.value = "";
  };

  // =========================================================
  // CANDIDATE AP BILLS
  // =========================================================

  const fetchCandidateBills = async (vendorId) => {
    const sequence = ++billsRequestSequence;

    candidateBills.value = [];
    allocationErrorMessage.value = "";

    if (!vendorId) return;

    try {
      const result = await fetchAllPages(
        accountPayableService.getBills,
        {
          status: "posted",
          vendor_id: vendorId,
        },
      );

      if (sequence !== billsRequestSequence) return;

      candidateBills.value = result.filter(
        (bill) =>
          bill.status === "posted" &&
          String(bill.vendor_id) === String(vendorId),
      );
    } catch (error) {
      if (sequence !== billsRequestSequence) return;

      allocationErrorMessage.value = getErrorMessage(
        error,
        "Gagal mengambil daftar tagihan supplier.",
      );
    }
  };

  // =========================================================
  // PAYMENT CRUD
  // =========================================================

  const createPayment = async (payload) => {
    submitting.value = true;
    errorMessage.value = "";

    try {
      const response = await accountPayableService.createPayment(payload);

      await fetchPayments();

      return getData(response);
    } catch (error) {
      errorMessage.value = getErrorMessage(
        error,
        "Gagal membuat pembayaran supplier.",
      );

      throw error;
    } finally {
      submitting.value = false;
    }
  };

  const updatePayment = async (paymentId, payload) => {
    submitting.value = true;
    errorMessage.value = "";

    try {
      const response = await accountPayableService.updatePayment(
        paymentId,
        payload,
      );

      await fetchPayments();
      await fetchPaymentDetail(paymentId);

      return getData(response);
    } catch (error) {
      errorMessage.value = getErrorMessage(
        error,
        "Gagal memperbarui pembayaran supplier.",
      );

      throw error;
    } finally {
      submitting.value = false;
    }
  };

  const deletePayment = async (paymentId) => {
    deleting.value = true;
    errorMessage.value = "";

    try {
      await accountPayableService.deletePayment(paymentId);

      if (selectedPayment.value?.id === paymentId) {
        clearSelection();
      }

      await fetchPayments();

      return true;
    } catch (error) {
      errorMessage.value = getErrorMessage(
        error,
        "Gagal menghapus pembayaran supplier.",
      );

      throw error;
    } finally {
      deleting.value = false;
    }
  };

  const postPayment = async (paymentId) => {
    posting.value = true;
    errorMessage.value = "";

    try {
      const response = await accountPayableService.postPayment(paymentId);

      await fetchPayments();

      if (selectedPayment.value?.id === paymentId) {
        await fetchPaymentDetail(paymentId);
      }

      return getData(response);
    } catch (error) {
      errorMessage.value = getErrorMessage(
        error,
        "Gagal melakukan posting pembayaran.",
      );

      throw error;
    } finally {
      posting.value = false;
    }
  };

  // =========================================================
  // PAYMENT ALLOCATIONS
  // =========================================================

  const refreshAllocationData = async (paymentId) => {
    await Promise.all([
      fetchPaymentDetail(paymentId),
      fetchPayments(),
    ]);
  };

  const createAllocation = async (paymentId, payload) => {
    allocationSubmitting.value = true;
    allocationErrorMessage.value = "";

    try {
      const response =
        await accountPayableService.createPaymentAllocation(
          paymentId,
          payload,
        );

      await refreshAllocationData(paymentId);

      return getData(response);
    } catch (error) {
      allocationErrorMessage.value = getErrorMessage(
        error,
        "Gagal membuat alokasi pembayaran.",
      );

      throw error;
    } finally {
      allocationSubmitting.value = false;
    }
  };

  const updateAllocation = async (
    paymentId,
    allocationId,
    payload,
  ) => {
    allocationSubmitting.value = true;
    allocationErrorMessage.value = "";

    try {
      const response =
        await accountPayableService.updatePaymentAllocation(
          paymentId,
          allocationId,
          payload,
        );

      await refreshAllocationData(paymentId);

      return getData(response);
    } catch (error) {
      allocationErrorMessage.value = getErrorMessage(
        error,
        "Gagal memperbarui alokasi pembayaran.",
      );

      throw error;
    } finally {
      allocationSubmitting.value = false;
    }
  };

  const deleteAllocation = async (paymentId, allocationId) => {
    allocationDeleting.value = true;
    allocationErrorMessage.value = "";

    try {
      await accountPayableService.deletePaymentAllocation(
        paymentId,
        allocationId,
      );

      await refreshAllocationData(paymentId);

      return true;
    } catch (error) {
      allocationErrorMessage.value = getErrorMessage(
        error,
        "Gagal menghapus alokasi pembayaran.",
      );

      throw error;
    } finally {
      allocationDeleting.value = false;
    }
  };

  // =========================================================
  // FILTER & PAGINATION
  // =========================================================

  const resetFilters = () => {
    filters.value = createEmptyFilters();
    currentPage.value = 1;
  };

  const setPage = (page) => {
    currentPage.value = Math.min(
      Math.max(1, page),
      totalPages.value,
    );
  };

  const setPerPage = (value) => {
    perPage.value = Number(value) || DEFAULT_PER_PAGE;
    currentPage.value = 1;
  };

  watch(
    filters,
    () => {
      currentPage.value = 1;
    },
    { deep: true },
  );

  watch(
    totalPages,
    (value) => {
      if (currentPage.value > value) {
        currentPage.value = value;
      }
    },
  );

  onMounted(refreshPayments);

  onUnmounted(() => {
    requestSequence++;
    detailRequestSequence++;
    billsRequestSequence++;

    if (searchDebounce) {
      clearTimeout(searchDebounce);
    }
  });

  // =========================================================
  // RETURN
  // =========================================================

  return {
    payments,
    vendors,
    cashBankAccounts,
    candidateBills,
    selectedPayment,

    filters,
    currentPage,
    perPage,

    loading,
    masterLoading,
    detailLoading,
    submitting,
    deleting,
    posting,
    allocationSubmitting,
    allocationDeleting,

    errorMessage,
    masterErrorMessage,
    detailErrorMessage,
    allocationErrorMessage,

    filteredPayments,
    paginatedPayments,
    totalItems,
    totalPages,
    firstItem,
    lastItem,

    vendorOptions,
    accountOptions,
    getVendorName,

    allocatedTotal,
    paymentAmount,
    remainingAmount,
    allocationProgress,
    canPostSelectedPayment,
    availableBills,

    fetchPayments,
    fetchMasterData,
    refreshPayments,
    fetchPaymentDetail,
    fetchCandidateBills,
    clearSelection,

    createPayment,
    updatePayment,
    deletePayment,
    postPayment,

    createAllocation,
    updateAllocation,
    deleteAllocation,

    resetFilters,
    setPage,
    setPerPage,
  };
}