import { defineStore } from 'pinia';
import { reactive, ref } from 'vue';
import api from '@/services/api';
import { apiErrorMessage } from '@/utils/format';

export const useLegalStore = defineStore('legal', () => {
    const latestDocuments = ref(null);
    const consentStatus = ref(null);
    const documents = ref([]);
    const loading = ref(false);
    const saving = ref(false);
    const error = ref(null);

    const pagination = reactive({
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0,
    });

    async function fetchLatest(type) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get(`/legal/${type}`);
            latestDocuments.value = data.data ?? data;
            return latestDocuments.value;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load legal document.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchConsentStatus() {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get('/legal/consent/status');
            consentStatus.value = data.data ?? data;
            return consentStatus.value;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load consent status.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function acceptDocuments(documentIds) {
        saving.value = true;
        error.value = null;
        try {
            const { data } = await api.post('/legal/consent/accept', { document_ids: documentIds });
            consentStatus.value = data.data ?? data;
            return consentStatus.value;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to accept documents.');
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function fetchDocuments(params = {}) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get('/admin/legal', { params });
            documents.value = data.data ?? [];
            Object.assign(pagination, {
                current_page: data.current_page ?? 1,
                last_page: data.last_page ?? 1,
                per_page: data.per_page ?? documents.value.length,
                total: data.total ?? documents.value.length,
            });
            return documents.value;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load legal documents.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchDocument(id) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get(`/admin/legal/${id}`);
            return data.data ?? data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load document.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function createDocument(payload) {
        saving.value = true;
        try {
            const { data } = await api.post('/admin/legal', payload);
            return data.data;
        } finally {
            saving.value = false;
        }
    }

    async function updateDocument(id, payload) {
        saving.value = true;
        try {
            const { data } = await api.put(`/admin/legal/${id}`, payload);
            return data.data;
        } finally {
            saving.value = false;
        }
    }

    async function publishDocument(id) {
        saving.value = true;
        try {
            const { data } = await api.post(`/admin/legal/${id}/publish`);
            return data.data;
        } finally {
            saving.value = false;
        }
    }

    async function archiveDocument(id) {
        saving.value = true;
        try {
            const { data } = await api.post(`/admin/legal/${id}/archive`);
            return data.data;
        } finally {
            saving.value = false;
        }
    }

    async function fetchHistory(type) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get(`/admin/legal/${type}/history`);
            return data.data ?? data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load version history.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    return {
        latestDocuments,
        consentStatus,
        documents,
        loading,
        saving,
        error,
        pagination,
        fetchLatest,
        fetchConsentStatus,
        acceptDocuments,
        fetchDocuments,
        fetchDocument,
        createDocument,
        updateDocument,
        publishDocument,
        archiveDocument,
        fetchHistory,
    };
});
