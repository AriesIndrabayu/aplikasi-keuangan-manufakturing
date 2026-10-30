import { useAuthStore } from "../stores/auth.store";
import { useAuthMenuStore } from "../stores/authMenu.store";

const setupRouterGuards = (router) => {
  router.beforeEach(async (to) => {
    const authStore = useAuthStore();
    const authMenuStore = useAuthMenuStore();

    const requiresAuth = to.meta.requiresAuth === true;
    const menuRouteName = to.meta.menuRouteName ?? null;
    const requiredPermission = to.meta.permission ?? null;

    // 1. Authentication
    if (requiresAuth && !authStore.isAuthenticated) {
      return {
        name: "login",
      };
    }

    // 2. Guest route
    if (to.name === "login" && authStore.isAuthenticated) {
      return {
        name: "dashboard",
      };
    }

    // 3. Public route
    if (!requiresAuth) {
      return true;
    }

    // 4. Permission authorization
    if (requiredPermission) {
      const hasPermission = authStore.hasPermission(requiredPermission);

      console.debug("[ROUTER GUARD] Permission check.", {
        route: to.name,
        requiredPermission,
        isAuthenticated: authStore.isAuthenticated,
        isDeveloper: authStore.isDeveloper,
        isSuperAdmin: authStore.isSuperAdmin,
        user: authStore.currentUser,
        permissions: authStore.permissions,
        hasPermission,
      });

      if (!hasPermission) {
        return {
          name: "forbidden",
        };
      }
    }

    // 5. Menu authorization
    if (!menuRouteName) {
      return true;
    }

    try {
      await authMenuStore.ensureLoaded();
    } catch (error) {
      console.error(
        "[ROUTER GUARD] Failed to load authorization menus.",
        error,
      );

      return {
        name: "forbidden",
      };
    }

    const hasAccess = authMenuStore.hasRouteAccess(menuRouteName);

    if (!hasAccess) {
      return {
        name: "forbidden",
      };
    }

    return true;
  });
};

export default setupRouterGuards;
