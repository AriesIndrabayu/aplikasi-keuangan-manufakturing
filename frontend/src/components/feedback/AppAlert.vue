<script setup>
import { computed } from "vue";

const props = defineProps({
  type: {
    type: String,
    default: "info",
  },
  title: {
    type: String,
    default: "",
  },
  message: {
    type: String,
    default: "",
  },
  dismissible: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(["close", "dismiss"]);

const alertIcon = computed(() => {
  const icons = {
    success: "check-circle",
    info: "info-circle",
    warning: "exclamation-triangle",
    error: "x-circle",
  };

  return icons[props.type] || icons.info;
});

const alertClass = computed(() => ["app-alert", `app-alert--${props.type}`]);
</script>

<template>
  <div :class="alertClass" role="alert">
    <i
      class="bi app-alert__icon"
      :class="`bi-${alertIcon}`"
      aria-hidden="true"
    ></i>

    <div class="app-alert__content">
      <div v-if="title" class="app-alert__title">
        {{ title }}
      </div>

      <div class="app-alert__message">
        <template v-if="message">
          {{ message }}
        </template>
        <slot v-else />
      </div>
    </div>

    <button
      v-if="dismissible"
      type="button"
      class="app-alert__close"
      aria-label="Tutup notifikasi"
      @click="
        emit('close');
        emit('dismiss');
      "
    >
      <i class="bi bi-x-lg" aria-hidden="true"></i>
    </button>
  </div>
</template>

<style scoped>
.app-alert {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 12px 14px;
  border: 1px solid transparent;
  border-radius: var(--radius-md);
  font-size: 13px;
}

.app-alert__icon {
  flex: 0 0 auto;
  margin-top: 1px;
  font-size: 16px;
}

.app-alert__content {
  min-width: 0;
  flex: 1;
}

.app-alert__title {
  margin-bottom: 2px;
  font-weight: 600;
}

.app-alert__message {
  line-height: 1.5;
}

.app-alert__close {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  padding: 0;
  border: 0;
  border-radius: var(--radius-sm);
  background: transparent;
  color: inherit;
}

.app-alert__close:hover {
  background: rgb(0 0 0 / 6%);
}

.app-alert__close:focus-visible {
  outline: 2px solid currentColor;
  outline-offset: 2px;
}

.app-alert--success {
  border-color: #bbf7d0;
  background: #f0fdf4;
  color: #166534;
}

.app-alert--info {
  border-color: #bfdbfe;
  background: #eff6ff;
  color: #1e40af;
}

.app-alert--warning {
  border-color: #fde68a;
  background: #fffbeb;
  color: #92400e;
}

.app-alert--error {
  border-color: #fecaca;
  background: #fef2f2;
  color: #991b1b;
}

@media (max-width: 768px) {
  .app-alert {
    padding: 11px 12px;
  }
}
</style>
