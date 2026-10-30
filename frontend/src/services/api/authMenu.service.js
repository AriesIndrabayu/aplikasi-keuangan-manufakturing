import apiClient from "./client";

const authMenuService = {
  async getMenus() {
    const response = await apiClient.get("/auth/menus");

    return response.data.data;
  },
};

export default authMenuService;
