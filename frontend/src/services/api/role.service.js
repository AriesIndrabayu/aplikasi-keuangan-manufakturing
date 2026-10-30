import apiClient from "./client";

const roleService = {
  async getRoles(params = {}) {
    const response = await apiClient.get("/roles", { params });
    return response.data;
  },

  async getRole(id) {
    const response = await apiClient.get(`/roles/${id}`);
    return response.data;
  },

  async createRole(payload) {
    const response = await apiClient.post("/roles", payload);
    return response.data;
  },

  async updateRole(id, payload) {
    const response = await apiClient.put(`/roles/${id}`, payload);
    return response.data;
  },

  async deleteRole(id) {
    const response = await apiClient.delete(`/roles/${id}`);
    return response.data;
  },

  async getTrashedRoles(params = {}) {
    const response = await apiClient.get("/roles/trashed", { params });
    return response.data;
  },

  async restoreRole(id) {
    const response = await apiClient.post(`/roles/${id}/restore`);
    return response.data;
  },

  async forceDeleteRole(id) {
    const response = await apiClient.delete(`/roles/${id}/force`);
    return response.data;
  },
};

export default roleService;
