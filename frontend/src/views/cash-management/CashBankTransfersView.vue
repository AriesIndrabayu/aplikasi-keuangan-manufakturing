<script setup>
import { computed, ref } from "vue";

import { useCashBankTransfers } from "../../composables/cash-bank-transfer/useCashBankTransfers";
import { useAuthStore } from "../../stores/auth.store";
import env from "../../constants/env.js";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import FormInput from "../../components/forms/FormInput.vue";
import FormTextarea from "../../components/forms/FormTextarea.vue";
import cashBankTransferService from "../../services/api/cash-bank-transfer.service";
import cashBankAccountService from "../../services/api/cash-bank-account.service";
import { isValidMoney } from "../../utils/money.js";

const authStore = useAuthStore();

// =========================================================
// FORM
// =========================================================

const showFormModal = ref(false);
const isEditMode = ref(false);
const saving = ref(false);
const formError = ref("");
const editingId = ref(null);

const cashBankAccounts = ref([]);
const loadingOptions = ref(false);

const emptyForm = () => ({
  transaction_date: new Date().toLocaleDateString("en-CA"),
  source_account_id: "",
  destination_account_id: "",
  amount: "",
  reference_number: "",
  description: "",
});

const form = ref(emptyForm());

// =========================================================
// DETAIL
// =========================================================

const showDetailModal = ref(false);
const detailLoading = ref(false);
const detailError = ref("");
const selectedTransfer = ref(null);

// =========================================================
// CONFIRMATION
// =========================================================

const processingAction = ref(null);
const showConfirmModal = ref(false);
const confirmAction = ref(null);
const confirmTransfer = ref(null);
const confirmLoading = ref(false);

// =========================================================
// TAB
// =========================================================

const activeTab = ref("active");

// =========================================================
// COMPOSABLE
// =========================================================

const {
  tableRows,
  search,
  status,
  page,
  perPage,
  pagination,
  firstItem,
  lastItem,
  loading,
  error,
  trashedCount,
  refreshData,
  changePage,
  changePerPage,
  changeView,
  resetFilters,
} = useCashBankTransfers();

// =========================================================
// PERMISSION
// =========================================================

const canCreate = computed(() =>
  authStore.hasPermission("cash_bank_transfers.create"),
);

const canUpdate = computed(() =>
  authStore.hasPermission("cash_bank_transfers.update"),
);

const canDelete = computed(() =>
  authStore.hasPermission("cash_bank_transfers.delete"),
);

const canPost = computed(() =>
  authStore.hasPermission("cash_bank_transfers.post"),
);

const canReverse = computed(() =>
  authStore.hasPermission("cash_bank_transfers.reverse"),
);

const canView = computed(() =>
  authStore.hasPermission("cash_bank_transfers.view"),
);

const canRestore = computed(() =>
  authStore.hasPermission("cash_bank_transfers.restore"),
);

const canForceDelete = computed(() =>
  authStore.hasPermission("cash_bank_transfers.force_delete"),
);

// =========================================================
// TABLE COLUMNS
// =========================================================

const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "document_number", label: "Nomor Dokumen", width: "180px" },
  { key: "transaction_date", label: "Tanggal", width: "120px" },
  { key: "source_account", label: "Rekening Sumber" },
  { key: "destination_account", label: "Rekening Tujuan" },
  { key: "amount", label: "Jumlah", width: "160px" },
  { key: "status", label: "Status", width: "110px" },
  { key: "actions", label: "Aksi" },
];

const trashedColumns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "document_number", label: "Nomor Dokumen", width: "180px" },
  { key: "transaction_date", label: "Tanggal", width: "120px" },
  { key: "source_account", label: "Rekening Sumber" },
  { key: "destination_account", label: "Rekening Tujuan" },
  { key: "amount", label: "Jumlah", width: "150px" },
  { key: "status", label: "Status", width: "100px" },
  { key: "deleted_at", label: "Tanggal Dihapus", width: "170px" },
  { key: "actions", label: "Aksi", width: "220px" },
];

const statusOptions = [
  { value: "", label: "Semua Status" },
  { value: "draft", label: "Draft" },
  { value: "posted", label: "Posted" },
  { value: "reversed", label: "Reversed" },
];

// =========================================================
// FORMATTER
// =========================================================

function formatDate(value) {
  if (!value) return "—";

  const [year, month, day] = value.slice(0, 10).split("-");

  return `${day}/${month}/${year}`;
}

function formatDetailDate(value) {
  if (!value) return "—";

  const date = new Date(`${value.slice(0, 10)}T00:00:00`);

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "long",
    year: "numeric",
  }).format(date);
}

function formatDateTime(value) {
  if (!value) return "—";

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  }).format(new Date(value));
}

function formatCurrency(value) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  }).format(Number(value ?? 0));
}

function formatAccount(item) {
  if (!item) return "—";

  return `${item.code ?? ""} - ${item.name ?? ""}`;
}

function formatStatus(value) {
  return (
    {
      draft: "Draft",
      posted: "Posted",
      reversed: "Reversed",
    }[value] ??
    value ??
    "—"
  );
}

function statusClass(value) {
  return (
    {
      draft: "draft",
      posted: "posted",
      reversed: "reversed",
    }[value] ?? "draft"
  );
}

// =========================================================
// FORM OPTIONS
// =========================================================

const cashBankAccountSelectOptions = computed(() =>
  cashBankAccounts.value.map((item) => ({
    value: String(item.id),
    label: `${item.code} - ${item.name} (${item.account?.code ?? "Tanpa COA"})`,
  })),
);

async function loadFormOptions() {
  loadingOptions.value = true;
  formError.value = "";

  try {
    const response = await cashBankAccountService.getCashBankAccounts({
      page: 1,
      per_page: 100,
    });

    cashBankAccounts.value = (response.data ?? []).filter(
      (item) =>
        item.is_active === true &&
        !item.deleted_at &&
        item.account &&
        item.account.is_active !== false,
    );
  } catch (err) {
    formError.value =
      err.response?.data?.error?.message ||
      err.response?.data?.message ||
      err.message ||
      "Gagal memuat pilihan rekening kas dan bank.";

    cashBankAccounts.value = [];
  } finally {
    loadingOptions.value = false;
  }
}

// =========================================================
// CONFIRM CONFIG
// =========================================================

const confirmConfig = computed(() => {
  const configs = {
    delete: {
      title: "Soft-delete Transfer",
      message:
        "Transfer akan dipindahkan ke daftar transfer terhapus dan masih dapat dipulihkan.",
      button: "Soft-delete",
      variant: "danger",
      icon: "bi bi-trash",
    },
    post: {
      title: "Posting Transfer",
      message:
        "Transfer akan diposting dan Journal Entry akan dibuat. Transfer tidak dapat diedit atau dihapus setelah posting.",
      button: "Posting",
      variant: "success",
      icon: "bi bi-check-circle",
    },
    reverse: {
      title: "Reversal Transfer",
      message:
        "Sistem akan membuat Journal Entry pembalik menggunakan tanggal sistem. Status transfer akan menjadi Reversed.",
      button: "Reversal",
      variant: "warning",
      icon: "bi bi-arrow-counterclockwise",
    },
    restore: {
      title: "Pulihkan Transfer",
      message: "Transfer akan dikembalikan ke daftar transfer aktif.",
      button: "Pulihkan",
      variant: "success",
      icon: "bi bi-arrow-counterclockwise",
    },
    forceDelete: {
      title: "Hapus Permanen Transfer",
      message:
        "Transfer akan dihapus permanen dari database dan tidak dapat dipulihkan.",
      button: "Hapus Permanen",
      variant: "danger",
      icon: "bi bi-trash",
    },
  };

  return configs[confirmAction.value] ?? {};
});

function openConfirmModal(action, item) {
  confirmAction.value = action;
  confirmTransfer.value = item;
  showConfirmModal.value = true;
}

function closeConfirmModal(force = false) {
  if (confirmLoading.value && !force) return;

  showConfirmModal.value = false;
  confirmAction.value = null;
  confirmTransfer.value = null;
}

// =========================================================
// CREATE / EDIT
// =========================================================

async function openCreate() {
  isEditMode.value = false;
  editingId.value = null;
  form.value = emptyForm();
  formError.value = "";

  showFormModal.value = true;

  await loadFormOptions();
}

async function openEdit(item) {
  if (item.status !== "draft") return;

  isEditMode.value = true;
  editingId.value = item.id;
  formError.value = "";

  form.value = {
    transaction_date: item.transaction_date?.slice(0, 10) ?? "",
    source_account_id: String(item.source_account_id),
    destination_account_id: String(item.destination_account_id),
    amount: item.amount ?? "",
    reference_number: item.reference_number ?? "",
    description: item.description ?? "",
  };

  showFormModal.value = true;

  await loadFormOptions();
}

function closeFormModal() {
  if (saving.value) return;

  showFormModal.value = false;
  formError.value = "";
  editingId.value = null;
  form.value = emptyForm();
}

async function submitForm() {
  formError.value = "";

  if (
    !form.value.transaction_date ||
    !form.value.source_account_id ||
    !form.value.destination_account_id ||
    !form.value.amount
  ) {
    formError.value = "Lengkapi seluruh field yang wajib diisi.";
    return;
  }

  if (
    Number(form.value.source_account_id) ===
    Number(form.value.destination_account_id)
  ) {
    formError.value = "Rekening sumber dan tujuan tidak boleh sama.";
    return;
  }

  if (!isValidMoney(form.value.amount)) {
    formError.value =
      "Jumlah transfer harus lebih besar dari nol dan maksimal dua angka desimal.";
    return;
  }

  const payload = {
    transaction_date: form.value.transaction_date,
    source_account_id: Number(form.value.source_account_id),
    destination_account_id: Number(form.value.destination_account_id),
    amount: String(form.value.amount),
    reference_number: form.value.reference_number.trim() || null,
    description: form.value.description.trim() || null,
  };

  saving.value = true;

  try {
    if (isEditMode.value) {
      await cashBankTransferService.updateCashBankTransfer(
        editingId.value,
        payload,
      );
    } else {
      await cashBankTransferService.createCashBankTransfer(payload);
    }

    showFormModal.value = false;
    formError.value = "";
    editingId.value = null;
    form.value = emptyForm();

    await refreshData();
  } catch (err) {
    const validationErrors = err.response?.data?.errors;

    if (validationErrors) {
      formError.value = Object.values(validationErrors).flat().join(" ");
    } else {
      formError.value =
        err.response?.data?.error?.message ||
        err.response?.data?.message ||
        err.message ||
        "Transfer gagal disimpan.";
    }
  } finally {
    saving.value = false;
  }
}

// =========================================================
// DETAIL
// =========================================================

async function openDetail(item) {
  showDetailModal.value = true;
  detailLoading.value = true;
  detailError.value = "";
  selectedTransfer.value = null;

  try {
    const response = await cashBankTransferService.getCashBankTransfer(item.id);

    selectedTransfer.value = response.data;
  } catch (err) {
    detailError.value =
      err.response?.data?.error?.message ||
      err.response?.data?.message ||
      err.message ||
      "Gagal mengambil detail transfer.";
  } finally {
    detailLoading.value = false;
  }
}

function closeDetailModal() {
  showDetailModal.value = false;
  selectedTransfer.value = null;
  detailError.value = "";
}

// =========================================================
// TAB
// =========================================================

function changeTab(tab) {
  if (activeTab.value === tab) return;

  activeTab.value = tab;
  changeView(tab === "trashed");
}

// =========================================================
// ACTIONS
// =========================================================

function deleteTransfer(item) {
  openConfirmModal("delete", item);
}

function postTransfer(item) {
  openConfirmModal("post", item);
}

function reverseTransfer(item) {
  openConfirmModal("reverse", item);
}

function restoreTransfer(item) {
  openConfirmModal("restore", item);
}

function forceDeleteTransfer(item) {
  openConfirmModal("forceDelete", item);
}

async function executeConfirmedAction() {
  if (!confirmAction.value || !confirmTransfer.value) return;

  const action = confirmAction.value;
  const item = confirmTransfer.value;

  confirmLoading.value = true;
  processingAction.value = `${item.id}-${action}`;

  try {
    if (action === "delete") {
      await cashBankTransferService.deleteCashBankTransfer(item.id);
    }

    if (action === "post") {
      await cashBankTransferService.postCashBankTransfer(item.id);
    }

    if (action === "reverse") {
      await cashBankTransferService.reverseCashBankTransfer(item.id);
    }

    if (action === "restore") {
      await cashBankTransferService.restoreCashBankTransfer(item.id);
    }

    if (action === "forceDelete") {
      await cashBankTransferService.forceDeleteCashBankTransfer(item.id);
    }

    closeConfirmModal(true);
    await refreshData();
  } catch (err) {
    error.value =
      err.response?.data?.error?.message ||
      err.response?.data?.message ||
      err.message ||
      "Aksi gagal diproses.";
  } finally {
    confirmLoading.value = false;
    processingAction.value = null;
  }
}
</script>

<template>
  <section class="cbt-page">
    <!-- Header -->
    <header class="cbt-header">
      <div>
        <h1>Cash Bank Transfer</h1>
        <p>
          Kelola pemindahan dana antar rekening kas dan bank
          {{ env.appName }}.
        </p>
      </div>

      <AppButton
        v-if="canCreate"
        icon="plus-lg"
        :disabled="loading"
        @click="openCreate"
      >
        Tambah Transfer
      </AppButton>
    </header>

    <!-- Error -->
    <AppAlert
      v-if="error"
      type="error"
      title="Data Cash Bank Transfer gagal dimuat"
      dismissible
    >
      {{ error }}
    </AppAlert>

    <!-- Card -->
    <div class="cbt-card">
      <!-- Tabs -->
      <div class="cbt-tabs">
        <button
          type="button"
          class="cbt-tab"
          :class="{ 'cbt-tab-active': activeTab === 'active' }"
          @click="changeTab('active')"
        >
          <i class="bi bi-inbox"></i>
          Transfer Aktif
        </button>

        <button
          type="button"
          class="cbt-tab"
          :class="{ 'cbt-tab-active': activeTab === 'trashed' }"
          @click="changeTab('trashed')"
        >
          <i class="bi bi-trash"></i>
          Transfer Terhapus

          <span v-if="trashedCount > 0" class="cbt-tab-count">
            {{ trashedCount }}
          </span>
        </button>
      </div>

      <!-- Toolbar -->
      <div class="cbt-toolbar">
        <div class="cbt-search">
          <FormInput
            v-model="search"
            name="cash-bank-transfer-search"
            placeholder="Cari nomor dokumen, referensi, deskripsi..."
          />
        </div>

        <div class="cbt-filters">
          <template v-if="activeTab === 'active'">
            <select
              v-model="status"
              :disabled="loading"
              aria-label="Filter status"
            >
              <option
                v-for="option in statusOptions"
                :key="option.value"
                :value="option.value"
              >
                {{ option.label }}
              </option>
            </select>

            <AppButton
              variant="secondary"
              size="sm"
              :disabled="loading || (!search && !status)"
              @click="resetFilters"
            >
              Reset Filter
            </AppButton>
          </template>

          <label for="cbt-per-page">Per halaman</label>

          <select
            id="cbt-per-page"
            :value="perPage"
            :disabled="loading"
            @change="changePerPage($event.target.value)"
          >
            <option v-for="n in [10, 15, 25, 50, 100]" :key="n" :value="n">
              {{ n }}
            </option>
          </select>

          <span>
            Total {{ pagination.total }}
            {{ activeTab === "active" ? "transfer" : "transfer terhapus" }}
          </span>
        </div>
      </div>

      <!-- Active Table -->
      <template v-if="activeTab === 'active'">
        <DataTable
          :columns="columns"
          :rows="tableRows"
          :loading="loading"
          empty-title="Transfer tidak ditemukan"
          empty-message="Belum ada transfer atau tidak ada data yang sesuai dengan filter."
        >
          <template #cell-transaction_date="{ row }">
            {{ formatDate(row.transaction_date) }}
          </template>

          <template #cell-source_account="{ row }">
            {{ formatAccount(row.source_account) }}
          </template>

          <template #cell-destination_account="{ row }">
            {{ formatAccount(row.destination_account) }}
          </template>

          <template #cell-amount="{ row }">
            <strong>{{ formatCurrency(row.amount) }}</strong>
          </template>

          <template #cell-status="{ row }">
            <span class="cbt-status" :class="statusClass(row.status)">
              {{ formatStatus(row.status) }}
            </span>
          </template>

          <template #cell-actions="{ row }">
            <div class="cbt-actions">
              <AppButton
                v-if="canView"
                variant="secondary"
                size="sm"
                icon="bi bi-eye"
                @click="openDetail(row)"
              >
                Detail
              </AppButton>

              <AppButton
                v-if="row.status === 'draft' && canUpdate"
                variant="secondary"
                size="sm"
                icon="bi bi-pencil-square"
                @click="openEdit(row)"
              >
                Edit
              </AppButton>

              <AppButton
                v-if="row.status === 'draft' && canDelete"
                variant="danger"
                size="sm"
                icon="bi bi-trash"
                :disabled="processingAction !== null"
                @click="deleteTransfer(row)"
              >
                Hapus
              </AppButton>

              <AppButton
                v-if="row.status === 'draft' && canPost"
                variant="success"
                size="sm"
                icon="bi bi-check-circle"
                :disabled="processingAction !== null"
                @click="postTransfer(row)"
              >
                Posting
              </AppButton>

              <AppButton
                v-if="row.status === 'posted' && canReverse"
                variant="warning"
                size="sm"
                icon="bi bi-arrow-counterclockwise"
                :disabled="processingAction !== null"
                @click="reverseTransfer(row)"
              >
                Reversal
              </AppButton>
            </div>
          </template>
        </DataTable>
      </template>

      <!-- Trashed Table -->
      <template v-else>
        <DataTable
          :columns="trashedColumns"
          :rows="tableRows"
          :loading="loading"
          empty-title="Tidak ada transfer terhapus"
          empty-message="Belum ada transfer yang di-soft-delete."
        >
          <template #cell-transaction_date="{ row }">
            {{ formatDate(row.transaction_date) }}
          </template>

          <template #cell-source_account="{ row }">
            {{ formatAccount(row.source_account) }}
          </template>

          <template #cell-destination_account="{ row }">
            {{ formatAccount(row.destination_account) }}
          </template>

          <template #cell-amount="{ row }">
            <strong>{{ formatCurrency(row.amount) }}</strong>
          </template>

          <template #cell-status="{ row }">
            <span class="cbt-status" :class="statusClass(row.status)">
              {{ formatStatus(row.status) }}
            </span>
          </template>

          <template #cell-deleted_at="{ row }">
            {{ formatDateTime(row.deleted_at) }}
          </template>

          <template #cell-actions="{ row }">
            <div class="cbt-actions">
              <AppButton
                v-if="canRestore"
                variant="success"
                size="sm"
                icon="bi bi-arrow-counterclockwise"
                :disabled="processingAction !== null"
                @click="restoreTransfer(row)"
              >
                Pulihkan
              </AppButton>

              <AppButton
                v-if="canForceDelete"
                variant="danger"
                size="sm"
                icon="bi bi-trash"
                :disabled="processingAction !== null"
                @click="forceDeleteTransfer(row)"
              >
                Hapus Permanen
              </AppButton>
            </div>
          </template>
        </DataTable>
      </template>

      <!-- Pagination -->
      <footer class="cbt-pagination">
        <span>
          Menampilkan {{ firstItem }}-{{ lastItem }} dari
          {{ pagination.total }}
          {{ activeTab === "active" ? "transfer" : "transfer terhapus" }}
        </span>

        <div class="cbt-pagination-actions">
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

    <!-- Modal Create / Edit -->
    <div
      v-if="showFormModal"
      class="cbt-modal-overlay"
      @click.self="closeFormModal"
    >
      <div
        class="cbt-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cbt-modal-title"
      >
        <div class="cbt-modal-header">
          <div>
            <h2 id="cbt-modal-title">
              {{ isEditMode ? "Edit Transfer" : "Tambah Transfer" }}
            </h2>

            <p>
              {{
                isEditMode
                  ? "Perbarui transfer yang masih berstatus Draft."
                  : "Masukkan informasi pemindahan dana antar rekening kas dan bank."
              }}
            </p>
          </div>

          <button
            type="button"
            class="cbt-modal-close"
            :disabled="saving"
            @click="closeFormModal"
          >
            &times;
          </button>
        </div>

        <form class="cbt-form" @submit.prevent="submitForm">
          <AppAlert v-if="formError" type="error">
            {{ formError }}
          </AppAlert>

          <div v-if="loadingOptions" class="cbt-options-loading">
            Memuat pilihan rekening...
          </div>

          <div class="cbt-form-grid">
            <div class="cbt-form-group">
              <label for="cbt-date">Tanggal Transfer <span>*</span></label>

              <input
                id="cbt-date"
                v-model="form.transaction_date"
                type="date"
                required
                :disabled="saving"
              />
            </div>

            <div class="cbt-form-group">
              <label for="cbt-amount">Jumlah Transfer <span>*</span></label>

              <input
                id="cbt-amount"
                v-model="form.amount"
                type="text"
                inputmode="decimal"
                placeholder="Masukkan jumlah transfer"
                required
                :disabled="saving"
              />
            </div>

            <div class="cbt-form-full">
              <label class="cbt-field-label" for="cbt-source">
                Rekening Sumber <span>*</span>
              </label>

              <select
                id="cbt-source"
                v-model="form.source_account_id"
                required
                :disabled="saving || loadingOptions"
              >
                <option value="" disabled>Pilih rekening sumber</option>

                <option
                  v-for="option in cashBankAccountSelectOptions"
                  :key="option.value"
                  :value="option.value"
                >
                  {{ option.label }}
                </option>
              </select>
            </div>

            <div class="cbt-form-full">
              <label class="cbt-field-label" for="cbt-destination">
                Rekening Tujuan <span>*</span>
              </label>

              <select
                id="cbt-destination"
                v-model="form.destination_account_id"
                required
                :disabled="saving || loadingOptions"
              >
                <option value="" disabled>Pilih rekening tujuan</option>

                <option
                  v-for="option in cashBankAccountSelectOptions"
                  :key="option.value"
                  :value="option.value"
                  :disabled="option.value === form.source_account_id"
                >
                  {{ option.label }}
                </option>
              </select>

              <small>
                Rekening sumber dan rekening tujuan harus berbeda.
              </small>
            </div>

            <div class="cbt-form-group">
              <label for="cbt-reference">Nomor Referensi</label>

              <input
                id="cbt-reference"
                v-model="form.reference_number"
                type="text"
                maxlength="100"
                placeholder="Nomor referensi (opsional)"
                :disabled="saving"
              />
            </div>

            <div class="cbt-form-full">
              <FormTextarea
                v-model="form.description"
                name="cbt-description"
                label="Deskripsi"
                placeholder="Keterangan transfer (opsional)"
                :disabled="saving"
                :maxlength="1000"
                :rows="3"
              />
            </div>
          </div>

          <div class="cbt-modal-footer">
            <AppButton
              type="button"
              variant="secondary"
              :disabled="saving"
              @click="closeFormModal"
            >
              Batal
            </AppButton>

            <AppButton type="submit" :disabled="saving || loadingOptions">
              {{ saving ? "Menyimpan..." : "Simpan Transfer" }}
            </AppButton>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Detail -->
    <div
      v-if="showDetailModal"
      class="cbt-modal-overlay"
      @click.self="closeDetailModal"
    >
      <div
        class="cbt-modal cbt-detail-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cbt-detail-title"
      >
        <div class="cbt-modal-header">
          <div>
            <h2 id="cbt-detail-title">Detail Cash Bank Transfer</h2>
            <p>Informasi lengkap pemindahan dana antar rekening.</p>
          </div>

          <button
            type="button"
            class="cbt-modal-close"
            @click="closeDetailModal"
          >
            &times;
          </button>
        </div>

        <div class="cbt-detail-body">
          <div v-if="detailLoading" class="cbt-detail-loading">
            Memuat detail transfer...
          </div>

          <AppAlert v-else-if="detailError" type="error">
            {{ detailError }}
          </AppAlert>

          <template v-else-if="selectedTransfer">
            <!-- Informasi Transfer -->
            <div class="cbt-detail-section">
              <h3>Informasi Transfer</h3>

              <div class="cbt-detail-grid">
                <div class="cbt-detail-item">
                  <span>Nomor Dokumen</span>
                  <strong>{{ selectedTransfer.document_number }}</strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Status</span>
                  <strong>
                    <span
                      class="cbt-status"
                      :class="statusClass(selectedTransfer.status)"
                    >
                      {{ formatStatus(selectedTransfer.status) }}
                    </span>
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Tanggal Transfer</span>
                  <strong>
                    {{ formatDetailDate(selectedTransfer.transaction_date) }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Jumlah Transfer</span>
                  <strong class="cbt-detail-amount">
                    {{ formatCurrency(selectedTransfer.amount) }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Nomor Referensi</span>
                  <strong>
                    {{ selectedTransfer.reference_number || "—" }}
                  </strong>
                </div>

                <div class="cbt-detail-item cbt-detail-full">
                  <span>Deskripsi</span>
                  <strong>
                    {{ selectedTransfer.description || "—" }}
                  </strong>
                </div>
              </div>
            </div>

            <!-- Rekening Sumber -->
            <div class="cbt-detail-section">
              <h3>Rekening Sumber</h3>

              <div class="cbt-detail-grid">
                <div class="cbt-detail-item">
                  <span>Kode Rekening</span>
                  <strong>
                    {{ selectedTransfer.source_account?.code || "—" }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Nama Rekening</span>
                  <strong>
                    {{ selectedTransfer.source_account?.name || "—" }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>COA</span>
                  <strong>
                    {{ selectedTransfer.source_account?.account?.code || "—" }}
                    -
                    {{ selectedTransfer.source_account?.account?.name || "—" }}
                  </strong>
                </div>
              </div>
            </div>

            <!-- Rekening Tujuan -->
            <div class="cbt-detail-section">
              <h3>Rekening Tujuan</h3>

              <div class="cbt-detail-grid">
                <div class="cbt-detail-item">
                  <span>Kode Rekening</span>
                  <strong>
                    {{ selectedTransfer.destination_account?.code || "—" }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Nama Rekening</span>
                  <strong>
                    {{ selectedTransfer.destination_account?.name || "—" }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>COA</span>
                  <strong>
                    {{
                      selectedTransfer.destination_account?.account?.code || "—"
                    }}
                    -
                    {{
                      selectedTransfer.destination_account?.account?.name || "—"
                    }}
                  </strong>
                </div>
              </div>
            </div>

            <!-- Periode Akuntansi -->
            <div class="cbt-detail-section">
              <h3>Periode Akuntansi</h3>

              <div class="cbt-detail-grid">
                <div class="cbt-detail-item">
                  <span>Nama Periode</span>
                  <strong>
                    {{ selectedTransfer.accounting_period?.name || "—" }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Status Periode</span>
                  <strong>
                    {{ selectedTransfer.accounting_period?.status || "—" }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Tanggal Mulai</span>
                  <strong>
                    {{
                      formatDetailDate(
                        selectedTransfer.accounting_period?.start_date,
                      )
                    }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Tanggal Selesai</span>
                  <strong>
                    {{
                      formatDetailDate(
                        selectedTransfer.accounting_period?.end_date,
                      )
                    }}
                  </strong>
                </div>
              </div>
            </div>

            <!-- Journal Entry -->
            <div class="cbt-detail-section">
              <h3>Informasi Journal Entry</h3>

              <template v-if="selectedTransfer.journal_entry">
                <div class="cbt-detail-grid">
                  <div class="cbt-detail-item">
                    <span>Nomor Jurnal</span>
                    <strong>
                      {{ selectedTransfer.journal_entry.journal_number }}
                    </strong>
                  </div>

                  <div class="cbt-detail-item">
                    <span>Tanggal Jurnal</span>
                    <strong>
                      {{
                        formatDetailDate(
                          selectedTransfer.journal_entry.journal_date,
                        )
                      }}
                    </strong>
                  </div>

                  <div class="cbt-detail-item">
                    <span>Status Jurnal</span>
                    <strong>
                      {{ selectedTransfer.journal_entry.status }}
                    </strong>
                  </div>

                  <template v-if="selectedTransfer.journal_entry.reversal">
                    <div class="cbt-detail-item">
                      <span>Nomor Jurnal Pembalik</span>
                      <strong>
                        {{
                          selectedTransfer.journal_entry.reversal.journal_number
                        }}
                      </strong>
                    </div>

                    <div class="cbt-detail-item">
                      <span>Tanggal Jurnal Pembalik</span>
                      <strong>
                        {{
                          formatDetailDate(
                            selectedTransfer.journal_entry.reversal
                              .journal_date,
                          )
                        }}
                      </strong>
                    </div>

                    <div class="cbt-detail-item">
                      <span>Status Jurnal Pembalik</span>
                      <strong>
                        {{ selectedTransfer.journal_entry.reversal.status }}
                      </strong>
                    </div>
                  </template>
                </div>
              </template>

              <p v-else class="cbt-detail-empty">
                Belum ada Journal Entry. Jurnal akan dibuat ketika transfer
                berhasil di-posting.
              </p>
            </div>

            <!-- Informasi Posting -->
            <div class="cbt-detail-section">
              <h3>Informasi Posting</h3>

              <div class="cbt-detail-grid">
                <div class="cbt-detail-item">
                  <span>Waktu Posting</span>
                  <strong>{{
                    formatDateTime(selectedTransfer.posted_at)
                  }}</strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Posted By</span>
                  <strong>{{
                    selectedTransfer.posted_by_user?.name ?? "-"
                  }}</strong>
                </div>
              </div>
            </div>
          </template>
        </div>

        <div class="cbt-modal-footer">
          <AppButton
            type="button"
            variant="secondary"
            @click="closeDetailModal"
          >
            Tutup
          </AppButton>
        </div>
      </div>
    </div>

    <!-- Modal Konfirmasi -->
    <div
      v-if="showConfirmModal"
      class="cbt-modal-overlay"
      @click.self="closeConfirmModal"
    >
      <div
        class="cbt-confirm-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cbt-confirm-title"
      >
        <div class="cbt-modal-header">
          <div>
            <h2 id="cbt-confirm-title">
              {{ confirmConfig.title }}
            </h2>

            <p>{{ confirmConfig.message }}</p>
          </div>

          <button
            type="button"
            class="cbt-modal-close"
            :disabled="confirmLoading"
            @click="closeConfirmModal"
          >
            &times;
          </button>
        </div>

        <div class="cbt-confirm-body" v-if="confirmTransfer">
          <div class="cbt-confirm-item">
            <strong>{{ confirmTransfer.document_number }}</strong>

            <span>
              {{ formatDate(confirmTransfer.transaction_date) }}
            </span>

            <span>
              {{ formatAccount(confirmTransfer.source_account) }}
              →
              {{ formatAccount(confirmTransfer.destination_account) }}
            </span>

            <strong class="cbt-confirm-amount">
              {{ formatCurrency(confirmTransfer.amount) }}
            </strong>
          </div>
        </div>

        <div class="cbt-modal-footer">
          <AppButton
            type="button"
            variant="secondary"
            :disabled="confirmLoading"
            @click="closeConfirmModal"
          >
            Batal
          </AppButton>

          <AppButton
            type="button"
            :variant="confirmConfig.variant"
            :disabled="confirmLoading"
            @click="executeConfirmedAction"
          >
            <i :class="confirmConfig.icon"></i>
            {{ confirmLoading ? "Memproses..." : confirmConfig.button }}
          </AppButton>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.cbt-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.cbt-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.cbt-header h1 {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.cbt-header p {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
}

.cbt-card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.cbt-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.cbt-search {
  width: min(100%, 420px);
}

.cbt-filters {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  color: var(--color-text-muted);
  font-size: 12px;
}

.cbt-filters select,
.cbt-form-grid select {
  min-width: 130px;
  padding: 9px 10px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: var(--color-text);
  font-family: inherit;
  font-size: 13px;
}

.cbt-pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 16px 18px;
  border-top: 1px solid var(--color-border);
  color: var(--color-text-muted);
  font-size: 12px;
}

.cbt-pagination-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.cbt-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.cbt-status {
  display: inline-flex;
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
}

.cbt-status.draft {
  background: #fff4df;
  color: #996300;
}

.cbt-status.posted {
  background: #e8f5e9;
  color: #237a37;
}

.cbt-status.reversed {
  background: #fce8e6;
  color: #b3261e;
}

.cbt-tabs {
  display: flex;
  align-items: center;
  gap: 28px;
  padding: 0 18px;
  border-bottom: 1px solid var(--color-border);
}

.cbt-tab {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 16px 8px;
  border: 0;
  background: transparent;
  color: var(--color-text-muted);
  font-size: 13px;
  cursor: pointer;
}

.cbt-tab:hover {
  color: var(--color-primary);
}

.cbt-tab-active {
  color: var(--color-primary);
  font-weight: 700;
}

.cbt-tab-active::after {
  position: absolute;
  right: 0;
  bottom: -1px;
  left: 0;
  height: 2px;
  background: var(--color-primary);
  content: "";
}

.cbt-tab-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 19px;
  height: 19px;
  padding: 0 5px;
  border-radius: 10px;
  background: var(--color-background);
  color: var(--color-text-muted);
  font-size: 10px;
}

.cbt-modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  background: rgba(15, 23, 42, 0.55);
}

.cbt-modal {
  width: min(100%, 680px);
  max-height: 90vh;
  overflow-y: auto;
  border-radius: 12px;
  background: var(--color-surface);
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
}

.cbt-modal-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 22px;
  border-bottom: 1px solid var(--color-border);
}

.cbt-modal-header h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 19px;
}

.cbt-modal-header p {
  margin: 7px 0 0;
  color: var(--color-text-muted);
  font-size: 12px;
}

.cbt-modal-close {
  border: 0;
  background: transparent;
  color: var(--color-text-muted);
  cursor: pointer;
  font-size: 26px;
  line-height: 1;
}

.cbt-form {
  padding: 22px;
}

.cbt-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
}

.cbt-form-group {
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.cbt-form-full {
  grid-column: 1 / -1;
}

.cbt-form-group label,
.cbt-field-label {
  display: block;
  margin-bottom: 7px;
  color: var(--color-text);
  font-size: 12px;
  font-weight: 600;
}

.cbt-form-group label span,
.cbt-field-label span {
  color: #dc2626;
}

.cbt-form-group input,
.cbt-form-grid select {
  width: 100%;
  box-sizing: border-box;
  padding: 10px 12px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: var(--color-text);
  font-family: inherit;
  font-size: 13px;
}

.cbt-form-group input:focus,
.cbt-form-grid select:focus {
  outline: 2px solid rgba(37, 99, 235, 0.15);
  border-color: var(--color-primary);
}

.cbt-form-full small {
  display: block;
  margin-top: 6px;
  color: var(--color-text-muted);
  font-size: 11px;
}

.cbt-options-loading {
  margin-bottom: 15px;
  color: var(--color-text-muted);
  font-size: 12px;
}

.cbt-modal-footer {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 10px;
  margin-top: 0;
  padding: 18px 22px 22px;
  border-top: 1px solid var(--color-border);
  box-sizing: border-box;
}

.cbt-detail-modal {
  width: min(100%, 760px);
}

.cbt-detail-body {
  padding: 22px;
  max-height: 65vh;
  overflow-y: auto;
}

.cbt-detail-loading {
  padding: 30px;
  text-align: center;
  color: var(--color-text-muted);
}

.cbt-detail-section {
  margin-bottom: 24px;
}

.cbt-detail-section:last-child {
  margin-bottom: 0;
}

.cbt-detail-section h3 {
  margin: 0 0 14px;
  padding-bottom: 10px;
  border-bottom: 1px solid var(--color-border);
  color: var(--color-text);
  font-size: 14px;
  font-weight: 700;
}

.cbt-detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px 24px;
}

.cbt-detail-item {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.cbt-detail-item > span {
  color: var(--color-text-muted);
  font-size: 11px;
}

.cbt-detail-item > strong {
  color: var(--color-text);
  font-size: 13px;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.cbt-detail-full {
  grid-column: 1 / -1;
}

.cbt-detail-amount {
  color: var(--color-primary) !important;
  font-size: 17px !important;
}

.cbt-detail-empty {
  padding: 14px;
  border-radius: 7px;
  background: var(--color-background);
  color: var(--color-text-muted);
  font-size: 12px;
}

.cbt-confirm-modal {
  width: min(100%, 420px);
  overflow: hidden;
  border-radius: 12px;
  background: var(--color-surface);
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
}

.cbt-confirm-body {
  padding: 18px;
}

.cbt-confirm-item {
  display: flex;
  flex-direction: column;
  gap: 7px;
  padding: 14px;
  border: 1px solid var(--color-border);
  border-radius: 8px;
}

.cbt-confirm-item strong {
  color: var(--color-text);
  font-size: 14px;
}

.cbt-confirm-item span {
  color: var(--color-text-muted);
  font-size: 12px;
}

.cbt-confirm-item .cbt-confirm-amount {
  margin-top: 5px;
  color: var(--color-primary);
  font-size: 17px;
}

@media (max-width: 900px) {
  .cbt-header,
  .cbt-toolbar,
  .cbt-pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .cbt-search {
    width: 100%;
  }

  .cbt-filters {
    align-items: center;
  }

  .cbt-pagination-actions {
    justify-content: space-between;
    flex-wrap: wrap;
  }
}

@media (max-width: 600px) {
  .cbt-form-grid {
    grid-template-columns: 1fr;
  }

  .cbt-form-full {
    grid-column: auto;
  }

  .cbt-detail-grid {
    grid-template-columns: 1fr;
  }

  .cbt-detail-full {
    grid-column: auto;
  }

  .cbt-modal-overlay {
    padding: 10px;
  }
}
</style>
