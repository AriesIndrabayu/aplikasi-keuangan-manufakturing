<script setup>
import { computed, ref, watch } from "vue";

import accountService from "../../services/api/account.service";
import { useAccounts } from "../../composables/financial-masters/accounts/useAccounts";
import { useAuthStore } from "../../stores/auth.store";
import { getApiErrorMessage, getApiFieldErrors } from "../../utils/apiError";

import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import AppModal from "../../components/overlays/AppModal.vue";
import FormInput from "../../components/forms/FormInput.vue";
import FormSelect from "../../components/forms/FormSelect.vue";
import FormTextarea from "../../components/forms/FormTextarea.vue";
import env from "../../constants/env.js";

const authStore = useAuthStore();

const {
  accounts,
  parentAccounts,
  search,
  page,
  perPage,
  showTrashed,
  pagination,
  loading,
  parentsLoading,
  errorMessage,
  tableRows,
  firstItem,
  lastItem,
  loadAccounts,
  loadParentAccounts,
  changePage,
  changePerPage,
  changeView,
} = useAccounts();

const canCreate = computed(() => authStore.hasPermission("accounts.create"));
const canUpdate = computed(() => authStore.hasPermission("accounts.update"));
const canDelete = computed(() => authStore.hasPermission("accounts.delete"));
const canRestore = computed(() => authStore.hasPermission("accounts.restore"));
const canForceDelete = computed(() =>
  authStore.hasPermission("accounts.force_delete"),
);

const accountTypeOptions = [
  { value: "asset", label: "Aset" },
  { value: "liability", label: "Liabilitas" },
  { value: "equity", label: "Ekuitas" },
  { value: "revenue", label: "Pendapatan" },
  { value: "expense", label: "Beban" },
];

const accountingRules = {
  asset: {
    prefix: "1",
    normalBalance: "debit",
    financialStatement: "balance_sheet",
    section: "assets",
    sectionLabel: "Aset",
    subSections: [
      { value: "current_assets", label: "Aset Lancar" },
      { value: "non_current_assets", label: "Aset Tidak Lancar" },
    ],
  },
  liability: {
    prefix: "2",
    normalBalance: "credit",
    financialStatement: "balance_sheet",
    section: "liabilities",
    sectionLabel: "Liabilitas",
    subSections: [
      { value: "current_liabilities", label: "Liabilitas Jangka Pendek" },
      { value: "non_current_liabilities", label: "Liabilitas Jangka Panjang" },
    ],
  },
  equity: {
    prefix: "3",
    normalBalance: "credit",
    financialStatement: "balance_sheet",
    section: "equity",
    sectionLabel: "Ekuitas",
    subSections: [
      { value: "share_capital", label: "Modal Saham" },
      { value: "retained_earnings", label: "Saldo Laba" },
    ],
  },
  revenue: {
    prefix: "4",
    normalBalance: "credit",
    financialStatement: "income_statement",
    section: "revenue",
    sectionLabel: "Pendapatan",
    subSections: [
      { value: "sales_revenue", label: "Pendapatan Penjualan" },
      { value: "other_revenue", label: "Pendapatan Lain-lain" },
    ],
  },
  expense: {
    prefix: "5",
    normalBalance: "debit",
    financialStatement: "income_statement",
    section: "expenses",
    sectionLabel: "Beban",
    subSections: [
      { value: "cost_of_sales", label: "Harga Pokok Penjualan" },
      { value: "operating_expenses", label: "Beban Operasional" },
      { value: "other_expenses", label: "Beban Lain-lain" },
    ],
  },
};

const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "code", label: "Kode Akun", width: "110px" },
  { key: "name", label: "Nama Akun" },
  { key: "description", label: "Deskripsi" },
  { key: "account_type", label: "Jenis Akun", width: "125px" },
  { key: "normal_balance", label: "Saldo Normal", width: "110px" },
  { key: "hierarchy", label: "Level", width: "100px" },
  { key: "actions", label: "Aksi", width: "260px" },
];

const showFormModal = ref(false);
const editingAccount = ref(null);
const saving = ref(false);
const formError = ref("");
const fieldErrors = ref({});
const form = ref({
  parent_id: "",
  code: "",
  name: "",
  account_type: "asset",
  sub_section: "",
  description: "",
  is_active: true,
});

const showActionModal = ref(false);
const actionType = ref("");
const actionTarget = ref(null);
const actionLoading = ref(false);
const actionError = ref("");

const selectedTypeRule = computed(
  () => accountingRules[form.value.account_type] ?? accountingRules.asset,
);

const subSectionOptions = computed(() => selectedTypeRule.value.subSections);

const parentOptions = computed(() => {
  const editingId = Number(editingAccount.value?.id ?? 0);

  return parentAccounts.value
    .filter((account) => {
      if (Number(account.id) === editingId) return false;
      if (account.account_type !== form.value.account_type) return false;

      const level = getCodeLevel(account.code);
      return level !== null && level < 4;
    })
    .map((account) => ({
      value: String(account.id),
      label: `${account.code} — ${account.name} (Level ${getCodeLevel(account.code)})`,
    }));
});

const selectedParent = computed(
  () =>
    parentAccounts.value.find(
      (account) => Number(account.id) === Number(form.value.parent_id),
    ) ?? null,
);

const expectedLevel = computed(() => {
  if (!form.value.parent_id) return 1;
  const parentLevel = getCodeLevel(selectedParent.value?.code ?? "");
  return parentLevel ? parentLevel + 1 : null;
});

const codeHint = computed(() => {
  if (!form.value.parent_id) {
    return "Akun tanpa induk menggunakan Level 1, misalnya 1000 untuk Aset.";
  }

  if (!selectedParent.value || !expectedLevel.value) {
    return "Pilih akun induk yang valid terlebih dahulu.";
  }

  const parentCode = selectedParent.value.code;
  const prefix = parentCode.slice(0, getCodeLevel(parentCode));
  return `Level ${expectedLevel.value}: kode harus diawali ${prefix} dan mengikuti pola ${levelPattern(expectedLevel.value)}.`;
});

const previewMapping = computed(() => ({
  financialStatement: selectedTypeRule.value.financialStatement,
  section: selectedTypeRule.value.section,
  sectionLabel: selectedTypeRule.value.sectionLabel,
  normalBalance: selectedTypeRule.value.normalBalance,
}));

function getCodeLevel(code) {
  const patterns = {
    1: /^[1-5]000$/,
    2: /^[1-5][1-9]00$/,
    3: /^[1-5][1-9]{2}0$/,
    4: /^[1-5][1-9]{3}$/,
  };

  for (const [level, pattern] of Object.entries(patterns)) {
    if (pattern.test(String(code ?? ""))) return Number(level);
  }

  return null;
}

function levelPattern(level) {
  return (
    {
      1: "X000",
      2: "XX00",
      3: "XXX0",
      4: "XXXX",
    }[level] ?? "XXXX"
  );
}

function typeLabel(type) {
  return accountTypeOptions.find((item) => item.value === type)?.label ?? type;
}

function openCreate() {
  if (!canCreate.value || showTrashed.value) return;

  editingAccount.value = null;
  form.value = {
    parent_id: "",
    code: "",
    name: "",
    account_type: "asset",
    sub_section: "",
    description: "",
    is_active: true,
  };
  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}

function openEdit(account) {
  if (!canUpdate.value || showTrashed.value) return;

  editingAccount.value = account;
  form.value = {
    parent_id: account.parent_id ? String(account.parent_id) : "",
    code: account.code ?? "",
    name: account.name ?? "",
    account_type: account.account_type ?? "asset",
    sub_section: account.report_mapping?.sub_section ?? "",
    description: account.description ?? "",
    is_active: Boolean(account.is_active),
  };
  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}

watch(
  () => form.value.account_type,
  (nextType, previousType) => {
    if (nextType === previousType) return;
    const allowed = accountingRules[nextType]?.subSections ?? [];
    if (!allowed.some((item) => item.value === form.value.sub_section)) {
      form.value.sub_section = "";
    }
    form.value.parent_id = "";
  },
);

watch(
  () => form.value.parent_id,
  () => {
    // Parent changes may affect the required code level and prefix.
    fieldErrors.value = {
      ...fieldErrors.value,
      code: undefined,
    };
  },
);

function validateForm() {
  const errors = {};
  const code = form.value.code.trim();
  const level = getCodeLevel(code);
  const typeRule = selectedTypeRule.value;

  if (!/^[1-5][0-9]{3}$/.test(code) || level === null) {
    errors.code = "Kode akun harus empat digit dan mengikuti pola level COA.";
  } else if (code[0] !== typeRule.prefix) {
    errors.code = `Jenis akun ${typeLabel(form.value.account_type)} harus menggunakan prefix ${typeRule.prefix}.`;
  } else if (form.value.parent_id) {
    if (!selectedParent.value) {
      errors.parent_id = "Akun induk tidak ditemukan atau tidak aktif.";
    } else {
      const parentLevel = getCodeLevel(selectedParent.value.code);
      const expectedPrefix = selectedParent.value.code.slice(0, parentLevel);
      if (level !== parentLevel + 1) {
        errors.code = `Kode akun harus berada satu tingkat di bawah induk (Level ${parentLevel + 1}).`;
      } else if (!code.startsWith(expectedPrefix)) {
        errors.code = `Kode akun anak harus diawali ${expectedPrefix}.`;
      }
      if (selectedParent.value.account_type !== form.value.account_type) {
        errors.parent_id = "Jenis akun harus sama dengan akun induk.";
      }
    }
  } else if (level !== 1) {
    errors.code = "Akun tanpa induk harus menggunakan kode Level 1 (X000).";
  }

  if (!form.value.name.trim()) {
    errors.name = "Nama akun wajib diisi.";
  }

  if (
    form.value.sub_section &&
    !typeRule.subSections.some((item) => item.value === form.value.sub_section)
  ) {
    errors.sub_section = "Sub-section tidak sesuai dengan jenis akun.";
  }

  return errors;
}

async function saveAccount() {
  if (saving.value) return;
  if (editingAccount.value && !canUpdate.value) return;
  if (!editingAccount.value && !canCreate.value) return;

  formError.value = "";
  fieldErrors.value = {};

  const clientErrors = validateForm();
  if (Object.keys(clientErrors).length) {
    fieldErrors.value = clientErrors;
    formError.value = "Periksa kembali data COA yang dimasukkan.";
    return;
  }

  const payload = {
    parent_id: form.value.parent_id ? Number(form.value.parent_id) : null,
    code: form.value.code.trim(),
    name: form.value.name.trim(),
    account_type: form.value.account_type,
    report_mapping: {
      sub_section: form.value.sub_section || null,
    },
    description: form.value.description.trim() || null,
    is_active: Boolean(form.value.is_active),
  };

  saving.value = true;

  try {
    if (editingAccount.value) {
      await accountService.updateAccount(editingAccount.value.id, payload);
    } else {
      await accountService.createAccount(payload);
    }

    showFormModal.value = false;
    await Promise.all([loadAccounts(), loadParentAccounts()]);
  } catch (error) {
    fieldErrors.value = getApiFieldErrors(error);
    formError.value = getApiErrorMessage(
      error,
      "Akun gagal disimpan. Periksa kembali data yang dimasukkan.",
    );
  } finally {
    saving.value = false;
  }
}

function openAction(type, account) {
  if (!account) return;
  if (type === "delete" && (!canDelete.value || showTrashed.value)) return;
  if (type === "restore" && (!canRestore.value || !showTrashed.value)) return;
  if (type === "forceDelete" && (!canForceDelete.value || !showTrashed.value))
    return;

  actionType.value = type;
  actionTarget.value = account;
  actionError.value = "";
  showActionModal.value = true;
}

async function confirmAction() {
  if (!actionTarget.value || actionLoading.value) return;

  const account = actionTarget.value;
  const allowed = {
    delete: canDelete.value && !showTrashed.value,
    restore: canRestore.value && showTrashed.value,
    forceDelete: canForceDelete.value && showTrashed.value,
  };

  if (!allowed[actionType.value]) return;

  actionLoading.value = true;
  actionError.value = "";

  try {
    if (actionType.value === "delete") {
      await accountService.deleteAccount(account.id);
    } else if (actionType.value === "restore") {
      await accountService.restoreAccount(account.id);
    } else if (actionType.value === "forceDelete") {
      await accountService.forceDeleteAccount(account.id);
    }

    showActionModal.value = false;
    actionTarget.value = null;

    if (accounts.value.length === 1 && page.value > 1) page.value -= 1;

    await Promise.all([loadAccounts(), loadParentAccounts()]);
  } catch (error) {
    actionError.value = getApiErrorMessage(
      error,
      "Operasi akun gagal dilakukan.",
    );
  } finally {
    actionLoading.value = false;
  }
}

const actionTitle = computed(
  () =>
    ({
      delete: "Soft-delete Akun",
      restore: "Pulihkan Akun",
      forceDelete: "Hapus Permanen Akun",
    })[actionType.value] ?? "Konfirmasi",
);

const actionDescription = computed(
  () =>
    ({
      delete:
        "Akun akan dipindahkan ke daftar akun terhapus. Akun masih dapat dipulihkan.",
      restore: "Akun akan dikembalikan ke daftar akun aktif.",
      forceDelete:
        "Akun akan dihapus permanen dan tidak dapat dipulihkan. Pastikan akun tidak memiliki relasi.",
    })[actionType.value] ?? "",
);

function switchView(trashed) {
  changeView(trashed);
}
</script>

<template>
  <section class="accounts-page">
    <header class="accounts-page__header">
      <div>
        <h1 class="accounts-page__title">Chart of Accounts</h1>
        <p class="accounts-page__description">
          Kelola daftar akun, klasifikasi laporan keuangan, dan hierarki COA
          pada {{ env.appName }}.
        </p>
      </div>

      <AppButton
        v-if="canCreate && !showTrashed"
        icon="plus-lg"
        :disabled="loading"
        @click="openCreate"
      >
        Tambah Akun
      </AppButton>
    </header>

    <AppAlert
      v-if="errorMessage"
      type="error"
      title="Data akun gagal dimuat"
      dismissible
      @close="errorMessage = ''"
    >
      {{ errorMessage }}
    </AppAlert>

    <div class="accounts-page__card">
      <div class="accounts-page__tabs">
        <button
          type="button"
          :class="{ 'accounts-page__tab--active': !showTrashed }"
          :disabled="loading"
          @click="switchView(false)"
        >
          Akun Aktif
        </button>
        <button
          type="button"
          :class="{ 'accounts-page__tab--active': showTrashed }"
          :disabled="loading"
          @click="switchView(true)"
        >
          Akun Terhapus
        </button>
      </div>

      <div class="accounts-page__toolbar">
        <div class="accounts-page__search">
          <FormInput
            v-model="search"
            name="account-search"
            placeholder="Cari kode, nama, atau deskripsi akun..."
          />
        </div>

        <div class="accounts-page__toolbar-actions">
          <label for="accounts-per-page">Per halaman</label>
          <select
            id="accounts-per-page"
            :value="perPage"
            :disabled="loading"
            @change="changePerPage($event.target.value)"
          >
            <option :value="10">10</option>
            <option :value="15">15</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>
          <span>Total {{ pagination.total }} akun</span>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="tableRows"
        :loading="loading"
        empty-title="Akun tidak ditemukan"
        :empty-message="
          showTrashed
            ? 'Tidak ada akun terhapus yang sesuai.'
            : 'Coba gunakan kata kunci pencarian lain.'
        "
      >
        <template #cell-name="{ row }">
          <div class="account-name">
            <strong>{{ row.name }}</strong>
            <small v-if="row.parent">
              Induk: {{ row.parent.code }} — {{ row.parent.name }}
            </small>
          </div>
        </template>

        <template #cell-account_type="{ row }">
          {{ typeLabel(row.account_type) }}
        </template>

        <template #cell-normal_balance="{ row }">
          <span class="account-balance">
            {{ row.normal_balance === "debit" ? "Debit" : "Kredit" }}
          </span>
        </template>

        <template #cell-hierarchy="{ row }">
          <span class="account-level">
            {{
              getCodeLevel(row.code) ? `Level ${getCodeLevel(row.code)}` : "—"
            }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <div class="account-actions">
            <template v-if="!showTrashed">
              <AppButton
                v-if="canUpdate"
                variant="secondary"
                size="sm"
                @click="openEdit(row)"
              >
                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                Edit
              </AppButton>

              <AppButton
                v-if="canDelete"
                variant="danger"
                size="sm"
                @click="openAction('delete', row)"
              >
                <i class="bi bi-trash" aria-hidden="true"></i>
                Hapus
              </AppButton>
            </template>

            <template v-else>
              <AppButton
                v-if="canRestore"
                variant="secondary"
                size="sm"
                @click="openAction('restore', row)"
              >
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                Pulihkan
              </AppButton>

              <AppButton
                v-if="canForceDelete"
                variant="danger"
                size="sm"
                @click="openAction('forceDelete', row)"
              >
                <i class="bi bi-trash3" aria-hidden="true"></i>
                Hapus Permanen
              </AppButton>
            </template>
          </div>
        </template>
      </DataTable>

      <footer class="accounts-page__pagination">
        <span>
          Menampilkan {{ firstItem }}–{{ lastItem }} dari
          {{ pagination.total }} akun
        </span>

        <div class="accounts-page__pagination-actions">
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
      v-model="showFormModal"
      :title="editingAccount ? 'Edit Akun COA' : 'Tambah Akun COA'"
      size="lg"
      :close-on-overlay="!saving"
    >
      <AppAlert
        v-if="formError"
        type="error"
        title="Gagal menyimpan akun"
        :message="formError"
      />

      <form class="account-form" @submit.prevent="saveAccount">
        <div class="account-form__grid">
          <FormSelect
            v-model="form.account_type"
            name="account-type"
            label="Jenis Akun"
            :options="accountTypeOptions"
            :disabled="saving"
            required
          />

          <FormSelect
            v-model="form.parent_id"
            name="account-parent"
            label="Akun Induk"
            :options="parentOptions"
            placeholder="Tidak ada (akun utama)"
            :disabled="saving || parentsLoading"
            :error="fieldErrors.parent_id"
            :hint="
              parentsLoading
                ? 'Memuat akun induk...'
                : 'Pilih akun induk untuk membentuk hierarki COA.'
            "
          />

          <FormInput
            v-model="form.code"
            name="account-code"
            label="Kode Akun"
            placeholder="Contoh: 1000"
            :disabled="saving"
            required
            hint="Empat digit: Level 1 X000, Level 2 XX00, Level 3 XXX0, Level 4 XXXX."
            :error="fieldErrors.code"
          />

          <FormInput
            v-model="form.name"
            name="account-name"
            label="Nama Akun"
            placeholder="Contoh: ASET LANCAR"
            :disabled="saving"
            required
            :error="fieldErrors.name"
          />

          <FormSelect
            v-model="form.sub_section"
            name="account-sub-section"
            label="Sub-section Laporan"
            :options="subSectionOptions"
            placeholder="Pilih sub-section (opsional)"
            :disabled="saving"
            :error="fieldErrors.sub_section"
            hint="Financial statement dan section ditentukan otomatis oleh jenis akun."
          />

          <div class="account-form__derived">
            <span class="account-form__derived-title"
              >Klasifikasi otomatis</span
            >
            <div>
              <small>Normal Balance</small>
              <strong>{{ previewMapping.normalBalance.toUpperCase() }}</strong>
            </div>
            <div>
              <small>Financial Statement</small>
              <strong>{{ previewMapping.financialStatement }}</strong>
            </div>
            <div>
              <small>Section</small>
              <strong>{{ previewMapping.sectionLabel }}</strong>
            </div>
            <div>
              <small>Level COA</small>
              <strong>
                {{
                  expectedLevel ? `Level ${expectedLevel}` : "Belum ditentukan"
                }}
              </strong>
            </div>
          </div>
        </div>

        <p class="account-form__code-hint">
          <i class="bi bi-info-circle" aria-hidden="true"></i>
          {{ codeHint }}
        </p>

        <FormTextarea
          v-model="form.description"
          name="account-description"
          label="Deskripsi"
          placeholder="Keterangan tambahan akun..."
          :disabled="saving"
          :maxlength="1000"
          :error="fieldErrors.description"
        />

        <label class="account-form__checkbox">
          <input v-model="form.is_active" type="checkbox" :disabled="saving" />
          <span>Akun aktif</span>
        </label>

        <div class="account-form__actions">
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

      <div v-if="actionTarget" class="account-action__target">
        <strong>{{ actionTarget.name }}</strong>
        <span>{{ actionTarget.code }}</span>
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
              ? "Soft-delete"
              : actionType === "restore"
                ? "Pulihkan Akun"
                : "Hapus Permanen"
          }}
        </AppButton>
      </template>
    </AppModal>
  </section>
</template>

<style scoped>
.accounts-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.accounts-page__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.accounts-page__title {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.accounts-page__description {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.accounts-page__card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.accounts-page__tabs {
  display: flex;
  gap: 8px;
  padding: 12px 18px 0;
  border-bottom: 1px solid var(--color-border);
}

.accounts-page__tabs button {
  padding: 10px 12px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: var(--color-text-muted);
  cursor: pointer;
}

.accounts-page__tabs .accounts-page__tab--active {
  border-bottom-color: var(--color-primary);
  color: var(--color-primary);
  font-weight: 700;
}

.accounts-page__toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.accounts-page__search {
  width: min(100%, 380px);
}

.accounts-page__toolbar-actions,
.accounts-page__pagination,
.accounts-page__pagination-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.accounts-page__toolbar-actions,
.accounts-page__pagination {
  color: var(--color-text-muted);
  font-size: 12px;
}

.accounts-page__toolbar-actions select {
  min-width: 72px;
  padding: 8px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: inherit;
}

.accounts-page__pagination {
  justify-content: space-between;
  padding: 16px 18px;
  border-top: 1px solid var(--color-border);
}

.account-name {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.account-name small {
  color: var(--color-text-muted);
  font-size: 11px;
}

.account-balance,
.account-level {
  display: inline-flex;
  padding: 4px 8px;
  border-radius: 6px;
  background: var(--color-background);
  font-size: 11px;
  font-weight: 600;
}

.account-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.account-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.account-form__grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.account-form__derived {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
  padding: 12px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-background);
}

.account-form__derived-title {
  grid-column: 1 / -1;
  color: var(--color-text);
  font-size: 12px;
  font-weight: 700;
}

.account-form__derived div {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.account-form__derived small {
  color: var(--color-text-muted);
  font-size: 11px;
}

.account-form__derived strong {
  color: var(--color-text);
  font-size: 12px;
  overflow-wrap: anywhere;
}

.account-form__code-hint {
  display: flex;
  gap: 8px;
  margin: 0;
  color: var(--color-text-muted);
  font-size: 12px;
  line-height: 1.5;
}

.account-form__checkbox {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--color-text);
  font-size: 13px;
}

.account-form__checkbox input {
  accent-color: var(--color-primary);
}

.account-form__actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 6px;
}

.account-action__target {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: 16px;
  padding: 12px;
  border: 1px solid var(--color-border);
  border-radius: 8px;
}

.account-action__target span {
  color: var(--color-text-muted);
  font-size: 12px;
}

@media (max-width: 768px) {
  .accounts-page__header,
  .accounts-page__toolbar,
  .accounts-page__pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .accounts-page__search {
    width: 100%;
  }

  .accounts-page__toolbar-actions {
    flex-wrap: wrap;
  }

  .accounts-page__pagination-actions {
    justify-content: space-between;
    flex-wrap: wrap;
  }

  .account-form__grid {
    grid-template-columns: 1fr;
  }
}
</style>
