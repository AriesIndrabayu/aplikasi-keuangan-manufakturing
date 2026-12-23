import {
  computed,
  onMounted,
  onUnmounted,
  ref,
} from "vue";

import dashboardService from "../services/api/dashboard.service";
import { getApiErrorMessage } from "../utils/apiError";

// =====================================================
// HELPERS
// =====================================================

function getTodayLocal() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, "0");
  const day = String(now.getDate()).padStart(2, "0");

  return `${year}-${month}-${day}`;
}

function getFirstDayOfMonth() {
  const today = getTodayLocal();
  return `${today.slice(0, 7)}-01`;
}

// =====================================================
// COMPOSABLE
// =====================================================

export function useDashboard() {
  // ---------------------------------------------------
  // FILTER
  // ---------------------------------------------------

  const dateFrom = ref(getFirstDayOfMonth());
  const dateTo = ref(getTodayLocal());

  // ---------------------------------------------------
  // DATA
  // ---------------------------------------------------

  const dashboardData = ref(null);

  // ---------------------------------------------------
  // STATUS
  // ---------------------------------------------------

  const loading = ref(false);
  const error = ref("");
  const hasSearched = ref(false);

  let requestSequence = 0;

  // ---------------------------------------------------
  // COMPUTED
  // ---------------------------------------------------

  const hasValidPeriod = computed(() => {
    return Boolean(
      dateFrom.value &&
      dateTo.value &&
      dateFrom.value <= dateTo.value,
    );
  });

  const filters = computed(() => ({
    date_from: dateFrom.value,
    date_to: dateTo.value,
    as_of_date: dateTo.value,
  }));

  const cashBank = computed(
    () => dashboardData.value?.cash_bank ?? null,
  );

  const accountsReceivable = computed(
    () => dashboardData.value?.accounts_receivable ?? null,
  );

  const accountsPayable = computed(
    () => dashboardData.value?.accounts_payable ?? null,
  );

  const financialReports = computed(
    () => dashboardData.value?.financial_reports ?? null,
  );

  const isLoaded = computed(
    () => dashboardData.value !== null,
  );

  // ---------------------------------------------------
  // FETCH DASHBOARD
  // ---------------------------------------------------

  async function fetchDashboard() {
    if (!hasValidPeriod.value) {
      error.value =
        "Tanggal mulai dan tanggal akhir tidak valid.";
      return;
    }

    const requestId = ++requestSequence;

    loading.value = true;
    error.value = "";

    try {
      const response = await dashboardService.getDashboard(
        filters.value,
      );

      if (requestId !== requestSequence) return;

      dashboardData.value = response?.data ?? null;

      if (!dashboardData.value) {
        error.value = "Respons Dashboard tidak berisi data.";
      }

      hasSearched.value = true;
    } catch (err) {
      if (requestId === requestSequence) {
        dashboardData.value = null;
        error.value = getApiErrorMessage(
          err,
          "Dashboard gagal dimuat.",
        );
      }
    } finally {
      if (requestId === requestSequence) {
        loading.value = false;
      }
    }
  }

  // ---------------------------------------------------
  // FILTER ACTIONS
  // ---------------------------------------------------

  async function applyFilter() {
    await fetchDashboard();
  }

  async function resetFilter() {
    dateFrom.value = getFirstDayOfMonth();
    dateTo.value = getTodayLocal();

    await fetchDashboard();
  }

  async function refresh() {
    await fetchDashboard();
  }

  // ---------------------------------------------------
  // LIFECYCLE
  // ---------------------------------------------------

  onMounted(refresh);

  onUnmounted(() => {
    requestSequence += 1;
  });

  // ---------------------------------------------------
  // RETURN
  // ---------------------------------------------------

  return {
    dateFrom,
    dateTo,
    filters,
    hasValidPeriod,

    dashboardData,
    cashBank,
    accountsReceivable,
    accountsPayable,
    financialReports,

    loading,
    error,
    hasSearched,
    isLoaded,

    fetchDashboard,
    applyFilter,
    resetFilter,
    refresh,
  };
}
