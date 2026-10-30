import apiClient from "./client";

const userService = {
  async getUsers(params = {}) {
    const response = await apiClient.get("/users", { params });
    return response.data;
  },

  async getUser(id) {
    const response = await apiClient.get(`/users/${id}`);
    return response.data;
  },

  async createUser(payload) {
    const response = await apiClient.post("/users", payload);
    return response.data;
  },

  async updateUser(id, payload) {
    const response = await apiClient.put(`/users/${id}`, payload);
    return response.data;
  },

  async deleteUser(id) {
    const response = await apiClient.delete(`/users/${id}`);
    return response.data;
  },

  async assignRole(userId, roleId) {
    const response = await apiClient.post(`/users/${userId}/roles`, {
      role_id: roleId,
    });
    return response.data;
  },

  async syncRoles(userId, roleIds) {
    const response = await apiClient.put(`/users/${userId}/roles`, {
      role_ids: roleIds,
    });
    return response.data;
  },

  async removeRole(userId, roleId) {
    const response = await apiClient.delete(`/users/${userId}/roles/${roleId}`);
    return response.data;
  },
};

export default userService;
