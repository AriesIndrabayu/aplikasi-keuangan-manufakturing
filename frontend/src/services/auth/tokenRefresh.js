import { useAuthStore } from "../../stores/auth.store";
import authService from "../api/auth.service";

const TOKEN_REFRESH_THRESHOLD_MS = 5 * 60 * 1000;
const TOKEN_REFRESH_RETRY_DELAY_MS = 60 * 1000;

let refreshTimer = null;
let refreshInProgress = false;

const isAuthenticationError = (error) => {
  return error?.response?.status === 401;
};

const clearRefreshTimer = () => {
  if (refreshTimer) {
    clearTimeout(refreshTimer);
    refreshTimer = null;
  }
};

const scheduleRefresh = (delayOverride = null) => {
  clearRefreshTimer();

  const authStore = useAuthStore();

  if (!authStore.isAuthenticated || !authStore.tokenExpiresAt) {
    return;
  }

  const refreshAt = authStore.tokenExpiresAt - TOKEN_REFRESH_THRESHOLD_MS;

  const delay =
    delayOverride !== null
      ? delayOverride
      : Math.max(refreshAt - Date.now(), 0);

  refreshTimer = setTimeout(async () => {
    refreshTimer = null;

    await refreshAccessToken();
  }, delay);
};

const refreshAccessToken = async () => {
  if (refreshInProgress) {
    return;
  }

  const authStore = useAuthStore();

  if (!authStore.isAuthenticated || !authStore.accessToken) {
    return;
  }

  refreshInProgress = true;

  try {
    const result = await authService.refresh();

    if (!authStore.isAuthenticated) {
      return;
    }

    authStore.setAuth({
      user: authStore.currentUser,
      token: result.access_token,
      tokenType: result.token_type,
      expiresIn: result.expires_in,
      rememberMe: authStore.rememberMe,
    });

    console.info("[AUTH] Access token refreshed.");

    scheduleRefresh();
  } catch (error) {
    console.warn("[AUTH] Proactive token refresh failed.", error);

    if (isAuthenticationError(error)) {
      clearRefreshTimer();
      authStore.clearAuth();
      return;
    }

    scheduleRefresh(TOKEN_REFRESH_RETRY_DELAY_MS);
  } finally {
    refreshInProgress = false;
  }
};

const tokenRefresh = {
  start() {
    scheduleRefresh();
  },

  stop() {
    clearRefreshTimer();
  },

  refreshNow() {
    return refreshAccessToken();
  },
};

export default tokenRefresh;
