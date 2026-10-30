<script setup>
import AppButton from "../../common/AppButton.vue";
import AppAlert from "../../feedback/AppAlert.vue";
import AppModal from "../../overlays/AppModal.vue";
import FormInput from "../../forms/FormInput.vue";

defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  form: {
    type: Object,
    required: true,
  },
  updating: {
    type: Boolean,
    default: false,
  },
  formError: {
    type: String,
    default: "",
  },
  fieldErrors: {
    type: Object,
    default: () => ({}),
  },
});

const emit = defineEmits(["update:modelValue", "submit"]);
</script>

<template>
  <AppModal
    :model-value="modelValue"
    title="Edit Pengguna"
    size="md"
    :close-on-overlay="!updating"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <form class="user-form" @submit.prevent="emit('submit')">
      <AppAlert v-if="formError" type="error" title="Gagal memperbarui">
        {{ formError }}
      </AppAlert>

      <FormInput
        v-model="form.nip"
        label="NIP"
        name="edit-user-nip"
        :disabled="updating"
        :error="fieldErrors.nip"
        required
      />

      <FormInput
        v-model="form.name"
        label="Nama Pengguna"
        name="edit-user-name"
        :disabled="updating"
        :error="fieldErrors.name"
        required
      />

      <FormInput
        v-model="form.email"
        label="Email"
        name="edit-user-email"
        type="email"
        :disabled="updating"
        :error="fieldErrors.email"
        required
      />

      <label class="user-form__checkbox">
        <input v-model="form.is_blocked" type="checkbox" :disabled="updating" />
        Blokir akun pengguna
      </label>

      <div class="user-form__actions">
        <AppButton
          type="button"
          variant="secondary"
          :disabled="updating"
          @click="emit('update:modelValue', false)"
        >
          Batal
        </AppButton>

        <AppButton type="submit" :loading="updating">
          Simpan Perubahan
        </AppButton>
      </div>
    </form>
  </AppModal>
</template>

<style scoped>
.user-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.user-form__actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  padding-top: 12px;
  border-top: 1px solid var(--color-border);
}

.user-form__checkbox {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
}
</style>
