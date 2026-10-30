<script setup>
import { computed, ref, watch } from "vue";

import roleService from "../../../services/api/role.service";
import userService from "../../../services/api/user.service";
import { getApiErrorMessage } from "../../../utils/apiError";

import AppButton from "../../common/AppButton.vue";
import AppAlert from "../../feedback/AppAlert.vue";
import AppModal from "../../overlays/AppModal.vue";

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  user: {
    type: Object,
    default: null,
  },
});

const emit = defineEmits(["update:modelValue", "saved"]);

const roles = ref([]);
const selectedRoleIds = ref([]);
const loading = ref(false);
const saving = ref(false);
const errorMessage = ref("");
const successMessage = ref("");

const selectedCount = computed(() => selectedRoleIds.value.length);

function closeModal() {
  if (loading.value || saving.value) return;

  emit("update:modelValue", false);
}

async function loadData() {
  if (!props.user?.id) return;

  loading.value = true;
  errorMessage.value = "";
  successMessage.value = "";
  roles.value = [];
  selectedRoleIds.value = [];

  try {
    const [roleResponse, userResponse] = await Promise.all([
      roleService.getRoles({ per_page: 100 }),
      userService.getUser(props.user.id),
    ]);

    const roleData = roleResponse?.data;
    const userData = userResponse?.data;

    if (!Array.isArray(roleData)) {
      throw new Error("Format respons daftar role tidak sesuai.");
    }

    roles.value = roleData;

    selectedRoleIds.value = Array.isArray(userData?.roles)
      ? userData.roles.map((role) => Number(role.id))
      : [];
  } catch (error) {
    errorMessage.value = getApiErrorMessage(error, "Data role gagal dimuat.");
  } finally {
    loading.value = false;
  }
}

function toggleRole(roleId, checked) {
  const id = Number(roleId);

  if (checked) {
    if (!selectedRoleIds.value.includes(id)) {
      selectedRoleIds.value = [...selectedRoleIds.value, id];
    }

    return;
  }

  selectedRoleIds.value = selectedRoleIds.value.filter(
    (selectedId) => selectedId !== id,
  );
}

async function saveRoles() {
  if (!props.user?.id || saving.value || loading.value) return;

  saving.value = true;
  errorMessage.value = "";
  successMessage.value = "";

  try {
    await userService.syncRoles(props.user.id, selectedRoleIds.value);

    successMessage.value = "Role pengguna berhasil diperbarui.";
    emit("saved", props.user.id);
    emit("update:modelValue", false);
  } catch (error) {
    errorMessage.value = getApiErrorMessage(
      error,
      "Role pengguna gagal diperbarui.",
    );
  } finally {
    saving.value = false;
  }
}

watch(
  () => [props.modelValue, props.user?.id],
  ([isOpen]) => {
    if (isOpen) {
      loadData();
    }
  },
);
</script>

<template>
  <AppModal
    :model-value="modelValue"
    title="Kelola Role Pengguna"
    size="md"
    :close-on-overlay="!loading && !saving"
    @update:model-value="emit('update:modelValue', $event)"
    @close="closeModal"
  >
    <div v-if="user" class="role-modal">
      <div class="role-modal__user">
        <strong>{{ user.name }}</strong>
        <span>{{ user.email }}</span>
      </div>

      <AppAlert
        v-if="errorMessage"
        type="error"
        title="Terjadi Kesalahan"
        dismissible
        @close="errorMessage = ''"
      >
        {{ errorMessage }}
      </AppAlert>

      <AppAlert v-if="successMessage" type="success" title="Berhasil">
        {{ successMessage }}
      </AppAlert>

      <div v-if="loading" class="role-modal__loading">
        Memuat daftar role...
      </div>

      <template v-else>
        <div class="role-modal__heading">
          <strong>Daftar Role</strong>
          <span>{{ selectedCount }} dipilih</span>
        </div>

        <div v-if="roles.length" class="role-modal__list">
          <label v-for="role in roles" :key="role.id" class="role-modal__item">
            <input
              type="checkbox"
              :checked="selectedRoleIds.includes(Number(role.id))"
              :disabled="saving"
              @change="toggleRole(role.id, $event.target.checked)"
            />

            <span class="role-modal__item-content">
              <strong>{{ role.name }}</strong>
              <small>{{ role.code }}</small>
              <span v-if="role.description">
                {{ role.description }}
              </span>
            </span>
          </label>
        </div>

        <p v-else class="role-modal__empty">Tidak ada role yang tersedia.</p>

        <p class="role-modal__note">
          Perubahan akan menggantikan seluruh role pengguna sesuai pilihan di
          atas.
        </p>
      </template>
    </div>

    <template #footer>
      <AppButton
        variant="secondary"
        :disabled="loading || saving"
        @click="closeModal"
      >
        Batal
      </AppButton>

      <AppButton
        :loading="saving"
        :disabled="loading || saving || !roles.length"
        @click="saveRoles"
      >
        Simpan Perubahan
      </AppButton>
    </template>
  </AppModal>
</template>

<style scoped>
.role-modal {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.role-modal__user {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-background);
}

.role-modal__user strong {
  color: var(--color-text);
}

.role-modal__user span,
.role-modal__heading span {
  color: var(--color-text-muted);
  font-size: 12px;
}

.role-modal__loading,
.role-modal__empty {
  padding: 20px 0;
  color: var(--color-text-muted);
  text-align: center;
}

.role-modal__heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.role-modal__list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-height: 320px;
  overflow-y: auto;
}

.role-modal__item {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 12px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  cursor: pointer;
}

.role-modal__item:has(input:checked) {
  border-color: var(--color-primary);
  background: var(--color-background);
}

.role-modal__item input {
  margin-top: 4px;
  accent-color: var(--color-primary);
}

.role-modal__item-content {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.role-modal__item-content strong {
  color: var(--color-text);
}

.role-modal__item-content small {
  color: var(--color-text-muted);
  font-size: 12px;
}

.role-modal__item-content span {
  color: var(--color-text-muted);
  font-size: 12px;
}

.role-modal__note {
  margin: 0;
  color: var(--color-text-muted);
  font-size: 12px;
  line-height: 1.6;
}
</style>
