import { createRouter, createWebHistory } from "vue-router";

import AuthLayout from "../layouts/AuthLayout.vue";
import AppLayout from "../layouts/AppLayout.vue";

import LoginView from "../views/auth/LoginView.vue";
import DashboardView from "../views/dashboard/DashboardView.vue";
import NotFoundView from "../views/NotFoundView.vue";
import ForbiddenView from "../views/ForbiddenView.vue";

import ForgotPasswordView from "../views/auth/ForgotPasswordView.vue";
import ResetPasswordView from "../views/auth/ResetPasswordView.vue";

import ChangePasswordView from "../views/auth/ChangePasswordView.vue";
import ProfileView from "../views/auth/ProfileView.vue";

import UsersView from "../views/administration/UsersView.vue";
import RolesView from "../views/administration/RolesView.vue";
import MenusView from "../views/administration/MenusView.vue";

import setupRouterGuards from "./guards";

const routes = [
  {
    path: "/login",
    component: AuthLayout,
    children: [
      {
        path: "",
        name: "login",
        component: LoginView,
        meta: {
          title: "Login",
          requiresAuth: false,
        },
      },
    ],
  },

  {
    path: "/forgot-password",
    component: AuthLayout,
    children: [
      {
        path: "",
        name: "forgot-password",
        component: ForgotPasswordView,
        meta: {
          title: "Lupa Password",
          requiresAuth: false,
        },
      },
    ],
  },

  {
    path: "/reset-password",
    component: AuthLayout,
    children: [
      {
        path: "",
        name: "reset-password",
        component: ResetPasswordView,
        meta: {
          title: "Reset Password",
          requiresAuth: false,
        },
      },
    ],
  },

  {
    path: "/",
    component: AppLayout,
    children: [
      {
        path: "",
        redirect: "/dashboard",
      },
      {
        path: "dashboard",
        name: "dashboard",
        component: DashboardView,
        meta: {
          title: "Dashboard",
          requiresAuth: true,
          permission: null,
          menuRouteName: "dashboard",
        },
      },
      {
        path: "profile",
        name: "profile",
        component: ProfileView,
        meta: {
          title: "Profil Pengguna",
          requiresAuth: true,
        },
      },
      {
        path: "change-password",
        name: "change-password",
        component: ChangePasswordView,
        meta: {
          title: "Ubah Password",
          requiresAuth: true,
        },
      },
      {
        path: "administration/users",
        name: "users",
        component: UsersView,
        meta: {
          title: "Manajemen Pengguna",
          requiresAuth: true,
          permission: "users.view",
          menuRouteName: "api.v1.users.index",
        },
      },
      {
        path: "administration/roles",
        name: "roles",
        component: RolesView,
        meta: {
          title: "Manajemen Roles",
          requiresAuth: true,
          permission: "roles.view",
          menuRouteName: "api.v1.roles.index",
        },
      },
      {
        path: "administration/menus",
        name: "menus",
        component: MenusView,
        meta: {
          title: "Manajemen Menu",
          requiresAuth: true,
          permission: "menus.view",
          menuRouteName: "api.v1.menus.index",
        },
      },
    ],
  },

  {
    path: "/403",
    name: "forbidden",
    component: ForbiddenView,
    meta: {
      title: "403 - Forbidden",
      requiresAuth: true,
    },
  },

  {
    path: "/:pathMatch(.*)*",
    name: "not-found",
    component: NotFoundView,
    meta: {
      title: "404",
      requiresAuth: false,
    },
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

setupRouterGuards(router);

export default router;
