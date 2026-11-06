import apiClient from "./client";

const accountService = {
  async getAccounts(params = {}) {
    const response = await apiClient.get("/accounts", { params });
    return response.data;
  },

  async getAccount(id) {
    const response = await apiClient.get(`/accounts/${id}`);
    return response.data;
  },

  async createAccount(payload) {
    const response = await apiClient.post("/accounts", payload);
    return response.data;
  },

  async updateAccount(id, payload) {
    const response = await apiClient.put(`/accounts/${id}`, payload);
    return response.data;
  },

  async deleteAccount(id) {
    const response = await apiClient.delete(`/accounts/${id}`);
    return response.data;
  },

  async getTrashedAccounts(params = {}) {
    const response = await apiClient.get("/accounts/trashed", { params });
    return response.data;
  },

  async restoreAccount(id) {
    const response = await apiClient.post(`/accounts/${id}/restore`);
    return response.data;
  },

  async forceDeleteAccount(id) {
    const response = await apiClient.delete(`/accounts/${id}/force`);
    return response.data;
  },
};

export default accountService;
