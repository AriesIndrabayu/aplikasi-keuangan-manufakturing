import authService from "../api/auth.service";
import tokenRefresh from "./tokenRefresh";
import { useAuthStore } from "../../stores/auth.store";
import { useAuthMenuStore } from "../../stores/authMenu.store";
import { useMenuStore } from "../../stores/menu.store";

const logout = async () => {
  const authStore = useAuthStore();
  const authMenuStore = useAuthMenuStore();
  const menuStore = useMenuStore();

  try {
    await authService.logout();
  } catch (error) {
    console.warn(
      "[AUTH] Logout API request failed. Clearing local authentication state.",
      error,
    );
  } finally {
    tokenRefresh.stop();
    authMenuStore.clearMenus();
    menuStore.clearMenus();
    authStore.clearAuth();
  }
};

export default logout;
