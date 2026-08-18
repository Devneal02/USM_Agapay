import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '@/services/api';

const HIDDEN_NOTIFICATION_TYPES = [
    'rbac.role_permissions_changed',
    'rbac.role_created',
    'rbac.role_deleted',
    'rbac.role_updated',
];

const isVisible = (n) =>
    !HIDDEN_NOTIFICATION_TYPES.includes((n.type ?? '').toLowerCase()) &&
    !HIDDEN_NOTIFICATION_TYPES.includes((n.data?.action ?? '').toLowerCase());

export const useNotificationsStore = defineStore('notifications', () => {
    const items      = ref([]);
    const loading    = ref(false);
    const loadingMore = ref(false);
    const error      = ref(null);
    const page       = ref(1);
    const lastPage   = ref(1);
    const total      = ref(0);

    const hasMore    = computed(() => page.value < lastPage.value);
    const unreadCount = computed(() => items.value.filter((n) => !n.read_at).length);
    const hasUnread  = computed(() => unreadCount.value > 0);

    async function fetchNotifications(reset = true) {
        if (reset) {
            page.value = 1;
        }
        loading.value = true;
        error.value = null;

        try {
            const response = await api.get('/notifications', {
                params: { page: page.value, per_page: 20 },
            });
            const body = response.data;
            const fetched = (body.data ?? body).filter(isVisible);

            if (reset) {
                items.value = fetched;
            } else {
                const existingIds = new Set(items.value.map((n) => n.id));
                for (const n of fetched) {
                    if (!existingIds.has(n.id)) items.value.push(n);
                }
            }

            total.value = body.total ?? fetched.length;
            lastPage.value = body.last_page ?? 1;
        } catch (err) {
            error.value = err.response?.data?.message ?? 'Failed to load notifications.';
            if (!reset) page.value--;
        } finally {
            loading.value = false;
        }
    }

    async function fetchMore() {
        if (loadingMore.value || !hasMore.value) return;
        loadingMore.value = true;
        page.value++;
        try {
            const response = await api.get('/notifications', {
                params: { page: page.value, per_page: 20 },
            });
            const body = response.data;
            const fetched = (body.data ?? body).filter(isVisible);
            const existingIds = new Set(items.value.map((n) => n.id));
            for (const n of fetched) {
                if (!existingIds.has(n.id)) items.value.push(n);
            }
            total.value = body.total ?? items.value.length;
            lastPage.value = body.last_page ?? 1;
        } catch (err) {
            page.value--;
            throw err;
        } finally {
            loadingMore.value = false;
        }
    }

    async function markAsRead(id) {
        try {
            await api.patch(`/notifications/${id}/read`);
            const n = items.value.find((n) => n.id === id);
            if (n) n.read_at = new Date().toISOString();
        } catch (err) {
            error.value = err.response?.data?.message ?? 'Failed to mark as read.';
        }
    }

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

    function pushNotification(notification) {
        if (!isVisible(notification)) return;

        // Upsert: if a ticket.new_message notification already exists for this ticket,
        // update it in place and move it to the top instead of creating a duplicate.
        if (notification.type === 'ticket.new_message' && notification.ticket_id) {
            const existingIndex = items.value.findIndex(
                (n) => n.type === 'ticket.new_message' && n.ticket_id === notification.ticket_id,
            );
            if (existingIndex !== -1) {
                const existing = items.value[existingIndex];
                Object.assign(existing, {
                    ...notification,
                    read_at: null,
                    message_count: notification.message_count ?? (existing.message_count ?? 0) + 1,
                });
                items.value.splice(existingIndex, 1);
                items.value.unshift(existing);
                return;
            }
        }

        items.value.unshift(notification);
        total.value++;
        lastPage.value = Math.ceil(total.value / 20);
    }

    return {
        items, loading, loadingMore, error,
        page, lastPage, total, hasMore,
        unreadCount, hasUnread,
        fetchNotifications, fetchMore, markAsRead, markAllAsRead, pushNotification,
    };
});
