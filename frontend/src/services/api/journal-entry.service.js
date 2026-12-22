import apiClient from "./client";

const journalEntryService = {
  // Mengambil daftar jurnal dengan pagination dan filter.
  async getJournalEntries(params = {}) {
    const response = await apiClient.get("/journal-entries", {
      params,
    });

    return response.data;
  },

  // Mengambil detail jurnal beserta journal lines.
  async getJournalEntry(id) {
    const response = await apiClient.get(`/journal-entries/${id}`);

    return response.data;
  },

  // Membuat Journal Entry baru dengan status draft.
  async createJournalEntry(payload) {
    const response = await apiClient.post("/journal-entries", payload);

    return response.data;
  },

  async updateJournalEntry(id, payload) {
    const response = await apiClient.put(`/journal-entries/${id}`, payload);
    return response.data;
  },

  async deleteJournalEntry(id, version) {
    await apiClient.delete(`/journal-entries/${id}`, {
      params: { draft_version: version },
    });
  },

  // Menambahkan journal lines ke jurnal draft.
  async addJournalEntryLines(id, payload) {
    const response = await apiClient.post(
      `/journal-entries/${id}/lines`,
      payload,
    );

    return response.data;
  },

  // Memvalidasi keseimbangan debit dan kredit.
  async validateJournalEntryBalance(id) {
    const response = await apiClient.post(
      `/journal-entries/${id}/validate-balance`,
    );

    return response.data;
  },

  // Melakukan posting jurnal.
  async postJournalEntry(id) {
    const response = await apiClient.post(`/journal-entries/${id}/post`);

    return response.data;
  },

  // Melakukan reversal jurnal.
  async reverseJournalEntry(id) {
    const response = await apiClient.post(`/journal-entries/${id}/reverse`);

    return response.data;
  },
};

export default journalEntryService;
