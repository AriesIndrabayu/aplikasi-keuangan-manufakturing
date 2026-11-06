import apiClient from "./client";

const departmentService = {
  async getDepartments(params = {}) {
    const response = await apiClient.get("/departments", { params });
    return response.data;
  },

  async getDepartment(id) {
    const response = await apiClient.get(`/departments/${id}`);
    return response.data;
  },

  async createDepartment(payload) {
    const response = await apiClient.post("/departments", payload);
    return response.data;
  },

  async updateDepartment(id, payload) {
    const response = await apiClient.put(`/departments/${id}`, payload);
    return response.data;
  },

  async deleteDepartment(id) {
    const response = await apiClient.delete(`/departments/${id}`);
    return response.data;
  },

  async getTrashedDepartments(params = {}) {
    const response = await apiClient.get("/departments/trashed", { params });
    return response.data;
  },

  async restoreDepartment(id) {
    const response = await apiClient.post(`/departments/${id}/restore`);
    return response.data;
  },

  async forceDeleteDepartment(id) {
    const response = await apiClient.delete(`/departments/${id}/force`);
    return response.data;
  },
};

export default departmentService;
