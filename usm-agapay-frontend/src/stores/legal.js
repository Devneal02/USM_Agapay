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

    const DOCS_TTL = 60_000;
    let docsCache = null;

    function canonicalKey(params = {}) {
        return JSON.stringify(
            Object.keys(params)
                .sort()
                .map((k) => [k, params[k]])
        );
    }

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

    async function fetchDocuments(params = {}, options = {}) {
        const { force = false } = options;
        const key = canonicalKey(params);
        if (
            !force &&
            docsCache &&
            docsCache.key === key &&
            Date.now() - docsCache.fetchedAt < DOCS_TTL
        ) {
            documents.value = docsCache.documents;
            Object.assign(pagination, docsCache.pagination);
            return documents.value;
        }

        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get('/admin/legal', { params });
            const list = data.data ?? [];
            const pg = {
                current_page: data.current_page ?? 1,
                last_page: data.last_page ?? 1,
                per_page: data.per_page ?? list.length,
                total: data.total ?? list.length,
            };
            documents.value = list;
            Object.assign(pagination, pg);
            docsCache = { key, fetchedAt: Date.now(), documents: list, pagination: pg };
            return list;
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
