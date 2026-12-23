import apiClient from "./client";

const dashboardService = {
  /**
   * Mengambil seluruh ringkasan data Dashboard.
   *
   * @param {Object} params
   * @param {string} params.date_from
   * @param {string} params.date_to
   * @param {string} params.as_of_date
   */
  async getDashboard(params = {}) {
    const response = await apiClient.get("/dashboard", {
      params,
    });

    return response.data;
  },
};

export default dashboardService;
