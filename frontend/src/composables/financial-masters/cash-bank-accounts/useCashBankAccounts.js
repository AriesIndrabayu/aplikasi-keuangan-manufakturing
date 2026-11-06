import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import cashBankAccountService from "../../../services/api/cash-bank-account.service";
import accountService from "../../../services/api/account.service";
import { getApiErrorMessage } from "../../../utils/apiError";

function getAccountCodeLevel(code) {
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

async function loadAllPages(fetchPage) {
  const firstResponse = await fetchPage(1);
  const rows = [...(firstResponse.data ?? [])];
  const lastPage = Number(firstResponse.meta?.pagination?.last_page ?? 1);

  for (let currentPage = 2; currentPage <= lastPage; currentPage += 1) {
    const response = await fetchPage(currentPage);
    rows.push(...(response.data ?? []));
  }

  return rows;
}

export function useCashBankAccounts() {
  const cashBankAccounts = ref([]);
  const eligibleAccounts = ref([]);
  const assignedAccounts = ref([]);
  const search = ref("");
  const page = ref(1);
  const perPage = ref(15);
  const showTrashed = ref(false);
  const loading = ref(false);
  const accountsLoading = ref(false);
  const errorMessage = ref("");
  const accountsError = ref("");
  const searchTimer = ref(null);

  const pagination = ref({
    current_page: 1,
    per_page: 15,
    total: 0,
    last_page: 1,
  });

  const tableRows = computed(() =>
    cashBankAccounts.value.map((item, index) => ({
      ...item,
      number:
        (pagination.value.current_page - 1) * pagination.value.per_page +
        index +
        1,
    })),
  );

  const firstItem = computed(() =>
    pagination.value.total
      ? (pagination.value.current_page - 1) * pagination.value.per_page + 1
      : 0,
  );

  const lastItem = computed(() =>
    Math.min(
      pagination.value.current_page * pagination.value.per_page,
      pagination.value.total,
    ),
  );

  async function loadCashBankAccounts() {
    loading.value = true;
    errorMessage.value = "";

    try {
      const params = {
        page: page.value,
        per_page: perPage.value,
        search: search.value.trim(),
      };

      const response = showTrashed.value
        ? await cashBankAccountService.getTrashedCashBankAccounts(params)
        : await cashBankAccountService.getCashBankAccounts(params);

      cashBankAccounts.value = response.data ?? [];
      const meta = response.meta?.pagination ?? {};

      pagination.value = {
        current_page: Number(meta.current_page ?? page.value),
        per_page: Number(meta.per_page ?? perPage.value),
        total: Number(meta.total ?? cashBankAccounts.value.length),
        last_page: Number(meta.last_page ?? 1),
      };

      page.value = pagination.value.current_page;
      perPage.value = pagination.value.per_page;
    } catch (error) {
      cashBankAccounts.value = [];
      errorMessage.value = getApiErrorMessage(
        error,
        "Data Cash & Bank Account gagal dimuat. Silakan coba kembali.",
      );
    } finally {
      loading.value = false;
    }
  }

  async function loadEligibleAccounts() {
    accountsLoading.value = true;
    accountsError.value = "";

    try {
      const accounts = await loadAllPages((currentPage) =>
        accountService.getAccounts({
          page: currentPage,
          per_page: 100,
        }),
      );

      eligibleAccounts.value = accounts.filter(
        (account) =>
          account.is_active &&
          !account.deleted_at &&
          account.account_type === "asset" &&
          getAccountCodeLevel(account.code) === 4,
      );
    } catch (error) {
      eligibleAccounts.value = [];
      accountsError.value = getApiErrorMessage(
        error,
        "Pilihan COA gagal dimuat. Pastikan Anda memiliki akses melihat Chart of Accounts.",
      );
    } finally {
      accountsLoading.value = false;
    }
  }

  async function loadAssignedAccounts() {
    try {
      const [active, trashed] = await Promise.all([
        loadAllPages((currentPage) =>
          cashBankAccountService.getCashBankAccounts({
            page: currentPage,
            per_page: 100,
          }),
        ),
        loadAllPages((currentPage) =>
          cashBankAccountService.getTrashedCashBankAccounts({
            page: currentPage,
            per_page: 100,
          }),
        ),
      ]);

      // Soft-deleted records also reserve their COA on the backend.
      assignedAccounts.value = [...active, ...trashed];
    } catch {
      // Backend validation remains authoritative if this helper request fails.
      assignedAccounts.value = [];
    }
  }

  function changePage(nextPage) {
    if (
      nextPage < 1 ||
      nextPage > pagination.value.last_page ||
      nextPage === page.value
    ) return;

    page.value = nextPage;
    loadCashBankAccounts();
  }

  function changePerPage(value) {
    const nextValue = Number(value);

    if (
      !Number.isInteger(nextValue) ||
      nextValue < 1 ||
      nextValue === perPage.value
    ) return;

    perPage.value = nextValue;
    page.value = 1;
    loadCashBankAccounts();
  }

  function handleSearch() {
    clearTimeout(searchTimer.value);
    searchTimer.value = setTimeout(() => {
      page.value = 1;
      loadCashBankAccounts();
    }, 350);
  }

  function changeView(trashed) {
    if (showTrashed.value === trashed) return;
    showTrashed.value = trashed;
    page.value = 1;
    loadCashBankAccounts();
  }

  async function refreshData() {
    await Promise.all([
      loadCashBankAccounts(),
      loadAssignedAccounts(),
    ]);
  }

  watch(search, handleSearch);

  onMounted(() => {
    loadCashBankAccounts();
    loadEligibleAccounts();
    loadAssignedAccounts();
  });

  onUnmounted(() => clearTimeout(searchTimer.value));

  return {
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
    loadEligibleAccounts,
    loadAssignedAccounts,
    refreshData,
    changePage,
    changePerPage,
    changeView,
  };
}
