import authService from "../api/auth.service";
import { useAuthStore } from "../../stores/auth.store";

const bootstrapAuth = async () => {
  const authStore = useAuthStore();

  const restored = authStore.restoreAuth();

  if (!restored) {
    return false;
  }

  try {
    const user = await authService.me();

    authStore.setUser(user);

    return true;
  } catch (error) {
    console.warn(
      "[AUTH] Session validation failed. Clearing authentication state.",
      error,
    );

    authStore.clearAuth();

    return false;
  }
};

export default bootstrapAuth;
