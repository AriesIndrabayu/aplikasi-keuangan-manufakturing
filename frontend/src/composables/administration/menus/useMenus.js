import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import menuService from "../../../services/api/menu.service";
import { getApiErrorMessage } from "../../../utils/apiError";

export function useMenus() {
  const menus = ref([]);
  const search = ref("");
  const page = ref(1);
  const perPage = ref(15);
  const loading = ref(false);
  const errorMessage = ref("");
  const searchTimer = ref(null);

  const pagination = ref({
    current_page: 1,
    per_page: 15,
    total: 0,
    last_page: 1,
  });

  const tableRows = computed(() => {
    const menuMap = new Map(menus.value.map((menu) => [Number(menu.id), menu]));

    const filteredMenus = menus.value.filter((menu) => {
      const parentId = menu.parent_id == null ? null : Number(menu.parent_id);

      return parentId === null || menuMap.has(parentId);
    });

    const roots = filteredMenus.filter((menu) => menu.parent_id == null);

    const childrenByParent = new Map();

    filteredMenus
      .filter((menu) => menu.parent_id != null)
      .forEach((menu) => {
        const parentId = Number(menu.parent_id);

        if (!childrenByParent.has(parentId)) {
          childrenByParent.set(parentId, []);
        }

        childrenByParent.get(parentId).push(menu);
      });

    const orderedMenus = [];

    function appendMenu(menu, depth = 0) {
      orderedMenus.push({
        ...menu,
        depth,
        menuType: depth === 0 ? "Menu Induk" : "Sub Menu",
        parentName:
          menu.parent_id == null
            ? "—"
            : (menuMap.get(Number(menu.parent_id))?.name ?? "—"),
      });

      const children = childrenByParent.get(Number(menu.id)) ?? [];

      children
        .sort(
          (a, b) =>
            Number(a.sort_order ?? 0) - Number(b.sort_order ?? 0) ||
            Number(a.id) - Number(b.id),
        )
        .forEach((child) => appendMenu(child, depth + 1));
    }

    roots
      .sort(
        (a, b) =>
          Number(a.sort_order ?? 0) - Number(b.sort_order ?? 0) ||
          Number(a.id) - Number(b.id),
      )
      .forEach((menu) => appendMenu(menu));

    const keyword = search.value.trim().toLowerCase();

    const visibleMenus = keyword
      ? orderedMenus.filter((menu) => {
          const matchesMenu = [
            menu.code,
            menu.name,
            menu.route_name,
            menu.parentName,
          ]
            .filter(Boolean)
            .some((value) => value.toLowerCase().includes(keyword));

          if (matchesMenu) return true;

          // Pertahankan Menu Induk jika salah satu Sub Menu cocok.
          const children = childrenByParent.get(Number(menu.id)) ?? [];

          return (
            menu.parent_id == null &&
            children.some((child) =>
              [child.code, child.name, child.route_name]
                .filter(Boolean)
                .some((value) => value.toLowerCase().includes(keyword)),
            )
          );
        })
      : orderedMenus;

    const total = visibleMenus.length;
    const lastPage = Math.max(1, Math.ceil(total / pagination.value.per_page));
    const currentPage = Math.min(pagination.value.current_page, lastPage);
    const startIndex = (currentPage - 1) * pagination.value.per_page;

    return visibleMenus
      .slice(startIndex, startIndex + pagination.value.per_page)
      .map((menu, index) => ({
        ...menu,
        number: startIndex + index + 1,
      }));
  });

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

  async function loadMenus() {
    loading.value = true;
    errorMessage.value = "";

    try {
      const response = await menuService.getMenus({
        page: 1,
        per_page: 100,
      });

      const allMenus = response.data ?? [];

      const sortedMenus = [...allMenus].sort((a, b) => {
        const parentCompare =
          Number(a.parent_id ?? a.id) - Number(b.parent_id ?? b.id);

        if (parentCompare !== 0) return parentCompare;

        return (
          Number(a.sort_order ?? 0) - Number(b.sort_order ?? 0) ||
          Number(a.id) - Number(b.id)
        );
      });

      menus.value = sortedMenus;

      const total = sortedMenus.length;
      const lastPage = Math.max(1, Math.ceil(total / perPage.value));

      if (page.value > lastPage) {
        page.value = lastPage;
      }

      pagination.value = {
        current_page: page.value,
        per_page: perPage.value,
        total,
        last_page: lastPage,
      };
    } catch (error) {
      menus.value = [];
      pagination.value = {
        current_page: 1,
        per_page: perPage.value,
        total: 0,
        last_page: 1,
      };

      errorMessage.value = getApiErrorMessage(
        error,
        "Data menu gagal dimuat. Silakan coba kembali.",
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
    loadMenus();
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
    loadMenus();
  }

  function handleSearch() {
    clearTimeout(searchTimer.value);

    searchTimer.value = setTimeout(() => {
      page.value = 1;
      loadMenus();
    }, 350);
  }

  watch(search, handleSearch);
  onMounted(loadMenus);

  onUnmounted(() => {
    clearTimeout(searchTimer.value);
  });

  return {
    menus,
    search,
    page,
    perPage,
    pagination,
    loading,
    errorMessage,
    tableRows,
    firstItem,
    lastItem,
    loadMenus,
    changePage,
    changePerPage,
  };
}
