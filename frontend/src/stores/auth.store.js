import { defineStore } from "pinia";
import authStorage from "../utils/authStorage";

export const useAuthStore = defineStore("auth", {
  state: () => ({
    user: null,
    token: null,
    tokenType: null,
    expiresAt: null,
    rememberMe: false,
    isAuthenticated: false,
  }),

  getters: {
    currentUser: (state) => state.user,
    isDeveloper: (state) => Boolean(state.user?.is_developer),

    isSuperAdmin: (state) => Boolean(state.user?.is_super_admin),

    permissions: (state) => state.user?.permissions ?? [],

    hasPermission: (state) => (permission) => {
      if (state.user?.is_developer || state.user?.is_super_admin) {
        return true;
      }

      return (state.user?.permissions ?? []).includes(permission);
    },

    hasAnyPermission: (state) => (permissions) => {
      if (state.user?.is_developer || state.user?.is_super_admin) {
        return true;
      }

      const userPermissions = state.user?.permissions ?? [];

      return permissions.some((permission) =>
        userPermissions.includes(permission),
      );
    },
    accessToken: (state) => state.token,
    authenticationTokenType: (state) => state.tokenType,
    tokenExpiresAt: (state) => state.expiresAt,

    tokenExpiresInMs: (state) => () => {
      if (!state.expiresAt) {
        return null;
      }

      return state.expiresAt - Date.now();
    },

    tokenExpiresInSeconds: (state) => () => {
      if (!state.expiresAt) {
        return null;
      }

      return Math.floor((state.expiresAt - Date.now()) / 1000);
    },

    isTokenExpired: (state) => () => {
      if (!state.expiresAt) {
        return false;
      }

      return Date.now() >= state.expiresAt;
    },
  },

  actions: {
    setAuth({
      user,
      token,
      tokenType = "Bearer",
      expiresIn,
      rememberMe = false,
    }) {
      const expiresAt = expiresIn ? Date.now() + expiresIn * 1000 : null;

      this.user = user;
      this.token = token;
      this.tokenType = tokenType;
      this.expiresAt = expiresAt;
      this.rememberMe = Boolean(rememberMe);
      this.isAuthenticated = Boolean(token);

      authStorage.save({
        user: this.user,
        token: this.token,
        tokenType: this.tokenType,
        expiresAt: this.expiresAt,
        rememberMe: this.rememberMe,
      });
    },

    restoreAuth() {
      const session = authStorage.get();

      if (!session?.token) {
        return false;
      }

      this.user = session.user ?? null;
      this.token = session.token;
      this.tokenType = session.tokenType ?? "Bearer";
      this.expiresAt = session.expiresAt ?? null;
      this.rememberMe = Boolean(session.rememberMe);
      this.isAuthenticated = true;

      return true;
    },

    setUser(user) {
      this.user = user;

      if (this.token) {
        authStorage.save({
          user: this.user,
          token: this.token,
          tokenType: this.tokenType,
          expiresAt: this.expiresAt,
          rememberMe: this.rememberMe,
        });
      }
    },

    clearAuth() {
      this.user = null;
      this.token = null;
      this.tokenType = null;
      this.expiresAt = null;
      this.rememberMe = false;
      this.isAuthenticated = false;

      authStorage.clear();
    },
  },
});
