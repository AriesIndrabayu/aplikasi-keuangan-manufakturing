import apiClient from "./client";

const financialReportsService = {
  /**
   * Mengambil laporan Neraca (Balance Sheet).
   */
  async getBalanceSheet(params = {}) {
    const response = await apiClient.get(
      "/financial-reports/balance-sheet",
      { params },
    );

    return response.data;
  },

  /**
   * Mengambil laporan Laba Rugi (Income Statement).
   */
  async getIncomeStatement(params = {}) {
    const response = await apiClient.get(
      "/financial-reports/income-statement",
      { params },
    );

    return response.data;
  },

  /**
   * Mengambil laporan Ringkasan Kas (Cash Summary).
   */
  async getCashSummary(params = {}) {
    const response = await apiClient.get(
      "/financial-reports/cash-summary",
      { params },
    );

    return response.data;
  },

  /**
   * Mengambil laporan Perubahan Ekuitas.
   */
  async getChangesInEquity(params = {}) {
    const response = await apiClient.get(
      "/financial-reports/changes-in-equity",
      { params },
    );

    return response.data;
  },

  /**
   * Mengambil daftar transaksi yang sudah terposting.
   */
  async getPostedTransactions(params = {}) {
    const response = await apiClient.get(
      "/financial-reports/posted-transactions",
      { params },
    );

    return response.data;
  },
};

export default financialReportsService;
