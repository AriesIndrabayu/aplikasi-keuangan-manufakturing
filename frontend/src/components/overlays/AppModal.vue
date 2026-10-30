<script setup>
import { onBeforeUnmount, watch } from "vue";

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: "",
  },
  size: {
    type: String,
    default: "md",
  },
  closeOnOverlay: {
    type: Boolean,
    default: true,
  },
});

const emit = defineEmits(["update:modelValue", "close"]);

function closeModal() {
  emit("update:modelValue", false);
  emit("close");
}

function handleKeydown(event) {
  if (event.key === "Escape" && props.modelValue) {
    closeModal();
  }
}

function updateBodyLock(value) {
  document.body.style.overflow = value ? "hidden" : "";
}

watch(
  () => props.modelValue,
  (value) => {
    updateBodyLock(value);
  },
);

onBeforeUnmount(() => {
  updateBodyLock(false);
});
</script>

<template>
  <Teleport to="body">
    <div
      v-if="modelValue"
      class="app-modal"
      role="presentation"
      @keydown="handleKeydown"
    >
      <div
        class="app-modal__overlay"
        aria-hidden="true"
        @click="closeOnOverlay && closeModal()"
      ></div>

      <section
        class="app-modal__dialog"
        :class="`app-modal__dialog--${size}`"
        role="dialog"
        aria-modal="true"
        :aria-label="title || 'Dialog'"
      >
        <header v-if="title || $slots.header" class="app-modal__header">
          <slot name="header">
            <h2 class="app-modal__title">
              {{ title }}
            </h2>
          </slot>

          <button
            type="button"
            class="app-modal__close"
            aria-label="Tutup dialog"
            @click="closeModal"
          >
            <i class="bi bi-x-lg" aria-hidden="true"></i>
          </button>
        </header>

        <div class="app-modal__body">
          <slot />
        </div>

        <footer v-if="$slots.footer" class="app-modal__footer">
          <slot name="footer" />
        </footer>
      </section>
    </div>
  </Teleport>
</template>

<style scoped>
.app-modal {
  position: fixed;
  inset: 0;
  z-index: 1050;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.app-modal__overlay {
  position: absolute;
  inset: 0;
  background: rgb(15 23 42 / 45%);
}

.app-modal__dialog {
  position: relative;
  z-index: 1;
  display: flex;
  flex-direction: column;
  width: 100%;
  max-height: calc(100vh - 40px);
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
  box-shadow: 0 20px 50px rgb(15 23 42 / 18%);
}

.app-modal__dialog--sm {
  max-width: 400px;
}

.app-modal__dialog--md {
  max-width: 560px;
}

.app-modal__dialog--lg {
  max-width: 800px;
}

.app-modal__dialog--xl {
  max-width: 1100px;
}

.app-modal__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 16px 18px;
  border-bottom: 1px solid var(--color-border);
}

.app-modal__title {
  margin: 0;
  color: var(--color-text);
  font-size: 17px;
  font-weight: 600;
}

.app-modal__close {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  width: 32px;
  height: 32px;
  padding: 0;
  border: 0;
  border-radius: var(--radius-sm);
  background: transparent;
  color: var(--color-text-muted);
}

.app-modal__close:hover {
  background: var(--color-background);
  color: var(--color-text);
}

.app-modal__close:focus-visible {
  outline: 2px solid var(--color-primary);
  outline-offset: 2px;
}

.app-modal__body {
  min-width: 0;
  overflow-y: auto;
  padding: 18px;
}

.app-modal__footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  padding: 12px 18px;
  border-top: 1px solid var(--color-border);
}

@media (max-width: 768px) {
  .app-modal {
    align-items: flex-end;
    padding: 12px;
  }

  .app-modal__dialog {
    max-height: calc(100vh - 24px);
    border-radius: var(--radius-lg);
  }

  .app-modal__header {
    padding: 14px 16px;
  }

  .app-modal__body {
    padding: 16px;
  }

  .app-modal__footer {
    padding: 12px 16px;
  }
}
</style>
