import apiClient from "./client";

const taxCodeService = {
  async getTaxCodes(params = {}) {
    const response = await apiClient.get("/tax-codes", { params });
    return response.data;
  },

  async getTaxCode(id) {
    const response = await apiClient.get(`/tax-codes/${id}`);
    return response.data;
  },

  async createTaxCode(payload) {
    const response = await apiClient.post("/tax-codes", payload);
    return response.data;
  },

  async updateTaxCode(id, payload) {
    const response = await apiClient.put(`/tax-codes/${id}`, payload);
    return response.data;
  },

  async deleteTaxCode(id) {
    const response = await apiClient.delete(`/tax-codes/${id}`);
    return response.data;
  },

  async getTrashedTaxCodes(params = {}) {
    const response = await apiClient.get("/tax-codes/trashed", { params });
    return response.data;
  },

  async restoreTaxCode(id) {
    const response = await apiClient.post(`/tax-codes/${id}/restore`);
    return response.data;
  },

  async forceDeleteTaxCode(id) {
    const response = await apiClient.delete(`/tax-codes/${id}/force`);
    return response.data;
  },
};

export default taxCodeService;
