<script setup>
import { computed } from "vue";

const props = defineProps({
  status: {
    type: String,
    default: "",
  },
  label: {
    type: String,
    default: "",
  },
});

const normalizedStatus = computed(() =>
  props.status.toString().trim().toLowerCase(),
);

const statusConfig = computed(() => {
  const configs = {
    active: {
      class: "success",
      label: "Aktif",
    },
    inactive: {
      class: "muted",
      label: "Tidak Aktif",
    },
    pending: {
      class: "warning",
      label: "Menunggu",
    },
    process: {
      class: "info",
      label: "Proses",
    },
    processing: {
      class: "info",
      label: "Proses",
    },
    completed: {
      class: "success",
      label: "Selesai",
    },
    success: {
      class: "success",
      label: "Berhasil",
    },
    failed: {
      class: "danger",
      label: "Gagal",
    },
    error: {
      class: "danger",
      label: "Error",
    },
  };

  return (
    configs[normalizedStatus.value] || {
      class: "muted",
      label: props.status || "Tidak diketahui",
    }
  );
});

const badgeClass = computed(() => [
  "status-badge",
  `status-badge--${statusConfig.value.class}`,
]);
</script>

<template>
  <span :class="badgeClass">
    <span class="status-badge__dot" aria-hidden="true"></span>
    <span>{{ label || statusConfig.label }}</span>
  </span>
</template>

<style scoped>
.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  min-height: 24px;
  padding: 4px 8px;
  border: 1px solid transparent;
  border-radius: 999px;
  font-size: var(--font-size-2xs);
  font-weight: var(--font-weight-semibold);
  line-height: var(--line-height-tight);
  white-space: nowrap;
}

.status-badge__dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}

.status-badge--success {
  border-color: #bbf7d0;
  background: #f0fdf4;
  color: #166534;
}

.status-badge--info {
  border-color: #bfdbfe;
  background: #eff6ff;
  color: #1e40af;
}

.status-badge--warning {
  border-color: #fde68a;
  background: #fffbeb;
  color: #92400e;
}

.status-badge--danger {
  border-color: #fecaca;
  background: #fef2f2;
  color: #991b1b;
}

.status-badge--muted {
  border-color: var(--color-border);
  background: var(--color-background);
  color: var(--color-text-muted);
}
</style>
