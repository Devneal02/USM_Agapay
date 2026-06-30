import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/services/api';
import { apiErrorMessage } from '@/utils/format';

export const useReportsStore = defineStore('reports', () => {
    const tickets = ref(null);
    const arta = ref(null);
    const offices = ref([]);
    const evaluations = ref(null);
    const loading = ref(false);
    const error = ref(null);

    async function fetchReports(params = {}) {
        loading.value = true;
        error.value = null;

        try {
            const [ticketRes, artaRes, officeRes, evaluationRes] = await Promise.all([
                api.get('/reports/tickets', { params }),
                api.get('/reports/arta', { params }),
                api.get('/reports/offices', { params }),
                api.get('/reports/evaluations', { params }),
            ]);

            tickets.value = ticketRes.data.data;
            arta.value = artaRes.data.data;
            offices.value = officeRes.data.data ?? [];
            evaluations.value = evaluationRes.data.data;

            return {
                tickets: tickets.value,
                arta: arta.value,
                offices: offices.value,
                evaluations: evaluations.value,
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
        loading,
        error,
        fetchReports,
    };
});
