<template>
  <div class="app-empty" role="status">
    <div class="app-empty__icon" aria-hidden="true">
      <i class="bi bi-inbox"></i>
    </div>

    <h3 class="app-empty__title">
      {{ title }}
    </h3>

    <p class="app-empty__message">
      <slot>
        {{ message }}
      </slot>
    </p>

    <div v-if="$slots.action" class="app-empty__action">
      <slot name="action" />
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: {
    type: String,
    default: "Tidak ada data",
  },
  message: {
    type: String,
    default: "Belum ada data yang tersedia.",
  },
});
</script>

<style scoped>
.app-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: 180px;
  padding: 32px 24px;
  text-align: center;
}

.app-empty__icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
  margin-bottom: 12px;
  border-radius: 50%;
  background: var(--color-background);
  color: var(--color-text-muted);
  font-size: 22px;
}

.app-empty__title {
  margin: 0 0 6px;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 600;
  line-height: 1.4;
}

.app-empty__message {
  max-width: 420px;
  margin: 0;
  color: var(--color-text-muted);
  font-size: 13px;
}

.app-empty__action {
  margin-top: 16px;
}

@media (max-width: 768px) {
  .app-empty {
    min-height: 160px;
    padding: 24px 16px;
  }

  .app-empty__message {
    max-width: 100%;
  }
}
</style>
