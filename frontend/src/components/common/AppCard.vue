<script setup>
defineProps({
  title: {
    type: String,
    default: "",
  },
});
</script>

<template>
  <section class="app-card">
    <header v-if="title || $slots.header" class="app-card__header">
      <slot name="header">
        <h2 class="app-card__title">
          {{ title }}
        </h2>
      </slot>
    </header>

    <div class="app-card__body">
      <slot />
    </div>

    <footer v-if="$slots.footer" class="app-card__footer">
      <slot name="footer" />
    </footer>
  </section>
</template>

<style scoped>
.app-card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
  box-shadow: var(--shadow-sm);
}

.app-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 16px 18px;
  border-bottom: 1px solid var(--color-border);
}

.app-card__title {
  margin: 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 600;
  line-height: 1.4;
}

.app-card__body {
  min-width: 0;
  padding: 18px;
}

.app-card__footer {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
  padding: 12px 18px;
  border-top: 1px solid var(--color-border);
}

@media (max-width: 768px) {
  .app-card__header {
    padding: 14px 16px;
  }

  .app-card__body {
    padding: 16px;
  }

  .app-card__footer {
    padding: 12px 16px;
  }
}
</style>
