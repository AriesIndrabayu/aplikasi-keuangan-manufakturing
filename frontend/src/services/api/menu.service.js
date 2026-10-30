import apiClient from "./client";

const menuService = {
  async getMenus(params = {}) {
    const response = await apiClient.get("/menus", { params });
    return response.data;
  },

  async getMenu(id) {
    const response = await apiClient.get(`/menus/${id}`);
    return response.data;
  },

  async createMenu(payload) {
    const response = await apiClient.post("/menus", payload);
    return response.data;
  },

  async updateMenu(id, payload) {
    const response = await apiClient.put(`/menus/${id}`, payload);
    return response.data;
  },

  async deleteMenu(id) {
    const response = await apiClient.delete(`/menus/${id}`);
    return response.data;
  },
};

export default menuService;
