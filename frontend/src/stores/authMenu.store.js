import { defineStore } from "pinia";
import authMenuService from "../services/api/authMenu.service";

let menuLoadPromise = null;

export const useAuthMenuStore = defineStore("authMenu", {
  state: () => ({
    menus: [],
    isLoading: false,
    isLoaded: false,
    error: null,
  }),

  getters: {
    currentMenus: (state) => state.menus,

    hasMenus: (state) => state.menus.length > 0,

    allowedRouteNames: (state) => {
      const routeNames = [];

      const collectRoutes = (menus) => {
        menus.forEach((menu) => {
          if (menu.route_name) {
            routeNames.push(menu.route_name);
          }

          if (Array.isArray(menu.children) && menu.children.length > 0) {
            collectRoutes(menu.children);
          }
        });
      };

      collectRoutes(state.menus);

      return routeNames;
    },
  },

  actions: {
    async fetchMenus() {
      if (this.isLoaded) {
        return this.menus;
      }

      if (menuLoadPromise) {
        return menuLoadPromise;
      }

      this.isLoading = true;
      this.error = null;

      menuLoadPromise = (async () => {
        try {
          const menus = await authMenuService.getMenus();

          this.menus = menus ?? [];
          this.isLoaded = true;

          return this.menus;
        } catch (error) {
          this.error = error;
          this.isLoaded = false;

          throw error;
        } finally {
          this.isLoading = false;
          menuLoadPromise = null;
        }
      })();

      return menuLoadPromise;
    },

    async ensureLoaded() {
      if (this.isLoaded) {
        return this.menus;
      }

      return this.fetchMenus();
    },

    hasRouteAccess(routeName) {
      if (!routeName) {
        return true;
      }

      return this.allowedRouteNames.includes(routeName);
    },

    clearMenus() {
      this.menus = [];
      this.isLoading = false;
      this.isLoaded = false;
      this.error = null;
      menuLoadPromise = null;
    },
  },
});
