
<template>
  <div class="ap-aging-page">
    <!-- PAGE HEADER -->
    <div
      class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"
    >
      <div>
        <h4 class="page-title mb-1">
          Aging Hutang
        </h4>
        <p class="text-muted mb-0">
          Analisis umur hutang supplier berdasarkan tanggal jatuh tempo.
        </p>
      </div>

      <AppButton
        variant="secondary"
        icon="arrow-clockwise"
        :loading="loading"
        @click="refresh"
      >
        Refresh Data
      </AppButton>
    </div>

    <!-- ALERT -->
    <AppAlert
      v-if="errorMessage"
      type="error"
      :message="errorMessage"
    />

    <AppAlert
      v-if="masterErrorMessage"
      type="error"
      :message="masterErrorMessage"
    />


    <!-- FILTER -->
    <div class="content-card mb-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0">
          <i class="bi bi-funnel me-2" />
          Filter Aging Hutang
        </h6>

        <AppButton
          variant="secondary"
          size="sm"
          icon="arrow-counterclockwise"
          @click="resetFilters"
        >
          Reset Filter
        </AppButton>
      </div>

      <div class="row g-3">
        <!-- TANGGAL POSISI -->
        <div class="col-12 col-md-6 col-xl-3">
          <FormInput
            v-model="asOfDate"
            label="Tanggal Posisi"
            type="date"
            :disabled="loading"
            hint="Aging dihitung berdasarkan tanggal ini."
            @update:model-value="handleDateChange"
          />
        </div>

        <!-- SUPPLIER -->
        <div class="col-12 col-md-6 col-xl-3">
          <FormSelect
            v-model="vendorFilter"
            label="Supplier"
            placeholder="Semua Supplier"
            :options="vendorOptions"
            :disabled="masterLoading"
            @update:model-value="handleVendorChange"
          />
        </div>

        <!-- KATEGORI AGING -->
        <div class="col-12 col-md-6 col-xl-3">
          <FormSelect
            v-model="agingFilter"
            label="Kategori Aging"
            placeholder="Semua Kategori"
            :options="agingSelectOptions"
            @update:model-value="handleAgingChange"
          />
        </div>

        <!-- PENCARIAN -->
        <div class="col-12 col-md-6 col-xl-3">
          <div class="d-flex align-items-end gap-2">
            <div class="flex-grow-1">
              <FormInput
                v-model="search"
                label="Pencarian"
                placeholder="No. tagihan"
                @keyup.enter="handleSearch"
              />
            </div>

            <AppButton
              variant="primary"
              size="md"
              icon="search"
              :loading="loading"
              :disabled="loading"
              @click="handleSearch"
            >
              Cari
            </AppButton>
          </div>
        </div>
      </div>
    </div>


    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
      <div class="col-12 col-md-6 col-xl-4">
        <div class="summary-card h-100">
          <div class="summary-label">
            Total Tagihan
          </div>
          <div class="summary-value">
            {{ formatNumber(summary.total_bill) }}
          </div>
          <div class="summary-note">
            Jumlah tagihan yang masuk perhitungan aging
          </div>
        </div>
      </div>

      <div class="col-12 col-md-6 col-xl-4">
        <div class="summary-card h-100">
          <div class="summary-label">
            Total Outstanding
          </div>
          <div class="summary-value text-primary">
            {{ formatCurrency(totalOutstanding) }}
          </div>
          <div class="summary-note">
            Sisa hutang dari tagihan yang telah diposting
          </div>
        </div>
      </div>

      <div class="col-12 col-md-6 col-xl-4">
        <div class="summary-card h-100">
          <div class="summary-label">
            Belum Jatuh Tempo
          </div>
          <div class="summary-value text-success">
            {{ formatCurrency(summary.not_due) }}
          </div>
          <div class="summary-note">
            Outstanding dengan tanggal jatuh tempo belum terlewati
          </div>
        </div>
      </div>
    </div>

    <!-- AGING BUCKET CARDS -->
    <div class="row g-3 mb-4">
      <div
        v-for="card in statusCards"
        :key="card.value"
        class="col-12 col-md-6 col-xl"
      >
        <button
          type="button"
          class="aging-card w-100 h-100 text-start"
          :class="{ active: agingFilter === card.value }"
          @click="selectAging(card.value)"
        >
          <div class="aging-card-label">
            {{ card.label }}
          </div>
          <div class="aging-card-value">
            {{ formatCurrency(card.amount) }}
          </div>
          <div class="aging-card-note">
            {{ formatNumber(card.count) }} tagihan
          </div>
        </button>
      </div>
    </div>

    <!-- AGING TABLE -->
    <div class="content-card">
      <div
        class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"
      >
        <div>
          <h6 class="mb-1">
            Daftar Aging Hutang
          </h6>
          <small class="text-muted">
            Rincian outstanding tagihan supplier berdasarkan umur hutang.
          </small>
        </div>

        <div class="d-flex align-items-center gap-2">
          <label
            for="aging-per-page"
            class="small text-muted"
          >
            Tampilkan
          </label>
          <select
            id="aging-per-page"
            v-model.number="perPage"
            class="form-select form-select-sm"
            style="width: 75px"
            @change="changePerPage"
          >
            <option :value="10">
              10
            </option>
            <option :value="25">
              25
            </option>
            <option :value="50">
              50
            </option>
          </select>
        </div>
      </div>


      <DataTable
        :columns="agingColumns"
        :rows="tableRows"
        :loading="loading"
        min-width="1100px"
        empty-title="Tidak ada data aging hutang"
        empty-message="Belum ada tagihan yang sesuai dengan filter."
      >
        <!-- NOMOR URUT -->
        <template #cell-row_number="{ row }">
          {{ formatNumber(row.row_number) }}
        </template>

        <!-- NOMOR TAGIHAN -->
        <template #cell-bill_number="{ row }">
          <span class="fw-semibold">
            {{ row.bill_number || "-" }}
          </span>
        </template>

        <!-- SUPPLIER -->
        <template #cell-vendor_id="{ row }">
          {{ getVendorName(row) }}
        </template>

        <!-- TANGGAL BILL -->
        <template #cell-bill_date="{ row }">
          {{ formatDate(row.bill_date) }}
        </template>

        <!-- JATUH TEMPO -->
        <template #cell-due_date="{ row }">
          {{ formatDate(row.due_date) }}
        </template>

        <!-- NILAI TAGIHAN -->
        <template #cell-total_amount="{ row }">
          <div class="text-end">
            {{ formatCurrency(row.total_amount) }}
          </div>
        </template>

        <!-- TERBAYAR -->
        <template #cell-allocated_amount="{ row }">
          <div class="text-end">
            {{ formatCurrency(row.allocated_amount) }}
          </div>
        </template>

        <!-- OUTSTANDING -->
        <template #cell-outstanding_amount="{ row }">
          <div class="text-end fw-semibold">
            {{ formatCurrency(row.outstanding_amount) }}
          </div>
        </template>

        <!-- HARI TERLAMBAT -->
        <template #cell-days_overdue="{ row }">
          <div class="text-center">
            {{ formatNumber(row.days_overdue) }}
          </div>
        </template>

        <!-- KATEGORI AGING -->
        <template #cell-aging_bucket="{ row }">
          <div class="text-center">
            <span
              class="badge"
              :class="agingClass(row.aging_bucket)"
            >
              {{ agingLabel(row.aging_bucket) }}
            </span>
          </div>
        </template>
      </DataTable>


      <!-- PAGINATION -->
      <div
        class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3"
      >
        <small class="text-muted">
          Menampilkan {{ formatNumber(firstItem) }}–{{
            formatNumber(lastItem)
          }}
          dari {{ formatNumber(totalItems) }} data
        </small>

        <div class="btn-group">
          <button
            type="button"
            class="btn btn-sm btn-outline-secondary"
            :disabled="currentPage <= 1 || loading"
            @click="changePage(currentPage - 1)"
          >
            <i class="bi bi-chevron-left" />
          </button>

          <button
            type="button"
            class="btn btn-sm btn-outline-secondary"
            disabled
          >
            {{ currentPage }} / {{ totalPages }}
          </button>

          <button
            type="button"
            class="btn btn-sm btn-outline-secondary"
            :disabled="currentPage >= totalPages || loading"
            @click="changePage(currentPage + 1)"
          >
            <i class="bi bi-chevron-right" />
          </button>
        </div>
      </div>
    </div>

    <!-- INFORMATION NOTE -->
    <div class="aging-note mt-3">
      <i class="bi bi-info-circle me-1" />
      Perhitungan aging menggunakan tanggal posisi yang dipilih.
      Pengurangan outstanding hanya memperhitungkan alokasi dari
      pembayaran supplier yang telah diposting.
    </div>
  </div>
</template>

<script setup>
import { computed } from "vue";

import FormSelect from "../../components/forms/FormSelect.vue";
import FormInput from "../../components/forms/FormInput.vue";
import AppButton from "../../components/common/AppButton.vue";
import DataTable from "../../components/data-table/DataTable.vue";
import AppAlert from "../../components/feedback/AppAlert.vue";

import { useApAging } from
  "../../composables/account-payable/useApAging";

const {
  search,
  vendorFilter,
  asOfDate,
  agingFilter,

  currentPage,
  perPage,
  totalItems,
  totalPages,
  firstItem,
  lastItem,
  paginatedItems,

  vendorOptions,
  agingOptions,
  summary,
  totalOutstanding,
  statusCards,

  loading,
  masterLoading,
  errorMessage,
  masterErrorMessage,

  getVendorName,
  refresh,
  handleSearch,
  handleVendorChange,
  handleDateChange,
  handleAgingChange,
  selectAging,
  changePage,
  changePerPage,
  resetFilters,
} = useApAging();

const agingSelectOptions = computed(() =>
  agingOptions.map((option) => ({
    value: option.key,
    label: option.label,
  })),
);

const agingColumns = [
  { key: "row_number", label: "No.", width: "55px" },
  { key: "bill_number", label: "No. Tagihan" },
  { key: "vendor_id", label: "Supplier" },
  { key: "bill_date", label: "Tanggal Bill" },
  { key: "due_date", label: "Jatuh Tempo" },
  { key: "total_amount", label: "Nilai Tagihan" },
  { key: "allocated_amount", label: "Terbayar" },
  { key: "outstanding_amount", label: "Outstanding" },
  { key: "days_overdue", label: "Hari Terlambat" },
  { key: "aging_bucket", label: "Kategori Aging" },
];

const tableRows = computed(() =>
  paginatedItems.value.map((item, index) => ({
    ...item,
    id: item.bill_id,
    row_number: firstItem.value + index,
  })),
);

function formatCurrency(value) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value || 0));
}

function formatNumber(value) {
  return new Intl.NumberFormat("id-ID").format(
    Number(value || 0),
  );
}

function formatDate(value) {
  if (!value) return "-";

  const date = new Date(`${value}T00:00:00`);

  if (Number.isNaN(date.getTime())) return value;

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(date);
}

function agingLabel(bucket) {
  const labels = {
    not_due: "Belum Jatuh Tempo",
    "1_30_days": "1–30 Hari",
    "31_60_days": "31–60 Hari",
    "61_90_days": "61–90 Hari",
    over_90_days: "> 90 Hari",
  };

  return labels[bucket] || bucket || "-";
}

function agingClass(bucket) {
  const classes = {
    not_due: "text-bg-success",
    "1_30_days": "text-bg-info",
    "31_60_days": "text-bg-warning",
    "61_90_days": "text-bg-danger",
    over_90_days: "text-bg-dark",
  };

  return classes[bucket] || "text-bg-secondary";
}
</script>

<style scoped>
.ap-aging-page {
  width: 100%;
}

.content-card {
  padding: 20px;
  background: var(--bs-body-bg, #fff);
  border: 1px solid var(--bs-border-color, #dee2e6);
  border-radius: 12px;
}

.summary-card {
  padding: 18px;
  background: var(--bs-body-bg, #fff);
  border: 1px solid var(--bs-border-color, #dee2e6);
  border-radius: 12px;
}

.summary-label {
  margin-bottom: 8px;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.85rem;
}

.summary-value {
  font-size: 1.45rem;
  font-weight: 700;
  overflow-wrap: anywhere;
}

.summary-note {
  margin-top: 6px;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.78rem;
}

.aging-card {
  padding: 16px;
  color: inherit;
  background: var(--bs-body-bg, #fff);
  border: 1px solid var(--bs-border-color, #dee2e6);
  border-radius: 12px;
  transition: border-color 0.15s ease;
}

.aging-card:hover,
.aging-card.active {
  border-color: var(--bs-primary, #0d6efd);
}

.aging-card.active {
  background: var(--bs-primary-bg-subtle, #cfe2ff);
}

.aging-card-label {
  margin-bottom: 8px;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.8rem;
}

.aging-card-value {
  font-size: 1.1rem;
  font-weight: 700;
  overflow-wrap: anywhere;
}

.aging-card-note {
  margin-top: 5px;
  color: var(--bs-secondary-color, #6c757d);
  font-size: 0.78rem;
}

.aging-note {
  padding: 12px 15px;
  color: var(--bs-secondary-color, #6c757d);
  background: var(--bs-tertiary-bg, #f8f9fa);
  border-radius: 8px;
  font-size: 0.85rem;
}

.table th {
  white-space: nowrap;
  font-size: 0.82rem;
}

.table td {
  font-size: 0.85rem;
}

@media (max-width: 767.98px) {
  .content-card {
    padding: 12px;
  }

  .summary-value {
    font-size: 1.2rem;
  }
}
</style>
