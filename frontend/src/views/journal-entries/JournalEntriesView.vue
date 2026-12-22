<script setup>
import { computed, ref } from "vue";
import { useAuthStore } from "../../stores/auth.store";
import journalEntryService from "../../services/api/journal-entry.service";
import { getApiErrorMessage } from "../../utils/apiError";
import { useRouter } from "vue-router";

import { useJournalEntries } from "../../composables/journal-entries/useJournalEntries";

const router = useRouter();
const auth = useAuthStore();
const deleteDialog = ref(null);
const selectedDraft = ref(null);
const deleting = ref(false);
const actionError = ref("");
const notice = ref("");
const mayEdit = computed(() => auth.hasPermission("journal_entries.update"));
const mayDelete = computed(() => auth.hasPermission("journal_entries.delete"));

const {
  tableRows,
  search,
  status,
  dateFrom,
  dateTo,
  page,
  perPage,
  pagination,
  firstItem,
  lastItem,
  loading,
  error,
  changePage,
  changePerPage,
  resetFilters,
  refreshData,
} = useJournalEntries();

// =========================================================
// STATUS
// =========================================================

const statusOptions = [
  { value: "", label: "Semua Status" },
  { value: "draft", label: "Draft" },
  { value: "posted", label: "Posted" },
  { value: "reversed", label: "Reversed" },
];

const statusLabel = {
  draft: "Draft",
  posted: "Posted",
  reversed: "Reversed",
};

const statusClass = {
  draft: "je-status--draft",
  posted: "je-status--posted",
  reversed: "je-status--reversed",
};

// =========================================================
// FORMAT
// =========================================================

const formatter = new Intl.NumberFormat("id-ID", {
  minimumFractionDigits: 0,
  maximumFractionDigits: 0,
});

function formatDate(value) {
  if (!value) return "-";

  const [year, month, day] = value.split("-");

  if (!year || !month || !day) return value;

  const date = new Date(Number(year), Number(month) - 1, Number(day));

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(date);
}

function formatDateTime(value) {
  if (!value) return "-";

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) return "-";

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  }).format(date);
}

function formatStatus(value) {
  return statusLabel[value] ?? value ?? "-";
}

const hasActiveFilters = computed(
  () =>
    Boolean(search.value.trim()) ||
    Boolean(status.value) ||
    Boolean(dateFrom.value) ||
    Boolean(dateTo.value),
);

// =========================================================
// ACTIONS
// =========================================================

function openDetail(journal) {
  router.push({
    name: "journal-entry-detail",
    params: { id: journal.id },
  });
}

function openEdit(journal) {
  if (!mayEdit.value || !journal.can_modify_draft || deleting.value) return;
  router.push({ name: "journal-entry-edit", params: { id: journal.id } });
}

function askDelete(journal) {
  if (!mayDelete.value || !journal.can_modify_draft || deleting.value) return;
  actionError.value = "";
  notice.value = "";
  selectedDraft.value = journal;
  deleteDialog.value.showModal();
}

async function confirmDelete() {
  const draft = selectedDraft.value;
  if (!draft?.can_modify_draft || !mayDelete.value || deleting.value) return;

  deleting.value = true;
  actionError.value = "";
  try {
    await journalEntryService.deleteJournalEntry(draft.id, draft.draft_version);
    notice.value = `Draf ${draft.journal_number} sudah dihapus dari daftar.`;
    if (page.value > 1 && tableRows.value.length === 1 && tableRows.value[0].id === draft.id) {
      page.value--;
    }
    await refreshData();
  } catch (err) {
    actionError.value = getApiErrorMessage(err, "Draf gagal dihapus.");
    if ([404, 409, 422].includes(err.response?.status)) await refreshData();
  } finally {
    deleting.value = false;
    deleteDialog.value?.close();
    selectedDraft.value = null;
  }
}

function createJournal() {
  router.push({ name: "journal-entry-create" });
}
</script>

<template>
  <div class="container-fluid py-4 je-list-page">
    <!-- Page heading -->
    <div
      class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"
    >
      <div>
        <h4 class="fw-bold mb-1">
          Journal Entry
        </h4>
        <p class="text-muted small mb-0">
          Daftar jurnal akuntansi dan riwayat pencatatan transaksi.
        </p>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <button
          type="button"
          class="btn btn-outline-secondary"
          :disabled="loading"
          @click="refreshData"
        >
          <i class="bi bi-arrow-clockwise me-1" />
          Refresh
        </button>
        <button
          v-if="auth.hasPermission('journal_entries.create')"
          type="button"
          class="btn btn-primary"
          @click="createJournal"
        >
          <i class="bi bi-plus-lg me-1" />
          Buat Journal Entry
        </button>
      </div>
    </div>

    <!-- Filters -->
    <section class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white d-flex align-items-center gap-2 py-3">
        <span class="je-list-section-icon"><i class="bi bi-funnel" /></span>
        <div>
          <h6 class="mb-0 fw-semibold">
            Filter Journal Entry
          </h6>
          <small class="text-muted">Cari dan saring jurnal berdasarkan kriteria</small>
        </div>
      </div>

      <div class="card-body p-3 p-lg-4">
        <div class="row g-3 align-items-end">
          <div class="col-12 col-lg-4">
            <label
              for="je-search"
              class="form-label small fw-medium"
            >Pencarian</label>
            <div class="input-group">
              <span class="input-group-text bg-light">
                <i class="bi bi-search text-muted" />
              </span>
              <input
                id="je-search"
                v-model="search"
                type="search"
                class="form-control"
                placeholder="Cari nomor jurnal atau keterangan..."
              >
            </div>
          </div>

          <div class="col-12 col-sm-6 col-lg-2">
            <label
              for="je-status"
              class="form-label small fw-medium"
            >Status Jurnal</label>
            <select
              id="je-status"
              v-model="status"
              class="form-select"
            >
              <option
                v-for="option in statusOptions"
                :key="option.value"
                :value="option.value"
              >
                {{ option.label }}
              </option>
            </select>
          </div>

          <div class="col-12 col-sm-6 col-lg-2">
            <label
              for="je-date-from"
              class="form-label small fw-medium"
            >Tanggal Mulai</label>
            <input
              id="je-date-from"
              v-model="dateFrom"
              type="date"
              class="form-control"
            >
          </div>

          <div class="col-12 col-sm-6 col-lg-2">
            <label
              for="je-date-to"
              class="form-label small fw-medium"
            >Tanggal Akhir</label>
            <input
              id="je-date-to"
              v-model="dateTo"
              type="date"
              class="form-control"
            >
          </div>

          <div class="col-12 col-sm-6 col-lg-2">
            <button
              type="button"
              class="btn btn-outline-secondary w-100"
              :disabled="!hasActiveFilters"
              @click="resetFilters"
            >
              <i class="bi bi-arrow-counterclockwise me-1" />
              Reset Filter
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Error -->
    <div
      v-if="error"
      class="alert alert-danger d-flex align-items-start gap-2"
      role="alert"
    >
      <i class="bi bi-exclamation-circle-fill mt-1" />
      <div>
        <strong>Data Journal Entry gagal dimuat</strong>
        <p class="small mb-0 mt-1">
          {{ error }}
        </p>
      </div>
    </div>

    <div
      v-if="actionError"
      class="alert alert-danger"
      role="alert"
    >
      {{ actionError }}
    </div>
    <div
      v-if="notice"
      class="alert alert-success"
      role="status"
    >
      {{ notice }}
    </div>
    <dialog
      ref="deleteDialog"
      class="je-confirm-delete shadow"
      aria-labelledby="je-delete-title"
      aria-describedby="je-delete-info"
      @cancel="deleting && $event.preventDefault()"
      @close="selectedDraft = null"
    >
      <h5
        id="je-delete-title"
        class="fw-bold"
      >
        Hapus draf jurnal?
      </h5>
      <p
        id="je-delete-info"
        class="mb-2"
      >
        Draf <strong>{{ selectedDraft?.journal_number }}</strong>
        tanggal {{ formatDate(selectedDraft?.journal_date) }} akan dihapus
        dari daftar. Data jurnal dan rinciannya tetap tersimpan sebagai arsip.
      </p>
      <p
        v-if="selectedDraft?.description"
        class="text-muted small text-break"
      >
        {{ selectedDraft.description }}
      </p>
      <div class="d-flex justify-content-end gap-2 mt-4">
        <button
          type="button"
          class="btn btn-outline-secondary"
          autofocus
          :disabled="deleting"
          @click="deleteDialog.close()"
        >
          Batal
        </button>
        <button
          type="button"
          class="btn btn-danger"
          :disabled="deleting"
          @click="confirmDelete"
        >
          {{ deleting ? "Menghapus..." : "Hapus Draf" }}
        </button>
      </div>
    </dialog>

    <!-- Journal table -->
    <section class="card border-0 shadow-sm">
      <div
        class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3"
      >
        <div class="d-flex align-items-center gap-2">
          <span class="je-list-section-icon"><i class="bi bi-journal-text" /></span>
          <div>
            <h6 class="mb-0 fw-semibold">
              Daftar Journal Entry
            </h6>
            <small class="text-muted">Daftar jurnal beserta status dan periode akuntansinya</small>
          </div>
        </div>
        <span class="badge rounded-pill text-bg-light border je-list-total">
          {{ formatter.format(pagination.total) }} Jurnal
        </span>
      </div>

      <div class="table-responsive je-list-table-wrap">
        <table class="table table-hover align-middle mb-0 je-list-table">
          <thead>
            <tr>
              <th class="text-center">
                No.
              </th>
              <th>Nomor Jurnal</th>
              <th>Tanggal</th>
              <th>Periode Akuntansi</th>
              <th>Keterangan</th>
              <th>Sumber</th>
              <th>Status</th>
              <th>Waktu Posting</th>
              <th class="text-center">
                Aksi
              </th>
            </tr>
          </thead>

          <tbody>
            <tr v-if="loading">
              <td
                colspan="9"
                class="py-5 text-center"
              >
                <div
                  class="spinner-border spinner-border-sm text-primary mb-2"
                  role="status"
                />
                <div class="small fw-semibold">
                  Memuat data Journal Entry...
                </div>
                <div class="text-muted small">
                  Mohon tunggu sebentar.
                </div>
              </td>
            </tr>

            <tr v-else-if="!tableRows.length">
              <td
                colspan="9"
                class="py-5 text-center"
              >
                <div class="je-list-empty-icon mx-auto mb-3">
                  <i class="bi bi-journal-x" />
                </div>
                <div class="fw-semibold">
                  Journal Entry tidak ditemukan
                </div>
                <p class="text-muted small mb-0 mt-1">
                  Tidak ada jurnal yang sesuai dengan filter pencarian.
                </p>
              </td>
            </tr>

            <tr
              v-for="journal in tableRows"
              v-else
              :key="journal.id"
            >
              <td class="text-center text-muted">
                {{ journal.number }}
              </td>

              <td>
                <button
                  type="button"
                  class="btn btn-link p-0 text-decoration-none fw-semibold je-list-journal-link"
                  @click="openDetail(journal)"
                >
                  {{ journal.journal_number }}
                </button>
              </td>

              <td class="text-nowrap">
                {{ formatDate(journal.journal_date) }}
              </td>

              <td>
                <div
                  v-if="journal.accounting_period"
                  class="d-flex flex-column gap-1"
                >
                  <span class="fw-semibold small">{{
                    journal.accounting_period.name
                  }}</span>
                  <small class="text-muted">
                    {{ formatDate(journal.accounting_period.start_date) }}
                    – {{ formatDate(journal.accounting_period.end_date) }}
                  </small>
                </div>
                <span
                  v-else
                  class="text-muted"
                >-</span>
              </td>

              <td class="je-list-description">
                {{ journal.description || "-" }}
              </td>

              <td>
                <span class="je-list-source">{{
                  journal.source_type || "-"
                }}</span>
              </td>

              <td>
                <span
                  class="badge rounded-pill je-list-status"
                  :class="statusClass[journal.status]"
                >
                  {{ formatStatus(journal.status) }}
                </span>
              </td>

              <td class="text-nowrap">
                {{ formatDateTime(journal.posted_at) }}
              </td>

              <td class="text-center">
                <div
                  class="je-row-actions"
                  role="group"
                  :aria-label="`Aksi ${journal.journal_number}`"
                >
                  <button
                    v-if="mayEdit"
                    type="button"
                    class="btn btn-sm btn-outline-primary"
                    :disabled="!journal.can_modify_draft || deleting"
                    :title="journal.can_modify_draft ? 'Edit draf' : 'Hanya untuk draf manual tanpa tautan pada periode terbuka'"
                    @click="openEdit(journal)"
                  >
                    <i
                      class="bi bi-pencil-square"
                      aria-hidden="true"
                    /> Edit
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-secondary"
                    :disabled="deleting"
                    @click="openDetail(journal)"
                  >
                    <i
                      class="bi bi-eye"
                      aria-hidden="true"
                    /> Detail
                  </button>
                  <button
                    v-if="mayDelete"
                    type="button"
                    class="btn btn-sm btn-outline-danger"
                    :disabled="!journal.can_modify_draft || deleting"
                    :title="journal.can_modify_draft ? 'Hapus draf' : 'Hanya untuk draf manual tanpa tautan pada periode terbuka'"
                    @click="askDelete(journal)"
                  >
                    <i
                      class="bi bi-trash"
                      aria-hidden="true"
                    /> Hapus
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div
        class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-3 px-3 px-lg-4 py-3"
      >
        <div class="small text-muted">
          Menampilkan
          <strong>{{ firstItem }}–{{ lastItem }}</strong>
          dari
          <strong>{{ formatter.format(pagination.total) }}</strong>
          jurnal
        </div>

        <div
          class="d-flex flex-wrap align-items-center gap-2 je-list-pagination"
        >
          <label
            for="je-per-page"
            class="small text-muted mb-0"
          >Baris per halaman</label>
          <select
            id="je-per-page"
            :value="perPage"
            class="form-select form-select-sm je-list-per-page"
            :disabled="loading"
            @change="changePerPage($event.target.value)"
          >
            <option :value="10">
              10
            </option>
            <option :value="15">
              15
            </option>
            <option :value="25">
              25
            </option>
            <option :value="50">
              50
            </option>
          </select>

          <button
            type="button"
            class="btn btn-sm btn-outline-secondary"
            :disabled="loading || page <= 1"
            @click="changePage(page - 1)"
          >
            <i class="bi bi-chevron-left me-1" />
            Sebelumnya
          </button>

          <span class="small text-muted je-list-page-number">
            {{ pagination.current_page }} / {{ pagination.last_page }}
          </span>

          <button
            type="button"
            class="btn btn-sm btn-outline-secondary"
            :disabled="loading || page >= pagination.last_page"
            @click="changePage(page + 1)"
          >
            Berikutnya
            <i class="bi bi-chevron-right ms-1" />
          </button>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.je-list-page {
  max-width: 1800px;
  margin-inline: auto;
  color: #172033;
}

.je-list-section-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 34px;
  width: 34px;
  height: 34px;
  border-radius: 9px;
  color: #2563eb;
  background: #eff6ff;
}

.je-list-total {
  color: #475569 !important;
  font-size: 11px;
  font-weight: 600;
  padding: 7px 11px;
}

.je-list-table-wrap {
  width: 100%;
}

.je-list-table {
  min-width: 1180px;
  font-size: 12px;
}

.je-list-table thead th {
  padding: 13px 14px;
  background: #f8fafc;
  color: #475569;
  border-bottom: 1px solid #e2e8f0;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.025em;
  text-transform: uppercase;
  white-space: nowrap;
}

.je-list-table tbody td {
  padding: 13px 14px;
  border-color: #edf0f4;
  color: #334155;
}

.je-list-table tbody tr:last-child td {
  border-bottom: 0;
}

.je-list-table tbody tr:hover {
  --bs-table-bg: #f8fbff;
}

.je-list-journal-link {
  color: #2563eb;
  font-size: 12px;
}

.je-list-journal-link:hover {
  color: #1d4ed8;
  text-decoration: underline !important;
}

.je-list-description {
  min-width: 220px;
  max-width: 340px;
  white-space: normal;
  line-height: 1.5;
}

.je-list-source {
  color: #64748b;
  font-size: 11px;
  overflow-wrap: anywhere;
}

.je-list-status {
  padding: 6px 10px;
  font-size: 10px;
  font-weight: 700;
}

.je-status--draft {
  color: #9a3412;
  background: #ffedd5;
}

.je-status--posted {
  color: #047857;
  background: #d1fae5;
}

.je-status--reversed {
  color: #b91c1c;
  background: #fee2e2;
}

.je-row-actions {
  display: flex;
  justify-content: center;
  gap: 6px;
  white-space: nowrap;
}
.je-row-actions .btn {
  font-size: 12px;
}
.je-row-actions .btn:disabled {
  color: #64748b;
  border-color: #cbd5e1;
  background: #f8fafc;
  opacity: 0.75;
}
.je-confirm-delete {
  width: min(420px, 92vw);
  padding: 24px;
  border: 0;
  border-radius: 14px;
  color: #172033;
}
.je-confirm-delete::backdrop {
  background: rgb(15 23 42 / 45%);
}

.je-list-empty-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
  border-radius: 50%;
  color: #2563eb;
  background: #eff6ff;
  font-size: 20px;
}

.je-list-per-page {
  width: 72px;
}

.je-list-page-number {
  min-width: 48px;
  text-align: center;
  font-variant-numeric: tabular-nums;
}

@media (max-width: 767.98px) {
  .je-list-page {
    padding-top: 1rem !important;
  }

  .je-list-pagination {
    width: 100%;
  }

  .je-list-pagination .btn {
    flex: 1 1 auto;
  }
}
</style>
