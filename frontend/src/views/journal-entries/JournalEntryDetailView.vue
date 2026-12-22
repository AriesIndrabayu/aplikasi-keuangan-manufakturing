<template>
  <div class="container-fluid py-4 je-detail-page">
    <div
      class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"
    >
      <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
          <h4 class="mb-0 fw-bold">
            {{ isCreateMode ? "Buat Journal Entry" : isEditMode ? "Edit Journal Entry" : "Detail Journal Entry" }}
          </h4>
          <span
            v-if="!isCreateMode"
            class="badge rounded-pill"
            :class="statusClass(journal.status)"
          >
            {{ journal.status || "-" }}
          </span>
        </div>
        <p class="text-muted mb-0">
          {{
            isCreateMode
              ? "Buat jurnal akuntansi dan masukkan detail transaksi."
              : isEditMode
                ? "Ubah tanggal, keterangan, dan rincian draf jurnal."
                : "Tinjau informasi, rincian transaksi, dan status jurnal."
          }}
        </p>
      </div>
      <button
        type="button"
        class="btn btn-outline-secondary"
        :disabled="isBusy"
        @click="goBack"
      >
        <i class="bi bi-arrow-left me-1" /> Kembali ke Daftar
      </button>
    </div>

    <div
      v-if="initialLoading"
      class="card border-0 shadow-sm"
    >
      <div class="card-body text-center py-5">
        <div
          class="spinner-border spinner-border-sm text-primary mb-3"
          role="status"
        />
        <div class="text-muted">
          Memuat data Journal Entry...
        </div>
      </div>
    </div>

    <div
      v-else-if="!isCreateMode && (!journal.id || (isEditMode && !canEditDraft))"
      class="alert alert-warning"
      role="alert"
    >
      {{ errorMessage || "Jurnal ini tidak dapat diedit. Buka Detail untuk meninjau statusnya." }}
    </div>
    <template v-else>
      <div
        v-if="errorMessage"
        ref="errorAlert"
        class="alert alert-danger d-flex align-items-start gap-2"
        tabindex="-1"
        role="alert"
      >
        <i class="bi bi-exclamation-triangle-fill mt-1" />
        <div class="flex-grow-1">
          {{ errorMessage }}
        </div>
        <button
          type="button"
          class="btn-close"
          aria-label="Tutup"
          @click="errorMessage = ''"
        />
      </div>
      <div
        v-if="successMessage"
        class="alert alert-success d-flex align-items-center gap-2"
        role="status"
      >
        <i class="bi bi-check-circle-fill" /><span>{{ successMessage }}</span>
      </div>

      <!-- Journal Header -->
      <section class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex align-items-center gap-2 py-3">
          <span class="je-section-icon"><i class="bi bi-journal-text" /></span>
          <div>
            <h6 class="mb-0 fw-semibold">
              Journal Header
            </h6>
            <small class="text-muted">Informasi utama pencatatan jurnal</small>
          </div>
        </div>
        <div class="card-body p-3 p-lg-4">
          <div class="row g-3">
            <div class="col-12 col-lg-4">
              <label class="form-label">Nomor Jurnal</label>
              <input
                type="text"
                class="form-control bg-light"
                :value="form.journal_number || 'Dibuat otomatis oleh sistem'"
                readonly
              >
            </div>
            <div class="col-12 col-md-6 col-lg-4">
              <label class="form-label">Tanggal Jurnal <span class="text-danger">*</span></label>
              <input
                v-model="form.journal_date"
                type="date"
                class="form-control"
                :disabled="!(isCreateMode || canEditDraft) || isBusy"
                required
              >
            </div>
            <div class="col-12 col-md-6 col-lg-4">
              <label class="form-label">Periode Akuntansi</label>
              <input
                type="text"
                class="form-control bg-light"
                :value="periodLabel"
                readonly
              >
              <div class="form-text">
                Periode ditentukan otomatis berdasarkan tanggal jurnal.
              </div>
            </div>
            <div class="col-12 col-md-6">
              <label class="form-label">Source Type <span class="text-danger">*</span></label>
              <input
                v-model.trim="form.source_type"
                type="text"
                class="form-control"
                placeholder="Contoh: manual_journal"
                maxlength="100"
                :disabled="!isCreateMode || isBusy"
                required
              >
            </div>
            <div class="col-12 col-md-6">
              <label class="form-label">Source ID
                <span class="text-muted fw-normal">(Opsional)</span></label>
              <input
                v-model="form.source_id"
                type="number"
                min="1"
                class="form-control"
                placeholder="Masukkan Source ID"
                :disabled="!isCreateMode || isBusy"
              >
            </div>
            <div class="col-12">
              <label class="form-label">Keterangan Jurnal</label>
              <textarea
                v-model.trim="form.description"
                class="form-control"
                rows="2"
                placeholder="Tuliskan tujuan atau keterangan transaksi..."
                :disabled="!(isCreateMode || canEditDraft) || isBusy"
              />
            </div>
            <div
              v-if="!isCreateMode"
              class="col-12"
            >
              <div class="je-journal-meta d-flex flex-wrap gap-3 gap-lg-4">
                <div>
                  <small class="text-muted d-block mb-1">Status Jurnal</small><span
                    class="badge rounded-pill"
                    :class="statusClass(journal.status)"
                  >{{ journal.status || "-" }}</span>
                </div>
                <div>
                  <small class="text-muted d-block mb-1">Waktu Posting</small><strong class="small">{{
                    formatDateTime(journal.posted_at)
                  }}</strong>
                </div>
                <div v-if="journal.posted_by_user">
                  <small class="text-muted d-block mb-1">Diposting Oleh</small><strong class="small">{{
                    journal.posted_by_user.name
                  }}</strong>
                </div>
                <div v-if="journal.reversal_of_id">
                  <small class="text-muted d-block mb-1">Reversal Dari</small><strong class="small">Journal ID #{{ journal.reversal_of_id }}</strong>
                </div>
                <div v-if="journal.reversal">
                  <small class="text-muted d-block mb-1">Jurnal Reversal</small><strong class="small">{{
                    journal.reversal.journal_number ||
                      `ID #${journal.reversal.id}`
                  }}</strong>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Journal Lines -->
      <section class="card border-0 shadow-sm mb-4">
        <div
          class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-3 py-3"
        >
          <div class="d-flex align-items-center gap-2">
            <span class="je-section-icon"><i class="bi bi-list-ul" /></span>
            <div>
              <h6 class="mb-0 fw-semibold">
                Journal Lines
              </h6>
              <small class="text-muted">Rincian akun dan nilai debit atau kredit</small>
            </div>
          </div>
          <button
            v-if="canAddLines"
            type="button"
            class="btn btn-sm btn-outline-primary"
            :disabled="isBusy"
            @click="addEmptyLine"
          >
            <i class="bi bi-plus-lg me-1" /> Tambah Baris
          </button>
        </div>

        <div class="je-lines-container">
          <div class="je-lines-grid je-lines-grid--header">
            <div>No.</div>
            <div>Akun COA</div>
            <div>Cost Center</div>
            <div>Department</div>
            <div>Keterangan</div>
            <div class="text-end">
              Debit (Rp)
            </div>
            <div class="text-end">
              Kredit (Rp)
            </div>
            <div
              v-if="canAddLines"
              class="text-center"
            >
              Aksi
            </div>
          </div>

          <div
            v-if="lines.length === 0"
            class="text-center py-5 text-muted"
          >
            <i class="bi bi-inbox fs-4 d-block mb-2" />Belum ada Journal
            Lines.
          </div>

          <div
            v-for="(line, index) in lines"
            :key="line.key"
            class="je-lines-grid je-line-row"
            :class="{ 'je-line-new': line.isNew }"
          >
            <div class="je-line-number">
              {{ index + 1 }}
            </div>

            <div
              class="je-line-field je-line-account"
              data-label="Akun COA"
            >
              <FormSelect
                v-if="canEditDraft || (line.isNew && canAddLines)"
                v-model="line.account_id"
                :name="`journal-line-account-${line.key}`"
                :options="accountOptions"
                placeholder="Cari COA..."
                hint="Cari kode atau nama akun."
                :disabled="isBusy"
              />
              <span
                v-else
                class="small fw-medium"
              >{{
                accountLabel(line)
              }}</span>
            </div>

            <div
              class="je-line-field"
              data-label="Cost Center"
            >
              <FormSelect
                v-if="canEditDraft || (line.isNew && canAddLines)"
                v-model="line.cost_center_id"
                :name="`journal-line-cost-center-${line.key}`"
                :options="costCenterOptions"
                placeholder="- Tidak ada -"
                hint="Cari kode atau nama Cost Center."
                :disabled="isBusy"
              />
              <span
                v-else
                class="small"
              >{{
                dimensionLabel(line.cost_center, costCenters)
              }}</span>
            </div>

            <div
              class="je-line-field"
              data-label="Department"
            >
              <FormSelect
                v-if="canEditDraft || (line.isNew && canAddLines)"
                v-model="line.department_id"
                :name="`journal-line-department-${line.key}`"
                :options="departmentOptions"
                placeholder="- Tidak ada -"
                hint="Cari kode atau nama Department."
                :disabled="isBusy"
              />
              <span
                v-else
                class="small"
              >{{
                dimensionLabel(line.department, departments)
              }}</span>
            </div>

            <div
              class="je-line-field"
              data-label="Keterangan"
            >
              <input
                v-if="canEditDraft || (line.isNew && canAddLines)"
                v-model.trim="line.description"
                type="text"
                class="form-control form-control-sm je-description-input"
                placeholder="Keterangan transaksi"
                maxlength="255"
                :disabled="isBusy"
              >
              <span
                v-else
                class="small je-description-text"
              >{{
                line.description || "-"
              }}</span>
            </div>

            <div
              class="je-line-field"
              data-label="Debit (Rp)"
            >
              <input
                v-if="canEditDraft || (line.isNew && canAddLines)"
                v-model.trim="line.debit"
                :aria-label="`Debit baris ${index + 1}`"
                type="text"
                inputmode="decimal"
                class="form-control form-control-sm text-end je-amount-input"
                placeholder="0,00"
                :disabled="isBusy"
                @input="clearBalanceValidation"
              >
              <span
                v-else
                class="d-block text-end small je-money-value"
              >{{
                formatMoney(line.debit)
              }}</span>
            </div>

            <div
              class="je-line-field"
              data-label="Kredit (Rp)"
            >
              <input
                v-if="canEditDraft || (line.isNew && canAddLines)"
                v-model.trim="line.credit"
                :aria-label="`Kredit baris ${index + 1}`"
                type="text"
                inputmode="decimal"
                class="form-control form-control-sm text-end je-amount-input"
                placeholder="0,00"
                :disabled="isBusy"
                @input="clearBalanceValidation"
              >
              <span
                v-else
                class="d-block text-end small je-money-value"
              >{{
                formatMoney(line.credit)
              }}</span>
            </div>

            <div
              v-if="canAddLines"
              class="je-line-action text-center"
            >
              <button
                v-if="line.isNew || canEditDraft"
                type="button"
                class="btn btn-sm btn-outline-danger je-delete-button"
                title="Hapus baris"
                :aria-label="`Hapus baris ${index + 1}`"
                :disabled="isBusy"
                @click="removeLine(index)"
              >
                <i class="bi bi-trash" />
              </button>
              <span
                v-else
                class="text-muted"
              >-</span>
            </div>
          </div>
        </div>
        <div
          v-if="canEditDraft"
          class="border-top px-3 py-2 bg-light-subtle small"
        >
          Isi debit atau kredit tanpa pemisah ribuan, maksimal dua angka desimal.
          Perubahan dan penghapusan baris berlaku setelah klik <strong>Simpan Perubahan</strong>.
        </div>
        <div
          v-else-if="!isCreateMode && hasNewLines"
          class="border-top px-3 py-2 bg-light-subtle small"
        >
          Klik <strong>Simpan Journal Lines</strong> untuk menambahkan baris baru.
        </div>
      </section>

      <!-- Summary -->
      <section class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex align-items-center gap-2 py-3">
          <span class="je-section-icon"><i class="bi bi-calculator" /></span>
          <div>
            <h6 class="mb-0 fw-semibold">
              Journal Summary
            </h6>
            <small class="text-muted">Pemeriksaan keseimbangan jurnal</small>
          </div>
        </div>
        <div class="card-body p-3 p-lg-4">
          <div class="row g-3">
            <div class="col-12 col-md-4">
              <div class="je-summary-card je-summary-card--debit h-100">
                <div class="je-summary-label">
                  <i class="bi bi-box-arrow-in-down me-1" />Total Debit
                </div>
                <div class="je-summary-value">
                  {{ formatMoney(totalDebit) }}
                </div>
              </div>
            </div>
            <div class="col-12 col-md-4">
              <div class="je-summary-card je-summary-card--credit h-100">
                <div class="je-summary-label">
                  <i class="bi bi-box-arrow-up me-1" />Total Kredit
                </div>
                <div class="je-summary-value">
                  {{ formatMoney(totalCredit) }}
                </div>
              </div>
            </div>
            <div class="col-12 col-md-4">
              <div
                class="je-summary-card h-100"
                :class="
                  isBalanced
                    ? 'je-summary-card--balanced'
                    : 'je-summary-card--unbalanced'
                "
              >
                <div class="je-summary-label">
                  Selisih
                </div>
                <div class="je-summary-value">
                  {{ formatMoney(difference < 0n ? -difference : difference) }}
                </div>
              </div>
            </div>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
            <span
              class="je-balance-indicator"
              :class="
                isBalanced
                  ? 'je-balance-indicator--success'
                  : 'je-balance-indicator--danger'
              "
            >
              <i
                class="bi"
                :class="
                  isBalanced
                    ? 'bi-check-circle-fill'
                    : 'bi-exclamation-circle-fill'
                "
              />
              {{ balanceStatusLabel }}
            </span>
            <span
              v-if="balanceValidated"
              class="je-validation-indicator"
            ><i class="bi bi-shield-check me-1" />Validasi backend
              berhasil</span>
            <small
              v-else-if="
                !isEditMode && journal.status === 'draft' && isBalanced && !hasNewLines
              "
              class="text-muted"
            >Jurnal seimbang secara perhitungan. Lakukan validasi backend
              sebelum posting.</small>
            <small
              v-else-if="!isEditMode && journal.status === 'draft' && hasNewLines"
              class="text-muted"
            >Simpan baris baru terlebih dahulu sebelum validasi.</small>
          </div>
        </div>
      </section>

      <!-- Action Bar -->
      <section
        class="card border-0 shadow-sm je-action-card"
        :class="{ 'position-static': isEditMode }"
      >
        <div
          class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3 p-3"
        >
          <div class="d-flex flex-wrap align-items-center gap-2">
            <template v-if="isCreateMode">
              <button
                type="button"
                class="btn btn-primary"
                :disabled="isBusy || !canSaveHeader"
                @click="saveDraft"
              >
                <span
                  v-if="isBusy"
                  class="spinner-border spinner-border-sm me-1"
                /><i
                  v-else
                  class="bi bi-save me-1"
                />Simpan Draft
              </button>
            </template>
            <template v-else-if="isEditMode">
              <button
                type="button"
                class="btn btn-primary"
                :disabled="isBusy || !canEditDraft || !form.journal_date"
                @click="saveChanges"
              >
                <i
                  class="bi bi-save me-1"
                  aria-hidden="true"
                />
                {{ isBusy ? "Menyimpan..." : "Simpan Perubahan" }}
              </button>
              <button
                type="button"
                class="btn btn-outline-secondary"
                :disabled="isBusy"
                @click="showDetail"
              >
                Batal
              </button>
            </template>
            <template v-else-if="journal.status === 'draft'">
              <button
                v-if="canModify"
                type="button"
                class="btn btn-outline-primary"
                :disabled="isBusy || hasNewLines"
                @click="router.push({ name: 'journal-entry-edit', params: { id: journal.id } })"
              >
                <i
                  class="bi bi-pencil-square me-1"
                  aria-hidden="true"
                />Edit
              </button>
              <button
                v-if="canAddLines && hasNewLines"
                type="button"
                class="btn btn-outline-primary"
                :disabled="isBusy || !hasNewLines"
                @click="saveLines"
              >
                <i class="bi bi-save me-1" />Simpan Journal Lines
              </button>
              <button
                v-if="auth.hasPermission('journal_entries.validate')"
                type="button"
                class="btn btn-info text-white"
                :disabled="isBusy || !canValidate"
                @click="validateBalance"
              >
                <i class="bi bi-shield-check me-1" />Validasi Balance
              </button>
              <button
                v-if="auth.hasPermission('journal_entries.post')"
                type="button"
                class="btn btn-success"
                :disabled="!canPostJournal"
                @click="openConfirmModal('post')"
              >
                <i class="bi bi-send-check me-1" />Posting Jurnal
              </button>
            </template>
            <template v-else-if="canReverseJournal">
              <div class="me-2">
                <span class="badge text-bg-success"><i class="bi bi-check-circle me-1" />Sudah Diposting</span>
                <div class="small text-muted mt-1">
                  Jurnal posted tidak dapat diedit.
                </div>
              </div>
              <button
                v-if="auth.hasPermission('journal_entries.reverse')"
                type="button"
                class="btn btn-outline-danger"
                :disabled="isBusy"
                @click="openConfirmModal('reverse')"
              >
                <i class="bi bi-arrow-counterclockwise me-1" />Buat Reversal
              </button>
            </template>
            <template v-else>
              <span
                class="badge"
                :class="statusClass(journal.status)"
              >{{
                journal.status === "reversed"
                  ? "Jurnal sudah direversal"
                  : journal.status === "posted"
                    ? "Jurnal reversal telah dibuat"
                    : journal.status
              }}</span>
              <small class="text-muted">Tidak ada tindakan lanjutan yang tersedia.</small>
            </template>
          </div>
          <button
            v-if="!isEditMode"
            type="button"
            class="btn btn-outline-secondary"
            :disabled="isBusy"
            @click="goBack"
          >
            Tutup
          </button>
        </div>
      </section>

      <AppModal
        v-model="showConfirmModal"
        :title="confirmModalTitle"
        size="sm"
        :close-on-overlay="!isBusy"
      >
        <div class="d-flex align-items-start gap-3">
          <span
            class="je-confirm-icon"
            :class="
              confirmActionType === 'post'
                ? 'je-confirm-icon--primary'
                : 'je-confirm-icon--danger'
            "
          >
            <i
              class="bi"
              :class="
                confirmActionType === 'post'
                  ? 'bi-send-check'
                  : 'bi-arrow-counterclockwise'
              "
            />
          </span>

          <div>
            <p class="mb-2">
              {{ confirmModalDescription }}
            </p>
            <div class="je-confirm-target">
              <strong>{{ journal.journal_number || "Journal Entry" }}</strong>
              <span v-if="journal.journal_date">
                {{ journal.journal_date }}
              </span>
            </div>
          </div>
        </div>

        <template #footer>
          <AppButton
            variant="secondary"
            :disabled="isBusy"
            @click="showConfirmModal = false"
          >
            Batal
          </AppButton>

          <AppButton
            :variant="confirmActionType === 'post' ? 'primary' : 'danger'"
            :loading="isBusy"
            :disabled="isBusy"
            @click="confirmJournalAction"
          >
            {{ confirmButtonLabel }}
          </AppButton>
        </template>
      </AppModal>
    </template>
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from "vue";
import { onBeforeRouteLeave, onBeforeRouteUpdate, useRoute, useRouter } from "vue-router";
import { useAuthStore } from "../../stores/auth.store";

import apiClient from "../../services/api/client";
import accountService from "../../services/api/account.service";
import journalEntryService from "../../services/api/journal-entry.service";
import { getApiErrorMessage, getApiFieldErrors } from "../../utils/apiError";
import FormSelect from "../../components/forms/FormSelect.vue";
import AppButton from "../../components/common/AppButton.vue";
import AppModal from "../../components/overlays/AppModal.vue";

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const isEditMode = computed(() => route.name === "journal-entry-edit");
const originalDraft = ref("");
let requestSequence = 0;

const isCreateMode = computed(() => route.name === "journal-entry-create");

const journalId = computed(() => route.params.id);

const initialLoading = ref(false);
const isBusy = ref(false);
const errorMessage = ref("");
const errorAlert = ref(null);
watch(errorMessage, (message) => {
  if (message && isEditMode.value) errorAlert.value?.focus();
}, { flush: "post" });
const successMessage = ref("");
const balanceValidated = ref(false);

const showConfirmModal = ref(false);
const confirmActionType = ref("");

const journal = reactive({
  id: null,
  journal_number: "",
  journal_date: "",
  status: "",
  accounting_period: null,
  lines: [],
  reversal: null,
  posted_at: null,
  posted_by_user: null,
});

const form = reactive({
  journal_number: "",
  journal_date: new Date().toLocaleDateString("en-CA"),
  source_type: "manual_journal",
  source_id: "",
  description: "",
});

const accounts = ref([]);
const costCenters = ref([]);
const departments = ref([]);
const lines = ref([]);

const accountOptions = computed(() =>
  accounts.value.map((item) => ({
    value: String(item.id),
    label: `${item.code} — ${item.name}`,
  })),
);

const costCenterOptions = computed(() => [
  { value: "", label: "- Tidak ada -" },
  ...costCenters.value.map((item) => ({
    value: String(item.id),
    label: `${item.code} — ${item.name}`,
  })),
]);

const departmentOptions = computed(() => [
  { value: "", label: "- Tidak ada -" },
  ...departments.value.map((item) => ({
    value: String(item.id),
    label: `${item.code} — ${item.name}`,
  })),
]);

let lineKey = 0;

const canModify = computed(() =>
  journal.can_modify_draft === true &&
  String(journal.id) === String(journalId.value) &&
  auth.hasPermission("journal_entries.update") &&
  auth.hasPermission("journal_entries.view"),
);
const canEditDraft = computed(() => isEditMode.value && canModify.value);
const canAddLines = computed(() =>
  isCreateMode.value || canEditDraft.value ||
  (!isEditMode.value && journal.status === "draft" &&
    journal.accounting_period?.status === "open" &&
    auth.hasPermission("journal_entries.update")),
);

const hasNewLines = computed(() => lines.value.some((line) => line.isNew));

const canSaveHeader = computed(
  () => Boolean(form.journal_date) && Boolean(form.source_type.trim()),
);

const canValidate = computed(
  () =>
    journal.status === "draft" &&
    !hasNewLines.value &&
    lines.value.length > 0 &&
    isBalanced.value,
);

const canPostJournal = computed(
  () => canValidate.value && balanceValidated.value && !isBusy.value,
);

const canReverseJournal = computed(
  () =>
    journal.status === "posted" && !journal.reversal && !journal.reversal_of_id,
);

const balanceStatusLabel = computed(() => {
  if (lines.value.length === 0) return "Belum ada transaksi";
  return isBalanced.value ? "Balanced" : "Not Balanced";
});

// Nilai dipertahankan sebagai teks dan dihitung dalam sen agar tidak
// kehilangan angka saat menyimpan ulang nilai DECIMAL(18,2).
function decimal(value) {
  const text = String(value ?? "").trim().replace(",", ".") || "0";
  if (!/^\d{1,16}(?:\.\d{1,2})?$/.test(text)) return null;
  const [whole, fraction = ""] = text.split(".");
  return `${whole}.${fraction.padEnd(2, "0")}`;
}

function cents(value) {
  const amount = decimal(value);
  return amount === null ? 0n : BigInt(amount.replace(".", ""));
}

const totalDebit = computed(() =>
  lines.value.reduce((total, line) => total + cents(line.debit), 0n),
);
const totalCredit = computed(() =>
  lines.value.reduce((total, line) => total + cents(line.credit), 0n),
);
const difference = computed(() => totalDebit.value - totalCredit.value);
const isBalanced = computed(() =>
  totalDebit.value > 0n && difference.value === 0n &&
  lines.value.every((line) =>
    decimal(line.debit) !== null && decimal(line.credit) !== null &&
    (cents(line.debit) > 0n) !== (cents(line.credit) > 0n)),
);

const periodLabel = computed(() => {
  if (isEditMode.value && form.journal_date !== journal.journal_date) {
    return "Dihitung ulang saat disimpan";
  }
  const period = journal.accounting_period;

  if (!period) {
    return isCreateMode.value ? "Ditentukan setelah Draft dibuat" : "-";
  }

  return `${period.name} (${period.start_date} s.d. ${period.end_date})`;
});

const rupiah = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
});

function formatMoney(value) {
  const amount = typeof value === "bigint" ? value : cents(value);
  const digits = amount.toString().padStart(3, "0");
  return rupiah.format(`${digits.slice(0, -2)}.${digits.slice(-2)}`);
}

function formatDateTime(value) {
  if (!value) return "-";

  return new Date(value).toLocaleString("id-ID");
}

function statusClass(status) {
  return (
    {
      draft: "bg-warning text-dark",
      posted: "bg-success",
      reversed: "bg-secondary",
    }[status] ?? "bg-light text-dark"
  );
}

function unwrap(response) {
  return response?.data?.data ?? response?.data ?? response;
}

function accountLabel(line) {
  if (line.account) {
    return `${line.account.code} - ${line.account.name}`;
  }

  const account = accounts.value.find(
    (item) => Number(item.id) === Number(line.account_id),
  );

  return account
    ? `${account.code} - ${account.name}`
    : `Account ID ${line.account_id}`;
}

function dimensionLabel(value, collection) {
  if (!value) return "-";

  return `${value.code ?? ""} - ${value.name ?? ""}`.replace(/^ - | - $/g, "");
}

function clearBalanceValidation() {
  balanceValidated.value = false;
}

function addEmptyLine() {
  lines.value.push({
    key: ++lineKey,
    isNew: true,
    account_id: "",
    cost_center_id: "",
    department_id: "",
    description: "",
    debit: "0",
    credit: "0",
  });

  clearBalanceValidation();
}

function removeLine(index) {
  if (isBusy.value || (!canEditDraft.value && !lines.value[index]?.isNew)) return;

  lines.value.splice(index, 1);
  clearBalanceValidation();
}

function normalizeExistingLine(line) {
  return {
    ...line,
    account_id: String(line.account_id),
    cost_center_id: String(line.cost_center_id ?? ""),
    department_id: String(line.department_id ?? ""),
    debit: String(line.debit ?? "0"),
    credit: String(line.credit ?? "0"),
    key: ++lineKey,
    isNew: false,
  };
}

function extractCollection(response) {
  // Axios Response -> API Response -> data array
  const payload = response?.data;

  if (Array.isArray(payload?.data)) {
    return payload.data;
  }

  if (Array.isArray(payload)) {
    return payload;
  }

  if (Array.isArray(response?.data?.data?.data)) {
    return response.data.data.data;
  }

  return [];
}

async function getAllPages(getPage) {
  const items = [];
  let page = 1;
  let lastPage = 1;
  do {
    const response = await getPage({ page, per_page: 100 });
    items.push(...extractCollection(response));
    lastPage = Number(response?.meta?.pagination?.last_page ??
      response?.data?.meta?.pagination?.last_page ?? 1);
    page++;
  } while (page <= lastPage);
  return items.filter((item) => item.is_active && !item.deleted_at);
}

async function loadMasterData() {
  const results = await Promise.allSettled([
    getAllPages((params) => accountService.getAccounts(params)),
    getAllPages((params) => apiClient.get("/cost-centers", { params })),
    getAllPages((params) => apiClient.get("/departments", { params })),
  ]);
  [accounts, costCenters, departments].forEach((target, i) => {
    target.value = results[i].status === "fulfilled" ? results[i].value : [];
  });
}

// Akun/dimensi yang sudah dipakai tetap dikenali bila daftar master terbatas.
function includeSelectedOptions(rows) {
  for (const [key, target] of [
    ["account", accounts], ["cost_center", costCenters], ["department", departments],
  ]) {
    const ids = new Set(target.value.map((item) => String(item.id)));
    for (const row of rows) {
      const id = row[`${key}_id`];
      if (!id || ids.has(String(id))) continue;
      target.value.push(row[key] ?? { id, code: "ID", name: String(id) });
      ids.add(String(id));
    }
  }
}

function draftSnapshot() {
  return JSON.stringify([form.journal_date, form.description, lines.value]);
}

function canLeave() {
  if (isBusy.value && isEditMode.value && originalDraft.value) return false;
  return !isEditMode.value || !originalDraft.value ||
    originalDraft.value === draftSnapshot() ||
    window.confirm("Perubahan belum disimpan. Tinggalkan halaman ini?");
}

onBeforeRouteLeave(canLeave);
onBeforeRouteUpdate((to, from) =>
  (to.name === from.name && to.params.id === from.params.id) || canLeave(),
);

function showDetail() {
  return router.replace({ name: "journal-entry-detail", params: { id: journal.id } });
}

async function saveChanges() {
  if (isBusy.value || !canEditDraft.value) return;
  if (!form.journal_date) {
    errorMessage.value = "Tanggal jurnal wajib diisi.";
    return;
  }
  if (!lines.value.length && journal.lines?.length) {
    errorMessage.value = "Sisakan minimal satu baris atau hapus draf dari daftar.";
    return;
  }
  if (lines.value.length && !validateLines(lines.value)) return;
  isBusy.value = true;
  errorMessage.value = "";
  successMessage.value = "";
  try {
    await journalEntryService.updateJournalEntry(journal.id, {
      draft_version: journal.draft_version,
      journal_date: form.journal_date,
      description: form.description || null,
      lines: lines.value.map(linePayload),
    });
    originalDraft.value = "";
    balanceValidated.value = false;
    await showDetail();
    successMessage.value = "Perubahan draf jurnal berhasil disimpan.";
  } catch (error) {
    errorMessage.value = Object.values(getApiFieldErrors(error))[0] ||
      getApiErrorMessage(error, "Perubahan draf gagal disimpan.");
  } finally {
    isBusy.value = false;
  }
}

async function loadJournal() {
  if (isCreateMode.value) return;
  const request = ++requestSequence;
  const id = journalId.value;
  initialLoading.value = true;
  errorMessage.value = "";
  balanceValidated.value = false;

  try {
    const response = await journalEntryService.getJournalEntry(id);
    if (request !== requestSequence) return;

    const data = unwrap(response);

    if (!data?.id || String(data.id) !== String(id) || !Array.isArray(data.lines)) {
      throw new Error("Data jurnal tidak lengkap. Muat ulang halaman.");
    }
    Object.assign(journal, data);

    form.journal_number = data.journal_number ?? "";
    form.journal_date = data.journal_date ?? "";
    form.source_type = data.source_type ?? "";
    form.source_id = data.source_id ?? "";
    form.description = data.description ?? "";

    includeSelectedOptions(data.lines);
    lines.value = data.lines.map(normalizeExistingLine);
    originalDraft.value = canEditDraft.value ? draftSnapshot() : "";
  } catch (error) {
    if (request !== requestSequence) return;
    journal.id = null;
    errorMessage.value = getApiErrorMessage(
      error,
      "Data Journal Entry gagal dimuat.",
    );
  } finally {
    if (request === requestSequence) initialLoading.value = false;
  }
}

async function saveDraft() {
  if (!canSaveHeader.value) {
    errorMessage.value = "Tanggal jurnal dan Source Type wajib diisi.";
    return;
  }

  isBusy.value = true;
  errorMessage.value = "";
  successMessage.value = "";

  try {
    const payload = {
      journal_date: form.journal_date,
      source_type: form.source_type,
      source_id: form.source_id ? Number(form.source_id) : null,
      description: form.description || null,
    };

    const response = await journalEntryService.createJournalEntry(payload);
    const data = unwrap(response);

    if (!data?.id) {
      throw new Error(
        "Draft berhasil dikirim tetapi ID jurnal tidak ditemukan.",
      );
    }

    await router.replace({
      name: "journal-entry-detail",
      params: { id: data.id },
    });
    successMessage.value = "Journal Draft berhasil dibuat.";
  } catch (error) {
    errorMessage.value = getApiErrorMessage(
      error,
      "Gagal membuat Journal Draft.",
    );
  } finally {
    isBusy.value = false;
  }
}

function linePayload(line) {
  return {
    ...(line.id != null ? { id: line.id } : {}),
    account_id: Number(line.account_id),
    cost_center_id: line.cost_center_id ? Number(line.cost_center_id) : null,
    department_id: line.department_id ? Number(line.department_id) : null,
    description: line.description || null,
    debit: decimal(line.debit),
    credit: decimal(line.credit),
  };
}

function validateLines(rows) {
  for (const [index, line] of rows.entries()) {
    if (!line.account_id) {
      errorMessage.value = `Baris ${index + 1}: pilih akun COA.`;
      return false;
    }
    if (decimal(line.debit) === null || decimal(line.credit) === null ||
        (cents(line.debit) > 0n) === (cents(line.credit) > 0n)) {
      errorMessage.value = `Baris ${index + 1}: isi satu sisi debit atau kredit positif, maksimal 16 digit dan 2 desimal.`;
      return false;
    }
  }
  return true;
}

async function saveLines() {
  const rows = lines.value.filter((line) => line.isNew);
  if (isBusy.value || isEditMode.value || !canAddLines.value || !rows.length || !validateLines(rows)) return;

  isBusy.value = true;
  errorMessage.value = "";
  successMessage.value = "";

  try {
    const payload = { lines: rows.map(linePayload) };
    await journalEntryService.addJournalEntryLines(journalId.value, payload);

    successMessage.value = "Journal Lines berhasil disimpan.";

    await loadJournal();
  } catch (error) {
    errorMessage.value = getApiErrorMessage(
      error,
      "Gagal menyimpan Journal Lines.",
    );
  } finally {
    isBusy.value = false;
  }
}

async function validateBalance() {
  if (hasNewLines.value) {
    errorMessage.value =
      "Simpan Journal Lines terlebih dahulu sebelum melakukan validasi.";
    return;
  }

  if (!isBalanced.value) {
    errorMessage.value =
      "Total debit dan kredit belum seimbang atau terdapat baris tidak valid.";
    return;
  }

  isBusy.value = true;
  errorMessage.value = "";
  successMessage.value = "";

  try {
    const response = await journalEntryService.validateJournalEntryBalance(
      journalId.value,
    );

    const data = unwrap(response);

    if (!data.balanced) {
      throw new Error("Jurnal belum seimbang.");
    }

    balanceValidated.value = true;
    successMessage.value = "Validasi keseimbangan jurnal berhasil.";
  } catch (error) {
    balanceValidated.value = false;
    errorMessage.value = getApiErrorMessage(
      error,
      "Validasi keseimbangan jurnal gagal.",
    );
  } finally {
    isBusy.value = false;
  }
}

function openConfirmModal(action) {
  if (isBusy.value) return;

  confirmActionType.value = action;
  errorMessage.value = "";
  showConfirmModal.value = true;
}

const confirmModalTitle = computed(() =>
  confirmActionType.value === "post"
    ? "Konfirmasi Posting Jurnal"
    : "Konfirmasi Reversal Jurnal",
);

const confirmModalDescription = computed(() =>
  confirmActionType.value === "post"
    ? "Posting jurnal ini? Setelah diposting, jurnal tidak dapat diubah secara langsung."
    : "Buat jurnal reversal untuk jurnal ini? Proses ini akan membalik jurnal dan tidak dapat dibatalkan.",
);

const confirmButtonLabel = computed(() =>
  confirmActionType.value === "post" ? "Posting Jurnal" : "Buat Reversal",
);

async function confirmJournalAction() {
  if (isBusy.value) return;

  const action = confirmActionType.value;
  showConfirmModal.value = false;

  if (action === "post") {
    await postJournal();
  } else if (action === "reverse") {
    await reverseJournal();
  }
}

async function postJournal() {
  if (!balanceValidated.value || !isBalanced.value || hasNewLines.value) {
    errorMessage.value =
      "Lakukan validasi backend setelah seluruh Journal Lines tersimpan sebelum posting.";
    return;
  }

  isBusy.value = true;
  errorMessage.value = "";
  successMessage.value = "";

  try {
    await journalEntryService.postJournalEntry(journalId.value, journal.draft_version);

    successMessage.value = "Journal Entry berhasil diposting.";
    balanceValidated.value = true;

    await loadJournal();
  } catch (error) {
    errorMessage.value = getApiErrorMessage(
      error,
      "Gagal melakukan posting jurnal.",
    );
  } finally {
    isBusy.value = false;
  }
}

async function reverseJournal() {
  isBusy.value = true;
  errorMessage.value = "";
  successMessage.value = "";

  try {
    const response = await journalEntryService.reverseJournalEntry(
      journalId.value,
    );

    const data = unwrap(response);

    if (data?.id) {
      await router.replace({
        name: "journal-entry-detail",
        params: { id: data.id },
      });
    } else {
      await loadJournal();
    }
    successMessage.value = "Jurnal reversal berhasil dibuat dan diposting.";
  } catch (error) {
    errorMessage.value = getApiErrorMessage(
      error,
      "Gagal melakukan reversal jurnal.",
    );
  } finally {
    isBusy.value = false;
  }
}

function goBack() {
  router.push({ name: "journal-entries" });
}

const mastersReady = loadMasterData();
watch([() => route.name, journalId], async () => {
  const request = ++requestSequence;
  originalDraft.value = "";
  journal.id = null;
  journal.can_modify_draft = false;
  balanceValidated.value = false;
  errorMessage.value = "";
  successMessage.value = "";
  showConfirmModal.value = false;
  lines.value = [];
  initialLoading.value = true;
  await mastersReady;
  if (request !== requestSequence) return;

  if (isCreateMode.value) {
    Object.assign(form, {
      journal_number: "", journal_date: new Date().toLocaleDateString("en-CA"),
      source_type: "manual_journal", source_id: "", description: "",
    });
    journal.accounting_period = null;
    journal.status = "";
    addEmptyLine();
    addEmptyLine();
    initialLoading.value = false;
  } else {
    await loadJournal();
  }
}, { immediate: true });
</script>

<style scoped>
.je-detail-page {
  max-width: 1800px;
  margin-inline: auto;
}
.je-section-icon {
  width: 34px;
  height: 34px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 34px;
  border-radius: 9px;
  color: #2563eb;
  background: #eff6ff;
}
.je-journal-meta {
  padding: 14px 16px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #f8fafc;
}
.je-lines-container {
  container-type: inline-size;
  width: 100%;
  padding: 0 14px 12px;
  overflow: visible;
}

.je-lines-grid {
  display: grid;
  grid-template-columns:
    36px
    minmax(235px, 1.25fr)
    minmax(190px, 1fr)
    minmax(190px, 1fr)
    minmax(250px, 1.3fr)
    minmax(140px, 0.75fr)
    minmax(140px, 0.75fr)
    42px;
  column-gap: 10px;
  align-items: start;
}

.je-lines-grid--header {
  min-height: 42px;
  align-items: center;
  margin: 0 -14px 8px;
  padding: 0 14px;
  background: #f8fafc;
  border-top: 1px solid #edf0f4;
  border-bottom: 1px solid #e2e8f0;
  color: #475569;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.025em;
  text-transform: uppercase;
  white-space: nowrap;
}

.je-line-row {
  position: relative;
  min-height: 82px;
  padding: 12px 0;
  border-bottom: 1px solid #edf0f4;
}

.je-line-row:last-child {
  border-bottom: 0;
}

.je-line-number {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 38px;
  color: #64748b;
  font-size: 12px;
  text-align: center;
}

.je-line-field,
.je-line-action {
  position: relative;
  min-width: 0;
}

.je-line-action {
  display: flex;
  align-items: flex-start;
  justify-content: center;
  min-height: 38px;
}

.je-line-action .je-delete-button {
  margin: 0;
}

.je-line-field :deep(.form-control),
.je-line-field :deep(.form-select) {
  width: 100%;
  min-width: 0;
  min-height: 38px;
}

.je-line-field :deep(.form-select__hint) {
  min-height: 30px;
  margin-top: 5px;
  font-size: 10px;
  line-height: 1.35;
}

.je-line-field :deep(.form-select__combobox) {
  width: 100%;
}

.je-line-field :deep(.form-select__options) {
  z-index: 1085;
}

.je-description-input {
  width: 100%;
  min-width: 0;
}

.je-description-text {
  display: block;
  min-width: 0;
  white-space: normal;
  overflow-wrap: anywhere;
}

.je-amount-input {
  width: 100%;
  min-width: 0;
  font-variant-numeric: tabular-nums;
}

.je-money-value {
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.je-delete-button {
  width: 34px;
  height: 34px;
  padding: 0;
}

.je-line-new {
  background: #fbfdff;
}

.je-summary-card {
  padding: 16px 18px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #fff;
}
.je-summary-card--debit {
  border-left: 3px solid #2563eb;
}
.je-summary-card--credit {
  border-left: 3px solid #7c3aed;
}
.je-summary-card--balanced {
  border-left: 3px solid #16a34a;
}
.je-summary-card--unbalanced {
  border-left: 3px solid #dc2626;
}
.je-summary-label {
  margin-bottom: 8px;
  color: #64748b;
  font-size: 12px;
  font-weight: 600;
}
.je-summary-value {
  color: #0f172a;
  font-size: clamp(17px, 2vw, 21px);
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  overflow-wrap: anywhere;
}
.je-balance-indicator,
.je-validation-indicator {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 7px 11px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
}
.je-balance-indicator--success {
  color: #15803d;
  background: #dcfce7;
}
.je-balance-indicator--danger {
  color: #b91c1c;
  background: #fee2e2;
}
.je-validation-indicator {
  color: #0369a1;
  background: #e0f2fe;
}
.je-action-card {
  position: sticky;
  bottom: 12px;
  z-index: 5;
}

.je-confirm-icon {
  display: inline-flex;
  flex: 0 0 40px;
  width: 40px;
  height: 40px;
  align-items: center;
  justify-content: center;
  border-radius: 10px;
  font-size: 18px;
}

.je-confirm-icon--primary {
  color: var(--bs-primary);
  background: rgba(var(--bs-primary-rgb), 0.1);
}

.je-confirm-icon--danger {
  color: var(--bs-danger);
  background: rgba(var(--bs-danger-rgb), 0.1);
}

.je-confirm-target {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px;
  border: 1px solid var(--bs-border-color);
  border-radius: 8px;
  background: var(--bs-tertiary-bg);
  font-size: 13px;
}

.je-confirm-target span {
  color: var(--bs-secondary-color);
  font-size: 12px;
}

@container (max-width: 1280px) {
  .je-line-field::before {
    display: block;
    content: attr(data-label);
    margin-bottom: 4px;
    color: #475569;
    font-size: 11px;
    font-weight: 600;
  }
  .je-line-row > .je-line-field:nth-child(5) {
    grid-column: 2 / 4;
  }
  .je-lines-grid--header {
    display: none;
  }

  .je-line-row {
    grid-template-columns: 30px repeat(2, minmax(0, 1fr));
    gap: 12px;
    padding: 16px 0;
  }

  .je-line-number {
    grid-row: 1 / span 4;
    align-self: start;
    padding-top: 10px;
  }

  .je-line-account {
    grid-column: 2 / 4;
  }

  .je-line-row > .je-line-field:nth-child(3),
  .je-line-row > .je-line-field:nth-child(4),
  .je-line-row > .je-line-field:nth-child(6),
  .je-line-row > .je-line-field:nth-child(7) {
    grid-column: span 1;
  }

  .je-line-row > .je-line-action {
    grid-column: 3;
    justify-self: end;
  }
}
@container (max-width: 520px) {
  .je-line-row > .je-line-field:nth-child(3),
  .je-line-row > .je-line-field:nth-child(4) {
    grid-column: 2 / 4;
  }
  .je-line-row {
    grid-template-columns: 18px repeat(2, minmax(0, 1fr));
    gap: 8px;
  }
  .je-line-number { grid-row: 1 / span 6; }
  .je-money-value { white-space: normal; overflow-wrap: anywhere; }
}
@media (max-width: 767.98px) {
  .je-detail-page {
    padding-top: 1rem !important;
  }
  .je-action-card {
    position: static;
  }
  .je-action-card .card-body {
    align-items: stretch !important;
  }
  .je-action-card .card-body > div {
    width: 100%;
  }
  .je-action-card .btn {
    flex: 1 1 auto;
  }
}
</style>
