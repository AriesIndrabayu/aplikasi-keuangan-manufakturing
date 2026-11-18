<script setup>
import { computed } from "vue";

const props = defineProps({
  type: {
    type: String,
    default: "button",
  },

  variant: {
    type: String,
    default: "primary",
  },

  size: {
    type: String,
    default: "md",
  },

  icon: {
    type: String,
    default: "",
  },

  loading: {
    type: Boolean,
    default: false,
  },

  disabled: {
    type: Boolean,
    default: false,
  },
});

const isDisabled = computed(() => props.disabled || props.loading);

const buttonClass = computed(() => [
  "app-button",
  `app-button--${props.variant}`,
  `app-button--${props.size}`,
]);
</script>

<template>
  <button :type="type" :class="buttonClass" :disabled="isDisabled">
    <i
      v-if="loading"
      class="bi bi-arrow-repeat app-button__spinner"
      aria-hidden="true"
    ></i>

    <i v-else-if="icon" class="bi" :class="`bi-${icon}`" aria-hidden="true"></i>

    <span>
      <slot />
    </span>
  </button>
</template>

<style scoped>
.app-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: var(--space-2);
  font-weight: var(--font-weight-semibold);
  line-height: var(--line-height-tight);
  border: 1px solid transparent;
  border-radius: var(--radius-md);
  text-decoration: none;
  white-space: nowrap;
  transition:
    background-color 150ms ease,
    border-color 150ms ease,
    color 150ms ease,
    box-shadow 150ms ease;
}

.app-button:focus-visible {
  outline: 2px solid var(--color-primary);
  outline-offset: 2px;
}

.app-button:disabled {
  cursor: not-allowed;
  opacity: 0.6;
}

.app-button--sm {
  min-height: 32px;
  padding: 6px 10px;
  font-size: 12px;
}

.app-button--md {
  min-height: 38px;
  padding: 8px 14px;
  font-size: 13px;
}

.app-button--lg {
  min-height: 44px;
  padding: 10px 18px;
  font-size: 14px;
}

.app-button--primary {
  background: var(--color-primary);
  color: var(--color-primary-text);
}

.app-button--primary:hover:not(:disabled) {
  background: var(--color-primary-hover);
}

.app-button--secondary {
  background: var(--color-secondary);
  color: var(--color-secondary-text);
}

.app-button--secondary:hover:not(:disabled) {
  background: var(--color-secondary-hover);
}

.app-button--success {
  background: var(--color-success);
  color: var(--color-success-text);
}

.app-button--success:hover:not(:disabled) {
  background: var(--color-success-hover);
}

.app-button--warning {
  background: var(--color-warning);
  color: var(--color-warning-text);
}

.app-button--warning:hover:not(:disabled) {
  background: var(--color-warning-hover);
}

.app-button--danger {
  background: var(--color-danger);
  color: var(--color-danger-text);
}

.app-button--danger:hover:not(:disabled) {
  background: var(--color-danger-hover);
}

.app-button__spinner {
  animation: app-button-spin 800ms linear infinite;
}

@keyframes app-button-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .app-button {
    transition: none;
  }

  .app-button__spinner {
    animation: none;
  }
}
</style>
