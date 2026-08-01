import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/services/api';

export const useEvaluationTemplatesStore = defineStore('evaluationTemplates', () => {
    const items = ref([]);
    const loading = ref(false);
    const saving = ref(false);
    const error = ref(null);

    async function fetchTemplates(params = {}) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get('/evaluation-templates', { params });
            items.value = data.data || [];
            return data;
        } catch (err) {
            error.value = 'Failed to load evaluation templates.';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchTemplate(id) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get(`/evaluation-templates/${id}`);
            return data.data;
        } catch (err) {
            error.value = `Failed to load template ${id}.`;
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function createTemplate(payload) {
        saving.value = true;
        error.value = null;
        try {
            const { data } = await api.post('/evaluation-templates', payload);
            return data.data;
        } catch (err) {
            error.value = 'Failed to create template.';
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function updateTemplate(id, payload) {
        saving.value = true;
        error.value = null;
        try {
            const { data } = await api.put(`/evaluation-templates/${id}`, payload);
            return data.data;
        } catch (err) {
            error.value = `Failed to update template ${id}.`;
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function deleteTemplate(id) {
        saving.value = true;
        error.value = null;
        try {
            await api.delete(`/evaluation-templates/${id}`);
            items.value = items.value.filter(t => t.id !== id);
        } catch (err) {
            error.value = `Failed to delete template ${id}.`;
            throw err;
        } finally {
            saving.value = false;
        }
    }

    return {
        items,
        loading,
        saving,
        error,
        fetchTemplates,
        fetchTemplate,
        createTemplate,
        updateTemplate,
        deleteTemplate,
    };
});
