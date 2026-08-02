import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/services/api';
import { apiErrorMessage } from '@/utils/format';
import { useTicketsStore } from '@/stores/tickets';

export const useEvaluationsStore = defineStore('evaluations', () => {
    const template = ref(null);
    const templateTicketId = ref(null);
    const my = ref(null);
    const loading = ref(false);
    const saving = ref(false);
    const error = ref(null);

    let inFlightTemplate = null;
    let inFlightTicketId = null;

    async function fetchTicketTemplate(ticketId) {
        if (template.value && templateTicketId.value === ticketId) return template.value;
        if (inFlightTemplate && inFlightTicketId === ticketId) return inFlightTemplate;

        loading.value = true;
        error.value = null;

        const request = api.get(`/tickets/${ticketId}/evaluation-template`)
            .then(({ data }) => {
                const payload = data.data ?? data;
                template.value = { ...payload, _ticketContext: data.ticket_context ?? null };
                templateTicketId.value = ticketId;
                return template.value;
            })
            .catch((err) => {
                error.value = apiErrorMessage(err, 'Failed to load evaluation form.');
                throw err;
            })
            .finally(() => {
                loading.value = false;
                if (inFlightTicketId === ticketId) {
                    inFlightTemplate = null;
                    inFlightTicketId = null;
                }
            });

        inFlightTemplate = request;
        inFlightTicketId = ticketId;
        return request;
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
            my.value = null;
            useTicketsStore().clearCanCreateCache();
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
            my.value = data.data ?? data;
            return my.value;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load evaluations.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    return {
        template,
        templateTicketId,
        my,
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
