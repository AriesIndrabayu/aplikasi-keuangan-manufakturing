<script setup>
import { watch } from "vue";
import { useRoute, RouterView } from "vue-router";
import { useAppStore } from "../stores/app.store";
import Sidebar from "../components/navigation/Sidebar.vue";
import Topbar from "../components/navigation/Topbar.vue";
import Breadcrumb from "../components/navigation/Breadcrumb.vue";

const route = useRoute();
const appStore = useAppStore();

// Tutup drawer setelah berpindah halaman.
watch(
  () => route.fullPath,
  () => {
    appStore.closeSidebar();
  },
);
</script>

<template>
  <div class="app-layout">
    <Sidebar />

    <button
      v-if="appStore.sidebarOpen"
      class="app-layout__overlay"
      type="button"
      aria-label="Tutup menu navigasi"
      @click="appStore.closeSidebar()"
    />

    <div class="app-layout__main">
      <Topbar />

      <main class="app-layout__content">
        <Breadcrumb />

        <section class="app-layout__page">
          <RouterView />
        </section>
      </main>
    </div>
  </div>
</template>

<style scoped>
.app-layout {
  display: flex;
  min-height: 100vh;
  min-height: 100dvh;
  background: var(--color-background);
}

.app-layout__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
  min-height: 100vh;
  min-height: 100dvh;
}

.app-layout__content {
  flex: 1;
  min-width: 0;
  padding: 24px 28px;
}

.app-layout__page {
  min-width: 0;
  margin-top: 22px;
}

.app-layout__overlay {
  display: none;
}

@media (max-width: 768px) {
  .app-layout__main {
    width: 100%;
  }

  .app-layout__content {
    padding: 18px 16px 24px;
  }

  .app-layout__page {
    margin-top: 18px;
  }

  .app-layout__overlay {
    position: fixed;
    z-index: 999;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
    padding: 0;
    border: 0;
    background: rgb(15 23 42 / 55%);
  }
}
</style>
