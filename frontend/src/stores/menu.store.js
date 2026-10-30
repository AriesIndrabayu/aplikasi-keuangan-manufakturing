import { defineStore } from "pinia";

import { useAuthMenuStore } from "./authMenu.store";

const MENU_CONFIG = {
  DASHBOARD: {
    icon: "speedometer2",
    to: "/dashboard",
  },

  ADMINISTRASI: {
    icon: "shield-lock",
  },
  USERS: {
    icon: "people",
    to: "/administration/users",
  },
  ROLES: {
    icon: "shield",
    to: "/administration/roles",
  },
  MENUS: {
    icon: "list-ul",
    to: "/administration/menus",
  },
};

const SECTION_CONFIG = {
  DASHBOARD: "MENU UTAMA",
  ADMINISTRASI: "MODUL SISTEM",
  USERS: "MODUL SISTEM",
  ROLES: "MODUL SISTEM",
  MENUS: "MODUL SISTEM",
};

const createMenuItem = (menu, children = []) => {
  const config = MENU_CONFIG[menu.code];

  if (!config) {
    return null;
  }

  const item = {
    label: menu.name,
    icon: config.icon,
    to: config.to ?? null,
    code: menu.code,
  };

  if (children.length > 0) {
    item.children = children;
  }

  return item;
};

const createMenuTree = (menus) => {
  return menus
    .map((menu) => {
      const children = Array.isArray(menu.children)
        ? createMenuTree(menu.children)
        : [];

      const item = createMenuItem(menu, children);

      if (!item) {
        return null;
      }

      if (!item.to && children.length === 0) {
        return null;
      }

      return item;
    })
    .filter(Boolean);
};

const createSections = (menus) => {
  const sections = new Map();

  const menuTree = createMenuTree(menus);

  const addItemToSection = (sectionTitle, item) => {
    if (!sections.has(sectionTitle)) {
      sections.set(sectionTitle, {
        title: sectionTitle,
        items: [],
      });
    }

    sections.get(sectionTitle).items.push(item);
  };

  menuTree.forEach((item) => {
    const sectionTitle = SECTION_CONFIG[item.code] ?? "MODUL SISTEM";

    addItemToSection(sectionTitle, item);
  });

  return Array.from(sections.values());
};

export const useMenuStore = defineStore("menu", {
  state: () => ({
    sections: [],
  }),

  getters: {
    currentSections: (state) => state.sections,

    hasMenus: (state) =>
      state.sections.some((section) => section.items.length > 0),
  },

  actions: {
    buildFromAuthorizationMenus() {
      const authMenuStore = useAuthMenuStore();

      this.sections = createSections(authMenuStore.currentMenus);

      return this.sections;
    },

    async ensureLoaded() {
      const authMenuStore = useAuthMenuStore();

      await authMenuStore.ensureLoaded();

      return this.buildFromAuthorizationMenus();
    },

    clearMenus() {
      this.sections = [];
    },
  },
});
