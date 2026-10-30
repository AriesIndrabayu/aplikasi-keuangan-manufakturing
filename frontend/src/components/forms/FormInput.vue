<script setup>
import { computed } from "vue";

const props = defineProps({
  modelValue: {
    type: [String, Number],
    default: "",
  },
  label: {
    type: String,
    default: "",
  },
  type: {
    type: String,
    default: "text",
  },
  name: {
    type: String,
    default: "",
  },
  placeholder: {
    type: String,
    default: "",
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  required: {
    type: Boolean,
    default: false,
  },
  error: {
    type: String,
    default: "",
  },
  hint: {
    type: String,
    default: "",
  },
  min: {
    type: [String, Number],
    default: undefined,
  },
  step: {
    type: [String, Number],
    default: undefined,
  },
});

const emit = defineEmits(["update:modelValue"]);

const inputId = computed(() => {
  return props.name || `form-input-${Math.random().toString(36).slice(2, 9)}`;
});

function handleInput(event) {
  emit("update:modelValue", event.target.value);
}
</script>

<template>
  <div class="form-input">
    <label v-if="label" class="form-input__label" :for="inputId">
      {{ label }}

      <span v-if="required" class="form-input__required" aria-hidden="true">
        *
      </span>
    </label>

    <input
      :id="inputId"
      :name="name || undefined"
      :type="type"
      :min="min"
      :step="step"
      :value="modelValue"
      :placeholder="placeholder"
      :disabled="disabled"
      :required="required"
      :aria-invalid="error ? 'true' : 'false'"
      :aria-describedby="
        error ? `${inputId}-error` : hint ? `${inputId}-hint` : undefined
      "
      class="form-input__control"
      :class="{ 'form-input__control--error': error }"
      @input="handleInput"
    />

    <small v-if="error" :id="`${inputId}-error`" class="form-input__error">
      {{ error }}
    </small>

    <small v-else-if="hint" :id="`${inputId}-hint`" class="form-input__hint">
      {{ hint }}
    </small>
  </div>
</template>

<style scoped>
.form-input {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.form-input__label {
  color: var(--color-text);
  font-size: 13px;
  font-weight: 600;
  line-height: 1.4;
}

.form-input__required {
  margin-left: 2px;
  color: #dc2626;
}

.form-input__control {
  width: 100%;
  min-height: 38px;
  padding: 8px 11px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-surface);
  color: var(--color-text);
  font-size: 13px;
  line-height: 1.4;
  outline: none;
  transition:
    border-color 150ms ease,
    box-shadow 150ms ease;
}

.form-input__control::placeholder {
  color: var(--color-text-muted);
}

.form-input__control:focus {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px rgb(37 99 235 / 12%);
}

.form-input__control:disabled {
  cursor: not-allowed;
  background: var(--color-background);
  color: var(--color-text-muted);
}

.form-input__control--error {
  border-color: var(--color-danger);
}

.form-input__control--error:focus {
  border-color: var(--color-danger);
  box-shadow: 0 0 0 3px rgb(220 38 38 / 12%);
}

.form-input__hint,
.form-input__error {
  font-size: 12px;
  line-height: 1.4;
}

.form-input__hint {
  color: var(--color-text-muted);
}

.form-input__error {
  color: #dc2626;
}

@media (prefers-reduced-motion: reduce) {
  .form-input__control {
    transition: none;
  }
}

@media (max-width: 768px) {
  .form-input__control {
    min-height: 40px;
  }
}
</style>
