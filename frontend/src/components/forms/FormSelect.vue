<script setup>
import {
  computed,
  ref,
  watch,
  nextTick,
  onBeforeUnmount,
} from "vue";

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
  teleport: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(["update:modelValue"]);

const isOpen = ref(false);
const searchQuery = ref("");
const highlightedIndex = ref(0);

const comboboxRef = ref(null);
const dropdownRef = ref(null);

const dropdownStyle = ref({
  top: "0px",
  left: "0px",
  width: "0px",
});

const selectId = computed(
  () => props.name || `form-select-${Math.random().toString(36).slice(2, 9)}`,
);

const selectedOption = computed(
  () =>
    props.options.find(
      (option) => String(option.value) === String(props.modelValue),
    ) ?? null,
);

const filteredOptions = computed(() => {
  const keyword = searchQuery.value.trim().toLocaleLowerCase("id-ID");
  if (!keyword) return props.options;

  return props.options.filter((option) =>
    String(option.label ?? "")
      .toLocaleLowerCase("id-ID")
      .includes(keyword),
  );
});

watch(searchQuery, () => {
  highlightedIndex.value = 0;
});

watch(
  () => props.disabled,
  (disabled) => {
    if (disabled) closeDropdown();
  },
);

function updateDropdownPosition() {
  if (!comboboxRef.value) return;

  const rect = comboboxRef.value.getBoundingClientRect();

  dropdownStyle.value = {
    position: "fixed",
    top: `${rect.bottom + 4}px`,
    left: `${rect.left}px`,
    width: `${rect.width}px`,
    zIndex: "9999",
  };
}

async function openDropdown() {
  if (props.disabled) return;

  searchQuery.value = "";
  highlightedIndex.value = 0;
  isOpen.value = true;

  if (props.teleport) {
    await nextTick();
    updateDropdownPosition();
  }
}

function handlePositionUpdate() {
  if (isOpen.value && props.teleport) {
    updateDropdownPosition();
  }
}

watch(isOpen, (open) => {
  if (!open || !props.teleport) return;

  window.addEventListener("scroll", handlePositionUpdate, true);
  window.addEventListener("resize", handlePositionUpdate);
});

onBeforeUnmount(() => {
  window.removeEventListener("scroll", handlePositionUpdate, true);
  window.removeEventListener("resize", handlePositionUpdate);
});

function closeDropdown() {
  isOpen.value = false;
  searchQuery.value = "";
}

function chooseOption(option) {
  emit("update:modelValue", option.value);
  closeDropdown();
}

function handleBlur() {
  // Memberi kesempatan event klik opsi diproses sebelum dropdown ditutup.
  setTimeout(() => {
    closeDropdown();
  }, 120);
}

function handleKeydown(event) {
  if (event.key === "Escape") {
    closeDropdown();
    return;
  }

  if (event.key === "ArrowDown") {
    event.preventDefault();
    if (!isOpen.value) {
      openDropdown();
      return;
    }
    highlightedIndex.value = Math.min(
      highlightedIndex.value + 1,
      filteredOptions.value.length - 1,
    );
  }

  if (event.key === "ArrowUp" && isOpen.value) {
    event.preventDefault();
    highlightedIndex.value = Math.max(highlightedIndex.value - 1, 0);
  }

  if (event.key === "Enter" && isOpen.value) {
    event.preventDefault();
    const option = filteredOptions.value[highlightedIndex.value];
    if (option) chooseOption(option);
  }
}
</script>

<template>
  <div class="app-form-select">
    <label v-if="label" class="form-select__label" :for="selectId">
      {{ label }}
      <span v-if="required" class="form-select__required" aria-hidden="true">
        *
      </span>
    </label>

    <div
      ref="comboboxRef"
      class="form-select__combobox"
      :class="{ 'is-open': isOpen }"
    >
      <input
        :id="selectId"
        type="text"
        :name="name || undefined"
        :value="isOpen ? searchQuery : (selectedOption?.label ?? '')"
        :placeholder="isOpen ? 'Ketik untuk mencari...' : placeholder"
        :disabled="disabled"
        :required="required && !modelValue"
        :aria-expanded="isOpen"
        :aria-controls="`${selectId}-listbox`"
        :aria-invalid="error ? 'true' : 'false'"
        :aria-describedby="
          error ? `${selectId}-error` : hint ? `${selectId}-hint` : undefined
        "
        role="combobox"
        aria-autocomplete="list"
        autocomplete="off"
        class="form-select__control"
        :class="{ 'form-select__control--error': error }"
        @focus="openDropdown"
        @click="openDropdown"
        @input="searchQuery = $event.target.value"
        @blur="handleBlur"
        @keydown="handleKeydown"
      />

      <button
        type="button"
        class="form-select__toggle"
        tabindex="-1"
        :disabled="disabled"
        aria-label="Buka pilihan"
        @mousedown.prevent
        @click="isOpen ? closeDropdown() : openDropdown()"
      >
        <svg viewBox="0 0 20 20" aria-hidden="true">
          <path d="m5 7.5 5 5 5-5" />
        </svg>
      </button>

      <Teleport to="body" :disabled="!teleport">
        <div
          v-if="isOpen"
          ref="dropdownRef"
          :id="`${selectId}-listbox`"
          class="form-select__options"
          :class="{ 'form-select__options--teleported': teleport }"
          :style="teleport ? dropdownStyle : undefined"
          role="listbox"
        >
          <button
            v-for="(option, index) in filteredOptions"
            :key="String(option.value)"
            type="button"
            role="option"
            :aria-selected="String(option.value) === String(modelValue)"
            class="form-select__option"
            :class="{
              'form-select__option--active': index === highlightedIndex,
              'form-select__option--selected':
                String(option.value) === String(modelValue),
            }"
            @mousedown.prevent="chooseOption(option)"
            @mouseenter="highlightedIndex = index"
          >
            {{ option.label }}
          </button>

          <div v-if="!filteredOptions.length" class="form-select__empty">
            Tidak ada pilihan yang cocok.
          </div>
        </div>
      </Teleport>
    </div>

    <small v-if="error" :id="`${selectId}-error`" class="form-select__error">
      {{ error }}
    </small>
    <small v-else-if="hint" :id="`${selectId}-hint`" class="form-select__hint">
      {{ hint }}
    </small>
  </div>
</template>

<style scoped>
.app-form-select {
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

.form-select__combobox {
  position: relative;
  min-width: 0;
}

.form-select__control {
  width: 100%;
  min-height: 38px;
  padding: 8px 38px 8px 11px;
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

.form-select__control:focus,
.form-select__combobox.is-open .form-select__control {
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

.form-select__toggle {
  position: absolute;
  top: 0;
  right: 0;
  display: grid;
  width: 36px;
  height: 38px;
  place-items: center;
  border: 0;
  background: transparent;
  color: var(--color-text-muted);
  cursor: pointer;
}

.form-select__toggle:disabled {
  cursor: not-allowed;
}

.form-select__toggle svg {
  width: 16px;
  height: 16px;
  fill: none;
  stroke: currentColor;
  stroke-width: 1.8;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.form-select__options {
  position: absolute;
  z-index: 80;
  top: calc(100% + 4px);
  right: 0;
  left: 0;
  max-height: 240px;
  overflow-y: auto;
  padding: 4px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-surface);
  box-shadow: 0 10px 24px rgb(15 23 42 / 14%);
}

.form-select__option {
  display: block;
  width: 100%;
  padding: 9px 10px;
  border: 0;
  border-radius: 5px;
  background: transparent;
  color: var(--color-text);
  font-size: 13px;
  line-height: 1.4;
  text-align: left;
  cursor: pointer;
}

.form-select__option:hover,
.form-select__option--active {
  background: var(--color-background);
}

.form-select__option--selected {
  color: var(--color-primary);
  font-weight: 600;
}

.form-select__empty {
  padding: 10px;
  color: var(--color-text-muted);
  font-size: 12px;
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
