<script setup>
import { ref } from "vue";
import { useRouter } from "vue-router";

import AppAlert from "../../components/feedback/AppAlert.vue";
import AppButton from "../../components/common/AppButton.vue";
import AppCard from "../../components/common/AppCard.vue";
import FormInput from "../../components/forms/FormInput.vue";

import authService from "../../services/api/auth.service";

const router = useRouter();

const identifier = ref("");
const errorMessage = ref("");
const successMessage = ref("");
const isLoading = ref(false);

const handleSubmit = async () => {
  errorMessage.value = "";
  successMessage.value = "";

  if (!identifier.value.trim()) {
    errorMessage.value = "Email / NIP wajib diisi.";
    return;
  }

  isLoading.value = true;

  try {
    const result = await authService.forgotPassword(identifier.value.trim());

    successMessage.value =
      result?.message ||
      "Instruksi reset password telah dikirim ke email terdaftar.";

    identifier.value = "";
  } catch (error) {
    const apiError = error.response?.data?.error;

    errorMessage.value =
      apiError?.message ||
      "Permintaan reset password gagal. Silakan coba kembali.";
  } finally {
    isLoading.value = false;
  }
};

const goToLogin = () => {
  router.push({ name: "login" });
};
</script>

<template>
  <AppCard class="auth-card">
    <div class="auth-header">
      <div class="auth-logo">
        <img src="/pwa-192x192.png" alt="Logo AJP" class="auth-logo-image" />
      </div>

      <h1 class="auth-title">Lupa Password</h1>

      <p class="auth-subtitle">
        Masukkan email atau NIP untuk mendapatkan instruksi reset password.
      </p>
    </div>

    <AppAlert v-if="errorMessage" variant="danger" class="auth-alert">
      {{ errorMessage }}
    </AppAlert>

    <AppAlert v-if="successMessage" variant="success" class="auth-alert">
      {{ successMessage }}
    </AppAlert>

    <form
      v-if="!successMessage"
      class="auth-form"
      @submit.prevent="handleSubmit"
    >
      <FormInput
        v-model="identifier"
        label="Email / NIP"
        name="identifier"
        type="text"
        placeholder="Masukkan email atau NIP"
        autocomplete="username"
        required
      />

      <AppButton type="submit" variant="primary" block :loading="isLoading">
        Kirim Instruksi Reset
      </AppButton>
    </form>

    <button type="button" class="back-link" @click="goToLogin">
      <i class="bi bi-arrow-left" aria-hidden="true"></i>
      Kembali ke Login
    </button>
  </AppCard>
</template>

<style scoped>
.auth-card {
  width: 100%;
}

.auth-header {
  margin-bottom: var(--space-6);
  text-align: center;
}

.auth-logo {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 96px;
  height: 96px;
  margin: 0 auto var(--space-4);
}

.auth-logo-image {
  display: block;
  width: 96px;
  height: 96px;
  object-fit: contain;
}

.auth-title {
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-xl);
  font-weight: var(--font-weight-bold);
  line-height: var(--line-height-tight);
}

.auth-subtitle {
  margin: var(--space-2) 0 0;
  color: var(--color-text-muted);
  font-size: var(--font-size-sm);
  line-height: var(--line-height-normal);
}

.auth-alert {
  margin-bottom: var(--space-4);
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
}

.auth-actions {
  margin-top: var(--space-4);
}

.back-link {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: var(--space-2);
  width: 100%;
  margin-top: var(--space-4);
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--color-primary);
  font-size: var(--font-size-sm);
  cursor: pointer;
}

.back-link:hover {
  text-decoration: underline;
}
</style>
