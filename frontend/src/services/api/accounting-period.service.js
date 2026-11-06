import apiClient from "./client";

const accountingPeriodService = {
  async getAccountingPeriods(params = {}) { const response = await apiClient.get("/accounting-periods", { params }); return response.data; },
  async getAccountingPeriod(id) { const response = await apiClient.get(`/accounting-periods/${id}`); return response.data; },
  async createAccountingPeriod(payload) { const response = await apiClient.post("/accounting-periods", payload); return response.data; },
  async updateAccountingPeriod(id, payload) { const response = await apiClient.put(`/accounting-periods/${id}`, payload); return response.data; },
  async deleteAccountingPeriod(id) { const response = await apiClient.delete(`/accounting-periods/${id}`); return response.data; },
  async getTrashedAccountingPeriods(params = {}) { const response = await apiClient.get("/accounting-periods/trashed", { params }); return response.data; },
  async restoreAccountingPeriod(id) { const response = await apiClient.post(`/accounting-periods/${id}/restore`); return response.data; },
  async forceDeleteAccountingPeriod(id) { const response = await apiClient.delete(`/accounting-periods/${id}/force`); return response.data; },
};
export default accountingPeriodService;
