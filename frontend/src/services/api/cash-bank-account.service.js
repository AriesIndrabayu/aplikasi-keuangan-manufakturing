import apiClient from "./client";

const cashBankAccountService = {
  async getCashBankAccounts(params = {}) {
    const response = await apiClient.get("/cash-bank-accounts", { params });
    return response.data;
  },

  async getCashBankAccount(id) {
    const response = await apiClient.get(`/cash-bank-accounts/${id}`);
    return response.data;
  },

  async createCashBankAccount(payload) {
    const response = await apiClient.post("/cash-bank-accounts", payload);
    return response.data;
  },

  async updateCashBankAccount(id, payload) {
    const response = await apiClient.put(`/cash-bank-accounts/${id}`, payload);
    return response.data;
  },

  async deleteCashBankAccount(id) {
    const response = await apiClient.delete(`/cash-bank-accounts/${id}`);
    return response.data;
  },

  async getTrashedCashBankAccounts(params = {}) {
    const response = await apiClient.get("/cash-bank-accounts/trashed", { params });
    return response.data;
  },

  async restoreCashBankAccount(id) {
    const response = await apiClient.post(`/cash-bank-accounts/${id}/restore`);
    return response.data;
  },

  async forceDeleteCashBankAccount(id) {
    const response = await apiClient.delete(`/cash-bank-accounts/${id}/force`);
    return response.data;
  },
};

export default cashBankAccountService;
