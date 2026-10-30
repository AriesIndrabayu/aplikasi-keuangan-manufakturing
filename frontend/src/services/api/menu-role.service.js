import apiClient from "./client";

const menuRoleService = {
  async getMenuRoles(menuId) {
    const response = await apiClient.get(`/menus/${menuId}/roles`);
    return response.data;
  },

  async assignRole(menuId, roleId) {
    const response = await apiClient.post(`/menus/${menuId}/roles`, {
      role_id: roleId,
    });
    return response.data;
  },

  async syncRoles(menuId, roleIds) {
    const response = await apiClient.put(`/menus/${menuId}/roles`, {
      role_ids: roleIds,
    });
    return response.data;
  },

  async removeRole(menuId, roleId) {
    const response = await apiClient.delete(`/menus/${menuId}/roles/${roleId}`);
    return response.data;
  },
};

export default menuRoleService;
