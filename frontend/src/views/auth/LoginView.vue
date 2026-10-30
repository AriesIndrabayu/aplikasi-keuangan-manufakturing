<script setup>
import { ref } from "vue";
import { useRouter } from "vue-router";

import AppAlert from "../../components/feedback/AppAlert.vue";
import AppButton from "../../components/common/AppButton.vue";
import AppCard from "../../components/common/AppCard.vue";
import FormInput from "../../components/forms/FormInput.vue";
import authService from "../../services/api/auth.service";
import tokenRefresh from "../../services/auth/tokenRefresh";
import { useAuthStore } from "../../stores/auth.store";
import { useAuthMenuStore } from "../../stores/authMenu.store";
import { useMenuStore } from "../../stores/menu.store";

const authStore = useAuthStore();
const authMenuStore = useAuthMenuStore();
const menuStore = useMenuStore();
const router = useRouter();

const identifier = ref("");
const password = ref("");
const showPassword = ref(false);
const rememberMe = ref(false);

const errorMessage = ref("");
const isLoading = ref(false);

const handleSubmit = async () => {
  errorMessage.value = "";

  if (!identifier.value || !password.value) {
    errorMessage.value = "Email / NIP dan password wajib diisi.";
    return;
  }

  isLoading.value = true;

  try {
    const result = await authService.login({
      identifier: identifier.value,
      password: password.value,
    });

    authStore.setAuth({
      user: result.user,
      token: result.access_token,
      tokenType: result.token_type,
      expiresIn: result.expires_in,
      rememberMe: rememberMe.value,
    });

    // Ambil profil lengkap beserta atribut RBAC.
    let user;

    try {
      user = await authService.me();
    } catch (error) {
      authStore.clearAuth();
      throw error;
    }

    // Ganti data dasar dari login dengan profil lengkap.
    authStore.setUser(user);

    authMenuStore.clearMenus();
    menuStore.clearMenus();

    tokenRefresh.start();

    console.info("[AUTH] Authentication state updated.", {
      user: result.user,
      isAuthenticated: authStore.isAuthenticated,
      expiresAt: authStore.tokenExpiresAt,
      tokenType: authStore.authenticationTokenType,
    });

    await router.replace({ name: "dashboard" });
  } catch (error) {
    const apiError = error.response?.data?.error;

    errorMessage.value =
      apiError?.message ||
      "Login gagal. Silakan periksa kembali Email / NIP dan password.";
  } finally {
    isLoading.value = false;
  }
};
</script>

<template>
  <AppCard class="login-card">
    <div class="login-header">
      <div class="login-logo">
        <img src="/pwa-192x192.png" alt="Logo AJP" class="login-logo-image" />
      </div>

      <h1 class="login-title">Aplikasi Keuangan AJP</h1>

      <p class="login-subtitle">Silakan masuk untuk melanjutkan.</p>
    </div>

    <AppAlert v-if="errorMessage" variant="danger" class="login-alert">
      {{ errorMessage }}
    </AppAlert>

    <form class="login-form" @submit.prevent="handleSubmit">
      <FormInput
        v-model="identifier"
        label="Email / NIP"
        name="identifier"
        type="text"
        placeholder="Masukkan email atau NIP"
        autocomplete="username"
        required
      />

      <div class="password-field">
        <label class="password-label" for="password"> Password </label>

        <div class="password-input-wrapper">
          <input
            id="password"
            v-model="password"
            class="password-input"
            name="password"
            :type="showPassword ? 'text' : 'password'"
            placeholder="Masukkan password"
            autocomplete="current-password"
            required
          />

          <button
            type="button"
            class="password-toggle"
            :aria-label="
              showPassword ? 'Sembunyikan password' : 'Tampilkan password'
            "
            :title="
              showPassword ? 'Sembunyikan password' : 'Tampilkan password'
            "
            @click="showPassword = !showPassword"
          >
            <i
              :class="showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'"
              aria-hidden="true"
            ></i>
          </button>
        </div>
      </div>

      <div class="remember-me">
        <label class="remember-me-label">
          <input v-model="rememberMe" type="checkbox" name="rememberMe" />

          <span>Ingatkan saya</span>
        </label>
      </div>

      <div class="forgot-password">
        <button
          type="button"
          class="forgot-password-link"
          @click="router.push({ name: 'forgot-password' })"
        >
          Lupa password?
        </button>
      </div>

      <AppButton type="submit" variant="primary" block :loading="isLoading">
        Masuk
      </AppButton>
    </form>
  </AppCard>
</template>

<style scoped>
.login-card {
  width: 100%;
}

.login-header {
  margin-bottom: var(--space-6);
  text-align: center;
}

.login-logo {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  margin: 0 auto var(--space-4);
  border-radius: var(--radius-lg);
  background: var(--color-primary);
  color: #ffffff;
  font-size: 24px;
}

.login-title {
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-xl);
  font-weight: var(--font-weight-bold);
  line-height: var(--line-height-tight);
}

.login-subtitle {
  margin: var(--space-2) 0 0;
  color: var(--color-text-muted);
  font-size: var(--font-size-sm);
  line-height: var(--line-height-normal);
}

.login-alert {
  margin-bottom: var(--space-4);
}

.login-form {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
}

.login-logo {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 96px;
  height: 96px;
  margin: 0 auto var(--space-4);
}

.login-logo-image {
  display: block;
  width: 96px;
  height: 96px;
  object-fit: contain;
}

.password-field {
  display: flex;
  flex-direction: column;
  gap: var(--space-2);
}

.password-label {
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: var(--font-weight-medium);
}

.password-input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.password-input {
  width: 100%;
  min-height: 42px;
  padding: 0 44px 0 12px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-surface);
  color: var(--color-text);
  font: inherit;
  outline: none;
  transition:
    border-color 0.15s ease,
    box-shadow 0.15s ease;
}

.password-input::placeholder {
  color: var(--color-text-muted);
}

.password-input:focus {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px rgb(13 110 253 / 10%);
}

.password-toggle {
  position: absolute;
  top: 50%;
  right: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  padding: 0;
  transform: translateY(-50%);
  border: 0;
  background: transparent;
  color: var(--color-text-muted);
  cursor: pointer;
}

.password-toggle:hover {
  color: var(--color-primary);
}

.password-toggle:focus-visible {
  border-radius: var(--radius-sm);
  outline: 2px solid var(--color-primary);
  outline-offset: 2px;
}

.password-toggle i {
  font-size: 18px;
}

.remember-me {
  display: flex;
  align-items: center;
}

.remember-me-label {
  display: inline-flex;
  align-items: center;
  gap: var(--space-2);
  color: var(--color-text-muted);
  font-size: var(--font-size-sm);
  cursor: pointer;
}

.remember-me-label input {
  width: 16px;
  height: 16px;
  margin: 0;
  accent-color: var(--color-primary);
  cursor: pointer;
}

.forgot-password {
  display: flex;
  justify-content: flex-end;
  margin-top: calc(var(--space-4) * -0.5);
}

.forgot-password-link {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--color-primary);
  font-size: var(--font-size-sm);
  cursor: pointer;
}

.forgot-password-link:hover {
  text-decoration: underline;
}
</style>
