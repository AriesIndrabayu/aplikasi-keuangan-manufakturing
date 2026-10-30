<script setup>
import { computed } from "vue";

const props = defineProps({
  modelValue: {
    type: String,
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
  placeholder: {
    type: String,
    default: "",
  },
  rows: {
    type: [String, Number],
    default: 4,
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  required: {
    type: Boolean,
    default: false,
  },
  maxlength: {
    type: [String, Number],
    default: undefined,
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

const textareaId = computed(() => {
  return (
    props.name || `form-textarea-${Math.random().toString(36).slice(2, 9)}`
  );
});

function handleInput(event) {
  emit("update:modelValue", event.target.value);
}
</script>

<template>
  <div class="form-textarea">
    <label v-if="label" class="form-textarea__label" :for="textareaId">
      {{ label }}

      <span v-if="required" class="form-textarea__required" aria-hidden="true">
        *
      </span>
    </label>

    <textarea
      :id="textareaId"
      :name="name || undefined"
      :value="modelValue"
      :placeholder="placeholder"
      :rows="rows"
      :maxlength="maxlength"
      :disabled="disabled"
      :required="required"
      :aria-invalid="error ? 'true' : 'false'"
      :aria-describedby="
        error ? `${textareaId}-error` : hint ? `${textareaId}-hint` : undefined
      "
      class="form-textarea__control"
      :class="{ 'form-textarea__control--error': error }"
      @input="handleInput"
    ></textarea>

    <small
      v-if="error"
      :id="`${textareaId}-error`"
      class="form-textarea__error"
    >
      {{ error }}
    </small>

    <small
      v-else-if="hint"
      :id="`${textareaId}-hint`"
      class="form-textarea__hint"
    >
      {{ hint }}
    </small>
  </div>
</template>

<style scoped>
.form-textarea {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.form-textarea__label {
  color: var(--color-text);
  font-size: 13px;
  font-weight: 600;
  line-height: 1.4;
}

.form-textarea__required {
  margin-left: 2px;
  color: #dc2626;
}

.form-textarea__control {
  width: 100%;
  min-height: 100px;
  padding: 9px 11px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-surface);
  color: var(--color-text);
  font-size: 13px;
  line-height: 1.5;
  outline: none;
  resize: vertical;
  transition:
    border-color 150ms ease,
    box-shadow 150ms ease;
}

.form-textarea__control::placeholder {
  color: var(--color-text-muted);
}

.form-textarea__control:focus {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px rgb(37 99 235 / 12%);
}

.form-textarea__control:disabled {
  cursor: not-allowed;
  background: var(--color-background);
  color: var(--color-text-muted);
  resize: none;
}

.form-textarea__control--error {
  border-color: var(--color-danger);
}

.form-textarea__control--error:focus {
  border-color: var(--color-danger);
  box-shadow: 0 0 0 3px rgb(220 38 38 / 12%);
}

.form-textarea__hint,
.form-textarea__error {
  font-size: 12px;
  line-height: 1.4;
}

.form-textarea__hint {
  color: var(--color-text-muted);
}

.form-textarea__error {
  color: #dc2626;
}

@media (prefers-reduced-motion: reduce) {
  .form-textarea__control {
    transition: none;
  }
}

@media (max-width: 768px) {
  .form-textarea__control {
    min-height: 110px;
  }
}
</style>
