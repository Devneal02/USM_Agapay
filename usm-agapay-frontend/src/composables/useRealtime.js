/**
 * composables/useRealtime.js
 *
 * Manages Laravel Echo (Reverb) WebSocket subscriptions.
 * Subscribes once when a user is authenticated, tears down on logout.
 *
 * Public API:
 *   subscribeToUserChannel(userId)   — user.{userId} private channel
 *   subscribeToTicketChannel(id)     — tickets.{id} private channel
 *   unsubscribeFromTicket(id)        — clean up after leaving a ticket page
 *   teardown()                       — disconnect all channels (logout)
 *
 * Events handled internally:
 *   TicketUpdated      → patchTicketFromPush
 *   NotificationSent   → pushNotification
 *   TicketAssigned     → toastInfo
 */

import { onUnmounted }           from 'vue';
import echo                      from '@/services/echo';
import { useTicketsStore }       from '@/stores/tickets';
import { useNotificationsStore } from '@/stores/notifications';
import { useUiStore }            from '@/stores/ui';

export function useRealtime() {
    const ticketsStore       = useTicketsStore();
    const notificationsStore = useNotificationsStore();
    const uiStore            = useUiStore();

    const _channels = new Map();

    // ── Private channel helpers ──────────────────────────────────

    function _subscribe(channelName, isPresence = false) {
        if (_channels.has(channelName)) return _channels.get(channelName);
        const channel = isPresence
            ? echo.join(channelName)
            : echo.private(channelName);
        _channels.set(channelName, channel);
        return channel;
    }

    function _unsubscribe(channelName) {
        if (_channels.has(channelName)) {
            echo.leave(channelName);
            _channels.delete(channelName);
        }
    }

    // ── Public subscription methods ──────────────────────────────

    /**
     * Subscribe to the authenticated user's private channel.
     * Receives: NotificationSent, TicketAssigned
     */
    function subscribeToUserChannel(userId) {
        const channel = _subscribe(`users.${userId}`);

        channel.listen('.NotificationSent', (payload) => {
            notificationsStore.pushNotification(payload.notification);
        });

        channel.listen('.TicketAssigned', (payload) => {
            uiStore.toastInfo(`Ticket #${payload.ticket_id} has been assigned to you.`);
            ticketsStore.patchTicketFromPush(payload.ticket);
            ticketsStore.fetchAssignedTickets();
            ticketsStore.fetchQueue();
        });

        return channel;
    }

    /**
     * Subscribe to a specific ticket's private channel.
     * Receives: TicketUpdated, TicketCommentAdded, TicketStatusChanged
     */
    function subscribeToTicketChannel(ticketId) {
        const channel = _subscribe(`tickets.${ticketId}`);

        channel.listen('.TicketUpdated', (payload) => {
            ticketsStore.patchTicketFromPush(payload.ticket);
        });

        channel.listen('.TicketStatusChanged', (payload) => {
            ticketsStore.patchTicketFromPush(payload.ticket);
            uiStore.toastInfo(`Ticket status changed to: ${payload.status}`);
        });

        // TicketCommentAdded is handled by the Discussion tab component directly
        // so we only keep it available via the returned channel object
        return channel;
    }

    function unsubscribeFromTicket(ticketId) {
        _unsubscribe(`tickets.${ticketId}`);
    }

    /** Disconnect all subscriptions (call on logout) */
    function teardown() {
        _channels.forEach((_, name) => echo.leave(name));
        _channels.clear();
    }

    // Auto-teardown when the component using this composable unmounts
    onUnmounted(teardown);

    return {
        subscribeToUserChannel,
        subscribeToTicketChannel,
        unsubscribeFromTicket,
        teardown,
    };
}
