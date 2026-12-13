<script setup>
import AppEmpty from "../feedback/AppEmpty.vue";
import AppLoading from "../feedback/AppLoading.vue";

defineProps({
  columns: {
    type: Array,
    default: () => [],
  },
  rows: {
    type: Array,
    default: () => [],
  },
  loading: {
    type: Boolean,
    default: false,
  },
  emptyTitle: {
    type: String,
    default: "Tidak ada data",
  },
  emptyMessage: {
    type: String,
    default: "Belum ada data yang tersedia.",
  },
  minWidth: {
    type: String,
    default: "640px",
  },
});
</script>

<template>
  <div class="data-table">
    <div class="data-table__wrapper">
      <table
        class="data-table__table"
        :style="{ minWidth }"
      >
        <thead>
          <tr>
            <th
              v-for="column in columns"
              :key="column.key"
              :style="{ width: column.width || undefined }"
              scope="col"
            >
              {{ column.label }}
            </th>
          </tr>
        </thead>

        <tbody v-if="!loading && rows.length">
          <tr
            v-for="(row, rowIndex) in rows"
            :key="row.id ?? rowIndex"
          >
            <td
              v-for="column in columns"
              :key="column.key"
            >
              <slot
                :name="`cell-${column.key}`"
                :row="row"
                :value="row[column.key]"
              >
                {{ row[column.key] }}
              </slot>
            </td>
          </tr>
        </tbody>

        <tfoot v-if="$slots.footer">
          <tr>
            <slot name="footer" />
          </tr>
        </tfoot>
      </table>
    </div>

    <AppLoading v-if="loading" />

    <AppEmpty
      v-else-if="!rows.length"
      :title="emptyTitle"
      :message="emptyMessage"
    />
  </div>
</template>

<style scoped>
.data-table {
  min-width: 0;
  width: 100%;
}

.data-table__wrapper {
  width: 100%;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}

.data-table__table {
  width: 100%;
  border-collapse: collapse;
  background: var(--color-surface);
}

.data-table__table th,
.data-table__table td {
  padding: 11px 14px;
  border-bottom: 1px solid var(--color-border);
  text-align: left;
  vertical-align: middle;
}

.data-table__table th {
  background: var(--color-background);
  color: var(--color-text);
  font-size: 12px;
  font-weight: var(--font-weight-semibold);
  white-space: nowrap;
}

.data-table__table td {
  color: var(--color-text);
  font-size: 13px;
}

.data-table__table tbody tr:last-child td {
  border-bottom: 0;
}

.data-table__table tbody tr:hover {
  background: rgb(15 23 42 / 2%);
}

@media (max-width: 768px) {
  .data-table__table th,
  .data-table__table td {
    padding: 10px 12px;
  }
}
</style>
