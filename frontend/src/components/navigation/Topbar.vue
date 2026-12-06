<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { useRouter } from "vue-router";

import { useAppStore } from "../../stores/app.store";
import { useAuthStore } from "../../stores/auth.store";
import logout from "../../services/auth/logout";
import env from "../../constants/env";

const appStore = useAppStore();
const authStore = useAuthStore();
const router = useRouter();

const isLoggingOut = ref(false);
const isUserMenuOpen = ref(false);
const userMenuRef = ref(null);

const currentUser = computed(() => authStore.currentUser ?? {});

const userName = computed(() => currentUser.value.name?.trim() || "Pengguna");

const userRole = computed(() => {
  const roles = (currentUser.value.roles ?? [])
    .map((role) => role?.name)
    .filter(Boolean);

  if (roles.length) return roles.join(", ");
  if (currentUser.value.is_developer) return "Developer";
  if (currentUser.value.is_super_admin) return "Super Admin";

  return "Tanpa Role";
});

const userInitials = computed(() => {
  const name = userName.value.trim();

  if (!name || name === "Pengguna") return "?";

  return name
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0))
    .join("")
    .toUpperCase();
});

function closeUserMenu() {
  isUserMenuOpen.value = false;
}

function handleDocumentClick(event) {
  if (!userMenuRef.value?.contains(event.target)) {
    closeUserMenu();
  }
}

function handleDocumentKeydown(event) {
  if (event.key === "Escape") {
    closeUserMenu();
  }
}

function openProfile() {
  closeUserMenu();
  router.push({ name: "profile" });
}

function openChangePassword() {
  closeUserMenu();
  router.push({ name: "change-password" });
}

const handleLogout = async () => {
  if (isLoggingOut.value) return;

  closeUserMenu();
  isLoggingOut.value = true;

  try {
    await logout();
    await router.replace({ name: "login" });
  } finally {
    isLoggingOut.value = false;
  }
};

onMounted(() => {
  document.addEventListener("click", handleDocumentClick);
  document.addEventListener("keydown", handleDocumentKeydown);
});

onBeforeUnmount(() => {
  document.removeEventListener("click", handleDocumentClick);
  document.removeEventListener("keydown", handleDocumentKeydown);
});
</script>

<template>
  <header class="topbar">
    <div class="topbar__left">
      <button
        class="topbar__menu-button"
        type="button"
        :aria-label="
          appStore.sidebarOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'
        "
        aria-controls="app-sidebar"
        :aria-expanded="appStore.sidebarOpen"
        @click="appStore.toggleSidebar()"
      >
        <i class="bi bi-list" aria-hidden="true"></i>
      </button>

      <div class="topbar__heading">
        <strong>{{ env.appName }}</strong>
        <!-- <span>{{ env.appEnv }}</span> -->
      </div>
    </div>

    <div ref="userMenuRef" class="topbar__user-menu">
      <button
        class="topbar__user-trigger"
        type="button"
        :aria-expanded="isUserMenuOpen"
        aria-haspopup="menu"
        aria-controls="topbar-user-dropdown"
        @click="isUserMenuOpen = !isUserMenuOpen"
      >
        <span class="topbar__avatar" aria-hidden="true">
          {{ userInitials }}
        </span>

        <span class="topbar__user-copy">
          <strong>{{ userName }}</strong>
          <small>{{ userRole }}</small>
        </span>

        <i
          class="bi bi-chevron-down topbar__user-chevron"
          :class="{ 'topbar__user-chevron--open': isUserMenuOpen }"
          aria-hidden="true"
        ></i>
      </button>

      <div
        v-if="isUserMenuOpen"
        id="topbar-user-dropdown"
        class="topbar__dropdown"
        role="menu"
      >
        <div class="topbar__dropdown-header">
          <strong>{{ userName }}</strong>
          <small>{{ currentUser.email || currentUser.nip || "" }}</small>
        </div>

        <button
          class="topbar__dropdown-item"
          type="button"
          role="menuitem"
          @click="openProfile"
        >
          <i class="bi bi-person-circle" aria-hidden="true"></i>
          <span>Profil</span>
        </button>

        <button
          class="topbar__dropdown-item"
          type="button"
          role="menuitem"
          @click="openChangePassword"
        >
          <i class="bi bi-key" aria-hidden="true"></i>
          <span>Ubah Password</span>
        </button>

        <div class="topbar__dropdown-divider"></div>

        <button
          class="topbar__dropdown-item topbar__dropdown-item--danger"
          type="button"
          role="menuitem"
          :disabled="isLoggingOut"
          @click="handleLogout"
        >
          <i
            class="bi"
            :class="isLoggingOut ? 'bi-hourglass-split' : 'bi-box-arrow-right'"
            aria-hidden="true"
          ></i>
          <span>{{ isLoggingOut ? "Logout..." : "Logout" }}</span>
        </button>
      </div>
    </div>
  </header>
</template>

<style scoped>
.topbar {
  position: relative;
  z-index: 1000;
  isolation: isolate;

  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  min-height: 72px;
  padding: 12px 28px;
  background: var(--color-surface);
  border-bottom: 1px solid var(--color-border);
}

.topbar__left {
  display: flex;
  align-items: center;
  gap: 14px;
  min-width: 0;
}

.topbar__heading {
  min-width: 0;
}

.topbar__heading strong,
.topbar__heading span {
  display: block;
}

.topbar__heading strong {
  color: var(--color-text);
  font-size: 13px;
}

.topbar__heading span {
  margin-top: 4px;
  color: var(--color-text-muted);
  font-size: 11px;
}

.topbar__user-menu {
  position: relative;
  flex: 0 0 auto;
}

.topbar__user-trigger {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
  padding: 5px 8px;
  border: 1px solid transparent;
  border-radius: 10px;
  background: transparent;
  color: var(--color-text);
  text-align: left;
  cursor: pointer;
}

.topbar__user-trigger:hover,
.topbar__user-trigger[aria-expanded="true"] {
  border-color: var(--color-border);
  background: var(--color-background);
}

.topbar__user-trigger:focus-visible,
.topbar__dropdown-item:focus-visible {
  outline: 2px solid var(--color-primary);
  outline-offset: 2px;
}

.topbar__avatar {
  display: grid;
  flex: 0 0 38px;
  width: 38px;
  height: 38px;
  place-items: center;
  border-radius: 50%;
  background: #dbeafe;
  color: #1d4ed8;
  font-size: 12px;
  font-weight: 700;
}

.topbar__user-copy {
  min-width: 0;
  max-width: 220px;
}

.topbar__user-copy strong,
.topbar__user-copy small {
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.topbar__user-copy strong {
  color: var(--color-text);
  font-size: 12px;
}

.topbar__user-copy small {
  margin-top: 4px;
  color: var(--color-text-muted);
  font-size: 11px;
}

.topbar__user-chevron {
  margin-left: 2px;
  color: var(--color-text-muted);
  font-size: 11px;
  transition: transform 0.2s ease;
}

.topbar__user-chevron--open {
  transform: rotate(180deg);
}

.topbar__dropdown {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  z-index: 1001;
  width: 240px;
  padding: 6px;
  border: 1px solid var(--color-border);
  border-radius: 12px;
  background: var(--color-surface);
  box-shadow: 0 12px 32px rgb(15 23 42 / 14%);
}

.topbar__dropdown-header {
  display: grid;
  gap: 4px;
  padding: 12px;
  border-bottom: 1px solid var(--color-border);
  overflow-wrap: anywhere;
}

.topbar__dropdown-header strong {
  color: var(--color-text);
  font-size: 12px;
}

.topbar__dropdown-header small {
  color: var(--color-text-muted);
  font-size: 11px;
}

.topbar__dropdown-item {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  min-height: 40px;
  padding: 9px 12px;
  border: 0;
  border-radius: 7px;
  background: transparent;
  color: var(--color-text);
  font-size: 12px;
  text-align: left;
  cursor: pointer;
}

.topbar__dropdown-item:hover:not(:disabled) {
  background: var(--color-background);
}

.topbar__dropdown-item i {
  width: 16px;
  font-size: 15px;
}

.topbar__dropdown-item--danger {
  color: #dc2626;
}

.topbar__dropdown-item:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.topbar__dropdown-divider {
  height: 1px;
  margin: 5px 4px;
  background: var(--color-border);
}

.topbar__menu-button {
  display: none;
}

@media (max-width: 768px) {
  .topbar {
    min-height: 64px;
    gap: 12px;
    padding: 10px 16px;
  }

  .topbar__menu-button {
    display: flex;
    flex: 0 0 38px;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    padding: 8px;
    border: 1px solid var(--color-border);
    border-radius: 8px;
    background: var(--color-surface);
    color: var(--color-text);
    font-size: 22px;
    line-height: 1;
    cursor: pointer;
  }

  .topbar__heading strong {
    font-size: 12px;
    line-height: 1.35;
  }

  .topbar__heading span {
    font-size: 10px;
  }

  .topbar__user-trigger {
    gap: 6px;
    padding: 3px;
  }

  .topbar__avatar {
    flex-basis: 32px;
    width: 32px;
    height: 32px;
  }

  .topbar__user-copy {
    display: none;
  }

  .topbar__user-chevron {
    display: none;
  }

  .topbar__dropdown {
    right: 0;
    width: 230px;
  }
}

@media (max-width: 380px) {
  .topbar {
    padding-inline: 10px;
  }

  .topbar__left {
    gap: 9px;
  }

  .topbar__heading strong {
    max-width: 165px;
  }
}
</style>
