<script setup>
import { ref } from "vue";
import { useRoute, useRouter } from "vue-router";

import AppAlert from "../../components/feedback/AppAlert.vue";
import AppButton from "../../components/common/AppButton.vue";
import AppCard from "../../components/common/AppCard.vue";
import FormInput from "../../components/forms/FormInput.vue";

import authService from "../../services/api/auth.service";

const route = useRoute();
const router = useRouter();

const resetToken = ref(route.query.reset_token || route.query.token || "");

const otp = ref("");
const newPassword = ref("");
const newPasswordConfirmation = ref("");

const errorMessage = ref("");
const successMessage = ref("");

const isVerifying = ref(false);
const isResetting = ref(false);
const isVerified = ref(false);

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

const verifyOtp = async () => {
  errorMessage.value = "";

  if (!resetToken.value.trim()) {
    errorMessage.value = "Reset token wajib diisi.";
    return;
  }

  if (!otp.value.trim()) {
    errorMessage.value = "OTP wajib diisi.";
    return;
  }

  isVerifying.value = true;

  try {
    const result = await authService.verifyResetPassword(
      resetToken.value.trim(),
      otp.value.trim(),
    );

    if (result?.reset_token) {
      resetToken.value = result.reset_token;
    }

    isVerified.value = true;
  } catch (error) {
    const apiError = error.response?.data?.error;

    errorMessage.value =
      apiError?.message ||
      "Verifikasi OTP gagal. Silakan periksa kembali OTP dan reset token.";
  } finally {
    isVerifying.value = false;
  }
};

const resetPassword = async () => {
  errorMessage.value = "";
  successMessage.value = "";

  if (!newPassword.value) {
    errorMessage.value = "Password baru wajib diisi.";
    return;
  }

  if (newPassword.value.length < 8) {
    errorMessage.value = "Password baru minimal 8 karakter.";
    return;
  }

  if (!newPasswordConfirmation.value) {
    errorMessage.value = "Konfirmasi password wajib diisi.";
    return;
  }

  if (newPassword.value !== newPasswordConfirmation.value) {
    errorMessage.value = "Password baru dan konfirmasi password tidak sama.";
    return;
  }

  isResetting.value = true;

  try {
    const result = await authService.resetPassword({
      resetToken: resetToken.value.trim(),
      otp: otp.value.trim(),
      newPassword: newPassword.value,
      newPasswordConfirmation: newPasswordConfirmation.value,
    });

    successMessage.value =
      result?.message ||
      "Password berhasil direset. Silakan login menggunakan password baru.";

    newPassword.value = "";
    newPasswordConfirmation.value = "";
  } catch (error) {
    const apiError = error.response?.data?.error;

    errorMessage.value =
      apiError?.message || "Password gagal direset. Silakan coba kembali.";
  } finally {
    isResetting.value = false;
  }
};

const goToLogin = () => {
  router.replace({ name: "login" });
};

const goToForgotPassword = () => {
  router.push({ name: "forgot-password" });
};
</script>

<template>
  <AppCard class="auth-card">
    <div class="auth-header">
      <div class="auth-logo">
        <img src="/pwa-192x192.png" alt="Logo AJP" class="auth-logo-image" />
      </div>

      <h1 class="auth-title">Reset Password</h1>

      <p class="auth-subtitle">
        Verifikasi OTP dari email untuk melanjutkan reset password.
      </p>
    </div>

    <AppAlert v-if="errorMessage" variant="danger" class="auth-alert">
      {{ errorMessage }}
    </AppAlert>

    <AppAlert v-if="successMessage" variant="success" class="auth-alert">
      {{ successMessage }}
    </AppAlert>

    <!-- STEP 1: VERIFY OTP -->
    <form
      v-if="!isVerified && !successMessage"
      class="auth-form"
      @submit.prevent="verifyOtp"
    >
      <FormInput
        v-model="otp"
        label="OTP"
        name="otp"
        type="text"
        inputmode="numeric"
        maxlength="6"
        placeholder="Masukkan OTP 6 digit"
        autocomplete="one-time-code"
        required
      />

      <AppButton type="submit" variant="primary" block :loading="isVerifying">
        Verifikasi OTP
      </AppButton>
    </form>

    <!-- STEP 2: RESET PASSWORD -->
    <form
      v-if="isVerified && !successMessage"
      class="auth-form"
      @submit.prevent="resetPassword"
    >
      <div class="verified-message">
        <i class="bi bi-check-circle" aria-hidden="true"></i>

        <span>OTP berhasil diverifikasi.</span>
      </div>

      <div class="password-field">
        <label class="password-label" for="new-password"> Password Baru </label>

        <div class="password-input-wrapper">
          <input
            id="new-password"
            v-model="newPassword"
            class="password-input"
            name="new_password"
            :type="showPassword ? 'text' : 'password'"
            placeholder="Masukkan password baru"
            autocomplete="new-password"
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

      <div class="password-field">
        <label class="password-label" for="new-password-confirmation">
          Konfirmasi Password
        </label>

        <div class="password-input-wrapper">
          <input
            id="new-password-confirmation"
            v-model="newPasswordConfirmation"
            class="password-input"
            name="new_password_confirmation"
            :type="showPasswordConfirmation ? 'text' : 'password'"
            placeholder="Ulangi password baru"
            autocomplete="new-password"
            required
          />

          <button
            type="button"
            class="password-toggle"
            :aria-label="
              showPasswordConfirmation
                ? 'Sembunyikan password'
                : 'Tampilkan password'
            "
            :title="
              showPasswordConfirmation
                ? 'Sembunyikan password'
                : 'Tampilkan password'
            "
            @click="showPasswordConfirmation = !showPasswordConfirmation"
          >
            <i
              :class="
                showPasswordConfirmation ? 'bi bi-eye-slash' : 'bi bi-eye'
              "
              aria-hidden="true"
            ></i>
          </button>
        </div>
      </div>

      <AppButton type="submit" variant="primary" block :loading="isResetting">
        Reset Password
      </AppButton>
    </form>

    <!-- SUCCESS -->
    <div v-if="successMessage" class="success-actions">
      <AppButton type="button" variant="primary" block @click="goToLogin">
        Kembali ke Login
      </AppButton>
    </div>

    <button
      v-if="!successMessage"
      type="button"
      class="back-link"
      @click="goToForgotPassword"
    >
      <i class="bi bi-arrow-left" aria-hidden="true"></i>
      Minta Reset Password Baru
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

.verified-message {
  display: flex;
  align-items: center;
  gap: var(--space-2);
  padding: var(--space-3);
  border-radius: var(--radius-md);
  background: var(--color-surface-muted);
  color: var(--color-text);
  font-size: var(--font-size-sm);
}

.verified-message i {
  color: var(--color-primary);
  font-size: 18px;
}

.success-actions {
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
