import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import roleService from "../../../services/api/role.service";
import { getApiErrorMessage } from "../../../utils/apiError";

export function useRoles() {
  const roles = ref([]);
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
    roles.value.map((role, index) => ({
      ...role,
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

  async function loadRoles() {
    loading.value = true;
    errorMessage.value = "";

    try {
      const params = {
        page: page.value,
        per_page: perPage.value,
        search: search.value.trim(),
      };

      const response = showTrashed.value
        ? await roleService.getTrashedRoles(params)
        : await roleService.getRoles(params);

      roles.value = response.data ?? [];

      const meta = response.meta?.pagination ?? {};

      pagination.value = {
        current_page: Number(meta.current_page ?? page.value),
        per_page: Number(meta.per_page ?? perPage.value),
        total: Number(meta.total ?? roles.value.length),
        last_page: Number(meta.last_page ?? 1),
      };

      page.value = pagination.value.current_page;
      perPage.value = pagination.value.per_page;
    } catch (error) {
      roles.value = [];
      errorMessage.value = getApiErrorMessage(
        error,
        "Data role gagal dimuat. Silakan coba kembali.",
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
    ) {
      return;
    }

    page.value = nextPage;
    loadRoles();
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
    loadRoles();
  }

  function handleSearch() {
    clearTimeout(searchTimer.value);

    searchTimer.value = setTimeout(() => {
      page.value = 1;
      loadRoles();
    }, 350);
  }

  function changeView(trashed) {
    if (showTrashed.value === trashed) return;

    showTrashed.value = trashed;
    page.value = 1;
    loadRoles();
  }

  watch(search, handleSearch);
  onMounted(loadRoles);

  onUnmounted(() => {
    clearTimeout(searchTimer.value);
  });

  return {
    roles,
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
    loadRoles,
    changePage,
    changePerPage,
    changeView,
  };
}
