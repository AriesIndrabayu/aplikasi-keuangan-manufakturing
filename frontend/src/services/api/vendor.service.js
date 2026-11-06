import apiClient from "./client";

const vendorService = {
  async getVendors(params = {}) {
    const response = await apiClient.get("/vendors", { params });
    return response.data;
  },

  async getVendor(id) {
    const response = await apiClient.get(`/vendors/${id}`);
    return response.data;
  },

  async createVendor(payload) {
    const response = await apiClient.post("/vendors", payload);
    return response.data;
  },

  async updateVendor(id, payload) {
    const response = await apiClient.put(`/vendors/${id}`, payload);
    return response.data;
  },

  async deleteVendor(id) {
    const response = await apiClient.delete(`/vendors/${id}`);
    return response.data;
  },

  async getTrashedVendors(params = {}) {
    const response = await apiClient.get("/vendors/trashed", { params });
    return response.data;
  },

  async restoreVendor(id) {
    const response = await apiClient.post(`/vendors/${id}/restore`);
    return response.data;
  },

  async forceDeleteVendor(id) {
    const response = await apiClient.delete(`/vendors/${id}/force`);
    return response.data;
  },
};

export default vendorService;
