import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import userService from "../../../services/api/user.service";
import { getApiErrorMessage } from "../../../utils/apiError";

export function useUsers() {
  const users = ref([]);
  const search = ref("");
  const page = ref(1);
  const perPage = ref(15);

  const pagination = ref({
    current_page: 1,
    per_page: 15,
    total: 0,
    last_page: 1,
  });

  const loading = ref(false);
  const errorMessage = ref("");
  const searchTimer = ref(null);

  const tableRows = computed(() =>
    users.value.map((user, index) => ({
      ...user,
      number:
        (pagination.value.current_page - 1) * pagination.value.per_page +
        index +
        1,
      status: user.is_blocked ? "blocked" : "active",
    })),
  );

  const firstItem = computed(() => {
    if (!pagination.value.total) return 0;

    return (pagination.value.current_page - 1) * pagination.value.per_page + 1;
  });

  const lastItem = computed(() =>
    Math.min(
      pagination.value.current_page * pagination.value.per_page,
      pagination.value.total,
    ),
  );

  async function loadUsers() {
    loading.value = true;
    errorMessage.value = "";

    try {
      const response = await userService.getUsers({
        page: page.value,
        per_page: perPage.value,
        search: search.value.trim(),
      });

      users.value = response.data ?? [];

      const meta = response.meta?.pagination ?? {};

      pagination.value = {
        current_page: Number(meta.current_page ?? page.value),
        per_page: Number(meta.per_page ?? perPage.value),
        total: Number(meta.total ?? users.value.length),
        last_page: Number(meta.last_page ?? 1),
      };

      page.value = pagination.value.current_page;
      perPage.value = pagination.value.per_page;
    } catch (error) {
      users.value = [];
      errorMessage.value = getApiErrorMessage(
        error,
        "Data pengguna gagal dimuat. Silakan coba kembali.",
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
    loadUsers();
  }

  function changePerPage(value) {
    const nextPerPage = Number(value);

    if (
      !Number.isInteger(nextPerPage) ||
      nextPerPage < 1 ||
      nextPerPage === perPage.value
    ) {
      return;
    }

    perPage.value = nextPerPage;
    page.value = 1;
    loadUsers();
  }

  function handleSearch() {
    clearTimeout(searchTimer.value);

    searchTimer.value = setTimeout(() => {
      page.value = 1;
      loadUsers();
    }, 350);
  }

  watch(search, handleSearch);
  onMounted(loadUsers);

  onUnmounted(() => {
    clearTimeout(searchTimer.value);
  });

  return {
    users,
    search,
    page,
    perPage,
    pagination,
    loading,
    errorMessage,
    tableRows,
    firstItem,
    lastItem,
    loadUsers,
    changePage,
    changePerPage,
  };
}
