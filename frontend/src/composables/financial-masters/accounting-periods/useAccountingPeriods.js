import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import accountingPeriodService from "../../../services/api/accounting-period.service.js";
import fiscalYearService from "../../../services/api/fiscal-year.service.js";
import { getApiErrorMessage } from "../../../utils/apiError";

export function useAccountingPeriods() {
  const accountingPeriods = ref([]), fiscalYears = ref([]), search = ref(""), page = ref(1), perPage = ref(15), showTrashed = ref(false), loading = ref(false), fiscalYearsLoading = ref(false), errorMessage = ref(""), searchTimer = ref(null);
  const pagination = ref({ current_page: 1, per_page: 15, total: 0, last_page: 1 });
  const tableRows = computed(() => accountingPeriods.value.map((item, index) => ({ ...item, number: (pagination.value.current_page - 1) * pagination.value.per_page + index + 1 })));
  const firstItem = computed(() => pagination.value.total ? (pagination.value.current_page - 1) * pagination.value.per_page + 1 : 0);
  const lastItem = computed(() => Math.min(pagination.value.current_page * pagination.value.per_page, pagination.value.total));
  async function loadFiscalYears() {
    fiscalYearsLoading.value = true;
    try { const response = await fiscalYearService.getFiscalYears({ per_page: 100 }); fiscalYears.value = (response.data ?? []).filter(item => item.is_active); }
    catch (error) { fiscalYears.value = []; throw error; }
    finally { fiscalYearsLoading.value = false; }
  }
  async function loadAccountingPeriods() {
    loading.value = true; errorMessage.value = "";
    try { const params = { page: page.value, per_page: perPage.value, search: search.value.trim() }; const response = showTrashed.value ? await accountingPeriodService.getTrashedAccountingPeriods(params) : await accountingPeriodService.getAccountingPeriods(params); accountingPeriods.value = response.data ?? []; const meta = response.meta?.pagination ?? {}; pagination.value = { current_page: Number(meta.current_page ?? page.value), per_page: Number(meta.per_page ?? perPage.value), total: Number(meta.total ?? accountingPeriods.value.length), last_page: Number(meta.last_page ?? 1) }; page.value = pagination.value.current_page; perPage.value = pagination.value.per_page; }
    catch (error) { accountingPeriods.value = []; errorMessage.value = getApiErrorMessage(error, "Data Accounting Period gagal dimuat."); }
    finally { loading.value = false; }
  }
  function changePage(next) { if (next < 1 || next > pagination.value.last_page || next === page.value) return; page.value = next; loadAccountingPeriods(); }
  function changePerPage(value) { const next = Number(value); if (!Number.isInteger(next) || next < 1 || next === perPage.value) return; perPage.value = next; page.value = 1; loadAccountingPeriods(); }
  function changeView(value) { if (showTrashed.value === value) return; showTrashed.value = value; page.value = 1; loadAccountingPeriods(); }
  function handleSearch() { clearTimeout(searchTimer.value); searchTimer.value = setTimeout(() => { page.value = 1; loadAccountingPeriods(); }, 350); }
  async function refreshData() { await loadAccountingPeriods(); }
  watch(search, handleSearch); onMounted(() => { loadAccountingPeriods(); loadFiscalYears(); }); onUnmounted(() => clearTimeout(searchTimer.value));
  return { accountingPeriods, fiscalYears, search, page, perPage, showTrashed, pagination, loading, fiscalYearsLoading, errorMessage, tableRows, firstItem, lastItem, loadAccountingPeriods, loadFiscalYears, refreshData, changePage, changePerPage, changeView };
}
