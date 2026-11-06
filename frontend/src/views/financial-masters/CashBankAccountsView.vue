<script setup>
import { computed, ref, watch } from "vue";

import cashBankAccountService from "../../services/api/cash-bank-account.service.js";
import { useCashBankAccounts } from "../../composables/financial-masters/cash-bank-accounts/useCashBankAccounts.js";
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
  cashBankAccounts,
  eligibleAccounts,
  assignedAccounts,
  search,
  page,
  perPage,
  showTrashed,
  pagination,
  loading,
  accountsLoading,
  errorMessage,
  accountsError,
  tableRows,
  firstItem,
  lastItem,
  loadCashBankAccounts,
  loadAssignedAccounts,
  refreshData,
  changePage,
  changePerPage,
  changeView,
} = useCashBankAccounts();

const canCreate = computed(() =>
  authStore.hasPermission("cash_bank_accounts.create"),
);
const canUpdate = computed(() =>
  authStore.hasPermission("cash_bank_accounts.update"),
);
const canDelete = computed(() =>
  authStore.hasPermission("cash_bank_accounts.delete"),
);
const canRestore = computed(() =>
  authStore.hasPermission("cash_bank_accounts.restore"),
);
const canForceDelete = computed(() =>
  authStore.hasPermission("cash_bank_accounts.force_delete"),
);

const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "code", label: "Kode", width: "120px" },
  { key: "name", label: "Nama Cash & Bank Account" },
  { key: "account_category", label: "Kategori", width: "110px" },
  { key: "account", label: "COA" },
  { key: "bank_name", label: "Bank", width: "150px" },
  { key: "is_active", label: "Status", width: "100px" },
  { key: "actions", label: "Aksi", width: "250px" },
];

const showFormModal = ref(false);
const editingCashBankAccount = ref(null);
const saving = ref(false);
const formError = ref("");
const fieldErrors = ref({});

const emptyForm = () => ({
  account_id: "",
  code: "",
  name: "",
  account_category: "cash",
  bank_name: "",
  account_number: "",
  account_holder: "",
  description: "",
  is_active: true,
});

const form = ref(emptyForm());

const accountOptions = computed(() => {
  const currentId = Number(editingCashBankAccount.value?.id ?? 0);

  return eligibleAccounts.value
    .filter((account) => {
      const assigned = assignedAccounts.value.find(
        (item) => Number(item.account_id) === Number(account.id),
      );

      return !assigned || Number(assigned.id) === currentId;
    })
    .map((account) => ({
      value: String(account.id),
      label: `${account.code} — ${account.name}`,
    }));
});

const showActionModal = ref(false);
const actionType = ref("");
const actionTarget = ref(null);
const actionLoading = ref(false);
const actionError = ref("");

watch(
  () => form.value.account_category,
  (category) => {
    if (category === "cash") {
      form.value.bank_name = "";
      form.value.account_number = "";
      form.value.account_holder = "";
      fieldErrors.value = {
        ...fieldErrors.value,
        bank_name: undefined,
        account_number: undefined,
        account_holder: undefined,
      };
    }
  },
);

function openCreate() {
  if (!canCreate.value || showTrashed.value) return;

  editingCashBankAccount.value = null;
  form.value = emptyForm();
  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}

function openEdit(item) {
  if (!canUpdate.value || showTrashed.value) return;

  editingCashBankAccount.value = item;
  form.value = {
    account_id: String(item.account_id ?? ""),
    code: item.code ?? "",
    name: item.name ?? "",
    account_category: item.account_category ?? "cash",
    bank_name: item.bank_name ?? "",
    account_number: item.account_number ?? "",
    account_holder: item.account_holder ?? "",
    description: item.description ?? "",
    is_active: Boolean(item.is_active),
  };

  formError.value = "";
  fieldErrors.value = {};
  showFormModal.value = true;
}

function validateForm() {
  const errors = {};
  const code = form.value.code.trim();
  const name = form.value.name.trim();

  if (!form.value.account_id) {
    errors.account_id = "COA wajib dipilih.";
  }

  if (!code) {
    errors.code = "Kode Cash & Bank wajib diisi.";
  } else if (code.length > 30) {
    errors.code = "Kode Cash & Bank maksimal 30 karakter.";
  }

  if (!name) {
    errors.name = "Nama Cash & Bank wajib diisi.";
  } else if (name.length > 150) {
    errors.name = "Nama Cash & Bank maksimal 150 karakter.";
  }

  if (!["cash", "bank"].includes(form.value.account_category)) {
    errors.account_category = "Kategori harus Cash atau Bank.";
  }

  if (form.value.account_category === "bank") {
    if (!form.value.bank_name.trim()) {
      errors.bank_name = "Nama bank wajib diisi untuk kategori Bank.";
    } else if (form.value.bank_name.trim().length > 100) {
      errors.bank_name = "Nama bank maksimal 100 karakter.";
    }

    if (!form.value.account_number.trim()) {
      errors.account_number = "Nomor rekening wajib diisi untuk kategori Bank.";
    } else if (form.value.account_number.trim().length > 50) {
      errors.account_number = "Nomor rekening maksimal 50 karakter.";
    }
  }

  if (form.value.account_holder.trim().length > 150) {
    errors.account_holder = "Nama pemilik rekening maksimal 150 karakter.";
  }

  return errors;
}

async function saveCashBankAccount() {
  if (saving.value) return;
  if (editingCashBankAccount.value && !canUpdate.value) return;
  if (!editingCashBankAccount.value && !canCreate.value) return;

  formError.value = "";
  fieldErrors.value = {};

  const clientErrors = validateForm();

  if (Object.keys(clientErrors).length) {
    fieldErrors.value = clientErrors;
    formError.value = "Periksa kembali data Cash & Bank Account yang dimasukkan.";
    return;
  }

  const isBank = form.value.account_category === "bank";
  const payload = {
    account_id: Number(form.value.account_id),
    code: form.value.code.trim().toUpperCase(),
    name: form.value.name.trim(),
    account_category: form.value.account_category,
    bank_name: isBank ? form.value.bank_name.trim() : null,
    account_number: isBank ? form.value.account_number.trim() : null,
    account_holder: isBank ? (form.value.account_holder.trim() || null) : null,
    description: form.value.description.trim() || null,
    is_active: Boolean(form.value.is_active),
  };

  saving.value = true;

  try {
    if (editingCashBankAccount.value) {
      await cashBankAccountService.updateCashBankAccount(
        editingCashBankAccount.value.id,
        payload,
      );
    } else {
      await cashBankAccountService.createCashBankAccount(payload);
    }

    showFormModal.value = false;
    await refreshData();
  } catch (error) {
    fieldErrors.value = getApiFieldErrors(error);
    formError.value = getApiErrorMessage(
      error,
      "Cash & Bank Account gagal disimpan. Periksa kembali data yang dimasukkan.",
    );
  } finally {
    saving.value = false;
  }
}

function openAction(type, item) {
  if (!item) return;

  if (type === "delete" && (!canDelete.value || showTrashed.value)) return;
  if (type === "restore" && (!canRestore.value || !showTrashed.value)) return;
  if (
    type === "forceDelete" &&
    (!canForceDelete.value || !showTrashed.value)
  ) return;

  actionType.value = type;
  actionTarget.value = item;
  actionError.value = "";
  showActionModal.value = true;
}

async function confirmAction() {
  if (!actionTarget.value || actionLoading.value) return;

  const item = actionTarget.value;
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
      await cashBankAccountService.deleteCashBankAccount(item.id);
    } else if (actionType.value === "restore") {
      await cashBankAccountService.restoreCashBankAccount(item.id);
    } else if (actionType.value === "forceDelete") {
      await cashBankAccountService.forceDeleteCashBankAccount(item.id);
    }

    showActionModal.value = false;
    actionTarget.value = null;

    if (cashBankAccounts.value.length === 1 && page.value > 1) {
      page.value -= 1;
    }

    await refreshData();
  } catch (error) {
    actionError.value = getApiErrorMessage(
      error,
      "Operasi Cash & Bank Account gagal dilakukan.",
    );
  } finally {
    actionLoading.value = false;
  }
}

const actionTitle = computed(
  () =>
    ({
      delete: "Soft Delete Cash & Bank Account",
      restore: "Pulihkan Cash & Bank Account",
      forceDelete: "Hapus Permanen Cash & Bank Account",
    })[actionType.value] ?? "Konfirmasi",
);

const actionDescription = computed(
  () =>
    ({
      delete:
        "Data akan dipindahkan ke daftar terhapus. COA yang terhubung tetap dianggap digunakan sampai data dihapus permanen.",
      restore:
        "Data Cash & Bank Account akan dikembalikan ke daftar aktif.",
      forceDelete:
        "Data akan dihapus permanen dan tidak dapat dipulihkan. COA yang terhubung dapat digunakan kembali setelah penghapusan berhasil.",
    })[actionType.value] ?? "",
);

function switchView(trashed) {
  changeView(trashed);
}
</script>

<template>
  <section class="cash-bank-page">
    <header class="cash-bank-page__header">
      <div>
        <h1 class="cash-bank-page__title">Cash &amp; Bank Account</h1>
        <p class="cash-bank-page__description">
          Kelola akun kas dan rekening bank yang terhubung dengan Chart of Accounts
          pada {{ env.appName }}.
        </p>
      </div>

      <AppButton
        v-if="canCreate && !showTrashed"
        icon="plus-lg"
        :disabled="loading || accountsLoading"
        @click="openCreate"
      >
        Tambah Cash &amp; Bank
      </AppButton>
    </header>

    <AppAlert
      v-if="errorMessage"
      type="error"
      title="Data Cash &amp; Bank gagal dimuat"
      dismissible
      @close="errorMessage = ''"
    >
      {{ errorMessage }}
    </AppAlert>

    <AppAlert
      v-if="accountsError"
      type="error"
      title="Pilihan COA tidak tersedia"
      :message="accountsError"
      dismissible
      @close="accountsError = ''"
    />

    <div class="cash-bank-page__card">
      <div class="cash-bank-page__tabs">
        <button
          type="button"
          :class="{ 'cash-bank-page__tab--active': !showTrashed }"
          :disabled="loading"
          @click="switchView(false)"
        >
          Cash &amp; Bank Aktif
        </button>

        <button
          type="button"
          :class="{ 'cash-bank-page__tab--active': showTrashed }"
          :disabled="loading"
          @click="switchView(true)"
        >
          Cash &amp; Bank Terhapus
        </button>
      </div>

      <div class="cash-bank-page__toolbar">
        <div class="cash-bank-page__search">
          <FormInput
            v-model="search"
            name="cash-bank-search"
            placeholder="Cari kode, nama, bank, atau nomor rekening..."
          />
        </div>

        <div class="cash-bank-page__toolbar-actions">
          <label for="cash-bank-per-page">Per halaman</label>
          <select
            id="cash-bank-per-page"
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
        empty-title="Cash &amp; Bank Account tidak ditemukan"
        :empty-message="
          showTrashed
            ? 'Tidak ada Cash & Bank Account terhapus yang sesuai.'
            : 'Coba gunakan kata kunci pencarian lain.'
        "
      >
        <template #cell-account_category="{ row }">
          <span class="cash-bank-category">
            {{ row.account_category === "bank" ? "Bank" : "Cash" }}
          </span>
        </template>

        <template #cell-account="{ row }">
          <div class="cash-bank-account-info">
            <strong>{{ row.account?.code ?? "—" }}</strong>
            <span>{{ row.account?.name ?? "COA tidak tersedia" }}</span>
          </div>
        </template>

        <template #cell-bank_name="{ row }">
          <div v-if="row.account_category === 'bank'" class="cash-bank-account-info">
            <strong>{{ row.bank_name || "—" }}</strong>
            <span>{{ row.account_number || "—" }}</span>
          </div>
          <span v-else>—</span>
        </template>

        <template #cell-is_active="{ row }">
          <span
            class="cash-bank-status"
            :class="
              row.is_active
                ? 'cash-bank-status--active'
                : 'cash-bank-status--inactive'
            "
          >
            {{ row.is_active ? "Aktif" : "Nonaktif" }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <div class="cash-bank-actions">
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

      <footer class="cash-bank-page__pagination">
        <span>
          Menampilkan {{ firstItem }}–{{ lastItem }} dari
          {{ pagination.total }} akun
        </span>

        <div class="cash-bank-page__pagination-actions">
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
      :title="
        editingCashBankAccount
          ? 'Edit Cash & Bank Account'
          : 'Tambah Cash & Bank Account'
      "
      size="lg"
      :close-on-overlay="!saving"
    >
      <AppAlert
        v-if="formError"
        type="error"
        title="Gagal menyimpan Cash &amp; Bank Account"
        :message="formError"
      />

      <form class="cash-bank-form" @submit.prevent="saveCashBankAccount">
        <FormSelect
          v-model="form.account_id"
          name="cash-bank-account-id"
          label="COA (Posting Account)"
          :options="accountOptions"
          placeholder="Pilih COA Asset Level 4..."
          :disabled="saving || accountsLoading"
          :error="fieldErrors.account_id"
          required
          hint="Hanya akun Asset aktif Level 4 yang dapat dipilih. COA yang sudah digunakan tidak ditampilkan."
        />

        <div class="cash-bank-form__grid">
          <FormInput
            v-model="form.code"
            name="cash-bank-code"
            label="Kode Cash &amp; Bank"
            placeholder="Contoh: CASH-001"
            :disabled="saving"
            :error="fieldErrors.code"
            :maxlength="30"
            required
          />

          <FormInput
            v-model="form.name"
            name="cash-bank-name"
            label="Nama Cash &amp; Bank"
            placeholder="Contoh: Kas Besar"
            :disabled="saving"
            :error="fieldErrors.name"
            :maxlength="150"
            required
          />

          <FormSelect
            v-model="form.account_category"
            name="cash-bank-category"
            label="Kategori"
            :options="[
              { value: 'cash', label: 'Cash' },
              { value: 'bank', label: 'Bank' },
            ]"
            :disabled="saving"
            :error="fieldErrors.account_category"
            required
          />

          <FormInput
            v-if="form.account_category === 'bank'"
            v-model="form.bank_name"
            name="cash-bank-bank-name"
            label="Nama Bank"
            placeholder="Contoh: Bank BCA"
            :disabled="saving"
            :error="fieldErrors.bank_name"
            :maxlength="100"
            required
          />

          <FormInput
            v-if="form.account_category === 'bank'"
            v-model="form.account_number"
            name="cash-bank-account-number"
            label="Nomor Rekening"
            placeholder="Masukkan nomor rekening"
            :disabled="saving"
            :error="fieldErrors.account_number"
            :maxlength="50"
            required
          />

          <FormInput
            v-if="form.account_category === 'bank'"
            v-model="form.account_holder"
            name="cash-bank-account-holder"
            label="Nama Pemilik Rekening"
            placeholder="Contoh: PT AJP"
            :disabled="saving"
            :error="fieldErrors.account_holder"
            :maxlength="150"
          />
        </div>

        <FormTextarea
          v-model="form.description"
          name="cash-bank-description"
          label="Deskripsi"
          placeholder="Keterangan tambahan..."
          :disabled="saving"
          :maxlength="1000"
          :error="fieldErrors.description"
        />

        <label class="cash-bank-form__checkbox">
          <input v-model="form.is_active" type="checkbox" :disabled="saving" />
          <span>Cash &amp; Bank Account aktif</span>
        </label>

        <div class="cash-bank-form__actions">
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

      <div v-if="actionTarget" class="cash-bank-action__target">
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
              ? "Soft Delete"
              : actionType === "restore"
                ? "Pulihkan"
                : "Hapus Permanen"
          }}
        </AppButton>
      </template>
    </AppModal>
  </section>
</template>

<style scoped>
.cash-bank-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.cash-bank-page__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.cash-bank-page__title {
  margin: 0;
  color: var(--color-text);
  font-size: 24px;
  font-weight: 700;
}

.cash-bank-page__description {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 13px;
  line-height: 1.6;
}

.cash-bank-page__card {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.cash-bank-page__tabs {
  display: flex;
  gap: 8px;
  padding: 12px 18px 0;
  border-bottom: 1px solid var(--color-border);
}

.cash-bank-page__tabs button {
  padding: 10px 12px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: var(--color-text-muted);
  cursor: pointer;
}

.cash-bank-page__tabs .cash-bank-page__tab--active {
  border-bottom-color: var(--color-primary);
  color: var(--color-primary);
  font-weight: 700;
}

.cash-bank-page__toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px;
  border-bottom: 1px solid var(--color-border);
}

.cash-bank-page__search {
  width: min(100%, 420px);
}

.cash-bank-page__toolbar-actions,
.cash-bank-page__pagination,
.cash-bank-page__pagination-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.cash-bank-page__toolbar-actions,
.cash-bank-page__pagination {
  color: var(--color-text-muted);
  font-size: 12px;
}

.cash-bank-page__toolbar-actions select {
  min-width: 72px;
  padding: 8px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: inherit;
}

.cash-bank-page__pagination {
  justify-content: space-between;
  padding: 16px 18px;
  border-top: 1px solid var(--color-border);
}

.cash-bank-account-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.cash-bank-account-info span {
  color: var(--color-text-muted);
  font-size: 12px;
}

.cash-bank-category {
  display: inline-flex;
  padding: 4px 8px;
  border-radius: 6px;
  background: var(--color-background);
  color: var(--color-text);
  font-size: 11px;
  font-weight: 600;
}

.cash-bank-status {
  display: inline-flex;
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
}

.cash-bank-status--active {
  background: #e8f5e9;
  color: #237a37;
}

.cash-bank-status--inactive {
  background: #f1f1f1;
  color: #666;
}

.cash-bank-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.cash-bank-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.cash-bank-form__grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.cash-bank-form__checkbox {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--color-text);
  font-size: 13px;
}

.cash-bank-form__checkbox input {
  accent-color: var(--color-primary);
}

.cash-bank-form__actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 6px;
}

.cash-bank-action__target {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: 16px;
  padding: 12px;
  border: 1px solid var(--color-border);
  border-radius: 8px;
}

.cash-bank-action__target span {
  color: var(--color-text-muted);
  font-size: 12px;
}

@media (max-width: 768px) {
  .cash-bank-page__header,
  .cash-bank-page__toolbar,
  .cash-bank-page__pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .cash-bank-page__search {
    width: 100%;
  }

  .cash-bank-page__toolbar-actions {
    flex-wrap: wrap;
  }

  .cash-bank-page__pagination-actions {
    justify-content: space-between;
    flex-wrap: wrap;
  }

  .cash-bank-form__grid {
    grid-template-columns: 1fr;
  }
}
</style>
