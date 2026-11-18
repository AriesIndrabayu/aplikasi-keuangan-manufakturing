<script setup>
import { computed, ref, watch } from "vue";
import accountingPeriodService from "../../services/api/accounting-period.service.js";
import { useAccountingPeriods } from "../../composables/financial-masters/accounting-periods/useAccountingPeriods.js";
import { useAuthStore } from "../../stores/auth.store";
import { getApiErrorMessage, getApiFieldErrors } from "../../utils/apiError";
import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import AppModal from "../../components/overlays/AppModal.vue";
import FormInput from "../../components/forms/FormInput.vue";
import FormSelect from "../../components/forms/FormSelect.vue";
import env from "../../constants/env.js";

const authStore = useAuthStore();
const {
  accountingPeriods,
  fiscalYears,
  search,
  page,
  perPage,
  showTrashed,
  pagination,
  loading,
  errorMessage,
  tableRows,
  firstItem,
  lastItem,
  refreshData,
  changePage,
  changePerPage,
  changeView,
} = useAccountingPeriods();
const canCreate = computed(() =>
  authStore.hasPermission("accounting_periods.create"),
);
const canUpdate = computed(() =>
  authStore.hasPermission("accounting_periods.update"),
);
const canDelete = computed(() =>
  authStore.hasPermission("accounting_periods.delete"),
);
const canRestore = computed(() =>
  authStore.hasPermission("accounting_periods.restore"),
);
const canForceDelete = computed(() =>
  authStore.hasPermission("accounting_periods.force_delete"),
);
const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "fiscal_year", label: "Fiscal Year", width: "180px" },
  { key: "period_number", label: "No. Periode", width: "100px" },
  { key: "name", label: "Nama Periode" },
  { key: "start_date", label: "Tanggal Mulai", width: "130px" },
  { key: "end_date", label: "Tanggal Akhir", width: "130px" },
  { key: "status", label: "Status", width: "100px" },
  { key: "actions", label: "Aksi", width: "250px" },
];
const showFormModal = ref(false),
  editingPeriod = ref(null),
  saving = ref(false),
  formError = ref(""),
  fieldErrors = ref({});
const emptyForm = () => ({
  fiscal_year_id: "",
  period_number: 1,
  name: "",
  start_date: "",
  end_date: "",
  status: "open",
});
const form = ref(emptyForm());
const fiscalYearOptions = computed(() => {
  const rows = Array.isArray(fiscalYears.value) ? fiscalYears.value : [];

  return rows.map((item) => ({
    value: item.id,
    label: `${item.code} - ${item.name}`,
  }));
});
function openCreate() {
  if (!canCreate.value || showTrashed.value) return;
  editingPeriod.value = null;
  form.value = emptyForm();
  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}
function openEdit(item) {
  if (!canUpdate.value || showTrashed.value) return;
  editingPeriod.value = item;
  form.value = {
    fiscal_year_id: String(item.fiscal_year_id),
    period_number: item.period_number,
    name: item.name,
    start_date: item.start_date,
    end_date: item.end_date,
    status: item.status,
  };
  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}

function validateForm() {
  const e = {};

  // Pastikan fiscalYears berupa array
  const rows = Array.isArray(fiscalYears.value) ? fiscalYears.value : [];

  // Cari Fiscal Year berdasarkan ID yang dipilih
  const fy = rows.find(
    (x) => Number(x.id) === Number(form.value.fiscal_year_id),
  );

  if (!form.value.fiscal_year_id) {
    e.fiscal_year_id = "Fiscal Year wajib dipilih.";
  } else if (!fy) {
    e.fiscal_year_id = "Fiscal Year tidak ditemukan.";
  }

  if (
    !Number.isInteger(Number(form.value.period_number)) ||
    Number(form.value.period_number) < 1 ||
    Number(form.value.period_number) > 12
  ) {
    e.period_number = "Nomor periode harus antara 1 sampai 12.";
  }

  if (!form.value.name.trim()) {
    e.name = "Nama periode wajib diisi.";
  } else if (form.value.name.trim().length > 50) {
    e.name = "Nama maksimal 50 karakter.";
  }

  if (!form.value.start_date) {
    e.start_date = "Tanggal mulai wajib diisi.";
  }

  if (!form.value.end_date) {
    e.end_date = "Tanggal akhir wajib diisi.";
  } else if (
    form.value.start_date &&
    form.value.end_date < form.value.start_date
  ) {
    e.end_date = "Tanggal akhir harus sama dengan atau setelah tanggal mulai.";
  }

  if (
    fy &&
    form.value.start_date &&
    form.value.end_date &&
    (form.value.start_date < fy.start_date || form.value.end_date > fy.end_date)
  ) {
    e.start_date = "Tanggal periode harus berada dalam rentang Fiscal Year.";
  }

  if (!["open", "closed"].includes(form.value.status)) {
    e.status = "Status tidak valid.";
  }

  return e;
}

async function savePeriod() {
  if (
    saving.value ||
    (editingPeriod.value ? !canUpdate.value : !canCreate.value)
  )
    return;
  formError.value = "";
  fieldErrors.value = {};
  const errors = validateForm();
  if (Object.keys(errors).length) {
    fieldErrors.value = errors;
    formError.value = "Periksa kembali data Accounting Period.";
    return;
  }
  const payload = {
    fiscal_year_id: Number(form.value.fiscal_year_id),
    period_number: Number(form.value.period_number),
    name: form.value.name.trim(),
    start_date: form.value.start_date,
    end_date: form.value.end_date,
    status: form.value.status,
  };
  saving.value = true;
  try {
    if (editingPeriod.value)
      await accountingPeriodService.updateAccountingPeriod(
        editingPeriod.value.id,
        payload,
      );
    else await accountingPeriodService.createAccountingPeriod(payload);
    showFormModal.value = false;
    await refreshData();
  } catch (error) {
    fieldErrors.value = getApiFieldErrors(error);
    formError.value = getApiErrorMessage(
      error,
      "Accounting Period gagal disimpan.",
    );
  } finally {
    saving.value = false;
  }
}
const showActionModal = ref(false),
  actionType = ref(""),
  actionTarget = ref(null),
  actionLoading = ref(false),
  actionError = ref("");
function openAction(type, item) {
  if (!item) return;
  if (type === "delete" && (!canDelete.value || showTrashed.value)) return;
  if (type === "restore" && (!canRestore.value || !showTrashed.value)) return;
  if (type === "forceDelete" && (!canForceDelete.value || !showTrashed.value))
    return;
  actionType.value = type;
  actionTarget.value = item;
  actionError.value = "";
  showActionModal.value = true;
}
async function confirmAction() {
  if (!actionTarget.value || actionLoading.value) return;
  const item = actionTarget.value;
  actionLoading.value = true;
  actionError.value = "";
  try {
    if (actionType.value === "delete")
      await accountingPeriodService.deleteAccountingPeriod(item.id);
    else if (actionType.value === "restore")
      await accountingPeriodService.restoreAccountingPeriod(item.id);
    else await accountingPeriodService.forceDeleteAccountingPeriod(item.id);
    showActionModal.value = false;
    actionTarget.value = null;
    if (accountingPeriods.value.length === 1 && page.value > 1) page.value -= 1;
    await refreshData();
  } catch (error) {
    actionError.value = getApiErrorMessage(
      error,
      "Operasi Accounting Period gagal dilakukan.",
    );
  } finally {
    actionLoading.value = false;
  }
}
const actionTitle = computed(
  () =>
    ({
      delete: "Soft Delete Accounting Period",
      restore: "Pulihkan Accounting Period",
      forceDelete: "Hapus Permanen Accounting Period",
    })[actionType.value] ?? "Konfirmasi",
);
const actionDescription = computed(
  () =>
    ({
      delete: "Accounting Period akan dipindahkan ke daftar terhapus.",
      restore: "Accounting Period akan dikembalikan ke daftar aktif.",
      forceDelete:
        "Accounting Period akan dihapus permanen dan tidak dapat dipulihkan.",
    })[actionType.value] ?? "",
);
function formatDate(value) {
  if (!value) return "—";
  const [y, m, d] = value.slice(0, 10).split("-");
  return `${d}/${m}/${y}`;
}
</script>

<template>
  <section class="ap-page">
    <header class="ap-header">
      <div>
        <h1>Accounting Period</h1>
        <p>Kelola periode akuntansi {{ env.appName }}.</p>
      </div>
      <AppButton
        v-if="canCreate && !showTrashed"
        icon="plus-lg"
        :disabled="loading"
        @click="openCreate"
        >Tambah Accounting Period</AppButton
      >
    </header>
    <AppAlert
      v-if="errorMessage"
      type="error"
      title="Data Accounting Period gagal dimuat"
      dismissible
      @close="errorMessage = ''"
      >{{ errorMessage }}</AppAlert
    >
    <div class="ap-card">
      <div class="ap-tabs">
        <button
          :class="{ active: !showTrashed }"
          :disabled="loading"
          @click="changeView(false)"
        >
          Periode Aktif</button
        ><button
          :class="{ active: showTrashed }"
          :disabled="loading"
          @click="changeView(true)"
        >
          Periode Terhapus
        </button>
      </div>
      <div class="ap-toolbar">
        <div class="ap-search">
          <FormInput
            v-model="search"
            name="accounting-period-search"
            placeholder="Cari nama, nomor periode, Fiscal Year, status..."
          />
        </div>
        <div class="ap-tools">
          <label for="ap-per-page">Per halaman</label
          ><select
            id="ap-per-page"
            :value="perPage"
            :disabled="loading"
            @change="changePerPage($event.target.value)"
          >
            <option v-for="n in [10, 15, 25, 50, 100]" :key="n" :value="n">
              {{ n }}
            </option></select
          ><span>Total {{ pagination.total }} periode</span>
        </div>
      </div>
      <DataTable
        :columns="columns"
        :rows="tableRows"
        :loading="loading"
        empty-title="Accounting Period tidak ditemukan"
        :empty-message="
          showTrashed
            ? 'Tidak ada Accounting Period terhapus.'
            : 'Coba kata kunci pencarian lain.'
        "
        ><template #cell-fiscal_year="{ row }"
          ><strong>{{ row.fiscal_year?.code ?? "—" }}</strong>
          <div class="ap-muted">
            {{ row.fiscal_year?.name ?? "" }}
          </div></template
        ><template #cell-start_date="{ row }">{{
          formatDate(row.start_date)
        }}</template
        ><template #cell-end_date="{ row }">{{
          formatDate(row.end_date)
        }}</template
        ><template #cell-status="{ row }"
          ><span
            class="ap-status"
            :class="row.status === 'open' ? 'open' : 'closed'"
            >{{ row.status === "open" ? "Open" : "Closed" }}</span
          ></template
        ><template #cell-actions="{ row }"
          ><div class="ap-actions">
            <template v-if="!showTrashed"
              ><AppButton
                v-if="canUpdate"
                variant="secondary"
                size="sm"
                icon="bi bi-pencil-square"
                @click="openEdit(row)"
                >Edit</AppButton
              ><AppButton
                v-if="canDelete"
                variant="danger"
                size="sm"
                @click="openAction('delete', row)"
                >Hapus</AppButton
              ></template
            ><template v-else
              ><AppButton
                v-if="canRestore"
                variant="secondary"
                size="sm"
                @click="openAction('restore', row)"
                >Pulihkan</AppButton
              ><AppButton
                v-if="canForceDelete"
                variant="danger"
                size="sm"
                @click="openAction('forceDelete', row)"
                >Hapus Permanen</AppButton
              ></template
            >
          </div></template
        ></DataTable
      >
      <footer class="ap-pagination">
        <span
          >Menampilkan {{ firstItem }}–{{ lastItem }} dari
          {{ pagination.total }} periode</span
        >
        <div>
          <AppButton
            variant="secondary"
            size="sm"
            :disabled="loading || page <= 1"
            @click="changePage(page - 1)"
            >Sebelumnya</AppButton
          ><span
            >Halaman {{ pagination.current_page }} dari
            {{ pagination.last_page }}</span
          ><AppButton
            variant="secondary"
            size="sm"
            :disabled="loading || page >= pagination.last_page"
            @click="changePage(page + 1)"
            >Berikutnya</AppButton
          >
        </div>
      </footer>
    </div>
    <AppModal
      v-model="showFormModal"
      :title="
        editingPeriod ? 'Edit Accounting Period' : 'Tambah Accounting Period'
      "
      size="lg"
      :close-on-overlay="!saving"
      ><AppAlert
        v-if="formError"
        type="error"
        title="Gagal menyimpan Accounting Period"
        :message="formError"
      />
      <form class="ap-form" @submit.prevent="savePeriod">
        <div class="ap-grid">
          <FormSelect
            v-model="form.fiscal_year_id"
            name="ap-fiscal-year"
            label="Fiscal Year"
            placeholder="Pilih Fiscal Year"
            :options="fiscalYearOptions"
            :disabled="saving"
            :error="fieldErrors.fiscal_year_id"
            required
          /><FormInput
            v-model="form.period_number"
            name="ap-period-number"
            label="Nomor Periode (1–12)"
            type="number"
            min="1"
            max="12"
            :disabled="saving"
            :error="fieldErrors.period_number"
            required
          /><FormInput
            v-model="form.name"
            name="ap-name"
            label="Nama Periode"
            placeholder="Januari 2026"
            maxlength="50"
            :disabled="saving"
            :error="fieldErrors.name"
            required
          /><FormInput
            v-model="form.start_date"
            name="ap-start"
            label="Tanggal Mulai"
            type="date"
            :disabled="saving"
            :error="fieldErrors.start_date"
            required
          /><FormInput
            v-model="form.end_date"
            name="ap-end"
            label="Tanggal Akhir"
            type="date"
            :disabled="saving"
            :error="fieldErrors.end_date"
            required
          /><FormSelect
            v-model="form.status"
            name="ap-status"
            label="Status"
            :options="[
              { value: 'open', label: 'Open' },
              { value: 'closed', label: 'Closed' },
            ]"
            :disabled="saving"
            :error="fieldErrors.status"
            required
          />
        </div>
        <div class="ap-form-note">
          Jika status Closed, sistem mengisi <code>closed_at</code> secara
          otomatis. Jika dibuka kembali, <code>closed_at</code> dikosongkan.
        </div>
        <div class="ap-form-actions">
          <AppButton
            type="button"
            variant="secondary"
            :disabled="saving"
            @click="showFormModal = false"
            >Batal</AppButton
          ><AppButton type="submit" :loading="saving" :disabled="saving"
            >Simpan</AppButton
          >
        </div>
      </form></AppModal
    >
    <AppModal
      v-model="showActionModal"
      :title="actionTitle"
      size="sm"
      :close-on-overlay="!actionLoading"
      ><AppAlert
        v-if="actionError"
        type="error"
        title="Operasi gagal"
        :message="actionError"
      />
      <p>{{ actionDescription }}</p>
      <div v-if="actionTarget" class="ap-target">
        <strong>{{ actionTarget.name }}</strong
        ><span
          >{{ actionTarget.fiscal_year?.code }} · Periode
          {{ actionTarget.period_number }} ·
          {{ formatDate(actionTarget.start_date) }} –
          {{ formatDate(actionTarget.end_date) }}</span
        >
      </div>
      <template #footer
        ><AppButton
          variant="secondary"
          :disabled="actionLoading"
          @click="showActionModal = false"
          >Batal</AppButton
        ><AppButton
          :variant="actionType === 'restore' ? 'primary' : 'danger'"
          :loading="actionLoading"
          :disabled="actionLoading"
          @click="confirmAction"
          >{{
            actionType === "delete"
              ? "Soft Delete"
              : actionType === "restore"
                ? "Pulihkan"
                : "Hapus Permanen"
          }}</AppButton
        ></template
      ></AppModal
    >
  </section>
</template>

<style scoped>
.ap-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}
.ap-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}
.ap-header h1 {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}
.ap-header p {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
}
.ap-card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}
.ap-tabs {
  display: flex;
  gap: 8px;
  padding: 12px 18px 0;
  border-bottom: 1px solid var(--color-border);
}
.ap-tabs button {
  padding: 10px 12px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: var(--color-text-muted);
  cursor: pointer;
}
.ap-tabs button.active {
  border-bottom-color: var(--color-primary);
  color: var(--color-primary);
  font-weight: 700;
}
.ap-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}
.ap-search {
  width: min(100%, 460px);
}
.ap-tools,
.ap-pagination,
.ap-pagination > div {
  display: flex;
  align-items: center;
  gap: 12px;
}
.ap-tools,
.ap-pagination {
  color: var(--color-text-muted);
  font-size: 12px;
}
.ap-tools select {
  min-width: 72px;
  padding: 8px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: inherit;
}
.ap-pagination {
  justify-content: space-between;
  padding: 16px 18px;
  border-top: 1px solid var(--color-border);
}
.ap-status {
  display: inline-flex;
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
}
.ap-status.open {
  background: #e8f5e9;
  color: #237a37;
}
.ap-status.closed {
  background: #f1f1f1;
  color: #666;
}
.ap-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.ap-muted {
  color: var(--color-text-muted);
  font-size: 11px;
}
.ap-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.ap-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}
.ap-form-note {
  padding: 10px 12px;
  border-radius: 8px;
  background: var(--color-surface-muted);
  color: var(--color-text-muted);
  font-size: 12px;
}
.ap-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 6px;
}
.ap-target {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: 16px;
  padding: 12px;
  border: 1px solid var(--color-border);
  border-radius: 8px;
}
.ap-target span {
  color: var(--color-text-muted);
  font-size: 12px;
}
@media (max-width: 768px) {
  .ap-header,
  .ap-toolbar,
  .ap-pagination {
    align-items: stretch;
    flex-direction: column;
  }
  .ap-search {
    width: 100%;
  }
  .ap-tools {
    flex-wrap: wrap;
  }
  .ap-pagination > div {
    justify-content: space-between;
    flex-wrap: wrap;
  }
  .ap-grid {
    grid-template-columns: 1fr;
  }
}
</style>
