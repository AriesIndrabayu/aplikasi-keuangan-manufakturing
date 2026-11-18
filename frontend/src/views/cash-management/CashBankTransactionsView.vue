<script setup>
import { computed, ref } from "vue";

import { useCashBankTransactions } from "../../composables/cash-bank-transaction/useCashBankTransactions";
import { useAuthStore } from "../../stores/auth.store";
import env from "../../constants/env.js";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import FormInput from "../../components/forms/FormInput.vue";
import FormSelect from "../../components/forms/FormSelect.vue";
import FormTextarea from "../../components/forms/FormTextarea.vue";

import cashBankTransactionService from "../../services/api/cash-bank-transaction.service";
import cashBankAccountService from "../../services/api/cash-bank-account.service";
import accountService from "../../services/api/account.service";
import { isValidMoney } from "../../utils/money.js";

const authStore = useAuthStore();

const showFormModal = ref(false);
const isEditMode = ref(false);
const saving = ref(false);
const formError = ref("");

const cashBankAccounts = ref([]);
const contraAccounts = ref([]);
const loadingOptions = ref(false);

const editingId = ref(null);

const emptyForm = () => ({
  transaction_type: "cash_in",
  transaction_date: new Date().toLocaleDateString("en-CA"),
  cash_bank_account_id: "",
  contra_account_id: "",
  amount: "",
  reference_number: "",
  description: "",
});

const form = ref(emptyForm());

const showDetailModal = ref(false);
const detailLoading = ref(false);
const detailError = ref("");
const selectedTransaction = ref(null);

const processingAction = ref(null);

// Modal konfirmasi aksi
const showConfirmModal = ref(false);
const confirmAction = ref(null);
const confirmTransaction = ref(null);
const confirmLoading = ref(false);

// Tab transaksi
const activeTab = ref("active");

const {
  tableRows,
  search,
  transactionType,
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
} = useCashBankTransactions();

// Permission
const canCreate = computed(() =>
  authStore.hasPermission("cash_bank_transactions.create"),
);
const canUpdate = computed(() =>
  authStore.hasPermission("cash_bank_transactions.update"),
);
const canDelete = computed(() =>
  authStore.hasPermission("cash_bank_transactions.delete"),
);
const canPost = computed(() =>
  authStore.hasPermission("cash_bank_transactions.post"),
);
const canReverse = computed(() =>
  authStore.hasPermission("cash_bank_transactions.reverse"),
);
const canView = computed(() =>
  authStore.hasPermission("cash_bank_transactions.view"),
);
const canRestore = computed(() =>
  authStore.hasPermission("cash_bank_transactions.restore"),
);
const canForceDelete = computed(() =>
  authStore.hasPermission("cash_bank_transactions.force_delete"),
);

// Kolom tabel
const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "document_number", label: "Nomor Dokumen", width: "180px" },
  { key: "transaction_date", label: "Tanggal", width: "120px" },
  { key: "transaction_type", label: "Jenis Transaksi", width: "140px" },
  { key: "cash_bank_account", label: "Akun Kas / Bank" },
  { key: "contra_account", label: "Akun Lawan" },
  { key: "amount", label: "Jumlah", width: "160px" },
  { key: "status", label: "Status", width: "110px" },
  { key: "actions", label: "Aksi" },
];

const trashedColumns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "document_number", label: "Nomor Dokumen", width: "180px" },
  { key: "transaction_date", label: "Tanggal", width: "120px" },
  { key: "transaction_type", label: "Jenis Transaksi", width: "140px" },
  { key: "cash_bank_account", label: "Akun Kas / Bank" },
  { key: "contra_account", label: "Akun Lawan" },
  { key: "amount", label: "Jumlah", width: "150px" },
  { key: "status", label: "Status", width: "100px" },
  { key: "deleted_at", label: "Tanggal Dihapus", width: "170px" },
  { key: "actions", label: "Aksi", width: "220px" },
];

// Pilihan filter
const transactionTypeOptions = [
  { value: "", label: "Semua Jenis Transaksi" },
  { value: "cash_in", label: "Cash In" },
  { value: "cash_out", label: "Cash Out" },
  { value: "bank_in", label: "Bank In" },
  { value: "bank_out", label: "Bank Out" },
];

const statusOptions = [
  { value: "", label: "Semua Status" },
  { value: "draft", label: "Draft" },
  { value: "posted", label: "Posted" },
  { value: "reversed", label: "Reversed" },
];

// Format tanggal
function formatDate(value) {
  if (!value) return "—";

  const [year, month, day] = value.slice(0, 10).split("-");

  return `${day}/${month}/${year}`;
}

// Format jenis transaksi
function formatTransactionType(value) {
  const labels = {
    cash_in: "Cash In",
    cash_out: "Cash Out",
    bank_in: "Bank In",
    bank_out: "Bank Out",
  };

  return labels[value] ?? value ?? "—";
}

// Format nominal rupiah
function formatCurrency(value) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  }).format(Number(value ?? 0));
}

// Label akun kas/bank
function formatCashBankAccount(item) {
  const account = item.cash_bank_account;

  if (!account) return "—";

  return `${account.code ?? ""} - ${account.name ?? ""}`;
}

// Label akun lawan
function formatContraAccount(item) {
  const account = item.contra_account;

  if (!account) return "—";

  return `${account.code ?? ""} - ${account.name ?? ""}`;
}

// Class status
function statusClass(value) {
  return (
    {
      draft: "draft",
      posted: "posted",
      reversed: "reversed",
    }[value] ?? "draft"
  );
}

// Label status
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

function getAccountCodeLevel(code) {
  const patterns = {
    1: /^[1-5]000$/,
    2: /^[1-5][1-9]00$/,
    3: /^[1-5][1-9]{2}0$/,
    4: /^[1-5][1-9]{3}$/,
  };

  for (const [level, pattern] of Object.entries(patterns)) {
    if (pattern.test(String(code ?? ""))) {
      return Number(level);
    }
  }

  return null;
}

async function loadAllPages(fetchPage) {
  const firstResponse = await fetchPage(1);
  const rows = [...(firstResponse.data ?? [])];

  const lastPage = Number(firstResponse.meta?.pagination?.last_page ?? 1);

  for (let page = 2; page <= lastPage; page += 1) {
    const response = await fetchPage(page);
    rows.push(...(response.data ?? []));
  }

  return rows;
}

async function loadFormOptions() {
  loadingOptions.value = true;
  formError.value = "";

  try {
    const [cashAccounts, accounts] = await Promise.all([
      loadAllPages((page) =>
        cashBankAccountService.getCashBankAccounts({
          page,
          per_page: 100,
        }),
      ),

      loadAllPages((page) =>
        accountService.getAccounts({
          page,
          per_page: 100,
        }),
      ),
    ]);

    cashBankAccounts.value = cashAccounts.filter(
      (item) => item.is_active === true && !item.deleted_at && item.account,
    );

    contraAccounts.value = accounts.filter(
      (item) =>
        item.is_active &&
        !item.deleted_at &&
        getAccountCodeLevel(item.code) === 4,
    );
  } catch (err) {
    formError.value =
      err.response?.data?.message ||
      err.message ||
      "Gagal memuat pilihan akun.";

    cashBankAccounts.value = [];
    contraAccounts.value = [];
  } finally {
    loadingOptions.value = false;
  }
}

const filteredCashBankAccounts = computed(() => {
  const category = form.value.transaction_type.startsWith("cash_")
    ? "cash"
    : "bank";

  return cashBankAccounts.value.filter(
    (item) => item.account_category === category,
  );
});

const transactionFormTypeOptions = [
  { value: "cash_in", label: "Cash In" },
  { value: "cash_out", label: "Cash Out" },
  { value: "bank_in", label: "Bank In" },
  { value: "bank_out", label: "Bank Out" },
];

const cashBankAccountSelectOptions = computed(() =>
  filteredCashBankAccounts.value.map((item) => ({
    value: String(item.id),
    label: `${item.code} - ${item.name}`,
  })),
);

const contraAccountSelectOptions = computed(() =>
  contraAccounts.value.map((item) => ({
    value: String(item.id),
    label: `${item.code} - ${item.name}`,
  })),
);

const confirmConfig = computed(() => {
  const configs = {
    delete: {
      title: "Soft-delete Transaksi",
      message:
        "Transaksi akan dipindahkan ke daftar transaksi terhapus. Transaksi masih dapat dipulihkan.",
      button: "Soft-delete",
      variant: "danger",
      icon: "bi bi-trash",
    },
    post: {
      title: "Posting Transaksi",
      message:
        "Transaksi akan diposting dan Journal Entry akan dibuat. Transaksi tidak dapat diedit atau dihapus setelah posting.",
      button: "Posting",
      variant: "success",
      icon: "bi bi-check-circle",
    },
    reverse: {
      title: "Reversal Transaksi",
      message:
        "Sistem akan membuat Journal Entry pembalik menggunakan tanggal sistem. Transaksi akan berubah menjadi Reversed.",
      button: "Reversal",
      variant: "warning",
      icon: "bi bi-arrow-counterclockwise",
    },
    restore: {
      title: "Pulihkan Transaksi",
      message: "Transaksi akan dikembalikan ke daftar transaksi aktif.",
      button: "Pulihkan",
      variant: "success",
      icon: "bi bi-arrow-counterclockwise",
    },
    forceDelete: {
      title: "Hapus Permanen Transaksi",
      message:
        "Transaksi akan dihapus secara permanen dari database dan tidak dapat dipulihkan kembali.",
      button: "Hapus Permanen",
      variant: "danger",
      icon: "bi bi-trash",
    },
  };

  return configs[confirmAction.value] ?? {};
});

function openConfirmModal(action, item) {
  confirmAction.value = action;
  confirmTransaction.value = item;
  showConfirmModal.value = true;
}

function closeConfirmModal(force = false) {
  if (confirmLoading.value && !force) return;

  showConfirmModal.value = false;
  confirmAction.value = null;
  confirmTransaction.value = null;
}

// Tombol tambah untuk tahap berikutnya
async function openCreate() {
  isEditMode.value = false;
  editingId.value = null;
  form.value = emptyForm();
  formError.value = "";

  showFormModal.value = true;

  await loadFormOptions();
}

async function openEdit(item) {
  if (item.status !== "draft") {
    return;
  }

  isEditMode.value = true;
  editingId.value = item.id;
  formError.value = "";

  form.value = {
    transaction_type: item.transaction_type,
    transaction_date: item.transaction_date?.slice(0, 10) ?? "",
    cash_bank_account_id: String(item.cash_bank_account_id),
    contra_account_id: String(item.contra_account_id),
    amount: item.amount,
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
    !form.value.transaction_type ||
    !form.value.transaction_date ||
    !form.value.cash_bank_account_id ||
    !form.value.contra_account_id ||
    !form.value.amount
  ) {
    formError.value = "Lengkapi seluruh field yang wajib diisi.";
    return;
  }

  if (!isValidMoney(form.value.amount)) {
    formError.value =
      "Jumlah transaksi harus lebih besar dari nol dan maksimal dua angka desimal.";
    return;
  }

  const payload = {
    transaction_type: form.value.transaction_type,
    transaction_date: form.value.transaction_date,
    cash_bank_account_id: Number(form.value.cash_bank_account_id),
    contra_account_id: Number(form.value.contra_account_id),
    amount: String(form.value.amount).trim(),
    reference_number: form.value.reference_number.trim() || null,
    description: form.value.description.trim() || null,
  };

  saving.value = true;

  try {
    if (isEditMode.value) {
      await cashBankTransactionService.updateCashBankTransaction(
        editingId.value,
        payload,
      );
    } else {
      await cashBankTransactionService.createCashBankTransaction(payload);
    }

    // Tutup modal setelah API berhasil
    showFormModal.value = false;

    // Reset form
    formError.value = "";
    editingId.value = null;
    form.value = emptyForm();

    // Perbarui daftar transaksi
    await refreshData();
  } catch (err) {
    const validationErrors = err.response?.data?.errors;

    if (validationErrors) {
      formError.value = Object.values(validationErrors).flat().join(" ");
    } else {
      formError.value =
        err.response?.data?.message ||
        err.message ||
        "Transaksi gagal disimpan.";
    }
  } finally {
    saving.value = false;
  }
}

async function openDetail(item) {
  showDetailModal.value = true;
  detailLoading.value = true;
  detailError.value = "";
  selectedTransaction.value = null;

  try {
    const response = await cashBankTransactionService.getCashBankTransaction(
      item.id,
    );

    selectedTransaction.value = response.data;
  } catch (err) {
    detailError.value =
      err.response?.data?.message ||
      err.message ||
      "Gagal mengambil detail transaksi.";
  } finally {
    detailLoading.value = false;
  }
}

function closeDetailModal() {
  showDetailModal.value = false;
  selectedTransaction.value = null;
  detailError.value = "";
}

function formatDetailDate(value) {
  if (!value) return "-";

  const date = new Date(`${value.slice(0, 10)}T00:00:00`);

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "long",
    year: "numeric",
  }).format(date);
}

function formatDetailAmount(value) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  }).format(Number(value || 0));
}

function changeTab(tab) {
  if (activeTab.value === tab) return;

  activeTab.value = tab;
  changeView(tab === "trashed");
}

function deleteTransaction(item) {
  openConfirmModal("delete", item);
}

async function executeConfirmedAction() {
  if (!confirmAction.value || !confirmTransaction.value) return;

  const action = confirmAction.value;
  const item = confirmTransaction.value;

  confirmLoading.value = true;
  processingAction.value = `${item.id}-${action}`;

  try {
    if (action === "delete") {
      await cashBankTransactionService.deleteCashBankTransaction(item.id);

      await refreshData();
    }

    if (action === "post") {
      await cashBankTransactionService.postCashBankTransaction(item.id);
      await refreshData();
    }

    if (action === "reverse") {
      await cashBankTransactionService.reverseCashBankTransaction(item.id);
      await refreshData();
    }

    if (action === "restore") {
      await cashBankTransactionService.restoreCashBankTransaction(item.id);

      await refreshData();
    }

    if (action === "forceDelete") {
      await cashBankTransactionService.forceDeleteCashBankTransaction(item.id);
      await refreshData();
    }

    closeConfirmModal(true);
  } catch (err) {
    const message =
      err.response?.data?.message || err.message || "Aksi gagal diproses.";

    error.value = message;
  } finally {
    confirmLoading.value = false;
    processingAction.value = null;
  }
}

function postTransaction(item) {
  openConfirmModal("post", item);
}

function reverseTransaction(item) {
  openConfirmModal("reverse", item);
}

function restoreTransaction(item) {
  openConfirmModal("restore", item);
}

function forceDeleteTransaction(item) {
  openConfirmModal("forceDelete", item);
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
</script>

<template>
  <section class="cbt-page">
    <!-- Header -->
    <header class="cbt-header">
      <div>
        <h1>Cash Bank Transaction</h1>
        <p>
          Kelola transaksi penerimaan dan pengeluaran kas maupun bank
          {{ env.appName }}.
        </p>
      </div>

      <AppButton
        v-if="canCreate"
        icon="plus-lg"
        :disabled="loading"
        @click="openCreate"
      >
        Tambah Transaksi
      </AppButton>
    </header>

    <!-- Error -->
    <AppAlert
      v-if="error"
      type="error"
      title="Data Cash Bank Transaction gagal dimuat"
      dismissible
    >
      {{ error }}
    </AppAlert>

    <!-- Card -->
    <div class="cbt-card">
      <!-- Tab -->
      <div class="cbt-tabs">
        <button
          type="button"
          class="cbt-tab"
          :class="{ 'cbt-tab-active': activeTab === 'active' }"
          @click="changeTab('active')"
        >
          <i class="bi bi-inbox"></i>
          Transaksi Aktif
        </button>

        <button
          type="button"
          class="cbt-tab"
          :class="{ 'cbt-tab-active': activeTab === 'trashed' }"
          @click="changeTab('trashed')"
        >
          <i class="bi bi-trash"></i>
          Transaksi Terhapus
          <span v-if="trashedCount > 0" class="cbt-tab-count">
            {{ trashedCount }}
          </span>
        </button>
      </div>

      <!-- Toolbar: filter jenis/status hanya untuk transaksi aktif -->
      <div class="cbt-toolbar">
        <div class="cbt-search">
          <FormInput
            v-model="search"
            name="cash-bank-transaction-search"
            placeholder="Cari nomor dokumen, referensi, deskripsi..."
          />
        </div>

        <div class="cbt-filters">
          <template v-if="activeTab === 'active'">
            <select
              v-model="transactionType"
              :disabled="loading"
              aria-label="Filter jenis transaksi"
            >
              <option
                v-for="option in transactionTypeOptions"
                :key="option.value"
                :value="option.value"
              >
                {{ option.label }}
              </option>
            </select>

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
              :disabled="loading || (!search && !transactionType && !status)"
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
            {{ activeTab === "active" ? "transaksi" : "transaksi terhapus" }}
          </span>
        </div>
      </div>

      <!-- Table -->
      <template v-if="activeTab === 'active'">
        <DataTable
          :columns="columns"
          :rows="tableRows"
          :loading="loading"
          empty-title="Transaksi tidak ditemukan"
          empty-message="Belum ada transaksi atau tidak ada data yang sesuai dengan filter."
        >
          <template #cell-transaction_date="{ row }">
            {{ formatDate(row.transaction_date) }}
          </template>

          <template #cell-transaction_type="{ row }">
            <span class="cbt-type">
              {{ formatTransactionType(row.transaction_type) }}
            </span>
          </template>

          <template #cell-cash_bank_account="{ row }">
            {{ formatCashBankAccount(row) }}
          </template>

          <template #cell-contra_account="{ row }">
            {{ formatContraAccount(row) }}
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
            <div class="ap-actions">
              <AppButton
                variant="secondary"
                size="sm"
                icon="bi bi-eye"
                title="Edit transaksi"
                @click="openDetail(row)"
              >
                Detail
              </AppButton>

              <!-- Edit: hanya Draft -->
              <AppButton
                v-if="row.status === 'draft' && canUpdate"
                variant="secondary"
                size="sm"
                icon="bi bi-pencil-square"
                title="Edit transaksi"
                @click="openEdit(row)"
              >
                Edit
              </AppButton>

              <!-- Hapus: hanya Draft -->
              <AppButton
                v-if="row.status === 'draft' && canDelete"
                variant="danger"
                size="sm"
                icon="bi bi-trash"
                :disabled="processingAction !== null"
                @click="deleteTransaction(row)"
              >
                Hapus
              </AppButton>

              <!-- Posting: hanya Draft -->
              <AppButton
                v-if="row.status === 'draft' && canPost"
                variant="success"
                size="sm"
                icon="bi bi-check-circle"
                :disabled="processingAction !== null"
                @click="postTransaction(row)"
              >
                Posting
              </AppButton>

              <!-- Reversal: hanya Posted -->
              <AppButton
                v-if="row.status === 'posted' && canReverse"
                variant="warning"
                size="sm"
                icon="bi bi-arrow-counterclockwise"
                :disabled="processingAction !== null"
                @click="reverseTransaction(row)"
              >
                Reversal
              </AppButton>
            </div>
          </template>
        </DataTable>
      </template>
      <template v-else>
        <DataTable
          :columns="trashedColumns"
          :rows="tableRows"
          :loading="loading"
          empty-title="Tidak ada transaksi terhapus"
          empty-message="Belum ada transaksi yang di-soft-delete."
        >
          <template #cell-transaction_date="{ row }">
            {{ formatDate(row.transaction_date) }}
          </template>

          <template #cell-transaction_type="{ row }">
            <span class="cbt-type">
              {{ formatTransactionType(row.transaction_type) }}
            </span>
          </template>

          <template #cell-cash_bank_account="{ row }">
            {{ formatCashBankAccount(row) }}
          </template>

          <template #cell-contra_account="{ row }">
            {{ formatContraAccount(row) }}
          </template>

          <template #cell-amount="{ row }">
            <strong>{{ formatCurrency(row.amount) }}</strong>
          </template>

          <template #cell-deleted_at="{ row }">
            {{ formatDateTime(row.deleted_at) }}
          </template>

          <template #cell-status="{ row }">
            <span class="cbt-status" :class="statusClass(row.status)">
              {{ formatStatus(row.status) }}
            </span>
          </template>

          <template #cell-actions="{ row }">
            <div class="ap-actions">
              <AppButton
                v-if="canRestore"
                variant="success"
                size="sm"
                icon="bi bi-arrow-counterclockwise"
                :disabled="processingAction !== null"
                @click="restoreTransaction(row)"
              >
                Pulihkan
              </AppButton>

              <AppButton
                v-if="canForceDelete"
                variant="danger"
                size="sm"
                icon="bi bi-trash"
                :disabled="processingAction !== null"
                @click="forceDeleteTransaction(row)"
              >
                Hapus Permanen
              </AppButton>
            </div>
          </template>
        </DataTable>
      </template>

      <!-- Satu pagination untuk transaksi aktif dan terhapus -->
      <footer class="cbt-pagination">
        <span>
          Menampilkan {{ firstItem }}-{{ lastItem }} dari
          {{ pagination.total }}
          {{ activeTab === "active" ? "transaksi" : "transaksi terhapus" }}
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

    <!-- Modal Tambah / Edit -->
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
              {{ isEditMode ? "Edit Transaksi" : "Tambah Transaksi" }}
            </h2>

            <p>
              {{
                isEditMode
                  ? "Perbarui data transaksi yang masih berstatus Draft."
                  : "Masukkan informasi penerimaan atau pengeluaran kas dan bank."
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
            Memuat pilihan akun...
          </div>

          <div class="cbt-form-grid">
            <FormSelect
              v-model="form.transaction_type"
              name="cbt-transaction-type"
              label="Jenis Transaksi"
              :options="transactionFormTypeOptions"
              placeholder="Pilih Jenis Transaksi"
              :disabled="saving"
              required
            />

            <div class="cbt-form-group">
              <label for="cbt-transaction-date">
                Tanggal Transaksi <span>*</span>
              </label>

              <input
                id="cbt-transaction-date"
                v-model="form.transaction_date"
                type="date"
                required
                :disabled="saving"
              />
            </div>

            <div class="cbt-form-full">
              <FormSelect
                v-model="form.cash_bank_account_id"
                name="cbt-cash-bank-account"
                label="Akun Kas / Bank"
                :options="cashBankAccountSelectOptions"
                placeholder="Cari atau pilih Akun Kas / Bank"
                :disabled="saving || loadingOptions"
                :hint="
                  !loadingOptions && !cashBankAccountSelectOptions.length
                    ? 'Tidak ada akun aktif untuk kategori transaksi ini.'
                    : 'Ketik kode atau nama akun untuk mencari.'
                "
                required
              />
            </div>

            <div class="cbt-form-full">
              <FormSelect
                v-model="form.contra_account_id"
                name="cbt-contra-account"
                label="Akun Lawan (COA)"
                :options="contraAccountSelectOptions"
                placeholder="Cari kode atau nama akun lawan"
                :disabled="saving || loadingOptions"
                hint="Ketik kode atau nama akun untuk mencari."
                required
              />
            </div>

            <div class="cbt-form-group">
              <label for="cbt-amount"> Jumlah Transaksi <span>*</span> </label>

              <input
                id="cbt-amount"
                v-model="form.amount"
                type="text"
                inputmode="decimal"
                placeholder="Masukkan jumlah transaksi"
                required
                :disabled="saving"
              />
            </div>

            <div class="cbt-form-group">
              <label for="cbt-reference"> Nomor Referensi </label>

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
                placeholder="Keterangan transaksi (opsional)"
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
              {{ saving ? "Menyimpan..." : "Simpan Transaksi" }}
            </AppButton>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Detail Transaksi -->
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
            <h2 id="cbt-detail-title">Detail Transaksi</h2>
            <p>Informasi lengkap transaksi kas dan bank.</p>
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
            Memuat detail transaksi...
          </div>

          <AppAlert v-else-if="detailError" type="error">
            {{ detailError }}
          </AppAlert>

          <template v-else-if="selectedTransaction">
            <!-- Informasi Utama -->
            <div class="cbt-detail-section">
              <h3>Informasi Transaksi</h3>

              <div class="cbt-detail-grid">
                <div class="cbt-detail-item">
                  <span>Nomor Dokumen</span>
                  <strong>
                    {{ selectedTransaction.document_number || "-" }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Status</span>
                  <strong>
                    <span
                      :class="[
                        'cbt-status',
                        `cbt-status-${selectedTransaction.status}`,
                      ]"
                    >
                      {{ selectedTransaction.status }}
                    </span>
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Tanggal Transaksi</span>
                  <strong>
                    {{ formatDetailDate(selectedTransaction.transaction_date) }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Jenis Transaksi</span>
                  <strong>
                    {{
                      formatTransactionType(
                        selectedTransaction.transaction_type,
                      )
                    }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Jumlah Transaksi</span>
                  <strong class="cbt-detail-amount">
                    {{ formatDetailAmount(selectedTransaction.amount) }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Nomor Referensi</span>
                  <strong>
                    {{ selectedTransaction.reference_number || "-" }}
                  </strong>
                </div>

                <div class="cbt-detail-item cbt-detail-full">
                  <span>Deskripsi</span>
                  <strong>
                    {{ selectedTransaction.description || "-" }}
                  </strong>
                </div>
              </div>
            </div>

            <!-- Informasi Akun -->
            <div class="cbt-detail-section">
              <h3>Informasi Akun</h3>

              <div class="cbt-detail-grid">
                <div class="cbt-detail-item">
                  <span>Akun Kas / Bank</span>
                  <strong>
                    {{ selectedTransaction.cash_bank_account?.code || "-" }}
                    -
                    {{ selectedTransaction.cash_bank_account?.name || "-" }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>COA Kas / Bank</span>
                  <strong>
                    {{
                      selectedTransaction.cash_bank_account?.account?.code ||
                      "-"
                    }}
                    -
                    {{
                      selectedTransaction.cash_bank_account?.account?.name ||
                      "-"
                    }}
                  </strong>
                </div>

                <div class="cbt-detail-item cbt-detail-full">
                  <span>Akun Lawan (COA)</span>
                  <strong>
                    {{ selectedTransaction.contra_account?.code || "-" }}
                    -
                    {{ selectedTransaction.contra_account?.name || "-" }}
                  </strong>
                </div>
              </div>
            </div>

            <!-- Informasi Periode -->
            <div class="cbt-detail-section">
              <h3>Periode Akuntansi</h3>

              <div class="cbt-detail-grid">
                <div class="cbt-detail-item">
                  <span>Nama Periode</span>
                  <strong>
                    {{ selectedTransaction.accounting_period?.name || "-" }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Status Periode</span>
                  <strong>
                    {{ selectedTransaction.accounting_period?.status || "-" }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Tanggal Mulai</span>
                  <strong>
                    {{
                      formatDetailDate(
                        selectedTransaction.accounting_period?.start_date,
                      )
                    }}
                  </strong>
                </div>

                <div class="cbt-detail-item">
                  <span>Tanggal Selesai</span>
                  <strong>
                    {{
                      formatDetailDate(
                        selectedTransaction.accounting_period?.end_date,
                      )
                    }}
                  </strong>
                </div>
              </div>
            </div>

            <!-- Informasi Journal Entry -->
            <div class="cbt-detail-section">
              <h3>Informasi Journal Entry</h3>

              <template v-if="selectedTransaction.journal_entry">
                <div class="cbt-detail-grid">
                  <div class="cbt-detail-item">
                    <span>Nomor Jurnal</span>
                    <strong>
                      {{ selectedTransaction.journal_entry.journal_number }}
                    </strong>
                  </div>

                  <div class="cbt-detail-item">
                    <span>Tanggal Jurnal</span>
                    <strong>
                      {{
                        formatDetailDate(
                          selectedTransaction.journal_entry.journal_date,
                        )
                      }}
                    </strong>
                  </div>

                  <div class="cbt-detail-item">
                    <span>Status Jurnal</span>
                    <strong>
                      {{ selectedTransaction.journal_entry.status }}
                    </strong>
                  </div>
                </div>
              </template>

              <p v-else class="cbt-detail-empty">
                Belum ada Journal Entry. Jurnal akan dibuat ketika transaksi
                berhasil di-posting.
              </p>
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

    <!-- Modal Konfirmasi Aksi -->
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

            <p>
              {{ confirmConfig.message }}
            </p>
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

        <div class="cbt-confirm-body" v-if="confirmTransaction">
          <div class="cbt-confirm-item">
            <strong>
              {{ confirmTransaction.document_number }}
            </strong>

            <span>
              {{ formatTransactionType(confirmTransaction.transaction_type) }}
            </span>

            <span>
              {{ formatDate(confirmTransaction.transaction_date) }}
            </span>

            <strong class="cbt-confirm-amount">
              {{ formatCurrency(confirmTransaction.amount) }}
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

.cbt-filters select {
  min-width: 130px;
  padding: 8px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: var(--color-text);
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

.cbt-type {
  font-weight: 600;
  color: var(--color-text);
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

.ap-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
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

.cbt-action-button {
  border: 0;
  background: transparent;
  color: var(--color-primary);
  cursor: pointer;
  font-size: 12px;
  font-weight: 600;
}

.cbt-action-button:hover {
  text-decoration: underline;
}

.cbt-no-action {
  color: var(--color-text-muted);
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

.cbt-form-group label {
  color: var(--color-text);
  font-size: 12px;
  font-weight: 600;
}

.cbt-form-group label span {
  color: #dc2626;
}

.cbt-form-group input,
.cbt-form-group select,
.cbt-form-group textarea {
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
.cbt-form-group select:focus,
.cbt-form-group textarea:focus {
  outline: 2px solid rgba(37, 99, 235, 0.15);
  border-color: var(--color-primary);
}

.cbt-form-group small {
  color: #b45309;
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

@media (max-width: 600px) {
  .cbt-form-grid {
    grid-template-columns: 1fr;
  }

  .cbt-form-full {
    grid-column: auto;
  }

  .cbt-modal-overlay {
    padding: 10px;
  }
}

.cbt-action-group {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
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

@media (max-width: 600px) {
  .cbt-detail-grid {
    grid-template-columns: 1fr;
  }

  .cbt-detail-full {
    grid-column: auto;
  }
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

.cbt-confirm-modal {
  width: min(100%, 420px);
  border-radius: 12px;
  background: var(--color-surface);
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
  overflow: hidden;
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
</style>
