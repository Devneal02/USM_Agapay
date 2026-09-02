/**
 * stores/offices.js
 *
 * Pinia store — university office list used for dropdowns, routing, and
 * staff assignment. Loaded once on first access and cached.
 *
 * State shape:
 *   items       — array of office objects
 *   current     — office the authenticated staff member belongs to
 *   loading     — boolean
 *   error       — string | null
 */

import { defineStore } from 'pinia';
import { ref, computed, reactive } from 'vue';
import api from '@/services/api';

export const useOfficesStore = defineStore('offices', () => {
    // ── State ────────────────────────────────────────────────────
    const items   = ref([]);
    const current = ref(null);
    const loading = ref(false);
    const error   = ref(null);

    const pagination = reactive({
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0,
    });

    // ── Getters ──────────────────────────────────────────────────
    const officeOptions = computed(() =>
        items.value.map((o) => ({ label: o.name, value: o.id })),
    );

    function findById(id) {
        return items.value.find((o) => o.id === id) ?? null;
    }

    // ── Actions ──────────────────────────────────────────────────

    /** GET /api/offices — load all offices (cached after first call) */
    async function fetchOffices(params = {}) {
        loading.value = true;
        error.value   = null;
        try {
            const { data } = await api.get('/offices', { params });
            items.value = data.data ?? data;
            Object.assign(pagination, {
                current_page: data.current_page ?? 1,
                last_page: data.last_page ?? 1,
                per_page: data.per_page ?? items.value.length,
                total: data.total ?? items.value.length,
            });
        } catch (err) {
            error.value = err.response?.data?.message ?? 'Failed to load offices.';
        } finally {
            loading.value = false;
        }
    }

    /** GET /api/offices/:id */
    async function fetchOffice(id) {
        loading.value = true;
        error.value   = null;
        try {
            const { data } = await api.get(`/offices/${id}`);
            const office = data.data ?? data;
            current.value = office;
            const idx = items.value.findIndex((o) => o.id === id);
            if (idx === -1) items.value.push(office);
            else items.value[idx] = office;
            return office;
        } catch (err) {
            error.value = err.response?.data?.message ?? 'Failed to load office.';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    /** POST /api/offices */
    async function createOffice(payload) {
        const { data } = await api.post('/offices', payload);
        const office = data.data ?? data;
        items.value.push(office);
        return office;
    }

    /** PUT /api/offices/:id */
    async function updateOffice(id, payload) {
        const { data } = await api.put(`/offices/${id}`, payload);
        const office = data.data ?? data;
        const idx = items.value.findIndex((o) => o.id === id);
        if (idx !== -1) items.value[idx] = office;
        if (current.value?.id === id) current.value = office;
        return office;
    }

    /** DELETE /api/offices/:id */
    async function deleteOffice(id) {
        await api.delete(`/offices/${id}`);
        items.value = items.value.filter((o) => o.id !== id);
    }

    return {
        // state
        items, current, loading, error, pagination,
        // getters
        officeOptions, findById,
        // actions
        fetchOffices, fetchOffice, createOffice, updateOffice, deleteOffice,
    };
});
