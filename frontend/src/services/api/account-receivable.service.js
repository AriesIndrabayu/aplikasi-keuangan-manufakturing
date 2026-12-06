
import apiClient from "./client";

const accountReceivableService = {
  // =====================================================
  // AR INVOICES
  // =====================================================

  async getInvoices(params = {}) {
    const response = await apiClient.get("/ar-invoices", { params });
    return response.data;
  },

  async getInvoice(id) {
    const response = await apiClient.get(`/ar-invoices/${id}`);
    return response.data;
  },

  async createInvoice(payload) {
    const response = await apiClient.post("/ar-invoices", payload);
    return response.data;
  },

  async updateInvoice(id, payload) {
    const response = await apiClient.put(`/ar-invoices/${id}`, payload);
    return response.data;
  },

  async deleteInvoice(id) {
    const response = await apiClient.delete(`/ar-invoices/${id}`);
    return response.data;
  },

  async postInvoice(id) {
    const response = await apiClient.post(`/ar-invoices/${id}/post`);
    return response.data;
  },

  async getInvoiceOutstanding(id) {
    const response = await apiClient.get(
      `/ar-invoices/${id}/outstanding`,
    );
    return response.data;
  },

  // =====================================================
  // AR RECEIPTS
  // =====================================================

  async getReceipts(params = {}) {
    const response = await apiClient.get("/ar-receipts", { params });
    return response.data;
  },

  async getReceipt(id) {
    const response = await apiClient.get(`/ar-receipts/${id}`);
    return response.data;
  },

  async createReceipt(payload) {
    const response = await apiClient.post("/ar-receipts", payload);
    return response.data;
  },

  async updateReceipt(id, payload) {
    const response = await apiClient.put(`/ar-receipts/${id}`, payload);
    return response.data;
  },

  async deleteReceipt(id) {
    const response = await apiClient.delete(`/ar-receipts/${id}`);
    return response.data;
  },

  async postReceipt(id) {
    const response = await apiClient.post(`/ar-receipts/${id}/post`);
    return response.data;
  },

  // =====================================================
  // AR RECEIPT ALLOCATIONS
  // =====================================================

  async createReceiptAllocation(receiptId, payload) {
    const response = await apiClient.post(
      `/ar-receipts/${receiptId}/allocations`,
      payload,
    );
    return response.data;
  },

  async updateReceiptAllocation(receiptId, allocationId, payload) {
    const response = await apiClient.put(
      `/ar-receipts/${receiptId}/allocations/${allocationId}`,
      payload,
    );
    return response.data;
  },

  async deleteReceiptAllocation(receiptId, allocationId) {
    const response = await apiClient.delete(
      `/ar-receipts/${receiptId}/allocations/${allocationId}`,
    );
    return response.data;
  },

  // =====================================================
  // AR OUTSTANDING
  // =====================================================

  async getOutstanding(params = {}) {
    const response = await apiClient.get("/ar-outstanding", { params });
    return response.data;
  },

  async getCustomerOutstanding(customerId, params = {}) {
    const response = await apiClient.get(
      `/customers/${customerId}/outstanding`,
      { params },
    );
    return response.data;
  },

  // =====================================================
  // AR AGING
  // =====================================================

  async getAging(params = {}) {
    const response = await apiClient.get("/ar-aging", { params });
    return response.data;
  },

  async getCustomerAging(customerId, params = {}) {
    const response = await apiClient.get(
      `/customers/${customerId}/aging`,
      { params },
    );
    return response.data;
  },

  // =====================================================
  // AR MONITORING
  // =====================================================

  async getMonitoring(params = {}) {
    const response = await apiClient.get("/ar-monitoring", { params });
    return response.data;
  },

  async getCustomerMonitoring(customerId, params = {}) {
    const response = await apiClient.get(
      `/customers/${customerId}/monitoring`,
      { params },
    );
    return response.data;
  },
};

export default accountReceivableService;
