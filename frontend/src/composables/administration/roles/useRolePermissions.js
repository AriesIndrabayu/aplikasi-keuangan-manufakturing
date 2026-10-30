import { computed, ref } from "vue";
import permissionService from "../../../services/api/permission.service";
import rolePermissionService from "../../../services/api/role-permission.service";
import { getApiErrorMessage } from "../../../utils/apiError";

export function useRolePermissions() {
  const permissions = ref([]);
  const selectedPermissionIds = ref([]);
  const initialPermissionIds = ref([]);
  const loading = ref(false);
  const saving = ref(false);
  const errorMessage = ref("");
  const search = ref("");

  const filteredPermissions = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    if (!keyword) return permissions.value;

    return permissions.value.filter((permission) =>
      [permission.code, permission.name, permission.description]
        .filter(Boolean)
        .some((value) => value.toLowerCase().includes(keyword)),
    );
  });

  const hasChanges = computed(() => {
    const current = [...selectedPermissionIds.value]
      .map(Number)
      .sort((a, b) => a - b);

    const initial = [...initialPermissionIds.value]
      .map(Number)
      .sort((a, b) => a - b);

    return JSON.stringify(current) !== JSON.stringify(initial);
  });

  async function loadRolePermissions(roleId) {
    loading.value = true;
    errorMessage.value = "";
    permissions.value = [];
    selectedPermissionIds.value = [];
    initialPermissionIds.value = [];

    try {
      const [firstPermissionResponse, rolePermissionResponse] =
        await Promise.all([
          permissionService.getPermissions({
            page: 1,
            per_page: 100,
          }),
          rolePermissionService.getRolePermissions(roleId),
        ]);

      const pagination = firstPermissionResponse.meta?.pagination ?? {};

      const lastPage = Number(pagination.last_page ?? 1);
      const availablePermissions = [...(firstPermissionResponse.data ?? [])];

      for (let currentPage = 2; currentPage <= lastPage; currentPage += 1) {
        const response = await permissionService.getPermissions({
          page: currentPage,
          per_page: 100,
        });

        availablePermissions.push(...(response.data ?? []));
      }

      const assignedPermissions = rolePermissionResponse.data ?? [];
      const assignedIds = assignedPermissions.map((item) => Number(item.id));

      permissions.value = availablePermissions;
      selectedPermissionIds.value = [...assignedIds];
      initialPermissionIds.value = [...assignedIds];
    } catch (error) {
      errorMessage.value = getApiErrorMessage(
        error,
        "Permission gagal dimuat. Silakan coba kembali.",
      );
    } finally {
      loading.value = false;
    }
  }

  function togglePermission(permissionId, checked) {
    const id = Number(permissionId);

    if (checked) {
      if (!selectedPermissionIds.value.includes(id)) {
        selectedPermissionIds.value.push(id);
      }
      return;
    }

    selectedPermissionIds.value = selectedPermissionIds.value.filter(
      (item) => item !== id,
    );
  }

  function selectAllFiltered(checked) {
    const filteredIds = filteredPermissions.value.map((item) =>
      Number(item.id),
    );

    if (checked) {
      selectedPermissionIds.value = [
        ...new Set([...selectedPermissionIds.value, ...filteredIds]),
      ];
      return;
    }

    selectedPermissionIds.value = selectedPermissionIds.value.filter(
      (id) => !filteredIds.includes(id),
    );
  }

  async function saveRolePermissions(roleId) {
    if (saving.value || !hasChanges.value) return false;

    saving.value = true;
    errorMessage.value = "";

    try {
      const response = await rolePermissionService.syncPermissions(
        roleId,
        selectedPermissionIds.value,
      );

      const savedPermissions = response.data ?? [];
      const savedIds = savedPermissions.map((item) => Number(item.id));

      selectedPermissionIds.value = [...savedIds];
      initialPermissionIds.value = [...savedIds];

      return true;
    } catch (error) {
      errorMessage.value = getApiErrorMessage(
        error,
        "Permission gagal disimpan. Silakan coba kembali.",
      );

      return false;
    } finally {
      saving.value = false;
    }
  }

  function resetRolePermissions() {
    permissions.value = [];
    selectedPermissionIds.value = [];
    initialPermissionIds.value = [];
    search.value = "";
    errorMessage.value = "";
  }

  return {
    permissions,
    selectedPermissionIds,
    loading,
    saving,
    errorMessage,
    search,
    filteredPermissions,
    hasChanges,
    loadRolePermissions,
    togglePermission,
    selectAllFiltered,
    saveRolePermissions,
    resetRolePermissions,
  };
}
