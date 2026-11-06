import apiClient from "./client";

const documentSequenceService = {
  async getDocumentSequences(params = {}) {
    const response = await apiClient.get("/document-sequences", { params });
    return response.data;
  },

  async getDocumentSequence(id) {
    const response = await apiClient.get(`/document-sequences/${id}`);
    return response.data;
  },

  async updateDocumentSequence(id, payload) {
    const response = await apiClient.patch(`/document-sequences/${id}`, payload);
    return response.data;
  },
};

export default documentSequenceService;
