<template>
  <div class="container-fluid receipt-page ar-receipts-page">
    <div class="receipt-page__heading">
      <div>
        <h1 class="receipt-page__title">Penerimaan Customer</h1>
        <p class="receipt-page__subtitle">
          Kelola penerimaan pembayaran customer dan alokasinya ke invoice {{ env.appName }}.
        </p>
      </div>

      <AppButton
        v-if="canCreate"
        icon="plus-lg"
        @click="openCreate"
      >
        Tambah Penerimaan
      </AppButton>
    </div>

    <AppAlert
      v-if="errorMessage"
      class="receipt-error"
      type="error"
      title="Gagal memuat penerimaan"
      :message="errorMessage"
    />

    <AppAlert
      v-if="masterErrorMessage"
      class="receipt-error"
      type="warning"
      title="Data master belum tersedia"
      :message="masterErrorMessage"
    />

    <div class="row g-3 mb-4">
      <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <div class="text-muted small mb-1">Total Penerimaan</div>
            <div class="fs-4 fw-semibold">{{ formatCurrency(totalReceiptAmount) }}</div>
            <div class="small text-muted">
              Akumulasi penerimaan yang sudah diposting
            </div>

          </div>
        </div>
      </div>
      <div class="col-6 col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <div class="text-muted small mb-1">Draft</div>
            <div class="fs-4 fw-semibold">{{ draftCount }}</div>
            <span class="badge text-bg-secondary">Belum diposting</span>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <div class="text-muted small mb-1">Posted</div>
            <div class="fs-4 fw-semibold">{{ postedCount }}</div>
            <span class="badge text-bg-success">Sudah diposting</span>
          </div>
        </div>
      </div>
    </div>

    <section class="card receipt-list-card">
      <!-- Filter -->
      <section class="card receipt-filter-card">
        <div class="card-body">
          <div class="receipt-filter-grid">
            <div class="receipt-filter-search">
              <label for="receipt-search" class="form-label">
                Pencarian
              </label>

              <div class="input-group receipt-input-group">
                <span class="input-group-text">
                  <i class="bi bi-search"></i>
                </span>

                <input
                  id="receipt-search"
                  v-model.trim="search"
                  type="search"
                  class="form-control"
                  placeholder="Cari nomor receipt, customer, atau referensi..."
                />
              </div>
            </div>

            <div class="receipt-filter-status">
              <FormSelect
                v-model="statusFilter"
                name="receipt-status"
                label="Status"
                :options="statusOptions"
                placeholder="Semua status"
              />
            </div>

            <button
              type="button"
              class="btn btn-sm btn-link receipt-reset"
              @click="resetFilters"
            >
              <i class="bi bi-arrow-counterclockwise"></i>
              Reset filter
            </button>
          </div>
        </div>
      </section>

      <!-- Header daftar penerimaan -->
      <div class="receipt-list-card__header">
        <div>
          <h2 class="receipt-section-title">Daftar Penerimaan</h2>
          <p class="receipt-section-caption">
            Daftar penerimaan customer sesuai kata kunci dan status yang dipilih.
          </p>
        </div>

        <div class="d-flex align-items-center gap-2">
          <span class="receipt-count">
            <strong>{{ totalItems }}</strong> penerimaan
          </span>
        </div>
      </div>

      <!-- DataTable -->
      <DataTable
        :columns="receiptColumns"
        :rows="paginatedReceipts"
        :loading="loading"
        empty-title="Penerimaan tidak ditemukan"
        empty-message="Coba ubah kata kunci atau reset filter yang digunakan."
      >
        <template #cell-number="{ row }">
          {{
            (currentPage - 1) * perPage +
            paginatedReceipts.findIndex((item) => item.id === row.id) + 1
          }}
        </template>

        <template #cell-receipt_number="{ row }">
          <div class="receipt-number">
            {{ row.receipt_number || "-" }}
          </div>
          <small class="text-muted">
            {{ row.reference_number || "-" }}
          </small>
        </template>

        <template #cell-customer_name="{ row }">
          {{ customerName(row) }}
        </template>

        <template #cell-receipt_date="{ value }">
          <span class="text-nowrap">{{ formatDate(value) }}</span>
        </template>

        <template #cell-cash_bank_account_name="{ row }">
          {{ cashBankAccountName(row) }}
        </template>

        <template #cell-amount="{ value }">
          <span class="text-nowrap fw-semibold">
            {{ formatCurrency(value) }}
          </span>
        </template>

        <template #cell-status="{ value }">
          <span class="receipt-status" :class="statusClass(value)">
            <span class="receipt-status__dot"></span>
            {{ statusLabel(value) }}
          </span>
        </template>

        <template #cell-actions="{ row }">
          <div class="d-flex align-items-center justify-content-end gap-1">
            <AppButton
              variant="secondary"
              size="sm"
              icon="eye"
              title="Detail penerimaan"
              :disabled="actionLoading"
              @click="openDetail(row)"
            >
              Detail
            </AppButton>

            <AppButton
              v-if="row.status === 'draft' && canUpdate"
              variant="secondary"
              size="sm"
              icon="pencil-square"
              title="Edit penerimaan"
              :disabled="actionLoading"
              @click="openEdit(row)"
            >
            </AppButton>

            <AppButton
              v-if="row.status === 'draft' && canPost"
              variant="primary"
              size="sm"
              icon="check2-circle"
              title="Posting penerimaan"
              :disabled="actionLoading"
              @click="askPost(row)"
            >
            </AppButton>

            <AppButton
              v-if="row.status === 'draft' && canDelete"
              variant="danger"
              size="sm"
              icon="trash"
              title="Hapus penerimaan"
              :disabled="actionLoading"
              @click="askDelete(row)"
            >
            </AppButton>
          </div>
        </template>
      </DataTable>

      <!-- Footer -->
      <div class="receipt-table-footer">
        <div class="receipt-table-footer__left">
          <span class="receipt-table-footer__summary">
            Menampilkan
            {{ totalItems === 0 ? 0 : (currentPage - 1) * perPage + 1 }}–{{
              Math.min(currentPage * perPage, totalItems)
            }}
            dari {{ totalItems }} penerimaan
          </span>

          <div class="receipt-table-footer__page-size">
            <label for="receipt-per-page">Baris per halaman</label>

            <select
              id="receipt-per-page"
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

        <div class="receipt-table-footer__right">
          <span class="receipt-table-footer__page">
            Halaman {{ currentPage }} dari {{ Math.max(totalPages, 1) }}
          </span>

          <div class="receipt-table-footer__actions">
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

    <!-- Form create/edit -->
    <div
      v-if="formVisible"
      class="ar-modal-backdrop"
      @click.self="closeForm"
    >
      <div class="modal-dialog modal-dialog-centered ar-form-dialog">
        <div class="modal-content ar-form-modal border-0 shadow-lg">
          <div class="modal-header px-4 py-3">
            <div>
              <h5 class="modal-title mb-1">
                {{ formMode === "create" ? "Tambah Penerimaan Customer" : "Edit Penerimaan Customer" }}
              </h5>
              <p class="small text-muted mb-0">Lengkapi informasi penerimaan pembayaran customer.</p>
            </div>
            <button
              class="btn-close"
              type="button"
              aria-label="Tutup"
              :disabled="saving || actionLoading"
              @click="closeForm"
            ></button>
          </div>

          <form @submit.prevent="submitForm">
            <div class="modal-body p-4">
              <div v-if="formError" class="alert alert-danger py-2 mb-3" role="alert">
                <i class="bi bi-exclamation-circle me-2"></i>{{ formError }}
              </div>

              <div class="ar-form-section">
                <div class="ar-form-section__heading">
                  <span class="ar-form-section__icon"><i class="bi bi-receipt"></i></span>
                  <div>
                    <h6>Informasi Penerimaan</h6>
                    <p>Identitas dan tanggal transaksi penerimaan.</p>
                  </div>
                </div>
                <div class="row g-3">
                  <div class="col-md-6">
                    <FormInput
                      v-model="form.receipt_number"
                      name="receipt_number"
                      label="Nomor Penerimaan"
                      type="text"
                      placeholder="Contoh: AR-RCPT-003"
                      :maxlength="50"
                      :disabled="formMode === 'edit' || saving || actionLoading"
                      :error="fieldErrors.receipt_number"
                      required
                    />

                  </div>
                  <div class="col-md-6">
                    <FormInput
                      v-model="form.receipt_date"
                      name="receipt_date"
                      label="Tanggal Penerimaan"
                      type="date"
                      :disabled="saving || actionLoading"
                      :error="fieldErrors.receipt_date"
                      required
                    />

                  </div>
                  <div class="col-md-6">
                    <FormSelect
                      v-model="form.customer_id"
                      name="receipt-customer"
                      label="Customer"
                      placeholder="Pilih customer"
                      :options="customerOptions"
                      :disabled="saving || actionLoading || masterLoading"
                      :error="fieldErrors.customer_id"
                      required
                    />

                    <small v-if="masterLoading" class="form-text text-muted">
                      Memuat data customer...
                    </small>

                  </div>

                  <div class="col-md-6">
                    <FormSelect
                      v-model="form.cash_bank_account_id"
                      name="receipt-cash-bank"
                      label="Akun Kas/Bank"
                      placeholder="Pilih akun kas/bank"
                      :options="cashBankOptions"
                      :disabled="saving || actionLoading || masterLoading"
                      :error="fieldErrors.cash_bank_account_id"
                      required
                    />
                    <small v-if="masterLoading" class="form-text text-muted">
                      Memuat data akun Kas/Bank...
                    </small>
                  </div>

                </div>
              </div>

              <div class="ar-form-section">
                <div class="ar-form-section__heading">
                  <span class="ar-form-section__icon"><i class="bi bi-cash-coin"></i></span>
                  <div>
                    <h6>Rincian Pembayaran</h6>
                    <p>Nominal dan informasi metode pembayaran.</p>
                  </div>
                </div>
                <div class="row g-3">
                  <div class="col-md-6">
                    <label for="receipt-amount" class="form-label mb-2">Jumlah Penerimaan <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <span class="input-group-text">Rp</span>
                      <input
                        id="receipt-amount"
                        v-model="form.amount"
                        type="number"
                        min="0.01"
                        step="0.01"
                        class="form-control"
                        placeholder="0"
                        :disabled="saving || actionLoading"
                        :aria-invalid="fieldErrors.amount ? 'true' : 'false'"
                        required
                      />
                    </div>
                    <div
                      v-if="fieldErrors.amount"
                      class="invalid-feedback d-block"
                    >
                      {{ fieldErrors.amount }}
                    </div>

                  </div>
                  <div class="col-md-6">
                    <FormSelect
                      v-model="form.payment_method"
                      name="receipt-payment-method"
                      label="Metode Pembayaran"
                      placeholder="Pilih metode pembayaran"
                      :options="paymentMethodOptions"
                      :disabled="saving || actionLoading"
                      :error="fieldErrors.payment_method"
                    />
                  </div>
                  <div class="col-12">
                    <label for="receipt-reference" class="form-label">Nomor Referensi</label>
                    <input
                      id="receipt-reference"
                      v-model.trim="form.reference_number"
                      class="form-control"
                      placeholder="Nomor bukti transfer / referensi pembayaran"
                      maxlength="100"
                      :disabled="saving || actionLoading"
                    />
                  </div>
                </div>
              </div>

              <div class="ar-form-section ar-form-section--last">
                <div class="ar-form-section__heading">
                  <span class="ar-form-section__icon"><i class="bi bi-card-text"></i></span>
                  <div>
                    <h6>Catatan</h6>
                    <p>Informasi tambahan terkait penerimaan (opsional).</p>
                  </div>
                </div>
                <textarea
                  id="receipt-notes"
                  v-model.trim="form.notes"
                  class="form-control"
                  rows="3"
                  placeholder="Tambahkan catatan jika diperlukan..."
                  :disabled="saving || actionLoading"
                ></textarea>
              </div>
            </div>

            <div class="modal-footer px-4 py-3">
              <button class="btn btn-light border me-2" type="button" :disabled="saving || actionLoading" @click="closeForm">
                Batal
              </button>
              <button class="btn btn-primary px-4" type="submit" :disabled="saving || actionLoading || masterLoading">
                <span v-if="saving || actionLoading" class="spinner-border spinner-border-sm me-1"></span>
                <i v-else class="bi bi-check2 me-1"></i>
                {{ formMode === "create" ? "Simpan Penerimaan" : "Simpan Perubahan" }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Detail and allocations -->
    <AppModal v-model="detailVisible" title="Detail Penerimaan Customer" size="lg">
      <div v-if="detailLoading" class="py-4 text-center">
        <span class="spinner-border spinner-border-sm me-2"></span> Memuat detail penerimaan...
      </div>

      <div v-else-if="detailError" class="py-3">
        <AppAlert
          type="error"
          title="Gagal memuat detail"
          :message="detailError"
        />

        <AppButton
          variant="secondary"
          @click="openDetail(selectedReceipt)"
        >
          Coba Lagi
        </AppButton>
      </div>


      <template v-else-if="selectedReceipt">
        <div class="receipt-detail-grid">
          <div>
            <dt>Nomor Penerimaan</dt>
            <dd>{{ selectedReceipt.receipt_number || "-" }}</dd>
          </div>
          <div>
            <dt>Customer</dt>
            <dd>{{ selectedReceipt.customer?.name || customerName(selectedReceipt) }}</dd>
          </div>
          <div>
            <dt>Tanggal Penerimaan</dt>
            <dd>{{ formatDate(selectedReceipt.receipt_date) }}</dd>
          </div>
          <div>
            <dt>Akun Kas/Bank</dt>
            <dd>{{ selectedReceipt.cash_bank_account?.account_name || selectedReceipt.cash_bank_account?.name || cashBankAccountName(selectedReceipt) }}</dd>
          </div>
          <div>
            <dt>Jumlah Penerimaan</dt>
            <dd class="receipt-detail-amount">{{ formatCurrency(selectedReceipt.amount) }}</dd>
          </div>
          <div>
            <dt>Metode Pembayaran</dt>
            <dd>{{ paymentMethodLabel(selectedReceipt.payment_method) }}</dd>

          </div>
          <div>
            <dt>Nomor Referensi</dt>
            <dd>{{ selectedReceipt.reference_number || "-" }}</dd>
          </div>
          <div>
            <dt>Status</dt>
            <dd>
              <span class="receipt-status" :class="selectedReceipt.status === 'posted' ? 'receipt-status--posted' : 'receipt-status--draft'">
                <span class="receipt-status__dot"></span>
                {{ selectedReceipt.status === "posted" ? "Posted" : "Draft" }}
              </span>
            </dd>
          </div>
          <div class="receipt-detail-grid__full">
            <dt>Catatan</dt>
            <dd class="receipt-detail-note">{{ selectedReceipt.notes || "-" }}</dd>
          </div>
        </div>

        <section class="receipt-allocation-section">
          <div class="receipt-section-heading">
            <div>
              <h3 class="receipt-section-title">Alokasi Invoice</h3>
              <p class="receipt-section-caption">Alokasi menghubungkan penerimaan customer dengan invoice yang telah diposting.</p>
            </div>
            <button
              v-if="selectedReceipt.status === 'posted' && canUpdate"
              class="btn btn-primary btn-sm"
              type="button"
              :disabled="actionLoading"
              @click="openAllocationForm()"
            >
              <i class="bi bi-plus-lg me-1"></i> Tambah Alokasi
            </button>
          </div>

          <div v-if="!allocations.length" class="receipt-allocation-empty">
            <i class="bi bi-receipt"></i>
            <strong>Belum ada alokasi invoice</strong>
            <span>Tambahkan alokasi untuk menghubungkan penerimaan dengan invoice customer.</span>
          </div>
          <div v-else class="table-responsive receipt-allocation-table-wrap">
            <table class="table receipt-allocation-table">
              <thead>
                <tr>
                  <th>Invoice</th>
                  <th>Status Invoice</th>
                  <th class="text-end">Nilai Alokasi</th>
                  <th v-if="selectedReceipt.status === 'posted' && canUpdate" class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="allocation in allocations" :key="allocation.id">
                  <td class="fw-semibold">{{ allocation.invoice?.invoice_number || `Invoice #${allocation.ar_invoice_id}` }}</td>
                  <td>
                    <span class="receipt-status receipt-status--posted">
                      <span class="receipt-status__dot"></span>{{ statusLabel(allocation.invoice?.status || "posted") }}
                    </span>
                  </td>
                  <td class="text-end text-nowrap">{{ formatCurrency(allocation.allocated_amount) }}</td>
                  <td v-if="selectedReceipt.status === 'posted' && canUpdate" class="text-center">
                    <div class="btn-group btn-group-sm">
                      <button
                      class="btn btn-outline-warning"
                      type="button"
                      title="Edit alokasi"
                      :disabled="actionLoading"
                      @click="openAllocationForm(allocation)"
                      >
                        <i class="bi bi-pencil"></i>
                      </button>
                      <button class="btn btn-outline-danger" type="button" title="Hapus alokasi" @click="askDeleteAllocation(allocation)">
                        <i class="bi bi-trash"></i>
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="receipt-allocation-totals">
            <div><span>Total Dialokasikan</span><strong>{{ formatCurrency(totalAllocated) }}</strong></div>
            <div class="receipt-allocation-totals__remaining">
              <span>Sisa Belum Dialokasikan</span>
              <strong>{{ formatCurrency(Math.max(0, Number(selectedReceipt.amount || 0) - totalAllocated)) }}</strong>
            </div>
          </div>

          <div v-if="selectedReceipt.status === 'draft'" class="alert alert-info mt-3 mb-0">
            Posting penerimaan terlebih dahulu sebelum menambahkan alokasi invoice.
          </div>
        </section>
      </template>

      <template #footer>
        <AppButton variant="secondary" @click="closeDetail">Tutup</AppButton>
      </template>
    </AppModal>

    <!-- Allocation form -->
    <AppModal
      v-model="allocationFormVisible"
      @update:model-value="handleAllocationModalVisibility"
      :title="allocationMode === 'create' ? 'Tambah Alokasi Invoice' : 'Edit Alokasi Invoice'"
      :close-on-overlay="!actionLoading"
      size="md"
    >
      <AppAlert
        v-if="allocationError"
        type="error"
        title="Gagal memproses alokasi"
        :message="allocationError"
      />

      <form id="receipt-allocation-form" class="allocation-form" @submit.prevent="submitAllocation">
        <div class="allocation-context">
          <div class="allocation-context__item">
            <span class="allocation-context__label">Penerimaan</span>
            <strong>{{ selectedReceipt?.receipt_number || "-" }}</strong>
          </div>
          <div class="allocation-context__item">
            <span class="allocation-context__label">Customer</span>
            <strong>{{ selectedReceipt?.customer?.name || customerName(selectedReceipt) }}</strong>
          </div>
          <div class="allocation-context__item allocation-context__item--balance">
            <span class="allocation-context__label">Sisa Penerimaan</span>
            <strong>{{ formatCurrency(receiptAvailable) }}</strong>
          </div>
        </div>

        <div class="mb-3">
          <FormSelect
            v-model="allocationForm.invoice_id"
            name="allocation-invoice"
            label="Invoice Posted"
            placeholder="Pilih invoice customer"
            :options="allocationInvoiceOptions"
            :disabled="allocationMode === 'edit' || actionLoading"
            required
          />

          <div
            v-if="allocationMode === 'create' && !availableInvoices.length"
            class="form-text text-warning"
          >
            Tidak ada invoice Posted yang tersedia untuk customer ini.
          </div>

          <div v-else class="form-text">
            Hanya invoice berstatus Posted milik customer penerimaan yang ditampilkan.
          </div>
        </div>

        <div class="mb-2">
          <label class="form-label fw-semibold" for="allocation-amount">
            Jumlah Alokasi <span class="text-danger">*</span>
          </label>
          <div class="input-group input-group-lg">
            <span class="input-group-text">Rp</span>
            <input
              id="allocation-amount"
              v-model="allocationForm.allocated_amount"
              type="number"
              min="0.01"
              :max="receiptAvailable"
              step="0.01"
              class="form-control"
              placeholder="Masukkan nominal alokasi"
              :disabled="actionLoading"
              required
            />
          </div>
          <div class="form-text">
            Nominal tidak boleh melebihi sisa penerimaan sebesar {{ formatCurrency(receiptAvailable) }}.
          </div>
        </div>
      </form>

      <template #footer>
        <button
          class="btn btn-light"
          type="button"
          :disabled="actionLoading"
          @click="closeAllocationForm"
        >
          Batal
        </button>
        <button
          class="btn btn-primary"
          type="submit"
          form="receipt-allocation-form"
          :disabled="actionLoading || (allocationMode === 'create' && (!availableInvoices.length || !allocationForm.invoice_id))"
        >
          <span v-if="actionLoading" class="spinner-border spinner-border-sm me-1"></span>
          Simpan Alokasi
        </button>
      </template>
    </AppModal>

    <!-- Confirmation dialog -->
    <AppModal
      v-model="confirmation.visible"
      :title="confirmation.title"
      size="sm"
      :close-on-overlay="!confirmation.saving"
    >
      <AppAlert
        v-if="confirmation.error"
        type="error"
        title="Aksi gagal diproses"
        :message="confirmation.error"
      />

      <p class="mb-0">
        {{ confirmation.message }}
      </p>

      <template #footer>
        <AppButton
          variant="secondary"
          :disabled="confirmation.saving"
          @click="closeConfirmation"
        >
          Batal
        </AppButton>

        <AppButton
          :variant="confirmation.variant"
          :loading="confirmation.saving"
          :disabled="confirmation.saving"
          @click="executeConfirmation"
        >
          {{ confirmation.confirmLabel }}
        </AppButton>
      </template>
    </AppModal>


  </div>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import { useArReceipts } from "../../composables/account-receivable/useArReceipts";
import AppModal from "../../components/overlays/AppModal.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";
import AppButton from "../../components/common/AppButton.vue";
import FormSelect from "../../components/forms/FormSelect.vue";
import FormInput from "../../components/forms/FormInput.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import { useAuthStore } from "../../stores/auth.store";
import env from "../../constants/env.js";

const authStore = useAuthStore();

const canCreate = computed(() => authStore.hasPermission("ar_receipts.create"));
const canUpdate = computed(() => authStore.hasPermission("ar_receipts.update"));
const canDelete = computed(() => authStore.hasPermission("ar_receipts.delete"));
const canPost = computed(() => authStore.hasPermission("ar_receipts.post"));

const {
  receipts,
  customers,
  cashBankAccounts,
  search,
  statusFilter,
  currentPage,
  perPage,
  totalItems,
  totalPages,
  firstItem,
  lastItem,
  totalReceiptAmount,
  draftCount,
  postedCount,
  paginatedReceipts,
  loading,
  masterLoading,
  actionLoading,
  errorMessage,
  masterErrorMessage,
  createReceipt,
  updateReceipt,
  deleteReceipt,
  postReceipt,
  fetchReceipt,
  fetchPostedInvoices,
  createAllocation,
  updateAllocation,
  deleteAllocation,
  changePage,
  changePerPage,
  resetFilters,
  fetchReceipts,
  refresh,
} = useArReceipts();

const formVisible = ref(false);
const formMode = ref("create");
const editingReceipt = ref(null);
const saving = ref(false);
const formError = ref("");
const fieldErrors = ref({});
const detailVisible = ref(false);
const detailLoading = ref(false);
const selectedReceipt = ref(null);
const allocationFormVisible = ref(false);
const allocationMode = ref("create");
const allocationError = ref("");
const allocationForm = reactive({ invoice_id: "", allocated_amount: "" });
const editingAllocation = ref(null);
const returnToDetailAfterAllocation = ref(false);

const detailError = ref("");

const confirmation = reactive({
  visible: false,
  type: "",
  title: "",
  message: "",
  confirmLabel: "Ya, Lanjutkan",
  variant: "primary",
  target: null,
  error: "",
  saving: false,
});

const emptyForm = () => ({
  receipt_number: "",
  customer_id: "",
  receipt_date: getLocalDateString(),
  amount: "",
  cash_bank_account_id: "",
  payment_method: "",
  reference_number: "",
  notes: "",
});
const form = reactive(emptyForm());

const allocations = computed(() =>
  Array.isArray(selectedReceipt.value?.allocations)
    ? selectedReceipt.value.allocations
    : [],
);
const totalAllocated = computed(() =>
  allocations.value.reduce((sum, item) => sum + Number(item.allocated_amount || 0), 0),
);
const receiptAvailable = computed(() => {
  const amount = Number(selectedReceipt.value?.amount || 0);

  const allocated = totalAllocated.value;

  const currentAllocation =
    allocationMode.value === "edit"
      ? Number(editingAllocation.value?.allocated_amount || 0)
      : 0;

  return Math.max(
    0,
    amount - allocated + currentAllocation,
  );
});
const availableInvoices = computed(() => {
  const allocatedIds = new Set(allocations.value.map((item) => Number(item.ar_invoice_id)));
  return invoiceOptions.value.filter((item) => !allocatedIds.has(Number(item.id)));
});
const invoiceOptions = ref([]);

const customerOptions = computed(() =>
  customers.value.map((customer) => ({
    value: String(customer.id),
    label: customer.name,
  }))
);

const paymentMethodOptions = [
  { value: "cash", label: "Cash" },
  { value: "bank_transfer", label: "Transfer Bank" },
  { value: "giro", label: "Giro" },
  { value: "other", label: "Lainnya" },
];

const cashBankOptions = computed(() =>
  cashBankAccounts.value.map((account) => ({
    value: String(account.id),
    label:
      account.account_name ||
      account.name ||
      account.account?.name ||
      `Akun #${account.id}`,
  }))
);

const allocationInvoiceOptions = computed(() => {
  const options = availableInvoices.value.map((invoice) => ({
    value: String(invoice.id),
    label: `${invoice.invoice_number} — ${formatCurrency(invoice.total_amount)}`,
  }));

  // Mode edit: tampilkan kembali invoice yang sedang diedit.
  if (
    allocationMode.value === "edit" &&
    editingAllocation.value
  ) {
    const currentInvoiceId = Number(
      editingAllocation.value.ar_invoice_id,
    );

    // Cari invoice dari daftar invoice yang sudah dimuat.
    const currentInvoice = invoiceOptions.value.find(
      (invoice) => Number(invoice.id) === currentInvoiceId,
    );

    // Jika tidak ditemukan, gunakan relasi invoice dari detail receipt.
    const invoice =
      currentInvoice || editingAllocation.value.invoice;

    if (
      invoice &&
      !options.some(
        (option) => Number(option.value) === currentInvoiceId,
      )
    ) {
      options.unshift({
        value: String(currentInvoiceId),
        label: invoice.total_amount != null
          ? `${invoice.invoice_number} — ${formatCurrency(invoice.total_amount)}`
          : invoice.invoice_number,
      });
    }
  }

  return options;
});

const receiptColumns = [
  { key: "number", label: "No.", width: "56px" },
  { key: "receipt_number", label: "No. Penerimaan" },
  { key: "customer_name", label: "Pelanggan" },
  { key: "receipt_date", label: "Tanggal Penerimaan" },
  { key: "cash_bank_account_name", label: "Akun Kas/Bank" },
  { key: "amount", label: "Jumlah Penerimaan" },
  { key: "status", label: "Status" },
  { key: "actions", label: "Aksi", width: "190px" },
];

const statusOptions = [
  { value: "", label: "Semua status" },
  { value: "draft", label: "Draft" },
  { value: "posted", label: "Posted" },
];

function getLocalDateString() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, "0");
  const day = String(now.getDate()).padStart(2, "0");

  return `${year}-${month}-${day}`;
}


function formatCurrency(value) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 2,
  }).format(Number(value || 0));
}
function formatDate(value) {
  if (!value) return "-";
  const date = new Date(`${value}T00:00:00`);
  return Number.isNaN(date.getTime())
    ? value
    : new Intl.DateTimeFormat("id-ID", { day: "2-digit", month: "short", year: "numeric" }).format(date);
}
function customerName(receipt) {
  return receipt.customer?.name ||
    customers.value.find((item) => Number(item.id) === Number(receipt.customer_id))?.name ||
    `Customer #${receipt.customer_id}`;
}
function cashBankAccountName(receipt) {
  const account = receipt.cash_bank_account ||
    cashBankAccounts.value.find((item) => Number(item.id) === Number(receipt.cash_bank_account_id));
  return account?.account_name || account?.name || account?.account?.name || `Akun #${receipt.cash_bank_account_id}`;
}
function clearForm() {
  Object.assign(form, emptyForm());
  formError.value = "";
  fieldErrors.value = {};
}
function closeForm() {
  if (saving.value || actionLoading.value) return;

  formVisible.value = false;
  editingReceipt.value = null;
  clearForm();
}
function openCreate() {
  if (!canCreate.value) return;
  editingReceipt.value = null;
  clearForm();
  formMode.value = "create";
  formVisible.value = true;
}
function openEdit(receipt) {
  if (!canUpdate.value || receipt.status !== "draft") return;
  editingReceipt.value = receipt;
  clearForm();
  formMode.value = "edit";
  Object.assign(form, {
    receipt_number: receipt.receipt_number || "",
    customer_id: String(receipt.customer_id || ""),
    receipt_date: receipt.receipt_date || "",
    amount: receipt.amount ?? "",
    cash_bank_account_id: String(receipt.cash_bank_account_id || ""),
    payment_method: receipt.payment_method || "",
    reference_number: receipt.reference_number || "",
    notes: receipt.notes || "",
  });
  formVisible.value = true;
}

async function refreshAfterReceiptAction() {
    await fetchReceipts();
}
async function submitForm() {
  if (formMode.value === "create" && !canCreate.value) return;
  if (formMode.value === "edit" && !canUpdate.value) return;
  if (saving.value || actionLoading.value) return;

  saving.value = true;
  formError.value = "";
  fieldErrors.value = {};

  const payload = {
    customer_id: Number(form.customer_id),
    receipt_date: form.receipt_date,
    amount: Number(form.amount),
    cash_bank_account_id: Number(form.cash_bank_account_id),
    payment_method: form.payment_method || null,
    reference_number: form.reference_number || null,
    notes: form.notes || null,
  };

  try {
    if (formMode.value === "create") {
      await createReceipt({
        receipt_number: form.receipt_number,
        ...payload,
      });
    } else {
      if (!editingReceipt.value?.id) {
        throw new Error(
          "Data penerimaan tidak ditemukan. Muat ulang halaman.",
        );
      }

      await updateReceipt(editingReceipt.value.id, payload);
    }

    await refreshAfterReceiptAction();
    closeForm();
  } catch (error) {
    fieldErrors.value = extractFieldErrors(error);

    formError.value =
      error?.response?.data?.error?.message ||
      error?.response?.data?.message ||
      error?.message ||
      "Gagal menyimpan penerimaan.";
  } finally {
    saving.value = false;
  }
}

async function openDetail(receipt) {
  detailVisible.value = true;
  detailLoading.value = true;
  detailError.value = "";
  allocationError.value = "";
  selectedReceipt.value = receipt;

  try {
    const response = await fetchReceipt(receipt.id);
    selectedReceipt.value = response?.data ?? response;
  } catch (error) {
    detailError.value =
      error?.response?.data?.error?.message ||
      error?.response?.data?.message ||
      error?.message ||
      "Gagal memuat detail penerimaan.";
  } finally {
    detailLoading.value = false;
  }
}

function closeDetail() {
  detailVisible.value = false;
  selectedReceipt.value = null;
  invoiceOptions.value = [];
}
function statusLabel(status) {
  return status === "posted" ? "Posted" : status === "draft" ? "Draft" : status || "-";
}
function statusClass(status) {
  return status === "posted" ? "receipt-status--posted" : status === "draft" ? "receipt-status--draft" : "receipt-status--default";
}

function askDelete(receipt) {
  if (!canDelete.value || receipt.status !== "draft") return;

  Object.assign(confirmation, {
    visible: true,
    type: "delete",
    title: "Hapus Penerimaan Customer",
    message: `Apakah Anda yakin ingin menghapus penerimaan ${receipt.receipt_number}? Tindakan ini tidak dapat dibatalkan.`,
    confirmLabel: "Ya, Hapus",
    variant: "danger",
    target: receipt,
    error: "",
  });
}

function askPost(receipt) {
  if (!canPost.value || receipt.status !== "draft") return;

  Object.assign(confirmation, {
    visible: true,
    type: "post",
    title: "Posting Penerimaan Customer",
    message: `Posting penerimaan ${receipt.receipt_number}? Setelah diposting, data tidak dapat diedit atau dihapus.`,
    confirmLabel: "Ya, Posting",
    variant: "primary",
    target: receipt,
    error: "",
  });
}

function askDeleteAllocation(allocation) {
  if (!canUpdate.value || selectedReceipt.value?.status !== "posted") return;

  Object.assign(confirmation, {
    visible: true,
    type: "delete-allocation",
    title: "Hapus Alokasi Invoice",
    message: `Apakah Anda yakin ingin menghapus alokasi invoice ${allocation.invoice?.invoice_number || `#${allocation.ar_invoice_id}`}?`,
    confirmLabel: "Ya, Hapus Alokasi",
    variant: "danger",
    target: allocation,
    error: "",
  });
}

function closeConfirmation() {
  if (confirmation.saving) return;

  confirmation.visible = false;
  confirmation.target = null;
  confirmation.error = "";
}

async function executeConfirmation() {
  if (!confirmation.target || confirmation.saving) return;

  confirmation.saving = true;
  confirmation.error = "";

  try {
    if (confirmation.type === "post") {
      await postReceipt(confirmation.target.id);

      confirmation.visible = false;
      confirmation.target = null;

      await fetchReceipts();
    } else if (confirmation.type === "delete") {
      await deleteReceipt(confirmation.target.id);

      confirmation.visible = false;
      confirmation.target = null;

      await fetchReceipts();
    } else if (confirmation.type === "delete-allocation") {
      await deleteAllocation(
        selectedReceipt.value.id,
        confirmation.target.id,
      );

      confirmation.visible = false;
      confirmation.target = null;


      try {
        await reloadSelectedReceipt();
      } catch (error) {
        detailError.value =
          error?.response?.data?.error?.message ||
          error?.response?.data?.message ||
          error?.message ||
          "Alokasi berhasil dihapus, tetapi detail penerimaan gagal dimuat ulang.";
      }

    }

    const completedType = confirmation.type;

    confirmation.visible = false;
    confirmation.target = null;

    if (completedType === "delete" && detailVisible.value) {
      closeDetail();
    }
  } catch (error) {
    confirmation.error =
      error?.response?.data?.error?.message ||
      error?.response?.data?.message ||
      error?.message ||
      "Aksi gagal diproses.";
  } finally {
    confirmation.saving = false;
  }
}

async function reloadSelectedReceipt() {
  const response = await fetchReceipt(selectedReceipt.value.id);
  selectedReceipt.value = response?.data ?? response;
}
async function openAllocationForm(allocation = null) {
  if (!canUpdate.value || selectedReceipt.value?.status !== "posted") return;
  allocationError.value = "";
  editingAllocation.value = allocation;
  allocationMode.value = allocation ? "edit" : "create";
  allocationForm.invoice_id = allocation ? String(allocation.ar_invoice_id) : "";
  allocationForm.allocated_amount = allocation?.allocated_amount ?? "";
  returnToDetailAfterAllocation.value = detailVisible.value;

  if (!allocation) {
    try {
      invoiceOptions.value = await fetchPostedInvoices(selectedReceipt.value.customer_id);
    } catch {
      allocationError.value = "Gagal memuat invoice Posted untuk customer ini.";
    }
  }

  // Hindari dua backdrop/modal aktif secara bersamaan.
  detailVisible.value = false;
  allocationFormVisible.value = true;
}

function handleAllocationModalVisibility(visible) {
  if (visible) return;

  allocationError.value = "";
  editingAllocation.value = null;

  allocationForm.invoice_id = "";
  allocationForm.allocated_amount = "";

  allocationMode.value = "create";

  if (
    returnToDetailAfterAllocation.value &&
    selectedReceipt.value
  ) {
    detailVisible.value = true;
  }

  returnToDetailAfterAllocation.value = false;
}

function closeAllocationForm() {
  allocationFormVisible.value = false;
}
async function submitAllocation() {
  if (!canUpdate.value) return;
  if (actionLoading.value) return;
  if (!selectedReceipt.value?.id) return;

  allocationError.value = "";

  if (
    allocationMode.value === "create" &&
    !allocationForm.invoice_id
  ) {
    allocationError.value = "Silakan pilih invoice terlebih dahulu.";
    return;
  }

  const allocatedAmount = Number(
    allocationForm.allocated_amount
  );

  if (!Number.isFinite(allocatedAmount) || allocatedAmount <= 0) {
    allocationError.value = "Jumlah alokasi harus lebih besar dari nol.";
    return;
  }

  if (allocatedAmount > receiptAvailable.value) {
    allocationError.value = "Jumlah alokasi melebihi sisa penerimaan.";
    return;
  }

  try {
    const payload = {
      allocated_amount: allocatedAmount,
    };

    if (allocationMode.value === "create") {
      await createAllocation(selectedReceipt.value.id, {
        invoice_id: Number(allocationForm.invoice_id),
        ...payload,
      });
    } else {
      await updateAllocation(
        selectedReceipt.value.id,
        editingAllocation.value.id,
        payload,
      );
    }

    await reloadSelectedReceipt();
    closeAllocationForm();
  } catch (error) {
    allocationError.value =
      error?.response?.data?.error?.message ||
      error?.response?.data?.message ||
      error.message ||
      "Gagal menyimpan alokasi.";
  }
}

function extractFieldErrors(error) {
  const details = error?.response?.data?.error?.details;

  if (!details || typeof details !== "object") {
    return {};
  }

  return Object.fromEntries(
    Object.entries(details).map(([field, messages]) => [
      field,
      Array.isArray(messages)
        ? messages[0]
        : String(messages),
    ]),
  );
}

function paymentMethodLabel(value) {
  const labels = {
    cash: "Cash",
    bank_transfer: "Transfer Bank",
    giro: "Giro",
    other: "Lainnya",
  };

  return labels[value] || value || "-";
}

</script>

<style scoped>
.ar-receipts-page .card {
  border-radius: 0.75rem;
}
.ar-receipts-page .table th {
  white-space: nowrap;
  font-size: 0.82rem;
  font-weight: 600;
}
.ar-receipts-page .table td {
  font-size: 0.875rem;
}
.ar-modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1050;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow-y: auto;
  padding: 1rem;
  background: rgb(15 23 42 / 45%);
}
.ar-modal-backdrop .modal-content {
  max-height: calc(100vh - 2rem);
  overflow: auto;
  border-radius: 0.85rem;
}
@media (max-width: 575.98px) {
  .ar-modal-backdrop {
    align-items: flex-start;
    padding: 0.5rem;
  }
}

.receipt-detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem 1.25rem;
  margin: 0;
}
.receipt-detail-grid dt {
  margin-bottom: 0.3rem;
  color: #667085;
  font-size: 0.8rem;
  font-weight: 600;
}
.receipt-detail-grid dd {
  margin: 0;
  color: #344054;
  font-size: 0.9rem;
  font-weight: 500;
  overflow-wrap: anywhere;
}
.receipt-detail-grid__full { grid-column: 1 / -1; }
.receipt-detail-amount {
  color: #1d2939 !important;
  font-size: 1.25rem !important;
  font-weight: 700 !important;
}
.receipt-detail-note {
  padding: 0.75rem 0.85rem;
  border: 1px solid #e1e6ee;
  border-radius: 0.5rem;
  background: #f8fafc;
  font-weight: 400 !important;
  white-space: pre-wrap;
}
.receipt-allocation-section {
  margin-top: 1.5rem;
  padding-top: 1.25rem;
  border-top: 1px solid #e8edf3;
}
.receipt-section-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1rem;
}
.receipt-section-title {
  margin: 0;
  color: #1d2939;
  font-size: 0.98rem;
  font-weight: 700;
}
.receipt-section-caption {
  margin: 0.25rem 0 0;
  color: #8490a2;
  font-size: 0.8rem;
}
.receipt-allocation-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.35rem;
  padding: 1.5rem 1rem;
  border: 1px dashed #d8dee8;
  border-radius: 0.5rem;
  color: #7b8798;
  text-align: center;
}
.receipt-allocation-empty i {
  margin-bottom: 0.25rem;
  font-size: 1.5rem;
  color: #98a2b3;
}
.receipt-allocation-empty strong {
  color: #475467;
  font-size: 0.875rem;
}
.receipt-allocation-empty span { font-size: 0.8rem; }
.receipt-allocation-table-wrap {
  border: 1px solid #e1e6ee;
  border-radius: 0.5rem;
}
.receipt-allocation-table {
  min-width: 0;
  margin: 0;
  font-size: 0.82rem;
}
.receipt-allocation-table th {
  padding: 0.7rem 0.85rem;
  border-bottom: 1px solid #e1e6ee;
  color: #667085;
  background: #f8fafc;
  font-size: 0.75rem;
  font-weight: 700;
  white-space: nowrap;
}
.receipt-allocation-table td {
  padding: 0.75rem 0.85rem;
  border-color: #edf0f5;
  color: #475467;
  vertical-align: middle;
}
.receipt-allocation-totals {
  display: grid;
  gap: 0.6rem;
  max-width: 25rem;
  margin: 1rem 0 0 auto;
}
.receipt-allocation-totals > div {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  color: #667085;
  font-size: 0.85rem;
}
.receipt-allocation-totals strong { color: #344054; }
.receipt-allocation-totals__remaining {
  padding-top: 0.65rem;
  border-top: 1px solid #e1e6ee;
  color: #344054 !important;
  font-weight: 700;
}
.receipt-allocation-totals__remaining strong { color: #1d2939; }
@media (max-width: 575.98px) {
  .receipt-detail-grid { grid-template-columns: 1fr; }
  .receipt-detail-grid__full { grid-column: auto; }
  .receipt-section-heading { align-items: flex-start; flex-direction: column; }
  .receipt-section-heading .btn { width: 100%; }
}


.allocation-form {
  display: grid;
  gap: 1.25rem;
}
.allocation-context {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem;
  padding: 1rem;
  border: 1px solid #e6eaf0;
  border-radius: 0.65rem;
  background: #f8fafc;
}
.allocation-context__item {
  display: grid;
  gap: 0.25rem;
  min-width: 0;
}
.allocation-context__label {
  color: #667085;
  font-size: 0.76rem;
  font-weight: 500;
}
.allocation-context__item strong {
  color: #344054;
  font-size: 0.86rem;
  overflow-wrap: anywhere;
}
.allocation-context__item--balance {
  grid-column: 1 / -1;
  padding-top: 0.75rem;
  border-top: 1px solid #e1e6ee;
}
.allocation-context__item--balance strong {
  color: #175cd3;
  font-size: 1.05rem;
}
.allocation-form .form-label {
  color: #344054;
  font-size: 0.85rem;
}
.allocation-form .form-text {
  color: #8490a2;
  font-size: 0.76rem;
}
.allocation-form .input-group-text {
  color: #475467;
  background: #f8fafc;
  font-weight: 600;
}
@media (max-width: 575.98px) {
  .allocation-context {
    grid-template-columns: 1fr;
  }
  .allocation-context__item--balance {
    grid-column: auto;
  }
}

/* Form penerimaan: ukuran dan ritme visual diseragamkan dengan modal detail. */
.ar-form-dialog {
  width: min(100%, 760px);
  max-width: 760px;
  margin: auto;
}
.ar-form-modal {
  width: 100%;
  max-height: calc(100vh - 2rem);
  overflow: hidden !important;
  /* Bootstrap theme/global styles may leave modal surfaces transparent.
     Force an opaque surface so the backdrop never shows through the form. */
  background-color: #fff !important;
  color: #344054;
  opacity: 1 !important;
  border: 1px solid #e4e7ec !important;
  border-radius: 0.9rem;
  isolation: isolate;
}
.ar-form-modal .modal-header,
.ar-form-modal .modal-body,
.ar-form-modal .modal-footer {
  background-color: #fff !important;
  opacity: 1 !important;
}
.ar-form-modal .modal-header {
  border-bottom: 1px solid #eaecf0;
}
.ar-form-modal .modal-body {
  background: #fff !important;
}
.ar-form-modal .modal-footer {
  box-shadow: 0 -4px 12px rgb(16 24 40 / 4%);
}
.ar-form-modal form {
  display: flex;
  min-height: 0;
  flex-direction: column;
}
.ar-form-modal .modal-body {
  min-height: 0;
  overflow-y: auto;
}
.ar-form-modal .modal-title {
  color: #1d2939;
  font-size: 1.05rem;
  font-weight: 700;
}
.ar-form-modal .form-label {
  margin-bottom: 0.4rem;
  color: #475467;
  font-size: 0.82rem;
  font-weight: 600;
}
.ar-form-modal .form-control,
.ar-form-modal .form-select,
.ar-form-modal .input-group-text {
  min-height: 42px;
  border-color: #d0d5dd;
  border-radius: 0.5rem;
  font-size: 0.875rem;
}
.ar-form-modal .input-group .input-group-text {
  color: #475467;
  background: #f8fafc;
  font-weight: 600;
}
.ar-form-modal .form-control:focus,
.ar-form-modal .form-select:focus {
  border-color: #84adff;
  box-shadow: 0 0 0 0.2rem rgb(21 112 239 / 12%);
}
.ar-form-section {
  padding: 0 0 1.25rem;
  margin-bottom: 1.25rem;
  border-bottom: 1px solid #eaecf0;
}
.ar-form-section__heading p {
  color: #667085;
}
.ar-form-section--last {
  padding-bottom: 0;
  margin-bottom: 0;
  border-bottom: 0;
}
.ar-form-section__heading {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  margin-bottom: 1rem;
}
.ar-form-section__icon {
  display: inline-flex;
  width: 2.15rem;
  height: 2.15rem;
  flex: 0 0 2.15rem;
  align-items: center;
  justify-content: center;
  border-radius: 0.55rem;
  color: #175cd3;
  background: #eff8ff;
}
.ar-form-section__heading h6 {
  margin: 0 0 0.15rem;
  color: #344054;
  font-size: 0.88rem;
  font-weight: 700;
}
.ar-form-section__heading p {
  margin: 0;
  color: #98a2b3;
  font-size: 0.76rem;
}
.ar-form-modal .modal-footer {
  flex: 0 0 auto;
  border-top: 1px solid #eaecf0;
  background: #fff;
}
@media (max-width: 575.98px) {
  .ar-form-dialog {
    width: 100%;
    max-width: none;
    margin: 0.25rem auto;
  }
  .ar-form-modal {
    max-height: calc(100vh - 1rem);
  }
  .ar-form-modal .modal-body {
    padding: 1rem !important;
  }
  .ar-form-modal .modal-footer {
    padding: 0.75rem 1rem !important;
  }
  .ar-form-modal .modal-footer .btn {
    flex: 1;
  }
}

/* =========================================================
   RECEIPT PAGE
========================================================= */

.receipt-page {
  padding: 1.5rem 1.75rem 2rem;
  color: #172033;
  min-width: 0;
}

.receipt-page__heading {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 1rem;
  margin-bottom: 1.25rem;
}

.receipt-page__title {
  margin: 0;
  color: #172033;
  font-size: 1.75rem;
  font-weight: 700;
  letter-spacing: -0.03em;
  line-height: 1.25;
}

.receipt-page__subtitle {
  margin: 0.35rem 0 0;
  color: #748094;
  font-size: 0.9rem;
  line-height: 1.5;
}

.receipt-error {
  margin-bottom: 1.25rem;
}

/* =========================================================
   RECEIPT LIST CARD
========================================================= */

.receipt-list-card {
  min-width: 0;
  border: 1px solid #e1e6ee;
  border-radius: 0.75rem;
  background: #fff;
  box-shadow: 0 2px 8px rgb(16 24 40 / 3%);
  overflow: hidden;
}

/* =========================================================
   FILTER
========================================================= */

.receipt-filter-card {
  position: relative;
  z-index: 20;
  margin: 0;
  border: 1px solid #e1e6ee;
  border-radius: 0.75rem 0.75rem 0 0;
  box-shadow: 0 2px 8px rgb(16 24 40 / 3%);
  background: #fff;
  overflow: visible;
}

.receipt-filter-card .card-body {
  padding: 1rem 1.25rem;
}

.receipt-filter-grid {
  display: grid;
  grid-template-columns: minmax(16rem, 1.6fr) minmax(12rem, 1fr) auto;
  align-items: end;
  gap: 1rem;
  min-width: 0;
}

.receipt-filter-search,
.receipt-filter-status {
  min-width: 0;
}

.receipt-page .form-label {
  display: block;
  margin-bottom: 0.4rem;
  color: #475467;
  font-size: 0.8rem;
  font-weight: 600;
}

.receipt-page .form-control,
.receipt-page .form-select,
.receipt-input-group .input-group-text {
  min-height: 2.5rem;
  border-color: #d8dee8;
  font-size: 0.875rem;
}

.receipt-page .form-control:focus,
.receipt-page .form-select:focus {
  border-color: #86aef8;
  box-shadow: 0 0 0 0.2rem rgb(59 130 246 / 12%);
}

.receipt-input-group .input-group-text {
  display: flex;
  align-items: center;
  justify-content: center;
  padding-inline: 0.75rem;
  color: #8a94a6;
  background: #f8fafc;
}

.receipt-input-group .form-control {
  min-width: 0;
}

/* FormSelect component */

.receipt-page :deep(.app-form-select) {
  min-width: 0;
}

.receipt-page :deep(.form-select__label) {
  display: block;
  margin-bottom: 0.4rem;
  color: #475467;
  font-size: 0.8rem;
  font-weight: 600;
  line-height: 1.4;
}

.receipt-page :deep(.form-select__control) {
  min-height: 2.5rem;
  border-color: #d8dee8;
  border-radius: 0.375rem;
  font-size: 0.875rem;
}

.receipt-page :deep(.form-select__control:focus),
.receipt-page :deep(.form-select__combobox.is-open .form-select__control) {
  border-color: #86aef8;
  box-shadow: 0 0 0 0.2rem rgb(59 130 246 / 12%);
}

.receipt-page :deep(.form-select__options),
.receipt-filter-card :deep(.form-select__dropdown) {
  z-index: 1050;
}

/* Reset filter */

.receipt-reset {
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

.receipt-reset:hover {
  color: #2563eb;
}

/* =========================================================
   LIST HEADER
========================================================= */

.receipt-list-card__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid #e8edf3;
  background: #fff;
}

.receipt-section-title {
  margin: 0;
  color: #1d2939;
  font-size: 0.98rem;
  font-weight: 700;
  line-height: 1.4;
}

.receipt-section-caption {
  margin: 0.25rem 0 0;
  color: #8490a2;
  font-size: 0.8rem;
  line-height: 1.45;
}

.receipt-count {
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

.receipt-count strong {
  color: #344054;
}

/* =========================================================
   DATA TABLE
========================================================= */

.receipt-page :deep(.data-table-wrapper) {
  width: 100%;
  min-width: 0;
  overflow-x: auto;
}

.receipt-page :deep(.data-table) {
  min-width: 900px;
}

.receipt-page :deep(table) {
  margin-bottom: 0;
}

.receipt-page :deep(thead th) {
  padding: 0.75rem 1rem;
  border-bottom: 1px solid #e1e6ee;
  color: #667085;
  background: #f8fafc;
  font-size: 0.75rem;
  font-weight: 700;
  white-space: nowrap;
}

.receipt-page :deep(tbody td) {
  padding: 0.85rem 1rem;
  border-color: #edf0f5;
  color: #475467;
  vertical-align: middle;
}

.receipt-number {
  color: #344054;
  font-weight: 650;
  white-space: nowrap;
}

/* =========================================================
   STATUS
========================================================= */

.receipt-status {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.3rem 0.6rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 650;
  white-space: nowrap;
}

.receipt-status__dot {
  width: 0.4rem;
  height: 0.4rem;
  flex: 0 0 auto;
  border-radius: 50%;
  background: currentColor;
}

.receipt-status--draft {
  color: #667085;
  background: #f2f4f7;
}

.receipt-status--posted {
  color: #067647;
  background: #ecfdf3;
}

.receipt-status--default {
  color: #475467;
  background: #f2f4f7;
}

/* =========================================================
   TABLE FOOTER
========================================================= */

.receipt-table-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem 1rem;
  padding: 0.75rem 1.25rem;
  border-top: 1px solid #e8edf3;
  background: #fff;
}

.receipt-table-footer__left,
.receipt-table-footer__right,
.receipt-table-footer__page-size,
.receipt-table-footer__actions {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.receipt-table-footer__left,
.receipt-table-footer__right {
  min-width: 0;
}

.receipt-table-footer__summary,
.receipt-table-footer__page,
.receipt-table-footer__page-size label {
  margin: 0;
  color: #7b8798;
  font-size: 0.8rem;
  line-height: 1.4;
}

.receipt-table-footer__summary {
  white-space: nowrap;
}

.receipt-table-footer__page-size {
  gap: 0.5rem;
}

.receipt-table-footer__page-size select {
  width: 4.25rem;
  min-height: 2rem;
  padding: 0.25rem 1.5rem 0.25rem 0.5rem;
  font-size: 0.8rem;
}

.receipt-table-footer__actions {
  gap: 0.35rem;
}

.receipt-table-footer__actions .btn {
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

.receipt-table-footer__actions .btn:disabled {
  opacity: 0.45;
}

/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 1100px) {
  .receipt-filter-grid {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  }

  .receipt-filter-search {
    grid-column: 1 / -1;
  }

  .receipt-reset {
    justify-self: start;
  }
}

@media (max-width: 992px) {
  .receipt-page {
    padding-inline: 1.25rem;
  }

  .receipt-filter-card .card-body {
    padding: 1rem;
  }

  .receipt-table-footer {
    padding-inline: 1rem;
  }

  .receipt-table-footer__left,
  .receipt-table-footer__right {
    flex-wrap: wrap;
  }
}

@media (max-width: 767.98px) {
  .receipt-page {
    padding: 1rem;
  }

  .receipt-page__heading {
    align-items: flex-start;
    gap: 0.75rem;
    margin-bottom: 1rem;
  }

  .receipt-page__title {
    font-size: 1.5rem;
  }

  .receipt-page__subtitle {
    font-size: 0.85rem;
  }

  .receipt-filter-grid {
    grid-template-columns: minmax(0, 1fr);
    gap: 0.85rem;
  }

  .receipt-filter-search {
    grid-column: auto;
  }

  .receipt-reset {
    justify-self: start;
    min-height: 2rem;
  }

  .receipt-page .form-control,
  .receipt-page .form-select,
  .receipt-input-group .input-group-text,
  .receipt-page :deep(.form-select__control) {
    min-height: 2.4rem;
    font-size: 0.82rem;
  }

  .receipt-list-card__header {
    padding: 0.9rem 1rem;
  }

  .receipt-table-footer {
    align-items: stretch;
    flex-direction: column;
    gap: 0.65rem;
    padding: 0.75rem 1rem;
  }

  .receipt-table-footer__left,
  .receipt-table-footer__right {
    width: 100%;
    justify-content: space-between;
  }

  .receipt-table-footer__summary,
  .receipt-table-footer__page,
  .receipt-table-footer__page-size label {
    font-size: 0.75rem;
  }

  .receipt-table-footer__page-size select {
    width: 3.75rem;
    min-height: 1.9rem;
    padding: 0.2rem 1.25rem 0.2rem 0.45rem;
    font-size: 0.78rem;
  }

  .receipt-table-footer__actions .btn {
    width: 1.9rem;
    min-width: 1.9rem;
    height: 1.9rem;
  }
}

@media (max-width: 479.98px) {
  .receipt-page {
    padding: 0.85rem;
  }

  .receipt-page__heading {
    flex-direction: row;
    align-items: center;
  }

  .receipt-page__title {
    font-size: 1.35rem;
  }

  .receipt-page__subtitle {
    max-width: 15rem;
    font-size: 0.8rem;
  }

  .receipt-list-card__header {
    align-items: flex-start;
    flex-direction: column;
    gap: 0.5rem;
    padding: 0.8rem;
  }

  .receipt-table-footer__left {
    align-items: flex-start;
    flex-direction: column;
  }

  .receipt-table-footer__right {
    align-items: center;
  }
}


</style>
