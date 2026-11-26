import { computed, onMounted, onUnmounted, ref, watch } from "vue";

import journalEntryService from "../../services/api/journal-entry.service";

export function useJournalEntries() {
  // =========================================================
  // DATA
  // =========================================================

  const journalEntries = ref([]);

  // =========================================================
  // FILTER
  // =========================================================

  const search = ref("");
  const status = ref("");
  const accountingPeriodId = ref("");
  const dateFrom = ref("");
  const dateTo = ref("");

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

  const searchTimer = ref(null);

  // Digunakan untuk menghindari response request lama
  // menimpa hasil request terbaru.
  let requestSequence = 0;

  // =========================================================
  // TABLE ROWS
  // =========================================================

  const tableRows = computed(() =>
    journalEntries.value.map((journal, index) => ({
      ...journal,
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
  // LOAD JOURNAL ENTRIES
  // =========================================================

  async function loadJournalEntries() {
    const currentRequest = ++requestSequence;

    loading.value = true;
    error.value = "";

    try {
      // Parameter dasar
      const params = {
        page: page.value,
        per_page: perPage.value,
      };

      // Filter pencarian
      if (search.value.trim()) {
        params.search = search.value.trim();
      }

      // Filter status
      if (status.value) {
        params.status = status.value;
      }

      // Filter periode akuntansi
      if (accountingPeriodId.value) {
        params.accounting_period_id = accountingPeriodId.value;
      }

      // Filter tanggal
      if (dateFrom.value) {
        params.date_from = dateFrom.value;
      }

      if (dateTo.value) {
        params.date_to = dateTo.value;
      }

      // Validasi rentang tanggal
      if (dateFrom.value && dateTo.value && dateFrom.value > dateTo.value) {
        journalEntries.value = [];
        error.value = "Tanggal mulai tidak boleh melebihi tanggal akhir.";
        return;
      }

      const response = await journalEntryService.getJournalEntries(params);

      // Abaikan response dari request yang sudah kedaluwarsa.
      if (currentRequest !== requestSequence) {
        return;
      }

      journalEntries.value = response.data ?? [];

      const meta = response.meta?.pagination ?? {};

      pagination.value = {
        current_page: Number(meta.current_page ?? page.value),
        per_page: Number(meta.per_page ?? perPage.value),
        total: Number(meta.total ?? journalEntries.value.length),
        last_page: Number(meta.last_page ?? 1),
      };

      page.value = pagination.value.current_page;
      perPage.value = pagination.value.per_page;
    } catch (err) {
      if (currentRequest !== requestSequence) {
        return;
      }

      journalEntries.value = [];

      error.value =
        err.response?.data?.error?.message ||
        err.response?.data?.message ||
        err.message ||
        "Gagal mengambil data Journal Entry.";
    } finally {
      if (currentRequest === requestSequence) {
        loading.value = false;
      }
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
    loadJournalEntries();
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

    loadJournalEntries();
  }

  // =========================================================
  // RESET FILTER
  // =========================================================

  function resetFilters() {
    clearTimeout(searchTimer.value);

    const filtersChanged =
      search.value !== "" ||
      status.value !== "" ||
      accountingPeriodId.value !== "" ||
      dateFrom.value !== "" ||
      dateTo.value !== "";

    search.value = "";
    status.value = "";
    accountingPeriodId.value = "";
    dateFrom.value = "";
    dateTo.value = "";

    page.value = 1;

    // Watcher menangani perubahan filter.
    // Jika seluruh filter sudah kosong, lakukan refresh.
    if (!filtersChanged) {
      loadJournalEntries();
    }
  }

  // =========================================================
  // REFRESH DATA
  // =========================================================

  async function refreshData() {
    await loadJournalEntries();
  }

  // =========================================================
  // FILTER WATCHER
  // =========================================================

  watch([search, status, accountingPeriodId, dateFrom, dateTo], () => {
    clearTimeout(searchTimer.value);

    searchTimer.value = setTimeout(() => {
      page.value = 1;
      loadJournalEntries();
    }, 350);
  });

  // =========================================================
  // INITIAL LOAD
  // =========================================================

  onMounted(() => {
    loadJournalEntries();
  });

  // =========================================================
  // CLEANUP
  // =========================================================

  onUnmounted(() => {
    clearTimeout(searchTimer.value);

    // Membatalkan validitas response request yang masih berjalan.
    requestSequence++;
  });

  // =========================================================
  // RETURN
  // =========================================================

  return {
    // Data
    journalEntries,
    tableRows,

    // Filter
    search,
    status,
    accountingPeriodId,
    dateFrom,
    dateTo,

    // Pagination
    page,
    perPage,
    pagination,
    firstItem,
    lastItem,

    // Loading dan error
    loading,
    error,

    // Actions
    loadJournalEntries,
    changePage,
    changePerPage,
    resetFilters,
    refreshData,

    // Alias
    currentPage: page,
  };
}
