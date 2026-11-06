import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import fiscalYearService from "../../../services/api/fiscal-year.service.js";
import { getApiErrorMessage } from "../../../utils/apiError";

export function useFiscalYears() {
  const fiscalYears = ref([]), search = ref(""), page = ref(1), perPage = ref(15), showTrashed = ref(false), loading = ref(false), errorMessage = ref(""), searchTimer = ref(null);
  const pagination = ref({ current_page: 1, per_page: 15, total: 0, last_page: 1 });
  const tableRows = computed(() => fiscalYears.value.map((item, index) => ({ ...item, number: (pagination.value.current_page - 1) * pagination.value.per_page + index + 1 })));
  const firstItem = computed(() => pagination.value.total ? (pagination.value.current_page - 1) * pagination.value.per_page + 1 : 0);
  const lastItem = computed(() => Math.min(pagination.value.current_page * pagination.value.per_page, pagination.value.total));
  async function loadFiscalYears() {
    loading.value = true; errorMessage.value = "";
    try { const params = { page: page.value, per_page: perPage.value, search: search.value.trim() }; const response = showTrashed.value ? await fiscalYearService.getTrashedFiscalYears(params) : await fiscalYearService.getFiscalYears(params); fiscalYears.value = response.data ?? []; const meta = response.meta?.pagination ?? {}; pagination.value = { current_page: Number(meta.current_page ?? page.value), per_page: Number(meta.per_page ?? perPage.value), total: Number(meta.total ?? fiscalYears.value.length), last_page: Number(meta.last_page ?? 1) }; page.value = pagination.value.current_page; perPage.value = pagination.value.per_page; }
    catch (error) { fiscalYears.value = []; errorMessage.value = getApiErrorMessage(error, "Data Fiscal Year gagal dimuat. Silakan coba kembali."); }
    finally { loading.value = false; }
  }
  function changePage(next) { if (next < 1 || next > pagination.value.last_page || next === page.value) return; page.value = next; loadFiscalYears(); }
  function changePerPage(value) { const next = Number(value); if (!Number.isInteger(next) || next < 1 || next === perPage.value) return; perPage.value = next; page.value = 1; loadFiscalYears(); }
  function changeView(trashed) { if (showTrashed.value === trashed) return; showTrashed.value = trashed; page.value = 1; loadFiscalYears(); }
  function handleSearch() { clearTimeout(searchTimer.value); searchTimer.value = setTimeout(() => { page.value = 1; loadFiscalYears(); }, 350); }
  async function refreshData() { await loadFiscalYears(); }
  watch(search, handleSearch); onMounted(loadFiscalYears); onUnmounted(() => clearTimeout(searchTimer.value));
  return { fiscalYears, search, page, perPage, showTrashed, pagination, loading, errorMessage, tableRows, firstItem, lastItem, loadFiscalYears, refreshData, changePage, changePerPage, changeView };
}
