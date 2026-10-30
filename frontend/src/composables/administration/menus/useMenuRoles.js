import { computed, ref } from "vue";
import roleService from "../../../services/api/role.service";
import menuRoleService from "../../../services/api/menu-role.service";
import { getApiErrorMessage } from "../../../utils/apiError";

export function useMenuRoles() {
  const roles = ref([]);
  const selectedRoleIds = ref([]);
  const initialRoleIds = ref([]);
  const loading = ref(false);
  const saving = ref(false);
  const errorMessage = ref("");
  const search = ref("");

  const superAdminRole = computed(() =>
    roles.value.find((role) => role.code === "SUPER_ADMIN"),
  );

  const superAdminRoleId = computed(() =>
    superAdminRole.value ? Number(superAdminRole.value.id) : null,
  );

  const filteredRoles = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    if (!keyword) return roles.value;

    return roles.value.filter((role) =>
      [role.code, role.name]
        .filter(Boolean)
        .some((value) => value.toLowerCase().includes(keyword)),
    );
  });

  const hasChanges = computed(() => {
    const current = [...selectedRoleIds.value]
      .map(Number)
      .sort((a, b) => a - b);

    const initial = [...initialRoleIds.value].map(Number).sort((a, b) => a - b);

    return JSON.stringify(current) !== JSON.stringify(initial);
  });

  async function loadMenuRoles(menuId) {
    loading.value = true;
    errorMessage.value = "";
    roles.value = [];
    selectedRoleIds.value = [];
    initialRoleIds.value = [];

    try {
      const [roleResponse, menuRoleResponse] = await Promise.all([
        roleService.getRoles({ page: 1, per_page: 100 }),
        menuRoleService.getMenuRoles(menuId),
      ]);

      roles.value = roleResponse.data ?? [];

      const assignedRoles = menuRoleResponse.data ?? [];
      const assignedIds = assignedRoles.map((role) => Number(role.id));

      selectedRoleIds.value = [...assignedIds];
      initialRoleIds.value = [...assignedIds];
    } catch (error) {
      errorMessage.value = getApiErrorMessage(
        error,
        "Daftar Role gagal dimuat. Silakan coba kembali.",
      );
    } finally {
      loading.value = false;
    }
  }

  function toggleRole(roleId, checked) {
    const id = Number(roleId);

    if (checked) {
      if (!selectedRoleIds.value.includes(id)) {
        selectedRoleIds.value.push(id);
      }
      return;
    }

    selectedRoleIds.value = selectedRoleIds.value.filter((item) => item !== id);
  }

  async function saveMenuRoles(menuId) {
    if (saving.value || !hasChanges.value) return false;

    saving.value = true;
    errorMessage.value = "";

    try {
      const response = await menuRoleService.syncRoles(
        menuId,
        selectedRoleIds.value,
      );

      const savedRoles = response.data?.roles ?? [];
      const savedIds = savedRoles.map((role) => Number(role.id));

      selectedRoleIds.value = [...savedIds];
      initialRoleIds.value = [...savedIds];

      return true;
    } catch (error) {
      errorMessage.value = getApiErrorMessage(
        error,
        "Role gagal disimpan pada Menu. Silakan coba kembali.",
      );

      return false;
    } finally {
      saving.value = false;
    }
  }

  function resetMenuRoles() {
    roles.value = [];
    selectedRoleIds.value = [];
    initialRoleIds.value = [];
    search.value = "";
    errorMessage.value = "";
  }

  return {
    roles,
    selectedRoleIds,
    loading,
    saving,
    errorMessage,
    search,
    filteredRoles,
    hasChanges,
    loadMenuRoles,
    toggleRole,
    saveMenuRoles,
    resetMenuRoles,
  };
}
