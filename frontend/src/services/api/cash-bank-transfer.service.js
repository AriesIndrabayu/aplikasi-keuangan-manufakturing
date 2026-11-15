import apiClient from "./client";

const cashBankTransferService = {
  // Mengambil daftar transfer dengan pagination dan filter.
  async getCashBankTransfers(params = {}) {
    const response = await apiClient.get("/cash-bank-transfers", {
      params,
    });

    return response.data;
  },

  // Mengambil detail transfer.
  async getCashBankTransfer(id) {
    const response = await apiClient.get(`/cash-bank-transfers/${id}`);

    return response.data;
  },

  // Membuat transfer baru.
  async createCashBankTransfer(payload) {
    const response = await apiClient.post("/cash-bank-transfers", payload);

    return response.data;
  },

  // Memperbarui transfer draft.
  async updateCashBankTransfer(id, payload) {
    const response = await apiClient.put(`/cash-bank-transfers/${id}`, payload);

    return response.data;
  },

  // Menghapus transfer draft.
  async deleteCashBankTransfer(id) {
    const response = await apiClient.delete(`/cash-bank-transfers/${id}`);

    return response.data;
  },

  // Melakukan posting transfer.
  async postCashBankTransfer(id) {
    const response = await apiClient.post(`/cash-bank-transfers/${id}/post`);

    return response.data;
  },

  // Melakukan reversal transfer.
  async reverseCashBankTransfer(id) {
    const response = await apiClient.post(`/cash-bank-transfers/${id}/reverse`);

    return response.data;
  },

  // Mengambil daftar transfer yang sudah di-soft-delete.
  async getTrashedCashBankTransfers(params = {}) {
    const response = await apiClient.get("/cash-bank-transfers/trashed", {
      params,
    });

    return response.data;
  },

  // Memulihkan transfer yang sudah di-soft-delete.
  async restoreCashBankTransfer(id) {
    const response = await apiClient.post(`/cash-bank-transfers/${id}/restore`);

    return response.data;
  },

  // Menghapus transfer secara permanen.
  async forceDeleteCashBankTransfer(id) {
    const response = await apiClient.delete(`/cash-bank-transfers/${id}/force`);

    return response.data;
  },
};

export default cashBankTransferService;
