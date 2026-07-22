import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/services/api';
import { apiErrorMessage } from '@/utils/format';

export const useEvaluationsStore = defineStore('evaluations', () => {
    const template = ref(null);
    const loading = ref(false);
    const saving = ref(false);
    const error = ref(null);

    async function fetchTicketTemplate(ticketId) {
        loading.value = true;
        error.value = null;

        try {
            const { data } = await api.get(`/tickets/${ticketId}/evaluation-template`);
            const payload = data.data ?? data;
            template.value = { ...payload, _ticketContext: data.ticket_context ?? null };
            return template.value;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load evaluation form.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchEvaluation(evaluationId) {
        loading.value = true;
        error.value = null;

        try {
            const { data } = await api.get(`/evaluations/${evaluationId}`);
            return data.data ?? data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load evaluation details.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function submitEvaluation(ticketId, answers) {
        saving.value = true;
        error.value = null;

        try {
            const { data } = await api.post(`/evaluations`, {
                ticket_id: ticketId,
                answers,
            });
            return data.data ?? data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to submit evaluation.');
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function fetchEvaluations(params = {}) {
        loading.value = true;
        error.value = null;

        try {
            const { data } = await api.get('/evaluations', { params });
            return data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load evaluations.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function deleteEvaluation(evaluationId) {
        loading.value = true;
        error.value = null;

        try {
            await api.delete(`/evaluations/${evaluationId}`);
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to delete evaluation.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchMyEvaluations() {
        loading.value = true;
        error.value = null;

        try {
            const { data } = await api.get('/evaluations/my');
            return data.data ?? data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load evaluations.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    return {
        template,
        loading,
        saving,
        error,
        fetchTicketTemplate,
        fetchEvaluation,
        submitEvaluation,
        fetchEvaluations,
        deleteEvaluation,
        fetchMyEvaluations,
    };
});
