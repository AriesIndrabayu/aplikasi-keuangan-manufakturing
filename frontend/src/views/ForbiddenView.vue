<script setup>
import { computed, onMounted, ref } from "vue";
import { useRouter } from "vue-router";

import AppButton from "../components/common/AppButton.vue";
import logout from "../services/auth/logout";
import { useAuthMenuStore } from "../stores/authMenu.store";

const router = useRouter();
const authMenuStore = useAuthMenuStore();

const isLoading = ref(true);
const isLoggingOut = ref(false);

const canAccessDashboard = computed(() =>
  authMenuStore.hasRouteAccess("dashboard"),
);

const actionLabel = computed(() =>
  canAccessDashboard.value ? "Kembali ke Dashboard" : "Kembali",
);

const actionIcon = computed(() =>
  canAccessDashboard.value ? "bi-speedometer2" : "bi-arrow-left",
);

const handleAction = async () => {
  if (isLoggingOut.value) {
    return;
  }

  if (canAccessDashboard.value) {
    await router.replace({ name: "dashboard" });
    return;
  }

  isLoggingOut.value = true;

  try {
    await logout();
    await router.replace({ name: "login" });
  } finally {
    isLoggingOut.value = false;
  }
};

onMounted(async () => {
  try {
    await authMenuStore.ensureLoaded();

    console.debug("[FORBIDDEN] Authorization state.", {
      menus: authMenuStore.currentMenus,
      hasMenus: authMenuStore.hasMenus,
      allowedRouteNames: authMenuStore.allowedRouteNames,
      canAccessDashboard: authMenuStore.hasRouteAccess("dashboard"),
    });
  } catch (error) {
    console.error("[FORBIDDEN] Failed to load authorization menus.", error);
  } finally {
    isLoading.value = false;
  }
});
</script>

<template>
  <div class="forbidden-page">
    <div class="forbidden-card">
      <div class="forbidden-icon">
        <i class="bi bi-shield-lock"></i>
      </div>

      <div class="forbidden-code">403</div>

      <h1>Akses Ditolak</h1>

      <p>Anda tidak memiliki izin untuk mengakses halaman ini.</p>

      <AppButton
        v-if="!isLoading"
        type="button"
        variant="primary"
        :loading="isLoggingOut"
        @click="handleAction"
      >
        <i class="bi me-2" :class="actionIcon" aria-hidden="true"></i>
        {{ isLoggingOut ? "Kembali..." : actionLabel }}
      </AppButton>
    </div>
  </div>
</template>

<style scoped>
.forbidden-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem;
  background-color: #f8f9fa;
}

.forbidden-card {
  width: 100%;
  max-width: 520px;
  padding: 3rem 2rem;
  text-align: center;
  background-color: #ffffff;
  border: 1px solid #dee2e6;
  border-radius: 1rem;
  box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.08);
}

.forbidden-icon {
  margin-bottom: 1rem;
  font-size: 3.5rem;
  color: #dc3545;
}

.forbidden-code {
  margin-bottom: 0.5rem;
  font-size: 4rem;
  font-weight: 700;
  line-height: 1;
  color: #dc3545;
}

.forbidden-card h1 {
  margin-bottom: 0.75rem;
  font-size: 1.75rem;
  font-weight: 600;
}

.forbidden-card p {
  margin-bottom: 1.75rem;
  color: #6c757d;
}
</style>
