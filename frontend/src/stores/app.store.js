import { defineStore } from "pinia";

export const useAppStore = defineStore("app", {
  state: () => ({
    sidebarOpen: false,
    isLoading: false,
  }),

  actions: {
    toggleSidebar() {
      this.sidebarOpen = !this.sidebarOpen;
    },

    openSidebar() {
      this.sidebarOpen = true;
    },

    closeSidebar() {
      this.sidebarOpen = false;
    },

    setLoading(value) {
      this.isLoading = value;
    },
  },
});
