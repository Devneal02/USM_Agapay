import { defineStore } from 'pinia';
import { reactive, ref } from 'vue';
import api from '@/services/api';
import { apiErrorMessage } from '@/utils/format';

export const useAuditStore = defineStore('audit', () => {
    const items = ref([]);
    const loading = ref(false);
    const error = ref(null);

    const pagination = reactive({
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0,
    });

    async function fetchAuditLogs(params = {}) {
        loading.value = true;
        error.value = null;

        try {
            const { data } = await api.get('/audit', { params });
            items.value = data.data ?? [];
            Object.assign(pagination, {
                current_page: data.current_page ?? 1,
                last_page: data.last_page ?? 1,
                per_page: data.per_page ?? items.value.length,
                total: data.total ?? items.value.length,
            });
            return items.value;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load audit logs.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    return {
        items,
        loading,
        error,
        pagination,
        fetchAuditLogs,
    };
});
