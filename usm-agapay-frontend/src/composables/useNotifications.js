/**
 * composables/useNotifications.js
 *
 * Composable over the notifications Pinia store.
 * Components call this instead of importing the store directly.
 */

import { useNotificationsStore } from '@/stores/notifications';
import { storeToRefs }           from 'pinia';

export function useNotifications() {
    const store = useNotificationsStore();
    const { items, loading, error, unreadCount, hasUnread } = storeToRefs(store);

    return {
        // reactive state
        items, loading, error, unreadCount, hasUnread,
        // actions
        fetchNotifications: store.fetchNotifications,
        markAsRead:         store.markAsRead,
        markAllAsRead:      store.markAllAsRead,
        pushNotification:   store.pushNotification,
    };
}
