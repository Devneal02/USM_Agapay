import { defineStore } from 'pinia';
import { reactive, ref } from 'vue';
import api from '@/services/api';
import { apiErrorMessage } from '@/utils/format';

export const useServicesStore = defineStore('services', () => {
    const items = ref([]);
    const current = ref(null);
    const loading = ref(false);
    const saving = ref(false);
    const error = ref(null);
    let fetchSeq = 0;

    const availableItems = ref([]);
    const availableLoading = ref(false);
    const availableVersion = ref(0);
    const availableCache = new Map();
    const availableInflight = new Map();
    let availableSeq = 0;

    const pagination = reactive({
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0,
    });

    async function fetchServices(params = {}) {
        const seq = ++fetchSeq;
        loading.value = true;
        error.value = null;

        try {
            const { data } = await api.get('/services', { params });
            if (seq !== fetchSeq) return items.value;
            items.value = data.data ?? data;
            Object.assign(pagination, {
                current_page: data.current_page ?? 1,
                last_page: data.last_page ?? 1,
                per_page: data.per_page ?? items.value.length,
                total: data.total ?? items.value.length,
            });

            return items.value;
        } catch (err) {
            if (seq !== fetchSeq) throw err;
            error.value = apiErrorMessage(err, 'Failed to load services.');
            console.error('fetchServices error:', err);
            throw err;
        } finally {
            if (seq === fetchSeq) loading.value = false;
        }
    }

    /**
     * Fetch the client-facing service catalog. Results are cached for the
     * lifetime of the page session (no TTL) so re-opening the create page
     * never re-hits the network. The cache is only dropped explicitly via
     * invalidateAvailableCache() (RBAC changes, after a ticket submission).
     */
    async function fetchAvailableServices(params = {}) {
        const key = params?.q ?? '';
        if (availableCache.has(key)) {
            availableItems.value = availableCache.get(key);
            return availableCache.get(key);
        }
        if (availableInflight.has(key)) return availableInflight.get(key);

        const seq = ++availableSeq;
        availableLoading.value = true;

        const p = (async () => {
            try {
                const { data } = await api.get('/services/available', { params });
                const list = data.data ?? data;
                availableCache.set(key, list);
                if (seq === availableSeq) {
                    availableItems.value = list;
                    error.value = null;
                }
                return list;
            } catch (err) {
                availableCache.delete(key);
                if (seq === availableSeq) {
                    error.value = apiErrorMessage(err, 'Failed to load services.');
                    console.error('fetchAvailableServices error:', err);
                }
                throw err;
            } finally {
                if (seq === availableSeq) availableLoading.value = false;
                availableInflight.delete(key);
            }
        })();

        availableInflight.set(key, p);
        return p;
    }

    /**
     * Invalidate the /services/available cache (e.g. on RBAC changes or
     * after a ticket submission). Bumps availableVersion so mounted views
     * can watch it and refetch immediately. The currently rendered list is
     * left in place to avoid flashing the UI; it is swapped by the refetch.
     */
    function invalidateAvailableCache() {
        availableCache.clear();
        availableInflight.clear();
        availableVersion.value++;
    }

    async function fetchService(id) {
        loading.value = true;
        error.value = null;

        try {
            const { data } = await api.get(`/services/${id}`);
            current.value = data.data ?? data;
            return current.value;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to load service.');
            throw err;
        } finally {
            loading.value = false;
        }
    }

    async function createService(payload) {
        saving.value = true;
        error.value = null;

        try {
            const { data } = await api.post('/services', payload);
            const service = data.data ?? data;
            items.value.unshift(service);
            return service;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to create service.');
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function updateService(id, payload) {
        saving.value = true;
        error.value = null;

        try {
            const { data } = await api.patch(`/services/${id}`, payload);
            const service = data.data ?? data;
            const index = items.value.findIndex((item) => item.id === id);
            if (index !== -1) items.value[index] = service;
            if (current.value?.id === id) current.value = service;
            return service;
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to update service.');
            throw err;
        } finally {
            saving.value = false;
        }
    }

    async function deleteService(id) {
        saving.value = true;
        error.value = null;

        try {
            await api.delete(`/services/${id}`);
            items.value = items.value.filter((item) => item.id !== id);
        } catch (err) {
            error.value = apiErrorMessage(err, 'Failed to disable service.');
            throw err;
        } finally {
            saving.value = false;
        }
    }

    return {
        items,
        current,
        loading,
        saving,
        error,
        pagination,
        availableItems,
        availableLoading,
        availableVersion,
        fetchServices,
        fetchAvailableServices,
        invalidateAvailableCache,
        fetchService,
        createService,
        updateService,
        deleteService,
    };
});
