import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import vendorService from "../../../services/api/vendor.service.js";
import { getApiErrorMessage } from "../../../utils/apiError";

export function useVendors() {
  const vendors = ref([]);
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
    vendors.value.map((item, index) => ({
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

  async function loadVendors() {
    loading.value = true;
    errorMessage.value = "";

    try {
      const params = {
        page: page.value,
        per_page: perPage.value,
        search: search.value.trim(),
      };

      const response = showTrashed.value
        ? await vendorService.getTrashedVendors(params)
        : await vendorService.getVendors(params);

      vendors.value = response.data ?? [];
      const meta = response.meta?.pagination ?? {};

      pagination.value = {
        current_page: Number(meta.current_page ?? page.value),
        per_page: Number(meta.per_page ?? perPage.value),
        total: Number(meta.total ?? vendors.value.length),
        last_page: Number(meta.last_page ?? 1),
      };

      page.value = pagination.value.current_page;
      perPage.value = pagination.value.per_page;
    } catch (error) {
      vendors.value = [];
      errorMessage.value = getApiErrorMessage(
        error,
        "Data Vendor gagal dimuat. Silakan coba kembali.",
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
    loadVendors();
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
    loadVendors();
  }

  function handleSearch() {
    clearTimeout(searchTimer.value);
    searchTimer.value = setTimeout(() => {
      page.value = 1;
      loadVendors();
    }, 350);
  }

  function changeView(trashed) {
    if (showTrashed.value === trashed) return;
    showTrashed.value = trashed;
    page.value = 1;
    loadVendors();
  }

  async function refreshData() {
    await loadVendors();
  }

  watch(search, handleSearch);

  onMounted(loadVendors);
  onUnmounted(() => clearTimeout(searchTimer.value));

  return {
    vendors,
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
    loadVendors,
    refreshData,
    changePage,
    changePerPage,
    changeView,
  };
}
