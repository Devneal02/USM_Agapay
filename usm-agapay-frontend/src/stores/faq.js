import { defineStore } from 'pinia';
import { reactive, ref } from 'vue';
import api from '@/services/api';
import { apiErrorMessage } from '@/utils/format';

export const useFaqStore = defineStore('faq', () => {
    const items = ref([]);
    const loading = ref(false);
    const saving = ref(false);
    const error = ref(null);

    const pagination = reactive({
        current_page: 1,
        last_page: 1,
        per_page: 50,
        total: 0,
    });

    async function fetchFaqs(params = {}) {
        loading.value = true;
        error.value = null;

        try {
            const { data } = await api.get('/faqs', { params });
            items.value = data.data ?? [];
            Object.assign(pagination, {
                current_page: data.current_page ?? 1,
                last_page: data.last_page ?? 1,
                per_page: data.per_page ?? items.value.length,
                total: data.total ?? items.value.length,
            });
            return items.value;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load FAQs.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function createFaq(payload) {
        saving.value = true;
        try {
            const { data } = await api.post('/faqs', payload);
            return data.data;
        } finally {
            saving.value = false;
        }
    }

    async function updateFaq(id, payload) {
        saving.value = true;
        try {
            const { data } = await api.put(`/faqs/${id}`, payload);
            return data.data;
        } finally {
            saving.value = false;
        }
    }

    async function deleteFaq(id) {
        saving.value = true;
        try {
            await api.delete(`/faqs/${id}`);
        } finally {
            saving.value = false;
        }
    }

    return {
        items,
        loading,
        saving,
        error,
        pagination,
        fetchFaqs,
        createFaq,
        updateFaq,
        deleteFaq,
    };
});
