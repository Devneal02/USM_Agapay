import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/services/api';
import { apiErrorMessage } from '@/utils/format';

export const usePerformanceReportsStore = defineStore('performanceReports', () => {
    const staffMetrics = ref(null);
    const officeMetrics = ref(null);
    const universityMetrics = ref(null);
    const staffRankings = ref(null);
    const officeRankings = ref(null);
    const auditLogs = ref({ data: [] });
    const ticketAnalytics = ref(null);
    const loading = ref(false);
    const error = ref(null);

    async function fetchStaffMetrics(params = {}) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get('/reports/performance/staff', { params });
            staffMetrics.value = data.data;
            return data.data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load staff performance.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchStaffDetail(staffId, params = {}) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get(`/reports/performance/staff/${staffId}`, { params });
            staffMetrics.value = data.data;
            return data.data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load staff detail.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchStaffRankings(params = {}) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get('/reports/performance/staff-ranking', { params });
            staffRankings.value = data.data;
            return data.data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load staff rankings.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchOfficeMetrics(params = {}) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get('/reports/performance/office', { params });
            officeMetrics.value = data.data;
            return data.data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load office performance.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchOfficeDetail(officeId, params = {}) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get(`/reports/performance/office/${officeId}`, { params });
            officeMetrics.value = data.data;
            return data.data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load office detail.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchOfficeRankings(params = {}) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get('/reports/performance/offices/ranking', { params });
            officeRankings.value = data.data;
            return data.data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load office rankings.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchUniversityMetrics(params = {}) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get('/reports/performance/university', { params });
            universityMetrics.value = data.data;
            return data.data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load university metrics.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchAuditLogs(params = {}) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get('/reports/performance/audit-logs', { params });
            auditLogs.value = data;
            return data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load audit logs.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function fetchTicketAnalytics(params = {}) {
        loading.value = true;
        error.value = null;
        try {
            const { data } = await api.get('/reports/performance/ticket-analytics', { params });
            ticketAnalytics.value = data.data;
            return data.data;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load ticket analytics.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    return {
        staffMetrics,
        officeMetrics,
        universityMetrics,
        staffRankings,
        officeRankings,
        auditLogs,
        ticketAnalytics,
        loading,
        error,
        fetchStaffMetrics,
        fetchStaffDetail,
        fetchStaffRankings,
        fetchOfficeMetrics,
        fetchOfficeDetail,
        fetchOfficeRankings,
        fetchUniversityMetrics,
        fetchAuditLogs,
        fetchTicketAnalytics,
    };
});
