import axios from "axios";
import env from "../../constants/env";
import { useAuthStore } from "../../stores/auth.store";
import tokenRefresh from "../auth/tokenRefresh";

const PUBLIC_AUTH_ENDPOINTS = new Set([
  "/auth/login",
  "/auth/forgot-password",
  "/auth/reset-password/verify",
  "/auth/reset-password",
]);

const apiClient = axios.create({
  baseURL: env.apiBaseUrl,
  headers: {
    Accept: "application/json",
    "Content-Type": "application/json",
  },
  timeout: 15000,
});

apiClient.interceptors.request.use(
  (config) => {
    if (env.apiLicenseKey) {
      config.headers["X-License-Key"] = env.apiLicenseKey;
    }

    const requestUrl = config.url ?? "";

    if (!PUBLIC_AUTH_ENDPOINTS.has(requestUrl)) {
      const authStore = useAuthStore();
      const token = authStore.accessToken;
      const tokenType = authStore.authenticationTokenType ?? "Bearer";

      if (token) {
        config.headers.Authorization = `${tokenType} ${token}`;
      }
    }

    return config;
  },
  (error) => Promise.reject(error),
);

apiClient.interceptors.response.use(
  (response) => response,
  async (error) => {
    const originalRequest = error.config;

    if (!error.response || error.response.status !== 401) {
      return Promise.reject(error);
    }

    const requestUrl = originalRequest?.url ?? "";

    if (requestUrl === "/auth/refresh") {
      return Promise.reject(error);
    }

    if (originalRequest?._authRetry) {
      const authStore = useAuthStore();

      authStore.clearAuth();

      return Promise.reject(error);
    }

    originalRequest._authRetry = true;

    try {
      await tokenRefresh.refreshNow();

      const authStore = useAuthStore();

      if (!authStore.isAuthenticated || !authStore.accessToken) {
        return Promise.reject(error);
      }

      const tokenType = authStore.authenticationTokenType ?? "Bearer";

      originalRequest.headers.Authorization = `${tokenType} ${authStore.accessToken}`;

      return apiClient(originalRequest);
    } catch (refreshError) {
      return Promise.reject(refreshError);
    }
  },
);

export default apiClient;
