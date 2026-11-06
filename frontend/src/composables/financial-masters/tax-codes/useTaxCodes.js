import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import taxCodeService from "../../../services/api/tax-code.service.js";
import { getApiErrorMessage } from "../../../utils/apiError";

export function useTaxCodes() {
  const taxCodes = ref([]);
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
    taxCodes.value.map((item, index) => ({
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

  async function loadTaxCodes() {
    loading.value = true;
    errorMessage.value = "";

    try {
      const params = {
        page: page.value,
        per_page: perPage.value,
        search: search.value.trim(),
      };

      const response = showTrashed.value
        ? await taxCodeService.getTrashedTaxCodes(params)
        : await taxCodeService.getTaxCodes(params);

      taxCodes.value = response.data ?? [];
      const meta = response.meta?.pagination ?? {};

      pagination.value = {
        current_page: Number(meta.current_page ?? page.value),
        per_page: Number(meta.per_page ?? perPage.value),
        total: Number(meta.total ?? taxCodes.value.length),
        last_page: Number(meta.last_page ?? 1),
      };

      page.value = pagination.value.current_page;
      perPage.value = pagination.value.per_page;
    } catch (error) {
      taxCodes.value = [];
      errorMessage.value = getApiErrorMessage(
        error,
        "Data Tax Code gagal dimuat. Silakan coba kembali.",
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
    loadTaxCodes();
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
    loadTaxCodes();
  }

  function handleSearch() {
    clearTimeout(searchTimer.value);
    searchTimer.value = setTimeout(() => {
      page.value = 1;
      loadTaxCodes();
    }, 350);
  }

  function changeView(trashed) {
    if (showTrashed.value === trashed) return;
    showTrashed.value = trashed;
    page.value = 1;
    loadTaxCodes();
  }

  async function refreshData() {
    await loadTaxCodes();
  }

  watch(search, handleSearch);

  onMounted(loadTaxCodes);
  onUnmounted(() => clearTimeout(searchTimer.value));

  return {
    taxCodes,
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
    loadTaxCodes,
    refreshData,
    changePage,
    changePerPage,
    changeView,
  };
}
