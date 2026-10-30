<script setup>
import AppButton from "../common/AppButton.vue";

defineProps({
  title: {
    type: String,
    default: "Gagal memuat data",
  },
  message: {
    type: String,
    default: "Terjadi kesalahan saat memuat data.",
  },
  buttonText: {
    type: String,
    default: "Coba Lagi",
  },
});

const emit = defineEmits(["retry"]);
</script>

<template>
  <div class="app-error" role="alert" aria-live="assertive">
    <div class="app-error__icon" aria-hidden="true">
      <i class="bi bi-exclamation-circle"></i>
    </div>

    <h3 class="app-error__title">
      {{ title }}
    </h3>

    <p class="app-error__message">
      {{ message }}
    </p>

    <div class="app-error__action">
      <AppButton
        variant="primary"
        icon="arrow-clockwise"
        :aria-label="buttonText"
        @click="emit('retry')"
      >
        {{ buttonText }}
      </AppButton>
    </div>
  </div>
</template>

<style scoped>
.app-error {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: 220px;
  padding: 32px 24px;
  text-align: center;
}

.app-error__icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
  margin-bottom: 12px;
  border-radius: 50%;
  background: #fef2f2;
  color: var(--color-danger);
  font-size: 22px;
}

.app-error__title {
  margin: 0 0 6px;
  color: var(--color-text);
  font-size: var(--font-size-md);
  font-weight: var(--font-weight-semibold);
  line-height: var(--line-height-tight);
}

.app-error__message {
  max-width: 420px;
  margin: 0;
  color: var(--color-text-muted);
  font-size: var(--font-size-sm);
  line-height: var(--line-height-normal);
}

.app-error__action {
  margin-top: var(--space-4);
}

@media (max-width: 768px) {
  .app-error {
    min-height: 200px;
    padding: 24px 16px;
  }

  .app-error__message {
    max-width: 100%;
  }
}
</style>
