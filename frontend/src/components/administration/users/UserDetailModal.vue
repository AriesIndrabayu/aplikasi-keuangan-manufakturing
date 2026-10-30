<script setup>
import AppModal from "../../overlays/AppModal.vue";
import AppLoading from "../../feedback/AppLoading.vue";

defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  user: {
    type: Object,
    default: null,
  },
});

defineEmits(["update:modelValue"]);
</script>

<template>
  <AppModal
    :model-value="modelValue"
    title="Detail Pengguna"
    size="md"
    @update:model-value="$emit('update:modelValue', $event)"
  >
    <AppLoading v-if="loading" />

    <div v-else-if="user" class="user-detail">
      <div>
        <strong>NIP</strong>
        <span>{{ user.nip }}</span>
      </div>

      <div>
        <strong>Nama</strong>
        <span>{{ user.name }}</span>
      </div>

      <div>
        <strong>Email</strong>
        <span>{{ user.email }}</span>
      </div>

      <div>
        <strong>Status</strong>
        <span>{{ user.is_blocked ? "Diblokir" : "Aktif" }}</span>
      </div>

      <div>
        <strong>Role</strong>
        <span>
          {{
            user.roles?.map((role) => role.name).join(", ") || "Tidak tersedia"
          }}
        </span>
      </div>
    </div>
  </AppModal>
</template>

<style scoped>
.user-detail {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.user-detail > div {
  display: grid;
  grid-template-columns: 100px minmax(0, 1fr);
  gap: 12px;
}

.user-detail strong {
  color: var(--color-text-muted);
  font-size: 12px;
}

.user-detail span {
  overflow-wrap: anywhere;
}
</style>
