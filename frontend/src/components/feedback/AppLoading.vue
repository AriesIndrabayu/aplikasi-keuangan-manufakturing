<template>
  <div class="app-loading" role="status" aria-live="polite">
    <i class="bi bi-arrow-repeat app-loading__spinner" aria-hidden="true"></i>

    <span v-if="$slots.default" class="app-loading__text">
      <slot />
    </span>

    <span v-else class="app-loading__text"> Memuat data... </span>
  </div>
</template>

<style scoped>
.app-loading {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 120px;
  padding: 24px;
  color: var(--color-text-muted);
  text-align: center;
}

.app-loading__spinner {
  flex: 0 0 auto;
  font-size: 18px;
  animation: app-loading-spin 800ms linear infinite;
}

.app-loading__text {
  font-size: 13px;
}

@keyframes app-loading-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .app-loading__spinner {
    animation: none;
  }
}

@media (max-width: 768px) {
  .app-loading {
    min-height: 100px;
    padding: 20px;
  }
}
</style>
