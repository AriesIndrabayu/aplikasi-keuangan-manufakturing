import apiClient from "./client";

const permissionService = {
  async getPermissions(params = {}) {
    const response = await apiClient.get("/permissions", {
      params,
    });
    return response.data;
  },
};

export default permissionService;
