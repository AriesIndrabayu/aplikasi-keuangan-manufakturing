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

  /**
   * Mengunduh laporan ke format PDF atau Excel.
   */
  async exportReport(report, format, params = {}) {
    const response = await apiClient.get(
      `/financial-reports/${report}/export/${format}`,
      {
        params,
        responseType: "blob",
      },
    );

    return response;
  },

  async exportBalanceSheet(format, params = {}) {
    return this.exportReport("balance-sheet", format, params);
  },

  async exportIncomeStatement(format, params = {}) {
    return this.exportReport("income-statement", format, params);
  },

  async exportCashSummary(format, params = {}) {
    return this.exportReport("cash-summary", format, params);
  },

  async exportChangesInEquity(format, params = {}) {
    return this.exportReport("changes-in-equity", format, params);
  },

  async exportPostedTransactions(format, params = {}) {
    return this.exportReport("posted-transactions", format, params);
  },

};

export default financialReportsService;
