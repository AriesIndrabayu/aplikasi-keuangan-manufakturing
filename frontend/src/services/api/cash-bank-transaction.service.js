import apiClient from "./client";

const cashBankTransactionService = {
  // Mengambil daftar transaksi dengan pagination dan filter.
  async getCashBankTransactions(params = {}) {
    const response = await apiClient.get("/cash-bank-transactions", {
      params,
    });

    return response.data;
  },

  // Mengambil detail transaksi.
  async getCashBankTransaction(id) {
    const response = await apiClient.get(`/cash-bank-transactions/${id}`);

    return response.data;
  },

  // Membuat transaksi baru.
  async createCashBankTransaction(payload) {
    const response = await apiClient.post("/cash-bank-transactions", payload);

    return response.data;
  },

  // Memperbarui transaksi draft.
  async updateCashBankTransaction(id, payload) {
    const response = await apiClient.put(
      `/cash-bank-transactions/${id}`,
      payload,
    );

    return response.data;
  },

  // Menghapus transaksi draft.
  async deleteCashBankTransaction(id) {
    const response = await apiClient.delete(`/cash-bank-transactions/${id}`);

    return response.data;
  },

  // Melakukan posting transaksi.
  async postCashBankTransaction(id) {
    const response = await apiClient.post(`/cash-bank-transactions/${id}/post`);

    return response.data;
  },

  // Melakukan reversal transaksi.
  async reverseCashBankTransaction(id) {
    const response = await apiClient.post(
      `/cash-bank-transactions/${id}/reverse`,
    );

    return response.data;
  },

  // Mengambil daftar transaksi yang sudah di-soft-delete.
  async getTrashedCashBankTransactions(params = {}) {
    const response = await apiClient.get("/cash-bank-transactions/trashed", {
      params,
    });

    return response.data;
  },

  // Memulihkan transaksi yang sudah di-soft-delete.
  async restoreCashBankTransaction(id) {
    const response = await apiClient.post(
      `/cash-bank-transactions/${id}/restore`,
    );

    return response.data;
  },

  // Menghapus transaksi secara permanen.
  async forceDeleteCashBankTransaction(id) {
    const response = await apiClient.delete(
      `/cash-bank-transactions/${id}/force`,
    );

    return response.data;
  },
};

export default cashBankTransactionService;
