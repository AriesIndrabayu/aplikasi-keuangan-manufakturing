<script setup>
import { computed, reactive, ref } from "vue";
import { useBudgets } from "../../composables/budgets/useBudgets";
import budgetService from "../../services/api/budget.service";

import FormSelect from "../../components/forms/FormSelect.vue";
import FormInput from "../../components/forms/FormInput.vue";
import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import AppModal from "../../components/overlays/AppModal.vue";
import { useAuthStore } from "../../stores/auth.store";
import env from "../../constants/env.js";

const authStore = useAuthStore();
const {
  paginatedBudgets,
  fiscalYears,
  search,
  statusFilter,
  fiscalYearFilter,
  currentPage,
  perPage,
  totalItems,
  totalPages,
  loading,
  errorMessage,
  refresh,
  resetFilters,
  showTrashed,
  changeView,
  changePerPage,
  changePage,
} = useBudgets();

const canCreate = computed(() => authStore.hasPermission("budget.create"));
const canUpdate = computed(() => authStore.hasPermission("budget.update"));
const canDelete = computed(() => authStore.hasPermission("budget.delete"));
const canRestore = computed(() => authStore.hasPermission("budget.restore"));
const canForceDelete = computed(() =>
  authStore.hasPermission("budget.force_delete"),
);

const canCreateLine = computed(() =>
  authStore.hasPermission("budget_line.create"),
);
const canUpdateLine = computed(() =>
  authStore.hasPermission("budget_line.update"),
);
const canDeleteLine = computed(() =>
  authStore.hasPermission("budget_line.delete"),
);

const budgetLines = ref([]);
const lineLoading = ref(false);
const lineError = ref("");

const showLineFormModal = ref(false);
const lineSaving = ref(false);
const lineFormError = ref("");
const lineFieldErrors = ref({});
const editingLine = ref(null);

const initialLineForm = () => ({
  accounting_period_id: "",
  account_id: "",
  cost_center_id: "",
  department_id: "",
  amount: "",
});

const lineForm = reactive(initialLineForm());

const accountingPeriods = ref([]);
const accounts = ref([]);
const costCenters = ref([]);
const departments = ref([]);

function getResponseList(response) {
  const value = response?.data ?? response;

  if (Array.isArray(value)) return value;
  if (Array.isArray(value?.data)) return value.data;
  if (Array.isArray(value?.data?.data)) return value.data.data;

  return [];
}

function getResponseObject(response) {
  const value = response?.data ?? response;
  return value?.data ?? value;
}

function getLineErrorMessage(error) {
  const payload = error?.response?.data ?? error?.data ?? error;
  const apiError = payload?.error ?? payload;
  const details = apiError?.details;

  if (details && typeof details === "object") {
    const labels = {
      accounting_period_id: "Accounting Period",
      account_id: "Account",
      cost_center_id: "Cost Center",
      department_id: "Department",
      amount: "Amount",
      dimension_key: "Dimensi",
    };

    const messages = Object.entries(details).flatMap(([field, value]) => {
      const label = labels[field] ?? field;
      const fieldMessages = Array.isArray(value) ? value : [value];

      return fieldMessages
        .filter(Boolean)
        .map((message) => `${label}: ${message}`);
    });

    if (messages.length) return messages.join(" ");
  }

  return (
    apiError?.message ||
    error?.message ||
    "Terjadi kesalahan saat memproses baris anggaran."
  );
}

const accountingPeriodOptions = computed(() =>
  accountingPeriods.value.map((period) => ({
    value: String(period.id),
    label: `${period.period_number ?? ""} - ${period.name ?? ""}`.trim(),
  })),
);

const accountOptions = computed(() =>
  accounts.value
    .filter(
      (account) =>
        account.is_active &&
        ["revenue", "expense"].includes(
          String(account.account_type ?? "").toLowerCase(),
        ),
    )
    .map((account) => ({
      value: String(account.id),
      label: `${account.code} - ${account.name}`,
    })),
);

const costCenterOptions = computed(() => [
  { value: "", label: "Semua Cost Center" },
  ...costCenters.value
    .filter((item) => item.is_active)
    .map((item) => ({
      value: String(item.id),
      label: `${item.code} - ${item.name}`,
    })),
]);

const departmentOptions = computed(() => [
  { value: "", label: "Semua Department" },
  ...departments.value
    .filter((item) => item.is_active)
    .map((item) => ({
      value: String(item.id),
      label: `${item.code} - ${item.name}`,
    })),
]);

async function fetchBudgetLines(budgetId) {
  lineLoading.value = true;
  lineError.value = "";

  try {
    const response = await budgetService.getBudgetLines(budgetId);
    budgetLines.value = getResponseList(response);
  } catch (error) {
    lineError.value = getLineErrorMessage(error);
    budgetLines.value = [];
  } finally {
    lineLoading.value = false;
  }
}

async function fetchLineMasterData(budget) {
  const [
    periodResponse,
    accountResponse,
    costCenterResponse,
    departmentResponse,
  ] = await Promise.all([
    budgetService.getAccountingPeriods({ per_page: 100 }),
    budgetService.getAccounts({ per_page: 100 }),
    budgetService.getCostCenters(),
    budgetService.getDepartments(),
  ]);

  accountingPeriods.value = getResponseList(periodResponse).filter(
    (period) => Number(period.fiscal_year_id) === Number(budget.fiscal_year_id),
  );

  accounts.value = getResponseList(accountResponse);
  costCenters.value = getResponseList(costCenterResponse);
  departments.value = getResponseList(departmentResponse);
}

/* =========================================================
   Filter dan tabel
   ========================================================= */

const fiscalYearOptions = computed(() => [
  { value: "", label: "Semua tahun fiskal" },
  ...fiscalYears.value.map((year) => ({
    value: String(year.id),
    label: `${year.code} - ${year.name}`,
  })),
]);

const statusOptions = [
  { value: "", label: "Semua status" },
  { value: "draft", label: "Draft" },
  { value: "active", label: "Aktif" },
  { value: "closed", label: "Ditutup" },
];

const budgetColumns = [
  { key: "number", label: "No.", width: "56px" },
  { key: "code", label: "Kode Anggaran" },
  { key: "name", label: "Nama Anggaran" },
  { key: "fiscal_year_name", label: "Tahun Fiskal" },
  { key: "total_amount", label: "Jumlah Anggaran" },
  { key: "status", label: "Status" },
  { key: "created_at", label: "Tanggal Dibuat" },
  { key: "actions", label: "Aksi", width: "150px" },
];

/* =========================================================
   Form tambah / edit
   ========================================================= */

const showFormModal = ref(false);
const saving = ref(false);
const formError = ref("");
const fieldErrors = ref({});
const editingBudget = ref(null);

const initialForm = () => ({
  fiscal_year_id: "",
  code: "",
  name: "",
  notes: "",
});

const form = reactive(initialForm());

const formFiscalYearOptions = computed(() =>
  fiscalYears.value.map((year) => ({
    value: String(year.id),
    label: `${year.code} - ${year.name}`,
  })),
);

function resetForm() {
  Object.assign(form, initialForm());
  fieldErrors.value = {};
  formError.value = "";
}

function openCreateModal() {
  if (!canCreate.value || showTrashed.value) return;
  editingBudget.value = null;
  resetForm();
  showFormModal.value = true;
}

function openEditModal(budget) {
  if (!canUpdate.value || showTrashed.value) return;
  editingBudget.value = budget;
  resetForm();

  Object.assign(form, {
    fiscal_year_id: String(budget.fiscal_year_id ?? ""),
    code: budget.code ?? "",
    name: budget.name ?? "",
    notes: budget.notes ?? "",
  });

  showFormModal.value = true;
}

function extractValidationErrors(error) {
  const errors = error?.response?.data?.errors;

  if (!errors || typeof errors !== "object") {
    return {};
  }

  return Object.fromEntries(
    Object.entries(errors).map(([field, messages]) => [
      field,
      Array.isArray(messages) ? messages[0] : String(messages),
    ]),
  );
}

function getErrorMessage(error) {
  return (
    error?.response?.data?.error?.message ||
    error?.response?.data?.message ||
    error?.message ||
    "Terjadi kesalahan saat memproses anggaran."
  );
}

function getBudgetErrorMessage(error) {
  const payload = error?.response?.data ?? error?.data ?? error;

  const apiError = payload?.error ?? payload;
  const details = apiError?.details;

  // Pesan khusus untuk aturan satu anggaran per tahun fiskal.
  const fiscalYearErrors = details?.fiscal_year_id;

  if (
    Array.isArray(fiscalYearErrors) &&
    fiscalYearErrors.some((message) =>
      String(message).toLowerCase().includes("sudah digunakan"),
    )
  ) {
    return "Tahun fiskal ini sudah memiliki anggaran. Setiap tahun fiskal hanya dapat memiliki satu anggaran.";
  }

  // Tampilkan detail validasi lainnya jika tersedia.
  if (details && typeof details === "object") {
    const messages = Object.entries(details).flatMap(([field, value]) => {
      const fieldLabels = {
        fiscal_year_id: "Tahun Fiskal",
        code: "Kode Anggaran",
        name: "Nama Anggaran",
        notes: "Catatan",
      };

      const label = fieldLabels[field] ?? field;
      const fieldMessages = Array.isArray(value) ? value : [value];

      return fieldMessages
        .filter(Boolean)
        .map((message) => `${label}: ${message}`);
    });

    if (messages.length > 0) {
      return messages.join(" ");
    }
  }

  return (
    apiError?.message ||
    error?.message ||
    "Terjadi kesalahan saat menyimpan anggaran."
  );
}

async function saveBudget() {
  saving.value = true;
  formError.value = "";
  fieldErrors.value = {};

  const payload = {
    fiscal_year_id: Number(form.fiscal_year_id),
    code: form.code.trim(),
    name: form.name.trim(),
    notes: form.notes.trim() || null,
  };

  try {
    if (editingBudget.value) {
      await budgetService.updateBudget(editingBudget.value.id, payload);
    } else {
      await budgetService.createBudget(payload);
    }

    showFormModal.value = false;
    resetForm();
    await refresh();
  } catch (error) {
    fieldErrors.value = extractValidationErrors(error);
    formError.value = getBudgetErrorMessage(error);
  } finally {
    saving.value = false;
  }
}

function resetLineForm() {
  Object.assign(lineForm, initialLineForm());
  lineFieldErrors.value = {};
  lineFormError.value = "";
}

function openCreateLineModal() {
  if (
    !detailBudget.value ||
    detailBudget.value.status !== "draft" ||
    !canCreateLine.value
  ) {
    return;
  }

  editingLine.value = null;
  resetLineForm();
  showLineFormModal.value = true;
}

function openEditLineModal(line) {
  if (
    !detailBudget.value ||
    detailBudget.value.status !== "draft" ||
    !canUpdateLine.value
  ) {
    return;
  }

  editingLine.value = line;
  resetLineForm();

  Object.assign(lineForm, {
    accounting_period_id: String(line.accounting_period_id ?? ""),
    account_id: String(line.account_id ?? ""),
    cost_center_id: line.cost_center_id ? String(line.cost_center_id) : "",
    department_id: line.department_id ? String(line.department_id) : "",
    amount: String(line.amount ?? ""),
  });

  showLineFormModal.value = true;
}

async function saveBudgetLine() {
  if (!detailBudget.value || lineSaving.value) return;

  lineSaving.value = true;
  lineFormError.value = "";
  lineFieldErrors.value = {};

  const costCenterId = lineForm.cost_center_id
    ? Number(lineForm.cost_center_id)
    : null;
  const departmentId = lineForm.department_id
    ? Number(lineForm.department_id)
    : null;

  const payload = {
    accounting_period_id: Number(lineForm.accounting_period_id),
    account_id: Number(lineForm.account_id),
    cost_center_id: costCenterId,
    department_id: departmentId,
    amount: Number(lineForm.amount),
    dimension_key: `cc:${costCenterId ?? "*"}|dept:${departmentId ?? "*"}`,
  };

  try {
    if (editingLine.value) {
      await budgetService.updateBudgetLine(
        detailBudget.value.id,
        editingLine.value.id,
        payload,
      );
    } else {
      await budgetService.createBudgetLine(detailBudget.value.id, payload);
    }

    showLineFormModal.value = false;
    resetLineForm();
    await fetchBudgetLines(detailBudget.value.id);
  } catch (error) {
    lineFieldErrors.value = extractValidationErrors(error);
    lineFormError.value = getLineErrorMessage(error);
  } finally {
    lineSaving.value = false;
  }
}

const lineToDelete = ref(null);
const lineDeleteLoading = ref(false);
const lineDeleteError = ref("");

function openDeleteLineModal(line) {
  if (
    !detailBudget.value ||
    detailBudget.value.status !== "draft" ||
    !canDeleteLine.value
  ) {
    return;
  }

  lineToDelete.value = line;
  lineDeleteError.value = "";
}

async function confirmDeleteLine() {
  if (!detailBudget.value || !lineToDelete.value) return;

  lineDeleteLoading.value = true;
  lineDeleteError.value = "";

  try {
    await budgetService.deleteBudgetLine(
      detailBudget.value.id,
      lineToDelete.value.id,
    );

    lineToDelete.value = null;
    await fetchBudgetLines(detailBudget.value.id);
  } catch (error) {
    lineDeleteError.value = getLineErrorMessage(error);
  } finally {
    lineDeleteLoading.value = false;
  }
}

/* =========================================================
   Detail anggaran
   ========================================================= */

const showDetailModal = ref(false);
const detailLoading = ref(false);
const detailError = ref("");
const detailBudget = ref(null);

async function openDetailModal(budget) {
  showDetailModal.value = true;
  detailLoading.value = true;
  detailError.value = "";
  detailBudget.value = budget;
  budgetLines.value = [];
  lineError.value = "";

  try {
    const response = await budgetService.getBudget(budget.id);
    detailBudget.value = getResponseObject(response);

    await Promise.all([
      fetchBudgetLines(budget.id),
      fetchLineMasterData(detailBudget.value),
    ]);
  } catch (error) {
    detailError.value = getBudgetErrorMessage(error);
  } finally {
    detailLoading.value = false;
  }
}

/* =========================================================
   Soft delete, restore, force delete
   ========================================================= */

const showActionModal = ref(false);
const actionLoading = ref(false);
const actionError = ref("");
const actionType = ref("");
const actionTarget = ref(null);

const actionTitle = computed(() => {
  const titles = {
    delete: "Hapus Anggaran",
    restore: "Pulihkan Anggaran",
    force: "Hapus Permanen",
  };

  return titles[actionType.value] ?? "Konfirmasi";
});

const actionDescription = computed(() => {
  const descriptions = {
    delete:
      "Anggaran akan dipindahkan ke daftar Anggaran Terhapus. Data masih dapat dipulihkan.",
    restore:
      "Anggaran akan dipulihkan dan kembali muncul pada daftar Anggaran Aktif.",
    force:
      "Anggaran akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.",
  };

  return descriptions[actionType.value] ?? "Lanjutkan operasi ini?";
});

function openActionModal(type, budget) {
  if (showTrashed.value) {
    if (type === "restore" && !canRestore.value) return;
    if (type === "force" && !canForceDelete.value) return;
    if (type === "delete") return;
  } else {
    if (type === "delete" && !canDelete.value) return;
    if (type === "restore" || type === "force") return;
  }

  actionType.value = type;
  actionTarget.value = budget;
  actionError.value = "";
  showActionModal.value = true;
}

async function confirmAction() {
  if (!actionTarget.value || !actionType.value) return;

  actionLoading.value = true;
  actionError.value = "";

  try {
    if (actionType.value === "delete") {
      await budgetService.deleteBudget(actionTarget.value.id);
    } else if (actionType.value === "restore") {
      await budgetService.restoreBudget(actionTarget.value.id);
    } else if (actionType.value === "force") {
      await budgetService.forceDeleteBudget(actionTarget.value.id);
    }

    showActionModal.value = false;
    actionTarget.value = null;
    await refresh();
  } catch (error) {
    actionError.value = getBudgetErrorMessage(error);
  } finally {
    actionLoading.value = false;
  }
}

/* =========================================================
   Tampilan
   ========================================================= */

function formatDate(value) {
  if (!value) return "-";

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "-";

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(date);
}

function statusLabel(status) {
  const labels = {
    draft: "Draft",
    active: "Aktif",
    closed: "Ditutup",
  };

  return labels[status] ?? status ?? "-";
}

function statusClass(status) {
  const classes = {
    draft: "budget-status--draft",
    active: "budget-status--active",
    closed: "budget-status--closed",
  };

  return classes[status] ?? "budget-status--default";
}

function formatCurrency(value) {
  if (value === null || value === undefined || value === "") return "-";

  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value));
}
</script>

<template>
  <div class="container-fluid budget-page">
    <!-- Page heading -->
    <div class="budget-page__heading">
      <div>
        <h1 class="budget-page__title">Anggaran</h1>
        <p class="budget-page__subtitle">
          Kelola dan pantau anggaran berdasarkan tahun fiskal {{ env.appName }}.
        </p>
      </div>

      <AppButton
        variant="secondary"
        icon="arrow-clockwise"
        :loading="loading"
        :disabled="loading"
        @click="refresh"
      >
        Refresh
      </AppButton>
    </div>

    <!-- Error -->
    <AppAlert
      v-if="errorMessage"
      type="error"
      title="Gagal memuat anggaran"
      :message="errorMessage"
    />

    <!-- Single card: tabs, filters, table, and pagination -->
    <section class="card budget-list-card">
      <!-- Tabs -->
      <div class="budget-tabs">
        <button
          type="button"
          class="budget-tabs__item"
          :class="{ 'is-active': !showTrashed }"
          :aria-pressed="!showTrashed"
          @click="changeView('active')"
        >
          Anggaran Aktif
        </button>

        <button
          type="button"
          class="budget-tabs__item"
          :class="{ 'is-active': showTrashed }"
          :aria-pressed="showTrashed"
          @click="changeView('trashed')"
        >
          Anggaran Terhapus
        </button>
      </div>

      <!-- Filters -->
      <section class="card budget-filter-card">
        <div class="card-body">
          <div class="budget-filter-grid">
            <div class="budget-filter-search">
              <label for="budget-search" class="form-label">Pencarian</label>

              <div class="input-group budget-input-group">
                <span class="input-group-text">
                  <i class="bi bi-search"></i>
                </span>
                <input
                  id="budget-search"
                  v-model.trim="search"
                  type="search"
                  class="form-control"
                  placeholder="Cari kode atau nama anggaran..."
                />
              </div>
            </div>

            <div class="budget-filter-year">
              <FormSelect
                v-model="fiscalYearFilter"
                name="budget-fiscal-year"
                label="Tahun Fiskal"
                :options="fiscalYearOptions"
                placeholder="Semua tahun fiskal"
              />
            </div>

            <div class="budget-filter-status">
              <FormSelect
                v-model="statusFilter"
                name="budget-status"
                label="Status"
                :options="statusOptions"
                placeholder="Semua status"
              />
            </div>

            <button
              type="button"
              class="btn btn-sm btn-link budget-reset"
              @click="resetFilters"
            >
              <i class="bi bi-arrow-counterclockwise"></i>
              Reset filter
            </button>
          </div>
        </div>
      </section>

      <!-- Table heading -->
      <div class="budget-list-card__header">
        <div>
          <h2 class="budget-section-title">Daftar Anggaran</h2>
          <p class="budget-section-caption">
            {{
              showTrashed
                ? "Daftar anggaran yang telah dihapus."
                : "Daftar anggaran yang tersedia sesuai filter."
            }}
          </p>
        </div>

        <div class="d-flex align-items-center gap-2">
          <span class="budget-count">
            <strong>{{ totalItems }}</strong>
            anggaran
          </span>

          <AppButton
            v-if="canCreate && !showTrashed"
            icon="plus-lg"
            @click="openCreateModal"
          >
            Tambah Anggaran
          </AppButton>
        </div>
      </div>

      <!-- Budget table -->
      <DataTable
        :columns="budgetColumns"
        :rows="paginatedBudgets"
        :loading="loading"
        empty-title="Anggaran tidak ditemukan"
        empty-message="Coba ubah kata kunci atau reset filter yang digunakan."
      >
        <template #cell-number="{ row }">
          {{
            (currentPage - 1) * perPage +
            paginatedBudgets.findIndex((item) => item.id === row.id) +
            1
          }}
        </template>

        <template #cell-code="{ value }">
          <span class="budget-code">{{ value || "-" }}</span>
        </template>

        <template #cell-name="{ value }">
          <span class="budget-name">{{ value || "-" }}</span>
        </template>

        <template #cell-fiscal_year_name="{ value }">
          {{ value || "-" }}
        </template>

        <template #cell-total_amount="{ value }">
          {{ formatCurrency(value) }}
        </template>

        <template #cell-status="{ value }">
          <span class="budget-status" :class="statusClass(value)">
            <span class="budget-status__dot"></span>
            {{ statusLabel(value) }}
          </span>
        </template>

        <template #cell-created_at="{ value }">
          <span class="text-nowrap">{{ formatDate(value) }}</span>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-items-center justify-content-end gap-1">
            <template v-if="!showTrashed">
              <AppButton
                variant="secondary"
                size="sm"
                icon="bi bi-eye"
                title="Detail anggaran"
                @click="openDetailModal(row)"
              >
                Detail
              </AppButton>
              <AppButton
                v-if="row.status === 'draft' && canUpdate"
                variant="secondary"
                size="sm"
                icon="bi bi-pencil-square"
                @click="openEditModal(row)"
              >
                Edit
              </AppButton>

              <AppButton
                v-if="canDelete"
                variant="danger"
                size="sm"
                icon="bi bi-trash"
                @click="openActionModal('delete', row)"
              >
                Hapus
              </AppButton>
            </template>

            <template v-else>
              <AppButton
                v-if="canRestore"
                variant="secondary"
                size="sm"
                icon="bi bi-arrow-counterclockwise"
                title="Pulihkan anggaran"
                @click="openActionModal('restore', row)"
              >
                Pulihkan
              </AppButton>
              <AppButton
                v-if="canForceDelete"
                variant="danger"
                size="sm"
                icon="bi bi-x-lg"
                title="Hapus permanen anggaran"
                @click="openActionModal('force', row)"
                >Hapus Permanen</AppButton
              >
            </template>
          </div>
        </template>
      </DataTable>

      <!-- Pagination -->
      <div class="budget-table-footer">
        <div class="budget-table-footer__left">
          <span class="budget-table-footer__summary">
            Menampilkan
            {{ totalItems === 0 ? 0 : (currentPage - 1) * perPage + 1 }}–{{
              Math.min(currentPage * perPage, totalItems)
            }}
            dari {{ totalItems }} anggaran
          </span>

          <div class="budget-table-footer__page-size">
            <label for="budget-per-page">Baris per halaman</label>

            <select
              id="budget-per-page"
              :value="perPage"
              class="form-select form-select-sm"
              :disabled="loading"
              @change="changePerPage(Number($event.target.value))"
            >
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
            </select>
          </div>
        </div>

        <div class="budget-table-footer__right">
          <span class="budget-table-footer__page">
            Halaman {{ currentPage }} dari {{ Math.max(totalPages, 1) }}
          </span>

          <div class="budget-table-footer__actions">
            <button
              type="button"
              class="btn btn-sm btn-outline-secondary"
              :disabled="currentPage <= 1 || loading"
              aria-label="Halaman sebelumnya"
              @click="changePage(currentPage - 1)"
            >
              <i class="bi bi-chevron-left"></i>
            </button>

            <button
              type="button"
              class="btn btn-sm btn-outline-secondary"
              :disabled="currentPage >= totalPages || loading"
              aria-label="Halaman berikutnya"
              @click="changePage(currentPage + 1)"
            >
              <i class="bi bi-chevron-right"></i>
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Modal tambah / edit anggaran -->
    <AppModal
      v-model="showFormModal"
      :title="editingBudget ? 'Edit Anggaran' : 'Tambah Anggaran'"
      size="lg"
      :close-on-overlay="!saving"
    >
      <AppAlert
        v-if="formError"
        type="error"
        :title="
          editingBudget
            ? 'Gagal memperbarui anggaran'
            : 'Gagal menambahkan anggaran'
        "
        :message="formError"
      />

      <form class="budget-form" @submit.prevent="saveBudget">
        <div class="budget-form-grid">
          <FormSelect
            v-model="form.fiscal_year_id"
            name="budget-fiscal-year-form"
            label="Tahun Fiskal"
            placeholder="Pilih tahun fiskal"
            :options="formFiscalYearOptions"
            :disabled="saving || Boolean(editingBudget)"
            :error="fieldErrors.fiscal_year_id"
            required
          />

          <FormInput
            v-model="form.code"
            name="budget-code"
            label="Kode Anggaran"
            placeholder="Contoh: BUD-2026-001"
            maxlength="50"
            :disabled="saving"
            :error="fieldErrors.code"
            required
          />

          <FormInput
            v-model="form.name"
            name="budget-name"
            label="Nama Anggaran"
            placeholder="Nama anggaran"
            maxlength="150"
            :disabled="saving"
            :error="fieldErrors.name"
            required
          />

          <div class="budget-form-field budget-form-field--full">
            <label for="budget-notes" class="form-label">Catatan</label>
            <textarea
              id="budget-notes"
              v-model="form.notes"
              class="form-control"
              rows="3"
              :disabled="saving"
              :aria-invalid="Boolean(fieldErrors.notes)"
            ></textarea>
            <small v-if="fieldErrors.notes" class="text-danger">
              {{ fieldErrors.notes }}
            </small>
          </div>
        </div>

        <div class="budget-form-actions">
          <AppButton
            type="button"
            variant="secondary"
            :disabled="saving"
            @click="showFormModal = false"
          >
            Batal
          </AppButton>

          <AppButton type="submit" :loading="saving" :disabled="saving">
            Simpan
          </AppButton>
        </div>
      </form>
    </AppModal>

    <!-- Modal detail anggaran -->
    <AppModal v-model="showDetailModal" title="Detail Anggaran" size="lg">
      <AppAlert
        v-if="detailError"
        type="error"
        title="Gagal memuat detail anggaran"
        :message="detailError"
      />

      <div v-if="detailLoading" class="py-4 text-center">
        Memuat detail anggaran...
      </div>

      <dl v-else-if="detailBudget" class="budget-detail-grid">
        <div>
          <dt>Kode Anggaran</dt>
          <dd>{{ detailBudget.code || "-" }}</dd>
        </div>

        <div>
          <dt>Nama Anggaran</dt>
          <dd>{{ detailBudget.name || "-" }}</dd>
        </div>

        <div>
          <dt>Tahun Fiskal</dt>
          <dd>
            {{ detailBudget?.fiscal_year?.code || "" }}
            -
            {{ detailBudget?.fiscal_year?.name || "-" }}
          </dd>
        </div>

        <div>
          <dt>Status</dt>
          <dd>
            <span
              class="budget-status"
              :class="statusClass(detailBudget.status)"
            >
              <span class="budget-status__dot"></span>
              {{ statusLabel(detailBudget.status) }}
            </span>
          </dd>
        </div>

        <div class="budget-detail-grid__full">
          <dt>Catatan</dt>
          <dd>{{ detailBudget.notes || "-" }}</dd>
        </div>

        <div>
          <dt>Tanggal Dibuat</dt>
          <dd>{{ formatDate(detailBudget.created_at) }}</dd>
        </div>

        <div>
          <dt>Terakhir Diperbarui</dt>
          <dd>{{ formatDate(detailBudget.updated_at) }}</dd>
        </div>
      </dl>

      <section class="budget-lines-section">
        <div
          class="d-flex justify-content-between align-items-center gap-2 mb-3"
        >
          <div>
            <h3 class="budget-section-title">Rincian Anggaran</h3>
            <p class="budget-section-caption">
              Periode, akun, dimensi, dan nilai anggaran.
            </p>
          </div>

          <AppButton
            v-if="detailBudget?.status === 'draft' && canCreateLine"
            icon="plus-lg"
            size="sm"
            @click="openCreateLineModal"
          >
            Tambah Baris
          </AppButton>
        </div>

        <AppAlert
          v-if="lineError"
          type="error"
          title="Gagal memuat Budget Lines"
          :message="lineError"
        />

        <div v-if="lineLoading" class="py-4 text-center">
          Memuat rincian anggaran...
        </div>

        <div v-else-if="budgetLines.length === 0" class="budget-lines-empty">
          Belum ada rincian anggaran.
        </div>

        <div v-else class="table-responsive">
          <table class="table budget-lines-table">
            <thead>
              <tr>
                <th>Periode</th>
                <th>Akun</th>
                <th>Cost Center</th>
                <th>Department</th>
                <th class="text-end">Amount</th>
                <th
                  v-if="
                    detailBudget?.status === 'draft' &&
                    (canUpdateLine || canDeleteLine)
                  "
                >
                  Aksi
                </th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="line in budgetLines" :key="line.id">
                <td>
                  {{
                    line.accounting_period?.name || line.accounting_period_id
                  }}
                </td>
                <td>
                  <div class="budget-line-account">
                    {{ line.account?.code || line.account_id }}
                    <span>{{ line.account?.name || "" }}</span>
                  </div>
                </td>
                <td>
                  {{
                    line.cost_center?.name ||
                    (line.cost_center_id ? line.cost_center_id : "Semua")
                  }}
                </td>
                <td>
                  {{
                    line.department?.name ||
                    (line.department_id ? line.department_id : "Semua")
                  }}
                </td>
                <td class="text-end text-nowrap">
                  {{ formatCurrency(line.amount) }}
                </td>
                <td
                  v-if="
                    detailBudget?.status === 'draft' &&
                    (canUpdateLine || canDeleteLine)
                  "
                  class="text-nowrap"
                >
                  <AppButton
                    v-if="canUpdateLine"
                    variant="secondary"
                    size="sm"
                    icon="pencil-square"
                    title="Edit baris anggaran"
                    @click="openEditLineModal(line)"
                  >
                    Edit
                  </AppButton>

                  <AppButton
                    v-if="canDeleteLine"
                    variant="danger"
                    size="sm"
                    icon="trash"
                    title="Hapus baris anggaran"
                    @click="openDeleteLineModal(line)"
                  >
                    Hapus
                  </AppButton>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </AppModal>

    <AppModal
      v-model="showLineFormModal"
      :title="editingLine ? 'Edit Baris Anggaran' : 'Tambah Baris Anggaran'"
      size="lg"
      :close-on-overlay="!lineSaving"
    >
      <AppAlert
        v-if="lineFormError"
        type="error"
        :title="
          editingLine
            ? 'Gagal memperbarui baris anggaran'
            : 'Gagal menambahkan baris anggaran'
        "
        :message="lineFormError"
      />

      <form @submit.prevent="saveBudgetLine">
        <div class="budget-form-grid">
          <FormSelect
            v-model="lineForm.accounting_period_id"
            name="budget-line-period"
            label="Accounting Period"
            placeholder="Pilih periode"
            :options="accountingPeriodOptions"
            :disabled="lineSaving"
            :error="lineFieldErrors.accounting_period_id"
            required
          />

          <FormSelect
            v-model="lineForm.account_id"
            name="budget-line-account"
            label="Account"
            placeholder="Pilih akun"
            :options="accountOptions"
            :disabled="lineSaving"
            :error="lineFieldErrors.account_id"
            required
          />

          <FormSelect
            v-model="lineForm.cost_center_id"
            name="budget-line-cost-center"
            label="Cost Center"
            placeholder="Semua Cost Center"
            :options="costCenterOptions"
            :disabled="lineSaving"
            :error="lineFieldErrors.cost_center_id"
          />

          <FormSelect
            v-model="lineForm.department_id"
            name="budget-line-department"
            label="Department"
            placeholder="Semua Department"
            :options="departmentOptions"
            :disabled="lineSaving"
            :error="lineFieldErrors.department_id"
          />

          <div class="budget-form-field budget-form-field--full">
            <label for="budget-line-amount" class="form-label">
              Amount <span class="text-danger">*</span>
            </label>
            <input
              id="budget-line-amount"
              v-model="lineForm.amount"
              type="number"
              min="0"
              step="0.01"
              class="form-control"
              :disabled="lineSaving"
              :aria-invalid="Boolean(lineFieldErrors.amount)"
              required
            />
            <small v-if="lineFieldErrors.amount" class="text-danger">
              {{ lineFieldErrors.amount }}
            </small>
          </div>
        </div>

        <div class="budget-form-actions">
          <AppButton
            type="button"
            variant="secondary"
            :disabled="lineSaving"
            @click="showLineFormModal = false"
          >
            Batal
          </AppButton>

          <AppButton type="submit" :loading="lineSaving" :disabled="lineSaving">
            Simpan
          </AppButton>
        </div>
      </form>
    </AppModal>

    <AppModal
      :model-value="Boolean(lineToDelete)"
      title="Hapus Baris Anggaran"
      size="sm"
      :close-on-overlay="!lineDeleteLoading"
      @update:model-value="
        (value) => !value && !lineDeleteLoading && (lineToDelete = null)
      "
    >
      <AppAlert
        v-if="lineDeleteError"
        type="error"
        title="Gagal menghapus baris anggaran"
        :message="lineDeleteError"
      />

      <p>Hapus baris anggaran ini?</p>

      <div v-if="lineToDelete" class="budget-action-target">
        <strong>
          {{ lineToDelete.account?.code || lineToDelete.account_id }}
          ·
          {{ lineToDelete.account?.name || "Akun" }}
        </strong>
        <span>{{ formatCurrency(lineToDelete.amount) }}</span>
      </div>

      <template #footer>
        <AppButton
          variant="secondary"
          :disabled="lineDeleteLoading"
          @click="lineToDelete = null"
        >
          Batal
        </AppButton>

        <AppButton
          variant="danger"
          :loading="lineDeleteLoading"
          :disabled="lineDeleteLoading"
          @click="confirmDeleteLine"
        >
          Hapus
        </AppButton>
      </template>
    </AppModal>

    <!-- Modal konfirmasi aksi -->
    <AppModal
      v-model="showActionModal"
      :title="actionTitle"
      size="sm"
      :close-on-overlay="!actionLoading"
    >
      <AppAlert
        v-if="actionError"
        type="error"
        title="Operasi gagal"
        :message="actionError"
      />

      <p>{{ actionDescription }}</p>

      <div v-if="actionTarget" class="budget-action-target">
        <strong>{{ actionTarget.name }}</strong>
        <span
          >{{ actionTarget.code }} · {{ actionTarget.fiscal_year_name }}</span
        >
      </div>

      <template #footer>
        <AppButton
          variant="secondary"
          :disabled="actionLoading"
          @click="showActionModal = false"
        >
          Batal
        </AppButton>

        <AppButton
          :variant="actionType === 'restore' ? 'primary' : 'danger'"
          :loading="actionLoading"
          :disabled="actionLoading"
          @click="confirmAction"
        >
          {{
            actionType === "delete"
              ? "Soft Delete"
              : actionType === "restore"
                ? "Pulihkan"
                : "Hapus Permanen"
          }}
        </AppButton>
      </template>
    </AppModal>
  </div>
</template>

<style scoped>
/* =========================================================
   Budget page
   ========================================================= */

.budget-page {
  padding: 1.5rem 1.75rem 2rem;
  color: #172033;
  min-width: 0;
}

.budget-page__heading {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 1rem;
  margin-bottom: 1.25rem;
}

.budget-page__title {
  margin: 0;
  color: #172033;
  font-size: 1.75rem;
  font-weight: 700;
  letter-spacing: -0.03em;
  line-height: 1.25;
}

.budget-page__subtitle {
  margin: 0.35rem 0 0;
  color: #748094;
  font-size: 0.9rem;
  line-height: 1.5;
}

.budget-refresh {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  min-height: 2.4rem;
  padding: 0.5rem 1rem;
  border-color: #e1e6ee;
  background: #fff;
  white-space: nowrap;
}

/* =========================================================
   Tabs
   ========================================================= */

.budget-tabs {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  padding: 0 1rem;
  margin-bottom: 0;
  border: 1px solid #e1e6ee;
  border-bottom: 0;
  border-radius: 0.75rem 0.75rem 0 0;
  background: #fff;
  overflow-x: auto;
}

.budget-tabs__item {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 3rem;
  padding: 0.75rem 0.75rem;
  margin-bottom: 0;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: #667085;
  font: inherit;
  font-size: 0.875rem;
  font-weight: 500;
  white-space: nowrap;
  cursor: pointer;
}

.budget-tabs__item:hover {
  color: #2563eb;
}

.budget-tabs__item.is-active {
  border-bottom-color: #2563eb;
  color: #2563eb;
  font-weight: 600;
}

.budget-tabs__item:focus-visible {
  outline: 2px solid #2563eb;
  outline-offset: -3px;
  border-radius: 0.25rem;
}

/* =========================================================
   Filter card
   ========================================================= */

.budget-filter-card {
  position: relative;
  z-index: 20;
  margin-bottom: 1.25rem;
  border: 1px solid #e1e6ee;
  border-radius: 0;
  box-shadow: 0 2px 8px rgb(16 24 40 / 3%);
  background: #fff;
  overflow: visible;
}

.budget-filter-card .card-body {
  padding: 1rem 1.25rem;
}

.budget-section-title {
  margin: 0;
  color: #1d2939;
  font-size: 0.98rem;
  font-weight: 700;
  line-height: 1.4;
}

.budget-section-caption {
  margin: 0.25rem 0 0;
  color: #8490a2;
  font-size: 0.8rem;
  line-height: 1.45;
}

.budget-filter-grid {
  display: grid;
  grid-template-columns:
    minmax(16rem, 1.6fr) minmax(12rem, 1fr)
    minmax(10rem, 0.8fr) auto;
  align-items: end;
  gap: 1rem;
  min-width: 0;
}

.budget-filter-search,
.budget-filter-year,
.budget-filter-status {
  min-width: 0;
}

.budget-filter-search .form-label {
  display: block;
  margin-bottom: 0.4rem;
}

.budget-filter-grid :deep(.app-form-select) {
  width: 100%;
  min-width: 0;
}

.budget-filter-grid :deep(.form-select__label) {
  margin-bottom: 0.4rem;
}

.budget-filter-grid :deep(.form-select__control) {
  width: 100%;
  min-width: 0;
}

.budget-reset {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  min-height: 2.5rem;
  padding: 0.4rem 0;
  margin-bottom: 0;
  color: #64748b;
  font-size: 0.8rem;
  text-decoration: none;
  white-space: nowrap;
}

.budget-reset:hover {
  color: #2563eb;
}

/* =========================================================
   Form controls
   ========================================================= */

.budget-page .form-label {
  display: block;
  margin-bottom: 0.4rem;
  color: #475467;
  font-size: 0.8rem;
  font-weight: 600;
}

.budget-page .form-control,
.budget-page .form-select,
.budget-input-group .input-group-text {
  min-height: 2.5rem;
  border-color: #d8dee8;
  font-size: 0.875rem;
}

.budget-page .form-control:focus,
.budget-page .form-select:focus {
  border-color: #86aef8;
  box-shadow: 0 0 0 0.2rem rgb(59 130 246 / 12%);
}

.budget-input-group {
  min-width: 0;
}

.budget-input-group .input-group-text {
  display: flex;
  align-items: center;
  justify-content: center;
  padding-inline: 0.75rem;
  color: #8a94a6;
  background: #f8fafc;
}

.budget-input-group .form-control {
  min-width: 0;
}

/* FormSelect component rendered inside this page */
.budget-page :deep(.app-form-select) {
  min-width: 0;
}

.budget-page :deep(.form-select__label) {
  display: block;
  margin-bottom: 0.4rem;
  color: #475467;
  font-size: 0.8rem;
  font-weight: 600;
  line-height: 1.4;
}

.budget-page :deep(.form-select__control) {
  min-height: 2.5rem;
  border-color: #d8dee8;
  border-radius: 0.375rem;
  font-size: 0.875rem;
}

.budget-page :deep(.form-select__control:focus),
.budget-page :deep(.form-select__combobox.is-open .form-select__control) {
  border-color: #86aef8;
  box-shadow: 0 0 0 0.2rem rgb(59 130 246 / 12%);
}

.budget-page :deep(.form-select__options) {
  z-index: 1050;
}

/* =========================================================
   Alert
   ========================================================= */

.budget-error {
  margin-bottom: 1.25rem;
}

/* =========================================================
   Budget list card
   ========================================================= */

.budget-list-card {
  min-width: 0;
  border: 1px solid #e1e6ee;
  border-radius: 0.75rem;
  background: #fff;
  box-shadow: 0 2px 8px rgb(16 24 40 / 3%);
  overflow: hidden;
}

.budget-list-card__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid #e8edf3;
  background: #fff;
}

.budget-count {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  flex: 0 0 auto;
  padding: 0.35rem 0.65rem;
  border: 1px solid #e3e8ef;
  border-radius: 999px;
  color: #667085;
  background: #f8fafc;
  font-size: 0.75rem;
  white-space: nowrap;
}

.budget-count strong {
  color: #344054;
}

/* =========================================================
   Table
   ========================================================= */

.budget-page :deep(.data-table-wrapper) {
  width: 100%;
  min-width: 0;
  overflow-x: auto;
}

.budget-page :deep(.budget-table) {
  min-width: 760px;
  margin: 0;
  font-size: 0.85rem;
}

.budget-page :deep(.budget-table thead th) {
  padding: 0.75rem 1rem;
  border-bottom: 1px solid #e1e6ee;
  color: #667085;
  background: #f8fafc;
  font-size: 0.75rem;
  font-weight: 700;
  white-space: nowrap;
}

.budget-page :deep(.budget-table tbody td) {
  padding: 0.85rem 1rem;
  border-color: #edf0f5;
  color: #475467;
  vertical-align: middle;
}

.budget-page :deep(.budget-table tbody tr:last-child td) {
  border-bottom: 0;
}

.budget-page :deep(.budget-table tbody tr:hover) {
  background: #fafcff;
}

.budget-code {
  color: #344054;
  font-weight: 650;
  white-space: nowrap;
}

.budget-name {
  color: #344054;
  font-weight: 600;
}

.budget-status {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.3rem 0.6rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 650;
  white-space: nowrap;
}

.budget-status__dot {
  width: 0.4rem;
  height: 0.4rem;
  flex: 0 0 auto;
  border-radius: 50%;
  background: currentColor;
}

.budget-status--draft {
  color: #667085;
  background: #f2f4f7;
}

.budget-status--active {
  color: #067647;
  background: #ecfdf3;
}

.budget-status--closed {
  color: #475467;
  background: #eaecf0;
}

.budget-status--default {
  color: #475467;
  background: #f2f4f7;
}

/* =========================================================
   Table footer and pagination
   ========================================================= */

.budget-table-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem 1rem;
  padding: 0.75rem 1.25rem;
  border-top: 1px solid #e8edf3;
  background: #fff;
}

.budget-table-footer__left,
.budget-table-footer__right,
.budget-table-footer__page-size,
.budget-table-footer__actions {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.budget-table-footer__left,
.budget-table-footer__right {
  min-width: 0;
}

.budget-table-footer__summary,
.budget-table-footer__page,
.budget-table-footer__page-size label {
  margin: 0;
  color: #7b8798;
  font-size: 0.8rem;
  line-height: 1.4;
}

.budget-table-footer__summary {
  white-space: nowrap;
}

.budget-table-footer__page-size {
  gap: 0.5rem;
}

.budget-table-footer__page-size select {
  width: 4.25rem;
  min-height: 2rem;
  padding: 0.25rem 1.5rem 0.25rem 0.5rem;
  font-size: 0.8rem;
}

.budget-table-footer__actions {
  gap: 0.35rem;
}

.budget-table-footer__actions .btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 2rem;
  min-width: 2rem;
  height: 2rem;
  padding: 0;
  border-color: #d8dee8;
  background: #fff;
}

.budget-table-footer__actions .btn:disabled {
  opacity: 0.45;
}

/* =========================================================
   Dropdown stacking
   ========================================================= */

.budget-filter-card :deep(.form-select__dropdown),
.budget-filter-card :deep(.form-select__options),
.budget-filter-card :deep(.dropdown-menu) {
  z-index: 1050;
}

@media (max-width: 1100px) {
  .budget-filter-grid {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 1rem;
  }

  .budget-filter-search {
    grid-column: 1 / -1;
  }

  .budget-reset {
    justify-self: start;
  }
}

@media (max-width: 575.98px) {
  .budget-filter-grid {
    grid-template-columns: minmax(0, 1fr);
    gap: 0.85rem;
  }

  .budget-filter-search {
    grid-column: auto;
  }

  .budget-reset {
    justify-self: start;
    min-height: 2rem;
  }
}

/* =========================================================
   Tablet
   ========================================================= */

@media (max-width: 992px) {
  .budget-page {
    padding-inline: 1.25rem;
  }

  .budget-filter-card .card-body {
    padding: 1rem;
  }

  .budget-table-footer {
    padding-inline: 1rem;
  }

  .budget-table-footer__left,
  .budget-table-footer__right {
    flex-wrap: wrap;
  }
}

/* =========================================================
   Mobile
   ========================================================= */

@media (max-width: 767.98px) {
  .budget-page {
    padding: 1rem;
  }

  .budget-page__heading {
    align-items: flex-start;
    gap: 0.75rem;
    margin-bottom: 1rem;
  }

  .budget-page__title {
    font-size: 1.5rem;
  }

  .budget-page__subtitle {
    font-size: 0.85rem;
  }

  .budget-refresh {
    min-height: 2.25rem;
    padding: 0.4rem 0.75rem;
    font-size: 0.8rem;
  }

  .budget-tabs {
    padding-inline: 0.75rem;
  }

  .budget-tabs__item {
    min-height: 2.75rem;
    padding-inline: 0.65rem;
    font-size: 0.82rem;
  }

  .budget-filter-card {
    margin-bottom: 1rem;
  }

  .budget-filter-card .card-body {
    padding: 0.9rem;
  }

  .budget-section-caption {
    font-size: 0.78rem;
  }

  .budget-page .form-control,
  .budget-page .form-select,
  .budget-input-group .input-group-text,
  .budget-page :deep(.form-select__control) {
    min-height: 2.4rem;
    font-size: 0.82rem;
  }

  .budget-list-card__header {
    padding: 0.9rem 1rem;
  }

  .budget-table-footer {
    align-items: stretch;
    flex-direction: column;
    gap: 0.65rem;
    padding: 0.75rem 1rem;
  }

  .budget-table-footer__left,
  .budget-table-footer__right {
    width: 100%;
    justify-content: space-between;
  }

  .budget-table-footer__left {
    gap: 0.5rem;
  }

  .budget-table-footer__summary,
  .budget-table-footer__page,
  .budget-table-footer__page-size label {
    font-size: 0.75rem;
  }

  .budget-table-footer__page-size {
    gap: 0.4rem;
  }

  .budget-table-footer__page-size select {
    width: 3.75rem;
    min-height: 1.9rem;
    padding: 0.2rem 1.25rem 0.2rem 0.45rem;
    font-size: 0.78rem;
  }

  .budget-table-footer__actions .btn {
    width: 1.9rem;
    min-width: 1.9rem;
    height: 1.9rem;
  }
}

/* =========================================================
   Small mobile
   ========================================================= */

@media (max-width: 479.98px) {
  .budget-page {
    padding: 0.85rem;
  }

  .budget-page__heading {
    flex-direction: row;
    align-items: center;
  }

  .budget-page__title {
    font-size: 1.35rem;
  }

  .budget-page__subtitle {
    max-width: 15rem;
    font-size: 0.8rem;
  }

  .budget-refresh {
    flex: 0 0 auto;
  }

  .budget-tabs {
    gap: 0;
    padding-inline: 0.5rem;
  }

  .budget-tabs__item {
    padding-inline: 0.55rem;
    font-size: 0.78rem;
  }

  .budget-filter-card .card-body {
    padding: 0.8rem;
  }

  .budget-list-card__header {
    align-items: flex-start;
    flex-direction: column;
    gap: 0.5rem;
    padding: 0.8rem;
  }

  .budget-table-footer__left {
    align-items: flex-start;
    flex-direction: column;
  }

  .budget-table-footer__right {
    align-items: center;
  }
}

.budget-form-grid,
.budget-detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}

.budget-form-field--full,
.budget-detail-grid__full {
  grid-column: 1 / -1;
}

.budget-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  margin-top: 1.5rem;
}

.budget-detail-grid {
  margin: 0;
}

.budget-detail-grid dt {
  margin-bottom: 0.3rem;
  color: #667085;
  font-size: 0.8rem;
  font-weight: 600;
}

.budget-detail-grid dd {
  margin: 0;
  color: #344054;
  overflow-wrap: anywhere;
}

.budget-action-target {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  padding: 0.85rem 1rem;
  border: 1px solid #e1e6ee;
  border-radius: 0.5rem;
  background: #f8fafc;
}

.budget-action-target span {
  color: #667085;
  font-size: 0.85rem;
}

@media (max-width: 575.98px) {
  .budget-form-grid,
  .budget-detail-grid {
    grid-template-columns: 1fr;
  }

  .budget-form-field--full,
  .budget-detail-grid__full {
    grid-column: auto;
  }
}

.budget-lines-section {
  margin-top: 1.5rem;
  padding-top: 1.25rem;
  border-top: 1px solid #e8edf3;
}

.budget-lines-empty {
  padding: 1.5rem;
  border: 1px dashed #d8dee8;
  border-radius: 0.5rem;
  color: #7b8798;
  text-align: center;
}

.budget-lines-table {
  min-width: 760px;
  margin-bottom: 0;
  font-size: 0.82rem;
}

.budget-lines-table th {
  color: #667085;
  background: #f8fafc;
  font-size: 0.75rem;
  white-space: nowrap;
}

.budget-line-account {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
  color: #344054;
  font-weight: 600;
}

.budget-line-account span {
  color: #7b8798;
  font-size: 0.78rem;
  font-weight: 400;
}
</style>
