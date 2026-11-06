import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import customerService from "../../../services/api/customer.service.js";
import { getApiErrorMessage } from "../../../utils/apiError";

export function useCustomers() {
  const customers = ref([]);
  const search = ref("");
  const page = ref(1);
  const perPage = ref(15);
  const showTrashed = ref(false);
  const loading = ref(false);
  const errorMessage = ref("");
  const searchTimer = ref(null);

  const pagination = ref({
    current_page: 1,
    per_page: 15,
    total: 0,
    last_page: 1,
  });

  const tableRows = computed(() =>
    customers.value.map((item, index) => ({
      ...item,
      number:
        (pagination.value.current_page - 1) * pagination.value.per_page +
        index +
        1,
    })),
  );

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

  async function loadCustomers() {
    loading.value = true;
    errorMessage.value = "";

    try {
      const params = {
        page: page.value,
        per_page: perPage.value,
        search: search.value.trim(),
      };

      const response = showTrashed.value
        ? await customerService.getTrashedCustomers(params)
        : await customerService.getCustomers(params);

      customers.value = response.data ?? [];
      const meta = response.meta?.pagination ?? {};

      pagination.value = {
        current_page: Number(meta.current_page ?? page.value),
        per_page: Number(meta.per_page ?? perPage.value),
        total: Number(meta.total ?? customers.value.length),
        last_page: Number(meta.last_page ?? 1),
      };

      page.value = pagination.value.current_page;
      perPage.value = pagination.value.per_page;
    } catch (error) {
      customers.value = [];
      errorMessage.value = getApiErrorMessage(
        error,
        "Data Customer gagal dimuat. Silakan coba kembali.",
      );
    } finally {
      loading.value = false;
    }
  }

  function changePage(nextPage) {
    if (
      nextPage < 1 ||
      nextPage > pagination.value.last_page ||
      nextPage === page.value
    ) return;

    page.value = nextPage;
    loadCustomers();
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
    loadCustomers();
  }

  function handleSearch() {
    clearTimeout(searchTimer.value);
    searchTimer.value = setTimeout(() => {
      page.value = 1;
      loadCustomers();
    }, 350);
  }

  function changeView(trashed) {
    if (showTrashed.value === trashed) return;
    showTrashed.value = trashed;
    page.value = 1;
    loadCustomers();
  }

  async function refreshData() {
    await loadCustomers();
  }

  watch(search, handleSearch);

  onMounted(loadCustomers);
  onUnmounted(() => clearTimeout(searchTimer.value));

  return {
    customers,
    search,
    page,
    perPage,
    showTrashed,
    pagination,
    loading,
    errorMessage,
    tableRows,
    firstItem,
    lastItem,
    loadCustomers,
    refreshData,
    changePage,
    changePerPage,
    changeView,
  };
}
