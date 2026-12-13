import apiClient from "./client";

const generalLedgerService = {
  /**
   * Mengambil daftar akun level 4 yang aktif.
   */
  async getAccounts(params = {}) {
    const response = await apiClient.get("/general-ledger/accounts", {
      params,
    });

    return response.data;
  },

  /**
   * Mengambil ringkasan buku besar suatu akun.
   */
  async getAccountSummary(accountId, params = {}) {
    const response = await apiClient.get(
      `/general-ledger/accounts/${accountId}/summary`,
      { params },
    );

    return response.data;
  },

  /**
   * Mengambil transaksi buku besar suatu akun.
   */
  async getAccountTransactions(accountId, params = {}) {
    const response = await apiClient.get(
      `/general-ledger/accounts/${accountId}/transactions`,
      { params },
    );

    return response.data;
  },

  /**
   * Mengambil laporan Neraca Saldo (Trial Balance).
   */
  async getTrialBalance(params = {}) {
    const response = await apiClient.get("/general-ledger/trial-balance", {
      params,
    });

    return response.data;
  },
};

export default generalLedgerService;
