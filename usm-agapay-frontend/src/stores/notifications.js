import { defineStore } from 'pinia';
import { ref, computed, watch } from 'vue';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';

const HIDDEN_NOTIFICATION_TYPES = [
    'rbac.role_permissions_changed',
    'rbac.role_created',
    'rbac.role_deleted',
    'rbac.role_updated',
];

const ARTA_NOTIFICATION_TYPES = [
    'arta.warning',
    'arta.breached',
    'ticket.arta_warning',
    'ticket.arta_breached',
    'arta_warning',
    'arta_breached',
];

const isVisible = (n, isClient = false) => {
    const type = (n.type ?? '').toLowerCase();
    const action = (n.data?.action ?? '').toLowerCase();
    if (HIDDEN_NOTIFICATION_TYPES.includes(type) || HIDDEN_NOTIFICATION_TYPES.includes(action)) return false;
    if (isClient && (ARTA_NOTIFICATION_TYPES.includes(type) || ARTA_NOTIFICATION_TYPES.includes(action))) return false;
    return true;
};

export const useNotificationsStore = defineStore('notifications', () => {
    const auth = useAuthStore();
    let requestVersion = 0;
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

    watch(() => auth.token, () => {
        requestVersion++;
        items.value = [];
        page.value = lastPage.value = 1;
        total.value = 0;
        loading.value = loadingMore.value = false;
        error.value = null;
    });

    async function fetchNotifications(reset = true) {
        const version = ++requestVersion;
        const token = auth.token;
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
            if (version !== requestVersion || token !== auth.token) return;
            const fetched = (body.data ?? body).filter((n) => isVisible(n, auth.isClient));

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
            if (version !== requestVersion || token !== auth.token) return;
            error.value = err.response?.data?.message ?? 'Failed to load notifications.';
            if (!reset) page.value--;
        } finally {
            if (version === requestVersion) loading.value = false;
        }
    }

    async function fetchMore() {
        if (loadingMore.value || !hasMore.value) return;
        loadingMore.value = true;
        const version = requestVersion;
        const token = auth.token;
        page.value++;
        try {
            const response = await api.get('/notifications', {
                params: { page: page.value, per_page: 20 },
            });
            const body = response.data;
            if (version !== requestVersion || token !== auth.token) return;
            const fetched = (body.data ?? body).filter((n) => isVisible(n, auth.isClient));
            const existingIds = new Set(items.value.map((n) => n.id));
            for (const n of fetched) {
                if (!existingIds.has(n.id)) items.value.push(n);
            }
            total.value = body.total ?? items.value.length;
            lastPage.value = body.last_page ?? 1;
        } catch (err) {
            if (version !== requestVersion || token !== auth.token) return;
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
        if (!isVisible(notification, auth.isClient)) return;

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
