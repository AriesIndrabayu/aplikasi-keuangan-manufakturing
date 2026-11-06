import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import accountService from "../../../services/api/account.service";
import { getApiErrorMessage } from "../../../utils/apiError";

export function useAccounts() {
  const accounts = ref([]);
  const parentAccounts = ref([]);
  const search = ref("");
  const page = ref(1);
  const perPage = ref(15);
  const showTrashed = ref(false);
  const loading = ref(false);
  const parentsLoading = ref(false);
  const errorMessage = ref("");
  const searchTimer = ref(null);

  const pagination = ref({
    current_page: 1,
    per_page: 15,
    total: 0,
    last_page: 1,
  });

  const tableRows = computed(() =>
    accounts.value.map((account, index) => ({
      ...account,
      number:
        (pagination.value.current_page - 1) *
          pagination.value.per_page +
        index +
        1,
    })),
  );

  const firstItem = computed(() =>
    pagination.value.total
      ? (pagination.value.current_page - 1) *
          pagination.value.per_page +
        1
      : 0,
  );

  const lastItem = computed(() =>
    Math.min(
      pagination.value.current_page * pagination.value.per_page,
      pagination.value.total,
    ),
  );

  async function loadAccounts() {
    loading.value = true;
    errorMessage.value = "";

    try {
      const params = {
        page: page.value,
        per_page: perPage.value,
        search: search.value.trim(),
      };

      const response = showTrashed.value
        ? await accountService.getTrashedAccounts(params)
        : await accountService.getAccounts(params);

      accounts.value = response.data ?? [];
      const meta = response.meta?.pagination ?? {};

      pagination.value = {
        current_page: Number(meta.current_page ?? page.value),
        per_page: Number(meta.per_page ?? perPage.value),
        total: Number(meta.total ?? accounts.value.length),
        last_page: Number(meta.last_page ?? 1),
      };

      page.value = pagination.value.current_page;
      perPage.value = pagination.value.per_page;
    } catch (error) {
      accounts.value = [];
      errorMessage.value = getApiErrorMessage(
        error,
        "Data akun gagal dimuat. Silakan coba kembali.",
      );
    } finally {
      loading.value = false;
    }
  }

  async function loadParentAccounts() {
    parentsLoading.value = true;

    try {
      const firstResponse = await accountService.getAccounts({
        page: 1,
        per_page: 100,
      });

      const meta = firstResponse.meta?.pagination ?? {};
      const allAccounts = [...(firstResponse.data ?? [])];
      const lastPage = Number(meta.last_page ?? 1);

      for (let currentPage = 2; currentPage <= lastPage; currentPage += 1) {
        const response = await accountService.getAccounts({
          page: currentPage,
          per_page: 100,
        });
        allAccounts.push(...(response.data ?? []));
      }

      parentAccounts.value = allAccounts.filter(
        (account) => account.is_active && !account.deleted_at,
      );
    } catch (error) {
      // The main list remains usable; parent selection will show no options.
      parentAccounts.value = [];
      console.error("Gagal memuat pilihan akun induk.", error);
    } finally {
      parentsLoading.value = false;
    }
  }

  function changePage(nextPage) {
    if (
      nextPage < 1 ||
      nextPage > pagination.value.last_page ||
      nextPage === page.value
    ) return;

    page.value = nextPage;
    loadAccounts();
  }

  function changePerPage(value) {
    const nextValue = Number(value);

    if (
      !Number.isInteger(nextValue) ||
      nextValue < 1 ||
      nextValue === perPage.value
    ) return;

    perPage.value = nextValue;
    page.value = 1;
    loadAccounts();
  }

  function handleSearch() {
    clearTimeout(searchTimer.value);
    searchTimer.value = setTimeout(() => {
      page.value = 1;
      loadAccounts();
    }, 350);
  }

  function changeView(trashed) {
    if (showTrashed.value === trashed) return;
    showTrashed.value = trashed;
    page.value = 1;
    loadAccounts();
  }

  watch(search, handleSearch);
  onMounted(() => {
    loadAccounts();
    loadParentAccounts();
  });

  onUnmounted(() => clearTimeout(searchTimer.value));

  return {
    accounts,
    parentAccounts,
    search,
    page,
    perPage,
    showTrashed,
    pagination,
    loading,
    parentsLoading,
    errorMessage,
    tableRows,
    firstItem,
    lastItem,
    loadAccounts,
    loadParentAccounts,
    changePage,
    changePerPage,
    changeView,
  };
}
