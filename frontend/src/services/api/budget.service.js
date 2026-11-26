import apiClient from "./client";

const budgetService = {
  // =========================
  // Budget
  // =========================

  async getBudgets(params = {}) {
    const response = await apiClient.get("/budgets", { params });
    return response.data;
  },

  async getBudget(id) {
    const response = await apiClient.get(`/budgets/${id}`);
    return response.data;
  },

  async createBudget(payload) {
    const response = await apiClient.post("/budgets", payload);
    return response.data;
  },

  async updateBudget(id, payload) {
    const response = await apiClient.put(`/budgets/${id}`, payload);
    return response.data;
  },

  async deleteBudget(id) {
    const response = await apiClient.delete(`/budgets/${id}`);
    return response.data;
  },

  async getTrashedBudgets(params = {}) {
    const response = await apiClient.get("/budgets/trashed", { params });
    return response.data;
  },

  async restoreBudget(id) {
    const response = await apiClient.post(`/budgets/${id}/restore`);
    return response.data;
  },

  async forceDeleteBudget(id) {
    const response = await apiClient.delete(`/budgets/${id}/force`);
    return response.data;
  },

  // =========================
  // Budget Lines
  // =========================

  async getBudgetLines(budgetId, params = {}) {
    const response = await apiClient.get(`/budgets/${budgetId}/lines`, {
      params,
    });
    return response.data;
  },

  async createBudgetLine(budgetId, payload) {
    const response = await apiClient.post(
      `/budgets/${budgetId}/lines`,
      payload,
    );
    return response.data;
  },

  async updateBudgetLine(budgetId, lineId, payload) {
    const response = await apiClient.put(
      `/budgets/${budgetId}/lines/${lineId}`,
      payload,
    );
    return response.data;
  },

  async deleteBudgetLine(budgetId, lineId) {
    const response = await apiClient.delete(
      `/budgets/${budgetId}/lines/${lineId}`,
    );
    return response.data;
  },

  // =========================
  // Master Data
  // =========================

  async getFiscalYears(params = {}) {
    const response = await apiClient.get("/fiscal-years", { params });
    return response.data;
  },

  async getAccountingPeriods(params = {}) {
    const response = await apiClient.get("/accounting-periods", { params });
    return response.data;
  },

  async getAccounts(params = {}) {
    const response = await apiClient.get("/accounts", {
      params: {
        page: 1,
        per_page: 100,
        ...params,
      },
    });
    return response.data;
  },

  async getCostCenters(params = {}) {
    const response = await apiClient.get("/cost-centers", { params });
    return response.data;
  },

  async getDepartments(params = {}) {
    const response = await apiClient.get("/departments", { params });
    return response.data;
  },
};

export default budgetService;
