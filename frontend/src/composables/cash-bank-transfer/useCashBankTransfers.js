import { computed, onMounted, onUnmounted, ref, watch } from "vue";

import cashBankTransferService from "../../services/api/cash-bank-transfer.service";

export function useCashBankTransfers() {
  // =========================================================
  // DATA
  // =========================================================

  const transfers = ref([]);

  // =========================================================
  // FILTER
  // =========================================================

  const search = ref("");
  const status = ref("");

  // false = transfer aktif
  // true  = transfer terhapus
  const showTrashed = ref(false);

  // =========================================================
  // PAGINATION
  // =========================================================

  const page = ref(1);
  const perPage = ref(15);

  const pagination = ref({
    current_page: 1,
    per_page: 15,
    total: 0,
    last_page: 1,
  });

  // =========================================================
  // LOADING DAN ERROR
  // =========================================================

  const loading = ref(false);
  const error = ref("");

  // Jumlah seluruh transfer terhapus untuk badge tab
  const trashedCount = ref(0);

  const searchTimer = ref(null);

  // =========================================================
  // TABLE ROWS
  // =========================================================

  const tableRows = computed(() =>
    transfers.value.map((transfer, index) => ({
      ...transfer,
      number:
        (pagination.value.current_page - 1) * pagination.value.per_page +
        index +
        1,
    })),
  );

  // =========================================================
  // INFORMASI PAGINATION
  // =========================================================

  const firstItem = computed(() =>
    pagination.value.total
      ? (pagination.value.current_page - 1) * pagination.value.per_page + 1
      : 0,
  );

  const lastItem = computed(() =>
    Math.min(
      pagination.value.current_page * pagination.value.per_page,
      pagination.value.total,
    ),
  );

  // =========================================================
  // LOAD TRANSFERS
  // =========================================================

  async function loadTransfers() {
    loading.value = true;
    error.value = "";

    try {
      const params = {
        page: page.value,
        per_page: perPage.value,
        search: search.value.trim(),
      };

      let response;

      if (showTrashed.value) {
        // Mengambil transfer yang sudah di-soft-delete
        response =
          await cashBankTransferService.getTrashedCashBankTransfers(params);
      } else {
        // Filter status hanya berlaku untuk transfer aktif
        if (status.value) {
          params.status = status.value;
        }

        response = await cashBankTransferService.getCashBankTransfers(params);
      }

      transfers.value = response.data ?? [];

      const meta = response.meta?.pagination ?? {};

      pagination.value = {
        current_page: Number(meta.current_page ?? page.value),
        per_page: Number(meta.per_page ?? perPage.value),
        total: Number(meta.total ?? transfers.value.length),
        last_page: Number(meta.last_page ?? 1),
      };

      page.value = pagination.value.current_page;
      perPage.value = pagination.value.per_page;
    } catch (err) {
      transfers.value = [];

      error.value =
        err.response?.data?.message ||
        err.response?.data?.error?.message ||
        err.message ||
        "Gagal mengambil data Cash Bank Transfer.";
    } finally {
      loading.value = false;
    }
  }

  // =========================================================
  // LOAD TRASHED COUNT
  // =========================================================

  async function loadTrashedCount() {
    try {
      const response =
        await cashBankTransferService.getTrashedCashBankTransfers({
          page: 1,
          per_page: 1,
        });

      trashedCount.value = Number(
        response.meta?.pagination?.total ?? response.data?.length ?? 0,
      );
    } catch (err) {
      // Kegagalan mengambil badge tidak mengganggu daftar utama.
      console.error("Gagal mengambil jumlah transfer terhapus.", err);
    }
  }

  // =========================================================
  // PAGINATION ACTIONS
  // =========================================================

  function changePage(nextPage) {
    if (
      nextPage < 1 ||
      nextPage > pagination.value.last_page ||
      nextPage === page.value
    ) {
      return;
    }

    page.value = nextPage;
    loadTransfers();
  }

  function changePerPage(value) {
    const nextValue = Number(value);

    if (
      !Number.isInteger(nextValue) ||
      nextValue < 1 ||
      nextValue === perPage.value
    ) {
      return;
    }

    perPage.value = nextValue;
    page.value = 1;

    loadTransfers();
  }

  // =========================================================
  // CHANGE VIEW
  // =========================================================

  function changeView(trashed) {
    if (showTrashed.value === trashed) return;

    showTrashed.value = trashed;
    page.value = 1;

    loadTransfers();
  }

  // =========================================================
  // REFRESH DATA
  // =========================================================

  async function refreshData() {
    await Promise.all([loadTransfers(), loadTrashedCount()]);
  }

  // =========================================================
  // RESET FILTER
  // =========================================================

  function resetFilters() {
    search.value = "";
    status.value = "";
    page.value = 1;

    // Watcher akan memuat ulang data jika filter berubah.
    // Jika filter memang sudah kosong, tetap lakukan refresh.
    clearTimeout(searchTimer.value);

    if (!search.value && !status.value) {
      loadTransfers();
    }
  }

  // =========================================================
  // SEARCH DAN FILTER WATCHER
  // =========================================================

  watch([search, status], () => {
    clearTimeout(searchTimer.value);

    searchTimer.value = setTimeout(() => {
      page.value = 1;
      loadTransfers();
    }, 350);
  });

  // =========================================================
  // INITIAL LOAD
  // =========================================================

  onMounted(() => {
    loadTransfers();
    loadTrashedCount();
  });

  // =========================================================
  // CLEANUP
  // =========================================================

  onUnmounted(() => {
    clearTimeout(searchTimer.value);
  });

  // =========================================================
  // RETURN
  // =========================================================

  return {
    transfers,
    tableRows,

    search,
    status,
    showTrashed,

    page,
    perPage,
    pagination,

    firstItem,
    lastItem,

    loading,
    error,
    trashedCount,

    loadTransfers,
    loadTrashedCount,
    changePage,
    changePerPage,
    changeView,
    refreshData,
    resetFilters,

    // Alias untuk kompatibilitas dengan View versi sebelumnya.
    currentPage: page,
    loadTrashedTransfers: loadTransfers,
  };
}
