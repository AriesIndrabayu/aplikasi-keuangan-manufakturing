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

import accountService from
  "../../services/api/account.service";

const DEFAULT_PER_PAGE = 10;
const API_PER_PAGE = 100;

/**
 * Mengambil data dari response API.
 */
function getData(response) {
  if (Array.isArray(response?.data)) {
    return response.data;
  }

  if (Array.isArray(response?.data?.data)) {
    return response.data.data;
  }

  return [];
}

/**
 * Mengambil pesan error dari response API.
 */
function getErrorMessage(error, fallback) {
  return (
    error?.response?.data?.message ||
    error?.message ||
    fallback
  );
}

/**
 * Mengambil seluruh halaman data dari API.
 */
async function fetchAllPages(fetchFunction, params = {}) {
  const firstResponse = await fetchFunction({
    ...params,
    page: 1,
    per_page: API_PER_PAGE,
  });

  const firstData = getData(firstResponse);
  const pagination = firstResponse?.meta?.pagination;

  const lastPage = Math.max(
    1,
    Number(pagination?.last_page || 1)
  );

  if (lastPage === 1) {
    return firstData;
  }

  const remainingRequests = [];

  for (let page = 2; page <= lastPage; page++) {
    remainingRequests.push(
      fetchFunction({
        ...params,
        page,
        per_page: API_PER_PAGE,
      })
    );
  }

  const remainingResponses = await Promise.all(
    remainingRequests
  );

  return [
    ...firstData,
    ...remainingResponses.flatMap(getData),
  ];
}

/**
 * Membuat struktur summary kosong.
 */
function createEmptySummary() {
  return {
    total_bills: 0,
    total_amount: 0,
    total_draft: 0,
    total_posted: 0,
  };
}

// =====================================================
// STATE MANAGEMENT
// =====================================================
export function useApBills() {
// Data utama
const bills = ref([]);
const vendors = ref([]);
const accounts = ref([]);

// Form dan detail tagihan
const selectedBill = ref(null);
const billDetails = ref([]);

// Filter
const search = ref("");
const statusFilter = ref("");
const vendorFilter = ref("");
const dateFrom = ref("");
const dateTo = ref("");

// Pagination
const currentPage = ref(1);
const perPage = ref(DEFAULT_PER_PAGE);

// Loading state
const loading = ref(false);
const masterLoading = ref(false);
const submitting = ref(false);
const deleting = ref(false);
const posting = ref(false);

// Error handling
const errorMessage = ref("");
const masterErrorMessage = ref("");

// Request control
let requestSequence = 0;
let detailRequestSequence = 0;
let searchDebounce = null;

// =====================================================
// COMPUTED PROPERTIES
// =====================================================

// Pemetaan supplier berdasarkan ID
const vendorMap = computed(() => {
  return new Map(
    vendors.value.map((vendor) => [
      Number(vendor.id),
      vendor,
    ])
  );
});

// Mendapatkan nama supplier
function getVendorName(bill) {
  if (bill?.vendor?.name) {
    return bill.vendor.name;
  }

  const vendor = vendorMap.value.get(
    Number(bill?.vendor_id)
  );

  return vendor?.name || "-";
}

// Filter data tagihan
const filteredBills = computed(() => {
  let result = [...bills.value];

  // Filter pencarian
  const keyword = search.value.trim().toLowerCase();

  if (keyword) {
    result = result.filter((bill) => {
      const billNumber = String(
        bill.bill_number || ""
      ).toLowerCase();

      const vendorName = getVendorName(bill)
        .toLowerCase();

      return (
        billNumber.includes(keyword) ||
        vendorName.includes(keyword)
      );
    });
  }

  // Filter status
  if (statusFilter.value) {
    result = result.filter(
      (bill) => bill.status === statusFilter.value
    );
  }

  // Filter supplier
  if (vendorFilter.value) {
    result = result.filter(
      (bill) =>
        Number(bill.vendor_id) ===
        Number(vendorFilter.value)
    );
  }

  // Filter tanggal bill
  if (dateFrom.value) {
    result = result.filter(
      (bill) => bill.bill_date >= dateFrom.value
    );
  }

  if (dateTo.value) {
    result = result.filter(
      (bill) => bill.bill_date <= dateTo.value
    );
  }

  return result;
});

// Jumlah seluruh data setelah filter
const totalItems = computed(
  () => filteredBills.value.length
);

// Jumlah halaman
const totalPages = computed(() => {
  return Math.max(
    1,
    Math.ceil(totalItems.value / perPage.value)
  );
});

// Data untuk halaman aktif
const paginatedBills = computed(() => {
  const start =
    (currentPage.value - 1) * perPage.value;

  return filteredBills.value.slice(
    start,
    start + perPage.value
  );
});

// Nomor data pertama yang ditampilkan
const firstItem = computed(() => {
  if (totalItems.value === 0) return 0;

  return (
    (currentPage.value - 1) * perPage.value + 1
  );
});

// Nomor data terakhir yang ditampilkan
const lastItem = computed(() => {
  return Math.min(
    currentPage.value * perPage.value,
    totalItems.value
  );
});

// Pilihan supplier untuk dropdown
const vendorOptions = computed(() => {
  return vendors.value.map((vendor) => ({
    value: String(vendor.id),
    label: vendor.name,
  }));
});

// Pilihan COA untuk dropdown
const accountOptions = computed(() => {
  return accounts.value.map((account) => ({
    value: String(account.id),
    label: `${account.code} - ${account.name}`,
  }));
});

// Ringkasan jumlah tagihan
const billSummary = computed(() => {
  const result = createEmptySummary();

  result.total_bills = filteredBills.value.length;

  for (const bill of filteredBills.value) {
    result.total_amount += Number(
      bill.total_amount || 0
    );

    if (bill.status === "draft") {
      result.total_draft++;
    }

    if (bill.status === "posted") {
      result.total_posted++;
    }
  }

  return result;
});

// =====================================================
// FETCH MASTER DATA
// =====================================================

/**
 * Mengambil seluruh data supplier.
 */
async function fetchVendors() {
  const data = await fetchAllPages(
    (params) => vendorService.getVendors(params),
    {
      is_active: true,
    }
  );

  console.log("[AP BILLS] Total supplier dari API:", data.length);
  console.log("[AP BILLS] Contoh data supplier:", data[0]);

  vendors.value = data.filter(
    (vendor) => vendor.is_active === true
  );
}

/**
 * Mengambil COA aktif level 4
 * dengan tipe asset dan expense.
 */
async function fetchAccounts() {
  const data = await fetchAllPages(
    (params) => accountService.getAccounts(params),
    {
      is_active: true,
      account_type: "asset,expense",
      level: 4,
    }
  );

  accounts.value = data;
}

/**
 * Mengambil seluruh master data AP Bills.
 */
async function fetchMasterData() {
  masterLoading.value = true;
  masterErrorMessage.value = "";

  try {
    await Promise.all([
      fetchVendors(),
      fetchAccounts(),
    ]);
  } catch (error) {
    masterErrorMessage.value = getErrorMessage(
      error,
      "Gagal mengambil master data AP Bills."
    );
  } finally {
    masterLoading.value = false;
  }
}

// =====================================================
// FETCH AP BILLS
// =====================================================

/**
 * Mengambil seluruh data AP Bills.
 */
async function fetchBills() {
  const currentRequest = ++requestSequence;

  loading.value = true;
  errorMessage.value = "";

  try {
    const data = await fetchAllPages(
      (params) =>
        accountPayableService.getBills(params)
    );

    // Abaikan respons request yang sudah tidak terbaru
    if (currentRequest !== requestSequence) {
      return;
    }

    bills.value = data;

    currentPage.value = 1;
  } catch (error) {
    if (currentRequest !== requestSequence) {
      return;
    }

    errorMessage.value = getErrorMessage(
      error,
      "Gagal mengambil data AP Bills."
    );
  } finally {
    if (currentRequest === requestSequence) {
      loading.value = false;
    }
  }
}

/**
 * Memuat ulang data AP Bills dan master data.
 */
async function refreshBills() {
  await Promise.all([
    fetchBills(),
    fetchMasterData(),
  ]);
}

/**
 * Mengembalikan seluruh filter ke kondisi awal.
 */
function resetFilters() {
  search.value = "";
  statusFilter.value = "";
  vendorFilter.value = "";
  dateFrom.value = "";
  dateTo.value = "";
  currentPage.value = 1;
}

/**
 * Mengubah halaman tabel.
 */
function handlePageChange(page) {
  if (page < 1 || page > totalPages.value) {
    return;
  }

  currentPage.value = page;
}

/**
 * Mengubah jumlah data per halaman.
 */
function handlePerPageChange(value) {
  perPage.value = Number(value) || DEFAULT_PER_PAGE;
  currentPage.value = 1;
}

// =====================================================
// FETCH AP BILL DETAIL
// =====================================================

/**
 * Mengambil detail satu AP Bill berdasarkan ID.
 */
async function fetchBillDetail(id) {
  const currentRequest = ++detailRequestSequence;

  try {
    const response = await accountPayableService.getBill(id);

    // Abaikan response jika sudah ada request detail yang lebih baru.
    if (currentRequest !== detailRequestSequence) {
      return;
    }

    const bill =
      response?.data?.data ??
      response?.data ??
      response;

    selectedBill.value = bill;
    billDetails.value = Array.isArray(bill?.details)
      ? bill.details
      : [];
    return bill;
  } catch (error) {
    // Jangan tampilkan error dari request yang sudah kedaluwarsa.
    if (currentRequest !== detailRequestSequence) {
      return;
    }

    errorMessage.value = getErrorMessage(
      error,
      "Gagal mengambil detail tagihan."
    );

    throw error;
  }
}

// =====================================================
// CREATE AP BILL
// =====================================================

/**
 * Membuat AP Bill baru.
 */
async function createBill(payload) {
  submitting.value = true;
  errorMessage.value = "";

  try {
    const response =
      await accountPayableService.createBill(payload);

    const bill =
      response?.data?.data ??
      response?.data ??
      response;

    await fetchBills();

    selectedBill.value = bill;
    billDetails.value = Array.isArray(bill?.details)
      ? bill.details
      : [];

    return bill;
  } catch (error) {
    throw error;
  } finally {
    submitting.value = false;
  }
}

// =====================================================
// UPDATE AP BILL
// =====================================================

/**
 * Memperbarui AP Bill yang masih berstatus draft.
 */
async function updateBill(id, payload) {
  submitting.value = true;
  errorMessage.value = "";

  try {
    const response =
      await accountPayableService.updateBill(id, payload);

    const bill =
      response?.data?.data ??
      response?.data ??
      response;

    await fetchBills();

    selectedBill.value = bill;
    billDetails.value = Array.isArray(bill?.details)
      ? bill.details
      : [];

    return bill;
  } catch (error) {
    throw error;
  } finally {
    submitting.value = false;
  }
}

// =====================================================
// DELETE AP BILL
// =====================================================

/**
 * Menghapus AP Bill yang masih berstatus draft.
 */
async function deleteBill(id) {
  deleting.value = true;
  errorMessage.value = "";

  try {
    const response =
      await accountPayableService.deleteBill(id);

    // Bersihkan detail jika tagihan yang dihapus sedang dipilih
    if (Number(selectedBill.value?.id) === Number(id)) {
      selectedBill.value = null;
      billDetails.value = [];
    }

    // Muat ulang daftar tagihan
    await fetchBills();

    return response;
  } catch (error) {
    errorMessage.value = getErrorMessage(
      error,
      "Gagal menghapus tagihan supplier."
    );

    throw error;
  } finally {
    deleting.value = false;
  }
}

// =====================================================
// POST AP BILL
// =====================================================

/**
 * Melakukan posting AP Bill.
 */
async function postBill(id) {
  posting.value = true;
  errorMessage.value = "";

  try {
    const response =
      await accountPayableService.postBill(id);

    const bill =
      response?.data?.data ??
      response?.data ??
      response;

    // Muat ulang daftar tagihan
    await fetchBills();

    // Perbarui detail tagihan jika sedang dipilih
    if (Number(selectedBill.value?.id) === Number(id)) {
      await fetchBillDetail(id);
    }

    return bill;
  } catch (error) {
    errorMessage.value = getErrorMessage(
      error,
      "Gagal melakukan posting tagihan supplier."
    );

    throw error;
  } finally {
    posting.value = false;
  }
}

// =====================================================
// CLEAR SELECTION
// =====================================================

/**
 * Membersihkan tagihan yang sedang dipilih.
 */
function clearSelection() {
  detailRequestSequence++;

  selectedBill.value = null;
  billDetails.value = [];
}

// =====================================================
// RESET FORM STATE
// =====================================================

/**
 * Mengembalikan state form ke kondisi awal.
 */
function resetFormState() {
  clearSelection();
  errorMessage.value = "";
}



// =====================================================
// FILTER HANDLERS
// =====================================================

/**
 * Menangani perubahan filter status.
 */
function handleStatusFilterChange(value) {
  statusFilter.value = value;
  currentPage.value = 1;
}

/**
 * Menangani perubahan filter supplier.
 */
function handleVendorFilterChange(value) {
  vendorFilter.value = value;
  currentPage.value = 1;
}

/**
 * Menangani perubahan tanggal awal.
 */
function handleDateFromChange(value) {
  dateFrom.value = value;
  currentPage.value = 1;
}

/**
 * Menangani perubahan tanggal akhir.
 */
function handleDateToChange(value) {
  dateTo.value = value;
  currentPage.value = 1;
}

// =====================================================
// WATCHERS
// =====================================================

watch(
  [
    search,
    statusFilter,
    vendorFilter,
    dateFrom,
    dateTo,
  ],
  () => {
    if (searchDebounce) {
      clearTimeout(searchDebounce);
    }

    currentPage.value = 1;

    searchDebounce = setTimeout(() => {
      fetchBills();
    }, 400);
  }
);

watch(totalPages, (newTotalPages) => {
  if (currentPage.value > newTotalPages) {
    currentPage.value = newTotalPages;
  }
});

// =====================================================
// LIFECYCLE
// =====================================================

onMounted(() => {
  refreshBills();
});

onUnmounted(() => {
  requestSequence++;
  detailRequestSequence++;

  if (searchDebounce) {
    clearTimeout(searchDebounce);
  }
});

// =====================================================
// EXPORT COMPOSABLE
// =====================================================


  return {
    // Data
    bills,
    vendors,
    accounts,
    selectedBill,
    billDetails,

    // Filter
    search,
    statusFilter,
    vendorFilter,
    dateFrom,
    dateTo,

    // Pagination
    currentPage,
    perPage,
    totalItems,
    totalPages,
    paginatedBills,
    firstItem,
    lastItem,

    // Options
    vendorOptions,
    accountOptions,

    // Summary
    billSummary,

    // Loading
    loading,
    masterLoading,
    submitting,
    deleting,
    posting,

    // Error
    errorMessage,
    masterErrorMessage,

    // Helpers
    getVendorName,

    // Fetch
    fetchBills,
    fetchMasterData,
    fetchBillDetail,
    refreshBills,

    // CRUD
    createBill,
    updateBill,
    deleteBill,
    postBill,

    // Filter handlers
    handleStatusFilterChange,
    handleVendorFilterChange,
    handleDateFromChange,
    handleDateToChange,
    resetFilters,

    // Pagination handlers
    handlePageChange,
    handlePerPageChange,

    // Form state
    clearSelection,
    resetFormState,
  };
}