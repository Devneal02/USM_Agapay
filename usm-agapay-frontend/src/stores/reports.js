import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/services/api';
import { apiErrorMessage } from '@/utils/format';

export const useReportsStore = defineStore('reports', () => {
    const tickets = ref(null);
    const arta = ref(null);
    const offices = ref([]);
    const evaluations = ref(null);
    const summary = ref(null);
    const loading = ref(false);
    const error = ref(null);

    const ARTA_TTL = 60_000;
    let artaFetchedAt = 0;

    async function fetchArta({ force = false } = {}) {
        if (!force && arta.value && Date.now() - artaFetchedAt < ARTA_TTL) {
            return arta.value;
        }

        try {
            const res = await api.get('/reports/arta');
            arta.value = res.data.data ?? null;
            artaFetchedAt = Date.now();
            return arta.value;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load reports.');
            throw err;
        }
    }

    async function fetchReports(params = {}) {
        loading.value = true;
        error.value = null;

        try {
            const [ticketRes, artaRes, officeRes, evaluationRes, summaryRes] = await Promise.allSettled([
                api.get('/reports/tickets', { params }),
                api.get('/reports/arta', { params }),
                api.get('/reports/offices', { params }),
                api.get('/reports/evaluations', { params }),
                api.get('/reports/admin-summary', { params }),
            ]);

            tickets.value = ticketRes.status === 'fulfilled' ? ticketRes.value.data.data : null;
            arta.value = artaRes.status === 'fulfilled' ? artaRes.value.data.data : null;
            offices.value = officeRes.status === 'fulfilled' ? (officeRes.value.data.data ?? []) : [];
            evaluations.value = evaluationRes.status === 'fulfilled' ? evaluationRes.value.data.data : null;
            summary.value = summaryRes.status === 'fulfilled' ? summaryRes.value.data.data : null;

            return {
                tickets: tickets.value,
                arta: arta.value,
                offices: offices.value,
                evaluations: evaluations.value,
                summary: summary.value,
            };
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load reports.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    return {
        tickets,
        arta,
        offices,
        evaluations,
        summary,
        loading,
        error,
        fetchArta,
        fetchReports,
    };
});

