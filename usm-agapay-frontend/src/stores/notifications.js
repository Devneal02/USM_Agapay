/**
 * stores/notifications.js
 *
 * Pinia store — in-app notifications (bell icon feed).
 * Syncs from GET /api/notifications and receives push via WebSocket.
 *
 * State shape:
 *   items       — array of notification objects
 *   unreadCount — number of unread notifications
 *   loading     — boolean
 *   error       — string | null
 */

import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '@/services/api';

export const useNotificationsStore = defineStore('notifications', () => {
    // ── State ────────────────────────────────────────────────────
    const items   = ref([]);
    const loading = ref(false);
    const error   = ref(null);

    // ── Getters ──────────────────────────────────────────────────
    const unreadCount = computed(
        () => items.value.filter((n) => !n.read_at).length,
    );

    const hasUnread = computed(() => unreadCount.value > 0);

    // ── Actions ──────────────────────────────────────────────────

    /** GET /api/notifications */
    async function fetchNotifications() {
        loading.value = true;
        error.value   = null;
        try {
            const { data } = await api.get('/notifications');
            items.value = data;
        } catch (err) {
            error.value = err.response?.data?.message ?? 'Failed to load notifications.';
        } finally {
            loading.value = false;
        }
    }

    /** PATCH /api/notifications/:id/read */
    async function markAsRead(id) {
        try {
            await api.patch(`/notifications/${id}/read`);
            const n = items.value.find((n) => n.id === id);
            if (n) n.read_at = new Date().toISOString();
        } catch (err) {
            error.value = err.response?.data?.message ?? 'Failed to mark as read.';
        }
    }

    /** PATCH /api/notifications/read-all */
    async function markAllAsRead() {
        try {
            await api.patch('/notifications/read-all');
            items.value.forEach((n) => {
                if (!n.read_at) n.read_at = new Date().toISOString();
            });
        } catch (err) {
            error.value = err.response?.data?.message ?? 'Failed to mark all as read.';
        }
    }

    /** Called by useRealtime composable when a push arrives */
    function pushNotification(notification) {
        // Prepend so newest is first
        items.value.unshift(notification);
    }

    return {
        // state
        items, loading, error,
        // getters
        unreadCount, hasUnread,
        // actions
        fetchNotifications, markAsRead, markAllAsRead, pushNotification,
    };
});
