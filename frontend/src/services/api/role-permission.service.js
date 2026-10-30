import apiClient from "./client";

const rolePermissionService = {
  async getRolePermissions(roleId) {
    const response = await apiClient.get(`/roles/${roleId}/permissions`);
    return response.data;
  },

  async assignPermission(roleId, permissionId) {
    const response = await apiClient.post(`/roles/${roleId}/permissions`, {
      permission_id: permissionId,
    });
    return response.data;
  },

  async syncPermissions(roleId, permissionIds) {
    const response = await apiClient.put(`/roles/${roleId}/permissions`, {
      permission_ids: permissionIds,
    });
    return response.data;
  },

  async removePermission(roleId, permissionId) {
    const response = await apiClient.delete(
      `/roles/${roleId}/permissions/${permissionId}`,
    );
    return response.data;
  },
};

export default rolePermissionService;
