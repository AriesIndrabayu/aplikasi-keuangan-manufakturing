import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import documentSequenceService from "../../../services/api/document-sequence.service.js";
import { getApiErrorMessage } from "../../../utils/apiError";

export function useDocumentSequences() {
  const sequences = ref([]);
  const search = ref("");
  const year = ref("");
  const page = ref(1);
  const perPage = ref(15);
  const loading = ref(false);
  const saving = ref(false);
  const errorMessage = ref("");
  const searchTimer = ref(null);

  const pagination = ref({
    current_page: 1,
    per_page: 15,
    total: 0,
    last_page: 1,
  });

  const tableRows = computed(() =>
    sequences.value.map((item, index) => ({
      ...item,
      number:
        (pagination.value.current_page - 1) *
          pagination.value.per_page +
        index +
        1,
    })),
  );

  const firstItem = computed(() =>
    pagination.value.total
      ? (pagination.value.current_page - 1) *
          pagination.value.per_page +
        1
      : 0,
  );

  const lastItem = computed(() =>
    Math.min(
      pagination.value.current_page * pagination.value.per_page,
      pagination.value.total,
    ),
  );

  async function loadSequences() {
    loading.value = true;
    errorMessage.value = "";

    try {
      const params = {
        page: page.value,
        per_page: perPage.value,
        search: search.value.trim(),
      };

      if (year.value) params.year = year.value;

      const response =
        await documentSequenceService.getDocumentSequences(params);

      sequences.value = response.data ?? [];

      const meta = response.meta?.pagination ?? {};
      pagination.value = {
        current_page: Number(meta.current_page ?? page.value),
        per_page: Number(meta.per_page ?? perPage.value),
        total: Number(meta.total ?? sequences.value.length),
        last_page: Number(meta.last_page ?? 1),
      };

      page.value = pagination.value.current_page;
      perPage.value = pagination.value.per_page;
    } catch (error) {
      sequences.value = [];
      errorMessage.value = getApiErrorMessage(
        error,
        "Data Document Sequences gagal dimuat.",
      );
    } finally {
      loading.value = false;
    }
  }

  function changePage(next) {
    if (
      next < 1 ||
      next > pagination.value.last_page ||
      next === page.value
    ) return;

    page.value = next;
    loadSequences();
  }

  function changePerPage(value) {
    const next = Number(value);
    if (!Number.isInteger(next) || next < 1 || next === perPage.value) return;

    perPage.value = next;
    page.value = 1;
    loadSequences();
  }

  function handleSearch() {
    clearTimeout(searchTimer.value);
    searchTimer.value = setTimeout(() => {
      page.value = 1;
      loadSequences();
    }, 350);
  }

  function handleYearFilter() {
    page.value = 1;
    loadSequences();
  }

  async function refreshData() {
    await loadSequences();
  }

  async function updateSequence(id, lastNumber) {
    saving.value = true;
    errorMessage.value = "";

    try {
      await documentSequenceService.updateDocumentSequence(id, {
        last_number: Number(lastNumber),
      });
      await loadSequences();
      return true;
    } catch (error) {
      errorMessage.value = getApiErrorMessage(
        error,
        "Document Sequence gagal diperbarui.",
      );
      return false;
    } finally {
      saving.value = false;
    }
  }

  watch(search, handleSearch);
  onMounted(() => loadSequences());
  onUnmounted(() => clearTimeout(searchTimer.value));

  return {
    sequences,
    search,
    year,
    page,
    perPage,
    loading,
    saving,
    errorMessage,
    pagination,
    tableRows,
    firstItem,
    lastItem,
    loadSequences,
    refreshData,
    changePage,
    changePerPage,
    handleYearFilter,
    updateSequence,
  };
}
