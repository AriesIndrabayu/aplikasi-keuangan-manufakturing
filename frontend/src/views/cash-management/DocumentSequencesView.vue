<script setup>
import { computed, ref } from "vue";
import { useDocumentSequences } from "../../composables/cash-management/document-sequences/useDocumentSequences.js";
import { useAuthStore } from "../../stores/auth.store";
import { getApiErrorMessage } from "../../utils/apiError";
import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import AppModal from "../../components/overlays/AppModal.vue";
import FormInput from "../../components/forms/FormInput.vue";
import env from "../../constants/env.js";

const authStore = useAuthStore();

const {
  sequences,
  search,
  year,
  page,
  perPage,
  loading,
  saving,
  errorMessage,
  pagination,
  tableRows,
  firstItem,
  lastItem,
  refreshData,
  changePage,
  changePerPage,
  handleYearFilter,
  updateSequence,
} = useDocumentSequences();

const canUpdate = computed(() =>
  authStore.hasPermission("document_sequences.update"),
);

const labels = {
  CI: "Cash In",
  CO: "Cash Out",
  BI: "Bank In",
  BO: "Bank Out",
  TR: "Cash Bank Transfer",
  JE: "Journal Entry",
};

const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "document_type", label: "Jenis Dokumen", width: "190px" },
  { key: "document_year", label: "Tahun", width: "90px" },
  { key: "last_number", label: "Nomor Terakhir", width: "140px" },
  { key: "last_document_number", label: "Dokumen Terakhir", width: "190px" },
  { key: "next_document_number", label: "Nomor Berikutnya", width: "190px" },
  { key: "actions", label: "Aksi", width: "140px" },
];

const showEditModal = ref(false);
const editingSequence = ref(null);
const lastNumberInput = ref(0);
const formError = ref("");

function formatNumber(value) {
  return new Intl.NumberFormat("id-ID").format(Number(value ?? 0));
}

function openEdit(item) {
  if (!canUpdate.value || !item) return;

  editingSequence.value = item;
  lastNumberInput.value = Number(item.last_number ?? 0);
  formError.value = "";
  showEditModal.value = true;
}

function closeEdit() {
  if (saving.value) return;

  showEditModal.value = false;
  editingSequence.value = null;
  formError.value = "";
}

async function saveEdit() {
  if (!editingSequence.value || saving.value || !canUpdate.value) return;

  const value = Number(lastNumberInput.value);
  if (!Number.isInteger(value) || value < Number(editingSequence.value.last_number)) {
    formError.value = "Nomor terakhir hanya boleh dinaikkan atau tetap.";
    return;
  }

  formError.value = "";
  const success = await updateSequence(editingSequence.value.id, value);

  if (success) {
    showEditModal.value = false;
    editingSequence.value = null;
  } else {
    formError.value = errorMessage.value;
  }
}
</script>

<template>
  <section class="ds-page">
    <header class="ds-header">
      <div>
        <h1>Document Sequences</h1>
        <p>Monitoring dan pengaturan nomor urut dokumen {{ env.appName }}.</p>
      </div>
      <AppButton
        variant="secondary"
        icon="arrow-clockwise"
        :disabled="loading"
        @click="refreshData"
      >
        Refresh
      </AppButton>
    </header>

    <AppAlert
      v-if="errorMessage && !showEditModal"
      type="error"
      title="Terjadi Kesalahan"
      dismissible
      @close="errorMessage = ''"
    >
      {{ errorMessage }}
    </AppAlert>

    <AppAlert type="info" title="Informasi Document Sequence">
      Nomor dokumen dibuat otomatis ketika dokumen transaksi diterbitkan.
      Halaman ini hanya dapat menaikkan nomor terakhir, bukan menurunkannya.
      Sequence baru akan muncul setelah nomor dokumen untuk jenis dan tahun
      tersebut pertama kali diterbitkan.
    </AppAlert>

    <div class="ds-card">
      <div class="ds-toolbar">
        <div class="ds-search">
          <FormInput
            v-model="search"
            name="document-sequence-search"
            placeholder="Cari jenis dokumen..."
          />
        </div>

        <div class="ds-filters">
          <FormInput
            v-model="year"
            name="document-sequence-year"
            type="number"
            min="2000"
            max="9999"
            placeholder="Semua tahun"
          />
          <AppButton
            :disabled="loading"
            icon="search"
            @click="handleYearFilter"
          >
            Cari
          </AppButton>
        </div>

        <div class="ds-tools">
          <label for="ds-per-page">Per halaman</label>
          <select
            id="ds-per-page"
            :value="perPage"
            :disabled="loading"
            @change="changePerPage($event.target.value)"
          >
            <option v-for="n in [10, 15, 25, 50, 100]" :key="n" :value="n">
              {{ n }}
            </option>
          </select>
          <span>Total {{ pagination.total }} sequence</span>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="tableRows"
        :loading="loading"
        empty-title="Document Sequence belum tersedia"
        empty-message="Sequence akan dibuat otomatis saat nomor dokumen pertama kali diterbitkan."
      >
        <template #cell-document_type="{ row }">
          <strong>{{ labels[row.document_type] ?? row.document_type }}</strong>
          <div class="ds-muted">{{ row.document_type }}</div>
        </template>

        <template #cell-document_year="{ row }">
          {{ row.document_year }}
        </template>

        <template #cell-last_number="{ row }">
          <strong>{{ formatNumber(row.last_number) }}</strong>
        </template>

        <template #cell-last_document_number="{ row }">
          <span v-if="row.last_document_number" class="ds-mono">
            {{ row.last_document_number }}
          </span>
          <span v-else class="ds-muted">Belum diterbitkan</span>
        </template>

        <template #cell-next_document_number="{ row }">
          <span class="ds-mono">{{ row.next_document_number }}</span>
        </template>

        <template #cell-actions="{ row }">
          <div class="ds-actions">
            <AppButton
              v-if="canUpdate"
              variant="secondary"
              size="sm"
              @click="openEdit(row)"
            >
              Atur Nomor
            </AppButton>
            <span v-else class="ds-muted">—</span>
          </div>
        </template>
      </DataTable>

      <footer class="ds-pagination">
        <span>
          Menampilkan {{ firstItem }}–{{ lastItem }} dari
          {{ pagination.total }} sequence
        </span>
        <div>
          <AppButton
            variant="secondary"
            size="sm"
            :disabled="loading || page <= 1"
            @click="changePage(page - 1)"
          >
            Sebelumnya
          </AppButton>
          <span>
            Halaman {{ pagination.current_page }} dari
            {{ pagination.last_page }}
          </span>
          <AppButton
            variant="secondary"
            size="sm"
            :disabled="loading || page >= pagination.last_page"
            @click="changePage(page + 1)"
          >
            Berikutnya
          </AppButton>
        </div>
      </footer>
    </div>

    <AppModal
      v-model="showEditModal"
      title="Atur Nomor Document Sequence"
      size="sm"
      :close-on-overlay="!saving"
    >
      <AppAlert
        v-if="formError"
        type="error"
        title="Gagal memperbarui sequence"
        :message="formError"
      />

      <form class="ds-form" @submit.prevent="saveEdit">
        <FormInput
          name="sequence-document-type"
          label="Jenis Dokumen / Tahun"
          :model-value="
            editingSequence
              ? `${editingSequence.document_type} - ${editingSequence.document_year}`
              : ''
          "
          disabled
        />
        <FormInput
          v-model="lastNumberInput"
          name="sequence-last-number"
          label="Nomor Terakhir"
          type="number"
          :min="editingSequence?.last_number ?? 0"
          step="1"
          :disabled="saving"
          required
        />
        <div class="ds-form-note">
          Nomor saat ini:
          <strong>{{ formatNumber(editingSequence?.last_number) }}</strong>.
          Nilai baru harus sama atau lebih besar dari nomor saat ini.
        </div>

        <div class="ds-form-actions">
          <AppButton
            type="button"
            variant="secondary"
            :disabled="saving"
            @click="closeEdit"
          >
            Batal
          </AppButton>
          <AppButton type="submit" :loading="saving" :disabled="saving">
            Simpan
          </AppButton>
        </div>
      </form>
    </AppModal>
  </section>
</template>

<style scoped>
.ds-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.ds-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.ds-header h1 {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.ds-header p {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
}

.ds-card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.ds-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 14px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.ds-search {
  flex: 1 1 260px;
  max-width: 420px;
}

.ds-filters {
  display: flex;
  align-items: center;
  gap: 8px;
  width: min(100%, 300px);
}

.ds-filters :deep(input) {
  min-width: 0;
}

.ds-tools,
.ds-pagination,
.ds-pagination > div {
  display: flex;
  align-items: center;
  gap: 12px;
}

.ds-tools,
.ds-pagination {
  color: var(--color-text-muted);
  font-size: 12px;
}

.ds-tools select {
  min-width: 72px;
  padding: 8px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: inherit;
}

.ds-pagination {
  justify-content: space-between;
  padding: 16px 18px;
  border-top: 1px solid var(--color-border);
}

.ds-muted {
  color: var(--color-text-muted);
  font-size: 11px;
}

.ds-mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 12px;
}

.ds-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.ds-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.ds-form-note {
  padding: 10px 12px;
  border-radius: 8px;
  background: var(--color-surface-muted);
  color: var(--color-text-muted);
  font-size: 12px;
}

.ds-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 6px;
}

@media (max-width: 768px) {
  .ds-header,
  .ds-toolbar,
  .ds-pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .ds-search,
  .ds-filters {
    width: 100%;
    max-width: none;
  }

  .ds-tools {
    flex-wrap: wrap;
  }

  .ds-pagination > div {
    justify-content: space-between;
    flex-wrap: wrap;
  }
}
</style>
