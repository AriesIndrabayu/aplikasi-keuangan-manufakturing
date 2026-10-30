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
  saving: {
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

const emit = defineEmits(["update:modelValue", "submit", "close"]);

function closeModal() {
  emit("close");
}
</script>

<template>
  <AppModal
    :model-value="modelValue"
    title="Tambah Pengguna"
    size="md"
    :close-on-overlay="!saving"
    @update:model-value="emit('update:modelValue', $event)"
    @close="closeModal"
  >
    <form class="user-form" @submit.prevent="emit('submit')">
      <AppAlert v-if="formError" type="error" title="Gagal menyimpan">
        {{ formError }}
      </AppAlert>

      <FormInput
        v-model="form.nip"
        label="NIP"
        name="create-user-nip"
        placeholder="Masukkan NIP"
        :disabled="saving"
        :error="fieldErrors.nip"
        required
      />

      <FormInput
        v-model="form.name"
        label="Nama Pengguna"
        name="create-user-name"
        placeholder="Masukkan nama lengkap"
        :disabled="saving"
        :error="fieldErrors.name"
        required
      />

      <FormInput
        v-model="form.email"
        label="Email"
        name="create-user-email"
        type="email"
        placeholder="nama@perusahaan.com"
        :disabled="saving"
        :error="fieldErrors.email"
        required
      />

      <p class="user-form__hint">
        Password awal akan dibuat oleh sistem dan dikirim melalui email
        pengguna.
      </p>

      <div class="user-form__actions">
        <AppButton
          type="button"
          variant="secondary"
          :disabled="saving"
          @click="closeModal"
        >
          Batal
        </AppButton>

        <AppButton type="submit" :loading="saving"> Simpan Pengguna </AppButton>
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

.user-form__hint {
  margin: 0;
  color: var(--color-text-muted);
  font-size: 12px;
  line-height: 1.6;
}

.user-form__actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  padding-top: 12px;
  border-top: 1px solid var(--color-border);
}
</style>
