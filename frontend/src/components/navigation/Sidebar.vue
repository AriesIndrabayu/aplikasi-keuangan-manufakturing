<script setup>
import { onMounted, ref, watch } from "vue";
import { useRoute } from "vue-router";

import { useAppStore } from "../../stores/app.store";
import { useMenuStore } from "../../stores/menu.store";
import env from "../../constants/env";

const appStore = useAppStore();
const menuStore = useMenuStore();
const route = useRoute();

const expandedGroup = ref(null);

function findActiveGroup() {
  for (const section of menuStore.sections) {
    for (const item of section.items) {
      if (!item.children?.length) continue;

      const hasActiveChild = item.children.some((child) => {
        if (!child.to) return false;

        return route.path === child.to || route.path.startsWith(`${child.to}/`);
      });

      if (hasActiveChild) {
        return item.code;
      }
    }
  }

  return null;
}

function toggleGroup(item) {
  expandedGroup.value = expandedGroup.value === item.code ? null : item.code;
}

watch(
  () => route.path,
  () => {
    expandedGroup.value = findActiveGroup();
  },
);

onMounted(async () => {
  try {
    await menuStore.ensureLoaded();

    expandedGroup.value = findActiveGroup();

    console.debug("[SIDEBAR] Menu loaded.", {
      sections: JSON.parse(JSON.stringify(menuStore.currentSections)),
      hasMenus: menuStore.hasMenus,
    });
  } catch (error) {
    console.error("[SIDEBAR] Failed to load menu.", error);
  }
});
</script>

<template>
  <aside
    id="app-sidebar"
    class="sidebar"
    :class="{ 'sidebar--mobile-open': appStore.sidebarOpen }"
    aria-label="Navigasi utama"
  >
    <div class="sidebar__mobile-header">
      <span>Menu Navigasi</span>
      <button
        class="sidebar__close"
        type="button"
        aria-label="Tutup menu navigasi"
        @click="appStore.closeSidebar()"
      >
        <i class="bi bi-x-lg" aria-hidden="true"></i>
      </button>
    </div>

    <div class="sidebar__brand">
      <div class="sidebar__logo">
        <img src="/pwa-192x192.png" alt="Logo AJP" />
      </div>
      <div class="sidebar__brand-copy">
        <strong>{{ env.appName }}</strong>
        <small>{{ env.appEnv }}</small>
      </div>
    </div>

    <nav class="sidebar__nav">
      <template v-for="section in menuStore.sections" :key="section.title">
        <p class="sidebar__section">
          {{ section.title }}
        </p>

        <template v-for="item in section.items" :key="item.code">
          <!-- Menu yang memiliki route -->
          <RouterLink
            v-if="item.to"
            :to="item.to"
            class="sidebar__link"
            active-class="sidebar__link--active"
            @click="appStore.closeSidebar()"
          >
            <i
              class="sidebar__icon bi"
              :class="`bi-${item.icon}`"
              aria-hidden="true"
            ></i>

            <span>{{ item.label }}</span>
          </RouterLink>

          <!-- Parent / menu group -->
          <button
            v-else
            type="button"
            class="sidebar__group"
            :class="{
              'sidebar__group--expanded': expandedGroup === item.code,
            }"
            :aria-expanded="expandedGroup === item.code"
            :aria-controls="`sidebar-children-${item.code}`"
            @click="toggleGroup(item)"
          >
            <i
              class="sidebar__icon bi"
              :class="`bi-${item.icon}`"
              aria-hidden="true"
            ></i>

            <span>{{ item.label }}</span>

            <i
              class="sidebar__chevron bi bi-chevron-down"
              :class="{
                'sidebar__chevron--expanded': expandedGroup === item.code,
              }"
              aria-hidden="true"
            ></i>
          </button>

          <!-- Child menu -->
          <div
            v-if="item.children?.length && expandedGroup === item.code"
            :id="`sidebar-children-${item.code}`"
            class="sidebar__children"
          >
            <template v-for="child in item.children" :key="child.code">
              <RouterLink
                v-if="child.to"
                :to="child.to"
                class="sidebar__link sidebar__link--child"
                active-class="sidebar__link--active"
                @click="appStore.closeSidebar()"
              >
                <i
                  class="sidebar__icon bi"
                  :class="`bi-${child.icon}`"
                  aria-hidden="true"
                ></i>

                <span>{{ child.label }}</span>
              </RouterLink>
            </template>
          </div>
        </template>
      </template>
    </nav>

    <!-- <div class="sidebar__footer">
      Sistem Monitoring Produksi AJP
      <small>Frontend Development</small>
    </div> -->
  </aside>
</template>

<style scoped>
.sidebar {
  position: sticky;
  top: 0;
  display: flex;
  flex: 0 0 250px;
  flex-direction: column;
  width: 250px;
  min-width: 250px;
  height: 100vh;
  height: 100dvh;
  overflow-y: auto;
  background: var(--color-sidebar);
  color: var(--color-sidebar-text);
}

.sidebar__mobile-header {
  display: none;
}

.sidebar__brand {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 24px 20px;
  border-bottom: 1px solid #2b374b;
}

.sidebar__logo {
  display: grid;
  flex: 0 0 42px;
  width: 42px;
  height: 42px;
  place-items: center;
  overflow: hidden;
  border-radius: 10px;
  background: var(--color-surface);
}

.sidebar__logo img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.sidebar__brand-copy {
  min-width: 0;
}

.sidebar__brand strong,
.sidebar__brand small,
.sidebar__footer small {
  display: block;
}

.sidebar__brand strong {
  font-size: 14px;
}

.sidebar__brand small,
.sidebar__footer small {
  margin-top: 4px;
  color: #a9b5c8;
  font-size: 11px;
}

.sidebar__nav {
  flex: 1;
  padding: 18px 12px;
}

.sidebar__section {
  margin: 18px 10px 10px;
  color: #94a3b8;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1px;
}

.sidebar__link,
.sidebar__group {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 42px;
  margin-bottom: 4px;
  padding: 0 12px;
  border-radius: 7px;
  color: #d3dbea;
  font-size: 13px;
  text-decoration: none;
}

.sidebar__link:hover {
  background: #26364e;
}

.sidebar__link--active {
  background: var(--color-primary);
  color: #fff;
}

.sidebar__group {
  color: #aebbd0;
}

.sidebar__icon {
  display: inline-flex;
  flex: 0 0 20px;
  width: 20px;
  align-items: center;
  justify-content: center;
  font-size: 16px;
  line-height: 1;
}

.sidebar__footer {
  padding: 18px 20px;
  border-top: 1px solid #2b374b;
  font-size: 11px;
  line-height: 1.5;
}

@media (max-width: 768px) {
  .sidebar {
    position: fixed;
    z-index: 1000;
    inset: 0 auto 0 0;
    width: min(280px, 85vw);
    min-width: 0;
    height: 100vh;
    height: 100dvh;
    transform: translateX(-100%);
    visibility: hidden;
    transition:
      transform 220ms ease,
      visibility 220ms ease;
    box-shadow: 12px 0 32px rgb(15 23 42 / 18%);
  }

  .sidebar--mobile-open {
    transform: translateX(0);
    visibility: visible;
  }

  .sidebar__mobile-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 48px;
    padding: 8px 16px;
    border-bottom: 1px solid #2b374b;
    color: #e8edf5;
    font-size: 12px;
    font-weight: 700;
  }

  .sidebar__close {
    display: inline-flex;
    flex: 0 0 32px;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    padding: 0;
    border: 0;
    border-radius: 6px;
    background: transparent;
    color: inherit;
    font-size: 18px;
    line-height: 1;
    cursor: pointer;
  }

  .sidebar__close:hover {
    background: #26364e;
  }

  .sidebar__brand {
    padding: 18px 20px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .sidebar {
    transition: none;
  }
}

.sidebar__children {
  margin-left: 16px;
}

.sidebar__link--child {
  min-height: 38px;
  padding-left: 16px;
  font-size: 12px;
}

.sidebar__group {
  width: 100%;
  border: 0;
  background: transparent;
  font-family: inherit;
  text-align: left;
  cursor: pointer;
}

.sidebar__group:hover,
.sidebar__group--expanded {
  background: #26364e;
  color: #fff;
}

.sidebar__group > span {
  flex: 1;
}

.sidebar__chevron {
  margin-left: auto;
  font-size: 11px;
  transition: transform 180ms ease;
}

.sidebar__chevron--expanded {
  transform: rotate(180deg);
}

.sidebar__children {
  margin-left: 16px;
  overflow: hidden;
}

.sidebar__link--child {
  min-height: 38px;
  padding-left: 16px;
  font-size: 12px;
}
</style>
