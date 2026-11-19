import apiClient from "./client";

const cashBankBalanceService = {
  /**
   * Mengambil saldo seluruh rekening kas dan bank
   * berdasarkan rentang tanggal.
   */
  async getCashBankBalances(params = {}) {
    const response = await apiClient.get("/cash-bank-balances", {
      params,
    });

    return response.data;
  },
};

export default cashBankBalanceService;
