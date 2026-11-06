import apiClient from "./client";

const customerService = {
  async getCustomers(params = {}) {
    const response = await apiClient.get("/customers", { params });
    return response.data;
  },

  async getCustomer(id) {
    const response = await apiClient.get(`/customers/${id}`);
    return response.data;
  },

  async createCustomer(payload) {
    const response = await apiClient.post("/customers", payload);
    return response.data;
  },

  async updateCustomer(id, payload) {
    const response = await apiClient.put(`/customers/${id}`, payload);
    return response.data;
  },

  async deleteCustomer(id) {
    const response = await apiClient.delete(`/customers/${id}`);
    return response.data;
  },

  async getTrashedCustomers(params = {}) {
    const response = await apiClient.get("/customers/trashed", { params });
    return response.data;
  },

  async restoreCustomer(id) {
    const response = await apiClient.post(`/customers/${id}/restore`);
    return response.data;
  },

  async forceDeleteCustomer(id) {
    const response = await apiClient.delete(`/customers/${id}/force`);
    return response.data;
  },
};

export default customerService;
