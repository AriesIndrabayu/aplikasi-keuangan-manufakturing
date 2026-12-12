<script setup>
import { computed, reactive, ref, watch } from "vue";

import FormSelect from "../../components/forms/FormSelect.vue";
import FormInput from "../../components/forms/FormInput.vue";
import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import AppModal from "../../components/overlays/AppModal.vue";

import { useAuthStore } from "../../stores/auth.store";
import { useApPayments } from "../../composables/account-payable/useApPayments";

const authStore = useAuthStore();

const {
  payments,
  candidateBills,
  selectedPayment,
  filters,
  currentPage,
  perPage,
  loading,
  masterLoading,
  detailLoading,
  submitting,
  deleting,
  posting,
  allocationSubmitting,
  allocationDeleting,
  errorMessage,
  masterErrorMessage,
  detailErrorMessage,
  allocationErrorMessage,
  paginatedPayments,
  totalItems,
  totalPages,
  firstItem,
  lastItem,
  vendorOptions,
  accountOptions,
  getVendorName,
  allocatedTotal,
  paymentAmount,
  remainingAmount,
  allocationProgress,
  canPostSelectedPayment,
  availableBills,
  fetchPayments,
  fetchMasterData,
  refreshPayments,
  fetchPaymentDetail,
  fetchCandidateBills,
  clearSelection,
  createPayment,
  updatePayment,
  deletePayment,
  postPayment,
  createAllocation,
  updateAllocation,
  deleteAllocation,
  resetFilters,
  setPage,
  setPerPage,
} = useApPayments();

// =========================================================
// PERMISSIONS
// =========================================================

const canCreate = computed(() =>
  authStore.hasPermission("ap_payments.create"),
);

const canUpdate = computed(() =>
  authStore.hasPermission("ap_payments.update"),
);

const canDelete = computed(() =>
  authStore.hasPermission("ap_payments.delete"),
);

const canPost = computed(() =>
  authStore.hasPermission("ap_payments.post"),
);

// =========================================================
// FORM STATE
// =========================================================

const formModal = ref(false);
const detailModal = ref(false);
const actionModal = ref(false);
const allocationModal = ref(false);

const formMode = ref("create");
const formErrors = ref({});
const editingPaymentId = ref(null);

const paymentForm = reactive({
  payment_number: "",
  vendor_id: "",
  payment_date: new Date().toISOString().slice(0, 10),
  amount: "",
  cash_bank_account_id: "",
  payment_method: "",
  reference_number: "",
  notes: "",
});

const allocationForm = reactive({
  ap_bill_id: "",
  allocated_amount: "",
});

const allocationMode = ref("create");
const editingAllocationId = ref(null);

const actionType = ref("");
const actionTarget = ref(null);

// =========================================================
// TABLE
// =========================================================

const columns = [
  { key: "number", label: "No.", width: "60px" },
  { key: "payment_number", label: "Nomor Pembayaran" },
  { key: "vendor_name", label: "Supplier" },
  { key: "payment_date", label: "Tanggal" },
  { key: "amount", label: "Jumlah Pembayaran" },
  { key: "status", label: "Status" },
  { key: "actions", label: "Aksi", width: "170px" },
];

// =========================================================
// OPTIONS
// =========================================================

const statusOptions = [
  { value: "draft", label: "Draft" },
  { value: "posted", label: "Posted" },
];

const paymentMethodOptions = [
  { value: "cash", label: "Tunai" },
  { value: "transfer", label: "Transfer" },
  { value: "giro", label: "Giro" },
  { value: "other", label: "Lainnya" },
];

const perPageOptions = [
  { value: 10, label: "10" },
  { value: 25, label: "25" },
  { value: 50, label: "50" },
];

const billOptions = computed(() =>
  availableBills.value.map((bill) => ({
    value: bill.id,
    label: `${bill.bill_number} - ${formatCurrency(bill.total_amount)}`,
  })),
);

// =========================================================
// FORMATTERS
// =========================================================

const formatCurrency = (value) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(Number(value) || 0);

const formatDate = (value) => {
  if (!value) return "-";

  const date = new Date(`${value}`.slice(0, 10) + "T00:00:00");

  if (Number.isNaN(date.getTime())) return value;

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(date);
};

const statusLabel = (status) => {
  const labels = {
    draft: "Draft",
    posted: "Posted",
    void: "Void",
  };

  return labels[status] || status || "-";
};

const statusClass = (status) => ({
  "payment-status--draft": status === "draft",
  "payment-status--posted": status === "posted",
  "payment-status--void": status === "void",
});

const getBillNumber = (allocation) =>
  allocation?.bill?.bill_number ||
  allocation?.bill?.number ||
  `Tagihan #${allocation?.ap_bill_id ?? "-"}`;

const getAccountName = (payment) =>
  payment?.cash_bank_account?.name ||
  payment?.cash_bank_account?.account_name ||
  "-";

// =========================================================
// FORM HELPERS
// =========================================================

const resetPaymentForm = () => {
  Object.assign(paymentForm, {
    payment_number: "",
    vendor_id: "",
    payment_date: new Date().toISOString().slice(0, 10),
    amount: "",
    cash_bank_account_id: "",
    payment_method: "",
    reference_number: "",
    notes: "",
  });

  formErrors.value = {};
};

const openCreateModal = () => {
  resetPaymentForm();
  formMode.value = "create";
  formModal.value = true;
};

const openEditModal = (payment) => {
  if (payment.status !== "draft" || !canUpdate.value) return;

  editingPaymentId.value = payment.id;

  resetPaymentForm();

  formMode.value = "edit";

  Object.assign(paymentForm, {
    payment_number: payment.payment_number || "",
    vendor_id: payment.vendor_id || "",
    payment_date: payment.payment_date || "",
    amount: payment.amount ?? "",
    cash_bank_account_id: payment.cash_bank_account_id || "",
    payment_method: payment.payment_method || "",
    reference_number: payment.reference_number || "",
    notes: payment.notes || "",
  });

  formModal.value = true;
};

const validatePaymentForm = () => {
  const errors = {};

  if (formMode.value === "create" && !paymentForm.payment_number.trim()) {
    errors.payment_number = "Nomor pembayaran wajib diisi.";
  }

  if (!paymentForm.vendor_id) {
    errors.vendor_id = "Supplier wajib dipilih.";
  }

  if (!paymentForm.payment_date) {
    errors.payment_date = "Tanggal pembayaran wajib diisi.";
  }

  if (!paymentForm.amount || Number(paymentForm.amount) <= 0) {
    errors.amount = "Jumlah pembayaran harus lebih besar dari nol.";
  }

  if (!paymentForm.cash_bank_account_id) {
    errors.cash_bank_account_id = "Rekening kas/bank wajib dipilih.";
  }

  formErrors.value = errors;

  return Object.keys(errors).length === 0;
};

const handlePaymentSubmit = async () => {
  if (!validatePaymentForm()) return;

  const payload = {
    vendor_id: Number(paymentForm.vendor_id),
    payment_date: paymentForm.payment_date,
    amount: Number(paymentForm.amount),
    cash_bank_account_id: Number(paymentForm.cash_bank_account_id),
    payment_method: paymentForm.payment_method || null,
    reference_number: paymentForm.reference_number || null,
    notes: paymentForm.notes || null,
  };

  try {
    if (formMode.value === "create") {
      await createPayment({
        ...payload,
        payment_number: paymentForm.payment_number.trim(),
      });
    } else {
      await updatePayment(editingPaymentId.value, payload);
    }

    formModal.value = false;
    resetPaymentForm();
  } catch {
    // Pesan kesalahan ditangani oleh composable.
  }
};

// =========================================================
// DETAIL
// =========================================================

const openDetailModal = async (payment) => {
  clearSelection();
  detailModal.value = true;

  const result = await fetchPaymentDetail(payment.id);

  if (result?.vendor_id) {
    await fetchCandidateBills(result.vendor_id);
  }
};

const closeDetailModal = () => {
  detailModal.value = false;
  allocationModal.value = false;
  clearSelection();
};

// =========================================================
// ALLOCATION
// =========================================================

const resetAllocationForm = () => {
  Object.assign(allocationForm, {
    ap_bill_id: "",
    allocated_amount: "",
  });

  editingAllocationId.value = null;
  allocationMode.value = "create";
};

const openCreateAllocation = async () => {
  if (!selectedPayment.value || selectedPayment.value.status !== "draft") {
    return;
  }

  resetAllocationForm();

  await fetchCandidateBills(selectedPayment.value.vendor_id);

  allocationMode.value = "create";
  allocationModal.value = true;
};

const openEditAllocation = (allocation) => {
  if (!selectedPayment.value || selectedPayment.value.status !== "draft") {
    return;
  }

  resetAllocationForm();

  allocationMode.value = "edit";
  editingAllocationId.value = allocation.id;
  allocationForm.allocated_amount = allocation.allocated_amount;

  allocationModal.value = true;
};

const handleAllocationSubmit = async () => {
  if (!selectedPayment.value) return;

  const amount = Number(allocationForm.allocated_amount);

  if (!Number.isFinite(amount) || amount <= 0) {
    allocationErrorMessage.value =
      "Jumlah alokasi harus lebih besar dari nol.";
    return;
  }

  try {
    if (allocationMode.value === "create") {
      if (!allocationForm.ap_bill_id) {
        allocationErrorMessage.value = "Tagihan wajib dipilih.";
        return;
      }

      await createAllocation(selectedPayment.value.id, {
        bill_id: Number(allocationForm.ap_bill_id),
        allocated_amount: amount,
      });
    } else {
      await updateAllocation(
        selectedPayment.value.id,
        editingAllocationId.value,
        {
          allocated_amount: amount,
        },
      );
    }

    allocationModal.value = false;
    resetAllocationForm();
  } catch {
    // Pesan kesalahan ditangani oleh composable.
  }
};

// =========================================================
// ACTION CONFIRMATION
// =========================================================

const openPaymentAction = (type, payment) => {
  actionType.value = type;
  actionTarget.value = payment;
  actionModal.value = true;
};

const openAllocationDelete = (allocation) => {
  actionType.value = "delete-allocation";
  actionTarget.value = allocation;
  actionModal.value = true;
};

const actionTitle = computed(() => {
  const titles = {
    post: "Konfirmasi Posting Pembayaran",
    delete: "Konfirmasi Hapus Pembayaran",
    "delete-allocation": "Konfirmasi Hapus Alokasi",
  };

  return titles[actionType.value] || "Konfirmasi";
});

const actionMessage = computed(() => {
  if (actionType.value === "post") {
    return `Apakah Anda yakin ingin melakukan posting pembayaran ${actionTarget.value?.payment_number}? Pastikan seluruh alokasi sudah sesuai dengan jumlah pembayaran.`;
  }

  if (actionType.value === "delete") {
    return `Apakah Anda yakin ingin menghapus pembayaran ${actionTarget.value?.payment_number}?`;
  }

  if (actionType.value === "delete-allocation") {
    return `Apakah Anda yakin ingin menghapus alokasi ${getBillNumber(actionTarget.value)}?`;
  }

  return "";
});

const actionLoading = computed(() => {
  if (actionType.value === "post") return posting.value;
  if (actionType.value === "delete") return deleting.value;

  return allocationDeleting.value;
});

const executeAction = async () => {
  const currentAction = actionType.value;
  const target = actionTarget.value;

  try {
    if (currentAction === "post") {
      await postPayment(target.id);
    } else if (currentAction === "delete") {
      await deletePayment(target.id);

      if (selectedPayment.value === null) {
        detailModal.value = false;
      }
    } else if (currentAction === "delete-allocation") {
      await deleteAllocation(
        selectedPayment.value.id,
        target.id,
      );
    }

    actionModal.value = false;
    actionTarget.value = null;
    actionType.value = "";
  } catch {
    // Pesan kesalahan ditangani oleh composable.
  }
};

// =========================================================
// FILTER & PAGINATION
// =========================================================

const handleResetFilters = () => {
  resetFilters();
};

const handlePageChange = (page) => {
  setPage(page);
};

const handlePerPageChange = (value) => {
  setPerPage(value);
};

watch(
  () => paymentForm.vendor_id,
  async (vendorId, previousVendorId) => {
    if (
      formModal.value &&
      formMode.value === "create" &&
      vendorId &&
      vendorId !== previousVendorId
    ) {
      // Vendor dipilih saat membuat pembayaran.
      // Daftar tagihan dimuat saat detail pembayaran dibuka.
    }
  },
);

const isDraft = computed(
  () => selectedPayment.value?.status === "draft",
);

const showAllocationForm = computed(
  () => isDraft.value && canUpdate.value,
);

const showPostAction = computed(
  () =>
    selectedPayment.value?.status === "draft" &&
    canPost.value,
);

const allocationDifference = computed(
  () => paymentAmount.value - allocatedTotal.value,
);

const allocationDifferenceLabel = computed(() => {
  if (allocationDifference.value > 0) {
    return `Kurang dialokasikan ${formatCurrency(allocationDifference.value)}`;
  }

  if (allocationDifference.value < 0) {
    return `Kelebihan alokasi ${formatCurrency(Math.abs(allocationDifference.value))}`;
  }

  return "Alokasi sudah sesuai dengan jumlah pembayaran.";
});
</script>

<template>
  <div class="payment-page">
    <!-- HEADER -->
    <div class="payment-page__header">
      <div>
        <h1 class="payment-page__title">Pembayaran Supplier</h1>
        <p class="payment-page__subtitle">
          Kelola pembayaran hutang kepada supplier dan alokasi tagihan.
        </p>
      </div>

      <div class="payment-page__header-actions">
        <AppButton
          variant="secondary"
          icon="arrow-clockwise"
          :loading="loading || masterLoading"
          @click="refreshPayments"
        >
          Refresh
        </AppButton>

        <AppButton
          v-if="canCreate"
          variant="primary"
          icon="plus-lg"
          @click="openCreateModal"
        >
          Tambah Pembayaran
        </AppButton>
      </div>
    </div>

    <!-- ALERT -->
    <AppAlert
      v-if="errorMessage"
      type="danger"
      title="Gagal memproses pembayaran"
      :message="errorMessage"
    />

    <AppAlert
      v-if="masterErrorMessage"
      type="warning"
      title="Master data tidak tersedia"
      :message="masterErrorMessage"
    />

    <!-- FILTER -->
    <section class="payment-card">
      <div class="payment-card__header">
        <div>
          <h2 class="payment-card__title">Filter Pembayaran</h2>
          <p class="payment-card__description">
            Gunakan filter untuk menemukan transaksi pembayaran.
          </p>
        </div>

        <AppButton
          variant="outline"
          size="sm"
          icon="arrow-counterclockwise"
          @click="handleResetFilters"
        >
          Reset Filter
        </AppButton>
      </div>

      <div class="payment-filter-grid">
        <FormInput
          v-model="filters.search"
          name="search"
          label="Pencarian"
          placeholder="Nomor pembayaran, supplier, referensi..."
        />

        <FormSelect
          v-model="filters.status"
          name="status"
          label="Status"
          :options="statusOptions"
          placeholder="Semua status"
        />

        <FormSelect
          v-model="filters.vendor"
          name="vendor"
          label="Supplier"
          :options="vendorOptions"
          placeholder="Semua supplier"
        />

        <FormInput
          v-model="filters.dateFrom"
          name="date_from"
          label="Tanggal Dari"
          type="date"
        />

        <FormInput
          v-model="filters.dateTo"
          name="date_to"
          label="Tanggal Sampai"
          type="date"
        />
      </div>
    </section>

    <!-- PAYMENT LIST -->
    <section class="payment-card">
      <div class="payment-card__header">
        <div>
          <h2 class="payment-card__title">Daftar Pembayaran</h2>
          <p class="payment-card__description">
            Total {{ totalItems }} transaksi pembayaran.
          </p>
        </div>
      </div>

      <DataTable
        :columns="columns"
        :rows="paginatedPayments"
        :loading="loading"
        empty-title="Belum ada pembayaran"
        empty-message="Data pembayaran supplier belum tersedia."
      >
        <template #cell-number="{ row }">
          <span class="payment-table__number">
            {{ paginatedPayments.indexOf(row) + firstItem }}
          </span>
        </template>

        <template #cell-payment_number="{ row }">
          <button
            type="button"
            class="payment-link"
            @click="openDetailModal(row)"
          >
            {{ row.payment_number }}
          </button>
          <small
            v-if="row.reference_number"
            class="payment-table__secondary"
          >
            Ref: {{ row.reference_number }}
          </small>
        </template>

        <template #cell-vendor_name="{ row }">
          {{ getVendorName(row) }}
        </template>

        <template #cell-payment_date="{ row }">
          {{ formatDate(row.payment_date) }}
        </template>

        <template #cell-amount="{ row }">
          <span class="payment-table__amount">
            {{ formatCurrency(row.amount) }}
          </span>
        </template>

        <template #cell-status="{ row }">
          <span
            class="payment-status"
            :class="statusClass(row.status)"
          >
            {{ statusLabel(row.status) }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <div class="payment-table__actions">
            <AppButton
              variant="outline"
              size="sm"
              icon="eye"
              title="Detail"
              @click="openDetailModal(row)"
            />

            <AppButton
              v-if="row.status === 'draft' && canUpdate"
              variant="outline"
              size="sm"
              icon="pencil"
              title="Edit"
              @click="openEditModal(row)"
            />

            <AppButton
              v-if="row.status === 'draft' && canPost"
              variant="success"
              size="sm"
              icon="check-circle"
              title="Posting"
              @click="openPaymentAction('post', row)"
            />

            <AppButton
              v-if="row.status === 'draft' && canDelete"
              variant="danger"
              size="sm"
              icon="trash"
              title="Hapus"
              @click="openPaymentAction('delete', row)"
            />
          </div>
        </template>
      </DataTable>

      <!-- PAGINATION -->
      <div class="payment-pagination">
        <div class="payment-pagination__info">
          Menampilkan {{ firstItem }}–{{ lastItem }}
          dari {{ totalItems }} data
        </div>

        <div class="payment-pagination__controls">
          <label class="payment-pagination__per-page">
            Baris:

            <select
              :value="perPage"
              @change="handlePerPageChange(Number($event.target.value))"
            >
              <option
                v-for="option in perPageOptions"
                :key="option.value"
                :value="option.value"
              >
                {{ option.label }}
              </option>
            </select>
          </label>

          <AppButton
            variant="outline"
            size="sm"
            icon="chevron-left"
            :disabled="currentPage <= 1"
            @click="handlePageChange(currentPage - 1)"
          />

          <span class="payment-pagination__page">
            {{ currentPage }} / {{ totalPages }}
          </span>

          <AppButton
            variant="outline"
            size="sm"
            icon="chevron-right"
            :disabled="currentPage >= totalPages"
            @click="handlePageChange(currentPage + 1)"
          />
        </div>
      </div>
    </section>

    <!-- CREATE / EDIT MODAL -->
    <AppModal
      v-model="formModal"
      :title="
        formMode === 'create'
          ? 'Tambah Pembayaran Supplier'
          : 'Edit Pembayaran Supplier'
      "
      size="lg"
      :close-on-overlay="false"
    >
      <form
        class="payment-form"
        @submit.prevent="handlePaymentSubmit"
      >
        <div class="payment-form__grid">
          <FormInput
            v-if="formMode === 'create'"
            v-model="paymentForm.payment_number"
            name="payment_number"
            label="Nomor Pembayaran"
            placeholder="Contoh: APP-2026-0001"
            :error="formErrors.payment_number"
            required
          />

          <FormInput
            v-else
            :model-value="paymentForm.payment_number"
            name="payment_number"
            label="Nomor Pembayaran"
            disabled
          />

          <FormSelect
            v-model="paymentForm.vendor_id"
            name="vendor_id"
            label="Supplier"
            :options="vendorOptions"
            placeholder="Pilih supplier"
            :disabled="formMode === 'edit'"
            :error="formErrors.vendor_id"
            required
          />

          <FormInput
            v-model="paymentForm.payment_date"
            name="payment_date"
            label="Tanggal Pembayaran"
            type="date"
            :error="formErrors.payment_date"
            required
          />

          <FormInput
            v-model="paymentForm.amount"
            name="amount"
            label="Jumlah Pembayaran"
            type="number"
            min="0.01"
            step="0.01"
            placeholder="Masukkan jumlah pembayaran"
            :error="formErrors.amount"
            required
          />

          <FormSelect
            v-model="paymentForm.cash_bank_account_id"
            name="cash_bank_account_id"
            label="Rekening Kas/Bank"
            :options="accountOptions"
            placeholder="Pilih rekening kas/bank"
            :error="formErrors.cash_bank_account_id"
            required
          />

          <FormSelect
            v-model="paymentForm.payment_method"
            name="payment_method"
            label="Metode Pembayaran"
            :options="paymentMethodOptions"
            placeholder="Pilih metode pembayaran"
          />

          <FormInput
            v-model="paymentForm.reference_number"
            name="reference_number"
            label="Nomor Referensi"
            placeholder="Nomor transfer / bukti pembayaran"
          />
        </div>

        <FormInput
          v-model="paymentForm.notes"
          name="notes"
          label="Catatan"
          placeholder="Catatan pembayaran (opsional)"
        />
      </form>

      <template #footer>
        <AppButton
          variant="outline"
          @click="formModal = false"
        >
          Batal
        </AppButton>

        <AppButton
          variant="primary"
          :loading="submitting"
          @click="handlePaymentSubmit"
        >
          {{ formMode === "create" ? "Simpan Pembayaran" : "Simpan Perubahan" }}
        </AppButton>
      </template>
    </AppModal>

    <!-- DETAIL MODAL -->
    <AppModal
      v-model="detailModal"
      title="Detail Pembayaran Supplier"
      size="lg"
      :close-on-overlay="false"
    >
      <div
        v-if="detailLoading"
        class="payment-loading"
      >
        Memuat detail pembayaran...
      </div>

      <template v-else-if="selectedPayment">
        <AppAlert
          v-if="detailErrorMessage"
          type="danger"
          title="Gagal memuat detail"
          :message="detailErrorMessage"
        />

        <AppAlert
          v-if="allocationErrorMessage"
          type="danger"
          title="Kesalahan alokasi"
          :message="allocationErrorMessage"
        />

        <div class="payment-detail">
          <div class="payment-detail__header">
            <div>
              <span class="payment-detail__label">Nomor Pembayaran</span>
              <h3>{{ selectedPayment.payment_number }}</h3>
            </div>

            <span
              class="payment-status"
              :class="statusClass(selectedPayment.status)"
            >
              {{ statusLabel(selectedPayment.status) }}
            </span>
          </div>

          <div class="payment-detail__grid">
            <div>
              <span class="payment-detail__label">Supplier</span>
              <strong>{{ getVendorName(selectedPayment) }}</strong>
            </div>

            <div>
              <span class="payment-detail__label">Tanggal Pembayaran</span>
              <strong>{{ formatDate(selectedPayment.payment_date) }}</strong>
            </div>

            <div>
              <span class="payment-detail__label">Rekening Kas/Bank</span>
              <strong>{{ getAccountName(selectedPayment) }}</strong>
            </div>

            <div>
              <span class="payment-detail__label">Metode Pembayaran</span>
              <strong>{{ selectedPayment.payment_method || "-" }}</strong>
            </div>

            <div>
              <span class="payment-detail__label">Nomor Referensi</span>
              <strong>{{ selectedPayment.reference_number || "-" }}</strong>
            </div>

            <div>
              <span class="payment-detail__label">Jumlah Pembayaran</span>
              <strong class="payment-detail__amount">
                {{ formatCurrency(selectedPayment.amount) }}
              </strong>
            </div>

            <div class="payment-detail__full">
              <span class="payment-detail__label">Catatan</span>
              <strong>{{ selectedPayment.notes || "-" }}</strong>
            </div>
          </div>

          <!-- ALLOCATION SUMMARY -->
          <section class="payment-allocation">
            <div class="payment-allocation__header">
              <div>
                <h3>Alokasi Tagihan</h3>
                <p>
                  Alokasi pembayaran terhadap tagihan supplier.
                </p>
              </div>

              <AppButton
                v-if="showAllocationForm"
                variant="primary"
                size="sm"
                icon="plus-lg"
                @click="openCreateAllocation"
              >
                Tambah Alokasi
              </AppButton>
            </div>

            <div class="payment-allocation__summary">
              <div>
                <span>Total Pembayaran</span>
                <strong>{{ formatCurrency(paymentAmount) }}</strong>
              </div>

              <div>
                <span>Total Dialokasikan</span>
                <strong>{{ formatCurrency(allocatedTotal) }}</strong>
              </div>

              <div>
                <span>Sisa Pembayaran</span>
                <strong>{{ formatCurrency(remainingAmount) }}</strong>
              </div>
            </div>

            <div class="payment-progress">
              <div class="payment-progress__track">
                <div
                  class="payment-progress__value"
                  :style="{ width: `${allocationProgress}%` }"
                />
              </div>

              <div class="payment-progress__caption">
                <span>{{ allocationProgress.toFixed(1) }}% teralokasi</span>
                <span>{{ allocationDifferenceLabel }}</span>
              </div>
            </div>

            <div
              v-if="!selectedPayment.allocations?.length"
              class="payment-empty-allocation"
            >
              Belum ada alokasi tagihan untuk pembayaran ini.
            </div>

            <div
              v-else
              class="payment-allocation__table-wrapper"
            >
              <table class="payment-allocation__table">
                <thead>
                  <tr>
                    <th>Tagihan</th>
                    <th>Jumlah Alokasi</th>
                    <th v-if="showAllocationForm">Aksi</th>
                  </tr>
                </thead>

                <tbody>
                  <tr
                    v-for="allocation in selectedPayment.allocations"
                    :key="allocation.id"
                  >
                    <td>{{ getBillNumber(allocation) }}</td>

                    <td>
                      {{ formatCurrency(allocation.allocated_amount) }}
                    </td>

                    <td v-if="showAllocationForm">
                      <div class="payment-table__actions">
                        <AppButton
                          variant="outline"
                          size="sm"
                          icon="pencil"
                          title="Edit alokasi"
                          @click="openEditAllocation(allocation)"
                        />

                        <AppButton
                          variant="danger"
                          size="sm"
                          icon="trash"
                          title="Hapus alokasi"
                          @click="openAllocationDelete(allocation)"
                        />
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <AppAlert
              v-if="isDraft && !canPostSelectedPayment"
              type="warning"
              title="Pembayaran belum siap diposting"
              message="Pembayaran harus memiliki minimal satu alokasi dan total alokasi harus sama persis dengan jumlah pembayaran."
            />

            <AppAlert
              v-if="isDraft && canPostSelectedPayment"
              type="success"
              title="Alokasi sudah sesuai"
              message="Total alokasi sudah sama dengan jumlah pembayaran. Pembayaran dapat diposting."
            />
          </section>
        </div>
      </template>

      <template #footer>
        <AppButton
          variant="outline"
          @click="closeDetailModal"
        >
          Tutup
        </AppButton>

        <AppButton
          v-if="showPostAction && canPostSelectedPayment"
          variant="success"
          icon="check-circle"
          @click="openPaymentAction('post', selectedPayment)"
        >
          Posting Pembayaran
        </AppButton>
      </template>
    </AppModal>

    <!-- CREATE / EDIT ALLOCATION MODAL -->
    <AppModal
      v-model="allocationModal"
      :title="
        allocationMode === 'create'
          ? 'Tambah Alokasi Tagihan'
          : 'Edit Alokasi Tagihan'
      "
      size="sm"
      :close-on-overlay="false"
    >
      <div class="payment-form">
        <FormSelect
          v-if="allocationMode === 'create'"
          v-model="allocationForm.ap_bill_id"
          name="ap_bill_id"
          label="Tagihan Supplier"
          :options="billOptions"
          placeholder="Pilih tagihan"
          :disabled="allocationSubmitting"
        />

        <div
          v-else
          class="payment-form__readonly"
        >
          <span>Tagihan</span>
          <strong>
            {{
              getBillNumber(
                selectedPayment?.allocations?.find(
                  (item) => item.id === editingAllocationId,
                ),
              )
            }}
          </strong>
        </div>

        <FormInput
          v-model="allocationForm.allocated_amount"
          name="allocated_amount"
          label="Jumlah Alokasi"
          type="number"
          min="0.01"
          step="0.01"
          placeholder="Masukkan jumlah alokasi"
          :disabled="allocationSubmitting"
        />

        <p class="payment-form__hint">
          Sisa pembayaran saat ini:
          <strong>{{ formatCurrency(remainingAmount) }}</strong>
        </p>
      </div>

      <template #footer>
        <AppButton
          variant="outline"
          @click="allocationModal = false"
        >
          Batal
        </AppButton>

        <AppButton
          variant="primary"
          :loading="allocationSubmitting"
          @click="handleAllocationSubmit"
        >
          Simpan Alokasi
        </AppButton>
      </template>
    </AppModal>

    <!-- ACTION CONFIRMATION MODAL -->
    <AppModal
      v-model="actionModal"
      :title="actionTitle"
      size="sm"
      :close-on-overlay="false"
    >
      <p class="payment-action-message">
        {{ actionMessage }}
      </p>

      <template #footer>
        <AppButton
          variant="outline"
          :disabled="actionLoading"
          @click="actionModal = false"
        >
          Batal
        </AppButton>

        <AppButton
          :variant="actionType === 'delete' || actionType === 'delete-allocation'
            ? 'danger'
            : 'success'"
          :loading="actionLoading"
          @click="executeAction"
        >
          {{ actionType === "post" ? "Ya, Posting" : "Ya, Hapus" }}
        </AppButton>
      </template>
    </AppModal>
  </div>
</template>

<style scoped>
.payment-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  min-width: 0;
}

.payment-page__header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
}

.payment-page__title {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--bs-heading-color, #212529);
}

.payment-page__subtitle {
  margin: 0.35rem 0 0;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.9rem;
}

.payment-page__header-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.payment-card {
  padding: 1.25rem;
  border: 1px solid var(--bs-border-color, #dee2e6);
  border-radius: 0.75rem;
  background: var(--bs-body-bg, #fff);
  min-width: 0;
}

.payment-card__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.1rem;
}

.payment-card__title {
  margin: 0;
  font-size: 1rem;
  font-weight: 700;
}

.payment-card__description {
  margin: 0.25rem 0 0;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.85rem;
}

.payment-filter-grid,
.payment-form__grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1rem;
}

.payment-table__number {
  color: var(--bs-secondary-color, #6c757d);
}

.payment-link {
  padding: 0;
  border: 0;
  background: none;
  color: var(--bs-link-color, #0d6efd);
  font-weight: 600;
  text-align: left;
  cursor: pointer;
}

.payment-link:hover {
  text-decoration: underline;
}

.payment-table__secondary {
  display: block;
  margin-top: 0.2rem;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.75rem;
}

.payment-table__amount {
  font-weight: 600;
  white-space: nowrap;
}

.payment-table__actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.35rem;
}

.payment-status {
  display: inline-flex;
  align-items: center;
  padding: 0.25rem 0.6rem;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 700;
  white-space: nowrap;
}

.payment-status--draft {
  color: #805b00;
  background: #fff3cd;
}

.payment-status--posted {
  color: #146c43;
  background: #d1e7dd;
}

.payment-status--void {
  color: #842029;
  background: #f8d7da;
}

.payment-pagination {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 1px solid var(--bs-border-color, #dee2e6);
}

.payment-pagination__info,
.payment-pagination__page {
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.85rem;
}

.payment-pagination__controls {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.payment-pagination__per-page {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.85rem;
}

.payment-pagination__per-page select {
  padding: 0.35rem 0.5rem;
  border: 1px solid var(--bs-border-color, #dee2e6);
  border-radius: 0.375rem;
  background: var(--bs-body-bg, #fff);
  color: var(--bs-body-color, #212529);
}

.payment-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.payment-form__readonly {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  font-size: 0.85rem;
}

.payment-form__readonly span {
  color: var(--bs-secondary-color, #6c757d);
}

.payment-form__hint {
  margin: 0;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.85rem;
}

.payment-detail {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.payment-detail__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid var(--bs-border-color, #dee2e6);
}

.payment-detail__header h3 {
  margin: 0.3rem 0 0;
  font-size: 1.15rem;
  font-weight: 700;
}

.payment-detail__label {
  display: block;
  margin-bottom: 0.35rem;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.8rem;
}

.payment-detail__grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1.1rem;
}

.payment-detail__grid strong {
  display: block;
  overflow-wrap: anywhere;
  font-size: 0.9rem;
}

.payment-detail__full {
  grid-column: 1 / -1;
}

.payment-detail__amount {
  color: var(--bs-primary, #0d6efd);
  font-size: 1rem !important;
}

.payment-allocation {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  padding-top: 1.25rem;
  border-top: 1px solid var(--bs-border-color, #dee2e6);
}

.payment-allocation__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
}

.payment-allocation__header h3 {
  margin: 0;
  font-size: 1rem;
  font-weight: 700;
}

.payment-allocation__header p {
  margin: 0.25rem 0 0;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.8rem;
}

.payment-allocation__summary {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem;
}

.payment-allocation__summary > div {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  padding: 0.85rem;
  border: 1px solid var(--bs-border-color, #dee2e6);
  border-radius: 0.5rem;
}

.payment-allocation__summary span {
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.75rem;
}

.payment-allocation__summary strong {
  font-size: 0.95rem;
  overflow-wrap: anywhere;
}

.payment-progress {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.payment-progress__track {
  height: 0.55rem;
  overflow: hidden;
  border-radius: 999px;
  background: var(--bs-tertiary-bg, #e9ecef);
}

.payment-progress__value {
  height: 100%;
  border-radius: inherit;
  background: var(--bs-primary, #0d6efd);
  transition: width 0.2s ease;
}

.payment-progress__caption {
  display: flex;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.5rem;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.75rem;
}

.payment-allocation__table-wrapper {
  width: 100%;
  overflow-x: auto;
}

.payment-allocation__table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.85rem;
}

.payment-allocation__table th,
.payment-allocation__table td {
  padding: 0.7rem;
  border-bottom: 1px solid var(--bs-border-color, #dee2e6);
  text-align: left;
  vertical-align: middle;
}

.payment-allocation__table th {
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.75rem;
  font-weight: 700;
}

.payment-empty-allocation {
  padding: 1.5rem;
  border: 1px dashed var(--bs-border-color, #dee2e6);
  border-radius: 0.5rem;
  color: var(--bs-secondary-color, #6c757d);
  text-align: center;
  font-size: 0.85rem;
}

.payment-loading {
  padding: 2rem;
  color: var(--bs-secondary-color, #6c757d);
  text-align: center;
}

.payment-action-message {
  margin: 0;
  line-height: 1.6;
}

@media (max-width: 1100px) {
  .payment-filter-grid,
  .payment-form__grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .payment-detail__grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 768px) {
  .payment-page__header {
    flex-direction: column;
  }

  .payment-page__header-actions {
    width: 100%;
  }

  .payment-filter-grid,
  .payment-form__grid,
  .payment-detail__grid,
  .payment-allocation__summary {
    grid-template-columns: 1fr;
  }

  .payment-card {
    padding: 1rem;
  }

  .payment-card__header {
    align-items: flex-start;
  }

  .payment-pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .payment-pagination__controls {
    width: 100%;
    justify-content: space-between;
  }

  .payment-detail__full {
    grid-column: auto;
  }

  .payment-allocation__header {
    align-items: flex-start;
    flex-direction: column;
  }

  .payment-progress__caption {
    flex-direction: column;
  }
}
</style>