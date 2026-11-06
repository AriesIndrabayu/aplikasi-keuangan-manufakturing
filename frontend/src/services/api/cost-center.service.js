import apiClient from "./client";

const costCenterService = {
  async getCostCenters(params = {}) {
    const response = await apiClient.get("/cost-centers", { params });
    return response.data;
  },

  async getCostCenter(id) {
    const response = await apiClient.get(`/cost-centers/${id}`);
    return response.data;
  },

  async createCostCenter(payload) {
    const response = await apiClient.post("/cost-centers", payload);
    return response.data;
  },

  async updateCostCenter(id, payload) {
    const response = await apiClient.put(`/cost-centers/${id}`, payload);
    return response.data;
  },

  async deleteCostCenter(id) {
    const response = await apiClient.delete(`/cost-centers/${id}`);
    return response.data;
  },

  async getTrashedCostCenters(params = {}) {
    const response = await apiClient.get("/cost-centers/trashed", { params });
    return response.data;
  },

  async restoreCostCenter(id) {
    const response = await apiClient.post(`/cost-centers/${id}/restore`);
    return response.data;
  },

  async forceDeleteCostCenter(id) {
    const response = await apiClient.delete(`/cost-centers/${id}/force`);
    return response.data;
  },
};

export default costCenterService;
