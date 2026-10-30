import apiClient from "./client";

const authService = {
  async login(credentials) {
    const response = await apiClient.post("/auth/login", credentials);
    return response.data.data;
  },

  async me() {
    const response = await apiClient.get("/auth/me");
    return response.data.data;
  },

  async refresh() {
    const response = await apiClient.post("/auth/refresh");
    return response.data.data;
  },

  async logout() {
    const response = await apiClient.post("/auth/logout");
    return response.data.data;
  },

  async changePassword({
    currentPassword,
    newPassword,
    newPasswordConfirmation,
  }) {
    const response = await apiClient.post("/auth/change-password", {
      current_password: currentPassword,
      new_password: newPassword,
      new_password_confirmation: newPasswordConfirmation,
    });

    return response.data.data;
  },

  async forgotPassword(identifier) {
    const response = await apiClient.post("/auth/forgot-password", {
      identifier,
    });

    return response.data.data;
  },

  async verifyResetPassword(resetToken, otp) {
    const response = await apiClient.post("/auth/reset-password/verify", {
      reset_token: resetToken,
      otp,
    });

    return response.data.data;
  },

  async resetPassword({
    resetToken,
    otp,
    newPassword,
    newPasswordConfirmation,
  }) {
    const response = await apiClient.post("/auth/reset-password", {
      reset_token: resetToken,
      otp,
      new_password: newPassword,
      new_password_confirmation: newPasswordConfirmation,
    });

    return response.data.data;
  },
};

export default authService;
