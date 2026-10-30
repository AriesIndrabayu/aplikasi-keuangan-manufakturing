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
  name: {
    type: String,
    default: "",
  },
  options: {
    type: Array,
    default: () => [],
  },
  placeholder: {
    type: String,
    default: "Pilih...",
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
});

const emit = defineEmits(["update:modelValue"]);

const selectId = computed(() => {
  return props.name || `form-select-${Math.random().toString(36).slice(2, 9)}`;
});

function handleChange(event) {
  emit("update:modelValue", event.target.value);
}
</script>

<template>
  <div class="form-select">
    <label v-if="label" class="form-select__label" :for="selectId">
      {{ label }}

      <span v-if="required" class="form-select__required" aria-hidden="true">
        *
      </span>
    </label>

    <select
      :id="selectId"
      :name="name || undefined"
      :value="modelValue"
      :disabled="disabled"
      :required="required"
      :aria-invalid="error ? 'true' : 'false'"
      :aria-describedby="
        error ? `${selectId}-error` : hint ? `${selectId}-hint` : undefined
      "
      class="form-select__control"
      :class="{ 'form-select__control--error': error }"
      @change="handleChange"
    >
      <option value="" disabled>
        {{ placeholder }}
      </option>

      <option
        v-for="option in options"
        :key="option.value"
        :value="option.value"
      >
        {{ option.label }}
      </option>
    </select>

    <small v-if="error" :id="`${selectId}-error`" class="form-select__error">
      {{ error }}
    </small>

    <small v-else-if="hint" :id="`${selectId}-hint`" class="form-select__hint">
      {{ hint }}
    </small>
  </div>
</template>

<style scoped>
.form-select {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.form-select__label {
  color: var(--color-text);
  font-size: 13px;
  font-weight: 600;
  line-height: 1.4;
}

.form-select__required {
  margin-left: 2px;
  color: #dc2626;
}

.form-select__control {
  width: 100%;
  min-height: 38px;
  padding: 8px 34px 8px 11px;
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

.form-select__control:focus {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px rgb(37 99 235 / 12%);
}

.form-select__control:disabled {
  cursor: not-allowed;
  background: var(--color-background);
  color: var(--color-text-muted);
}

.form-select__control--error {
  border-color: var(--color-danger);
}

.form-select__control--error:focus {
  border-color: var(--color-danger);
  box-shadow: 0 0 0 3px rgb(220 38 38 / 12%);
}

.form-select__hint,
.form-select__error {
  font-size: 12px;
  line-height: 1.4;
}

.form-select__hint {
  color: var(--color-text-muted);
}

.form-select__error {
  color: #dc2626;
}

@media (prefers-reduced-motion: reduce) {
  .form-select__control {
    transition: none;
  }
}

@media (max-width: 768px) {
  .form-select__control {
    min-height: 40px;
  }
}
</style>
