import apiClient from "./client";

const fiscalYearService = {
  async getFiscalYears(params = {}) { const response = await apiClient.get("/fiscal-years", { params }); return response.data; },
  async getFiscalYear(id) { const response = await apiClient.get(`/fiscal-years/${id}`); return response.data; },
  async createFiscalYear(payload) { const response = await apiClient.post("/fiscal-years", payload); return response.data; },
  async updateFiscalYear(id, payload) { const response = await apiClient.put(`/fiscal-years/${id}`, payload); return response.data; },
  async deleteFiscalYear(id) { const response = await apiClient.delete(`/fiscal-years/${id}`); return response.data; },
  async getTrashedFiscalYears(params = {}) { const response = await apiClient.get("/fiscal-years/trashed", { params }); return response.data; },
  async restoreFiscalYear(id) { const response = await apiClient.post(`/fiscal-years/${id}/restore`); return response.data; },
  async forceDeleteFiscalYear(id) { const response = await apiClient.delete(`/fiscal-years/${id}/force`); return response.data; },
};
export default fiscalYearService;
