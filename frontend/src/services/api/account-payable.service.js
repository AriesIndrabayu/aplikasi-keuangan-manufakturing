
import apiClient from "./client";

const accountPayableService = {
  // =====================================================
  // AP BILLS
  // =====================================================

  async getBills(params = {}) {
    const response = await apiClient.get("/ap-bills", { params });
    return response.data;
  },

  async getBill(id) {
    const response = await apiClient.get(`/ap-bills/${id}`);
    return response.data;
  },

  async createBill(payload) {
    const response = await apiClient.post("/ap-bills", payload);
    return response.data;
  },

  async updateBill(id, payload) {
    const response = await apiClient.put(`/ap-bills/${id}`, payload);
    return response.data;
  },

  async deleteBill(id) {
    const response = await apiClient.delete(`/ap-bills/${id}`);
    return response.data;
  },

  async postBill(id) {
    const response = await apiClient.post(`/ap-bills/${id}/post`);
    return response.data;
  },

  // =====================================================
  // AP PAYMENTS
  // =====================================================

  async getPayments(params = {}) {
    const response = await apiClient.get("/ap-payments", { params });
    return response.data;
  },

  async getPayment(id) {
    const response = await apiClient.get(`/ap-payments/${id}`);
    return response.data;
  },

  async createPayment(payload) {
    const response = await apiClient.post("/ap-payments", payload);
    return response.data;
  },

  async updatePayment(id, payload) {
    const response = await apiClient.put(`/ap-payments/${id}`, payload);
    return response.data;
  },

  async deletePayment(id) {
    const response = await apiClient.delete(`/ap-payments/${id}`);
    return response.data;
  },

  async postPayment(id) {
    const response = await apiClient.post(`/ap-payments/${id}/post`);
    return response.data;
  },

  // =====================================================
  // AP PAYMENT ALLOCATIONS
  // =====================================================

  async createPaymentAllocation(paymentId, payload) {
    const response = await apiClient.post(
      `/ap-payments/${paymentId}/allocations`,
      payload,
    );
    return response.data;
  },

  async updatePaymentAllocation(paymentId, allocationId, payload) {
    const response = await apiClient.put(
      `/ap-payments/${paymentId}/allocations/${allocationId}`,
      payload,
    );
    return response.data;
  },

  async deletePaymentAllocation(paymentId, allocationId) {
    const response = await apiClient.delete(
      `/ap-payments/${paymentId}/allocations/${allocationId}`,
    );
    return response.data;
  },

  // =====================================================
  // AP AGING
  // =====================================================

  async getAging(params = {}) {
    const response = await apiClient.get("/ap-aging", { params });
    return response.data;
  },

  async getVendorAging(vendorId, params = {}) {
    const response = await apiClient.get(
      `/vendors/${vendorId}/aging`,
      { params },
    );
    return response.data;
  },

  // =====================================================
  // AP OUTSTANDING
  // =====================================================

  async getOutstanding(params = {}) {
    const response = await apiClient.get("/ap-outstanding", { params });
    return response.data;
  },

  // =====================================================
  // AP MONITORING
  // =====================================================

  async getMonitoring(params = {}) {
    const response = await apiClient.get("/ap-monitoring", { params });
    return response.data;
  },
};

export default accountPayableService;
