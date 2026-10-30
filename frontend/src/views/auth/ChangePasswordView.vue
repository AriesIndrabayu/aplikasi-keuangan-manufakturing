<script setup>
import { computed, reactive, ref } from "vue";

import authService from "../../services/api/auth.service";
import AppButton from "../../components/common/AppButton.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import FormInput from "../../components/forms/FormInput.vue";
import { getApiErrorMessage, getApiFieldErrors } from "../../utils/apiError";

const form = reactive({
  current_password: "",
  new_password: "",
  new_password_confirmation: "",
});

const showPasswords = ref(false);
const saving = ref(false);
const successMessage = ref("");
const errorMessage = ref("");
const fieldErrors = ref({});

const canSubmit = computed(() => {
  return (
    form.current_password.trim() !== "" &&
    form.new_password.length >= 8 &&
    form.new_password !== form.current_password &&
    form.new_password_confirmation === form.new_password
  );
});

async function handleSubmit() {
  if (saving.value) return;

  successMessage.value = "";
  errorMessage.value = "";
  fieldErrors.value = {};

  if (!form.current_password) {
    fieldErrors.value.current_password = "Password lama wajib diisi.";
    return;
  }

  if (form.new_password.length < 8) {
    fieldErrors.value.new_password = "Password baru minimal 8 karakter.";
    return;
  }

  if (form.new_password === form.current_password) {
    fieldErrors.value.new_password =
      "Password baru harus berbeda dari password lama.";
    return;
  }

  if (form.new_password_confirmation !== form.new_password) {
    fieldErrors.value.new_password_confirmation =
      "Konfirmasi password baru tidak cocok.";
    return;
  }

  saving.value = true;

  try {
    await authService.changePassword({
      currentPassword: form.current_password,
      newPassword: form.new_password,
      newPasswordConfirmation: form.new_password_confirmation,
    });

    successMessage.value = "Password berhasil diubah.";

    form.current_password = "";
    form.new_password = "";
    form.new_password_confirmation = "";
    showPasswords.value = false;
  } catch (error) {
    fieldErrors.value = getApiFieldErrors(error);
    errorMessage.value = getApiErrorMessage(
      error,
      "Password gagal diubah. Periksa password lama dan coba kembali.",
    );
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <section class="change-password-page">
    <header class="change-password-page__header">
      <div>
        <h1 class="change-password-page__title">Ubah Password</h1>
        <p class="change-password-page__description">
          Perbarui password akun Anda untuk menjaga keamanan akses sistem.
        </p>
      </div>
    </header>

    <div class="change-password-page__card">
      <div class="change-password-page__card-header">
        <div class="change-password-page__icon">
          <i class="bi bi-shield-lock" aria-hidden="true"></i>
        </div>
        <div>
          <h2>Keamanan Akun</h2>
          <p>Gunakan password baru yang kuat dan mudah Anda ingat.</p>
        </div>
      </div>

      <AppAlert
        v-if="successMessage"
        type="success"
        title="Berhasil"
        :message="successMessage"
        dismissible
        @close="successMessage = ''"
      />

      <AppAlert
        v-if="errorMessage"
        type="error"
        title="Gagal mengubah password"
        :message="errorMessage"
        dismissible
        @close="errorMessage = ''"
      />

      <form class="change-password-form" @submit.prevent="handleSubmit">
        <FormInput
          v-model="form.current_password"
          label="Password Lama"
          name="current_password"
          :type="showPasswords ? 'text' : 'password'"
          placeholder="Masukkan password lama"
          autocomplete="current-password"
          required
          :disabled="saving"
          :error="fieldErrors.current_password"
        />

        <FormInput
          v-model="form.new_password"
          label="Password Baru"
          name="new_password"
          :type="showPasswords ? 'text' : 'password'"
          placeholder="Minimal 8 karakter"
          hint="Password baru harus berbeda dari password lama."
          autocomplete="new-password"
          required
          :disabled="saving"
          :error="fieldErrors.new_password"
        />

        <FormInput
          v-model="form.new_password_confirmation"
          label="Konfirmasi Password Baru"
          name="new_password_confirmation"
          :type="showPasswords ? 'text' : 'password'"
          placeholder="Ulangi password baru"
          autocomplete="new-password"
          required
          :disabled="saving"
          :error="fieldErrors.new_password_confirmation"
        />

        <label class="change-password-form__toggle">
          <input v-model="showPasswords" type="checkbox" :disabled="saving" />
          <span>Tampilkan password</span>
        </label>

        <div class="change-password-form__actions">
          <AppButton
            type="submit"
            icon="shield-check"
            :loading="saving"
            :disabled="saving || !canSubmit"
          >
            Simpan Password
          </AppButton>
        </div>
      </form>
    </div>
  </section>
</template>

<style scoped>
.change-password-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.change-password-page__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.change-password-page__title {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.change-password-page__description {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.change-password-page__card {
  display: flex;
  flex-direction: column;
  gap: 20px;
  width: 100%;
  max-width: 680px;
  padding: 24px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.change-password-page__card-header {
  display: flex;
  align-items: center;
  gap: 14px;
}

.change-password-page__icon {
  display: grid;
  flex: 0 0 44px;
  width: 44px;
  height: 44px;
  place-items: center;
  border-radius: 12px;
  background: var(--color-background);
  color: var(--color-primary);
  font-size: 21px;
}

.change-password-page__card-header h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 16px;
  font-weight: 700;
}

.change-password-page__card-header p {
  margin: 5px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
  line-height: 1.5;
}

.change-password-form {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.change-password-form__toggle {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--color-text-muted);
  font-size: 13px;
  cursor: pointer;
}

.change-password-form__toggle input {
  accent-color: var(--color-primary);
}

.change-password-form__actions {
  display: flex;
  justify-content: flex-end;
  padding-top: 4px;
}

@media (max-width: 640px) {
  .change-password-page__title {
    font-size: 21px;
  }

  .change-password-page__card {
    padding: 18px;
  }

  .change-password-form__actions {
    justify-content: stretch;
  }

  .change-password-form__actions :deep(button) {
    width: 100%;
  }
}
</style>
