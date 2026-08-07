/**
 * composables/useRealtime.js
 *
 * Manages Laravel Echo (Reverb) WebSocket subscriptions.
 * Subscribes once when a user is authenticated, tears down on logout.
 *
 * Public API:
 *   subscribeToUserChannel(userId)   - user.{userId} private channel
 *   subscribeToTicketChannel(id)     - tickets.{id} private channel
 *   unsubscribeFromTicket(id)        - clean up after leaving a ticket page
 *   teardown()                       - disconnect all channels (logout)
 *
 * Events handled internally:
 *   TicketUpdated      → patchTicketFromPush
 *   NotificationSent   → pushNotification
 *   TicketAssigned     → toastInfo
 */

import { onUnmounted }           from 'vue';
import echo                      from '@/services/echo';
import api                      from '@/services/api';
import { useTicketsStore }       from '@/stores/tickets';
import { useNotificationsStore } from '@/stores/notifications';
import { useServicesStore }      from '@/stores/services';
import { useUiStore }            from '@/stores/ui';
import { useAuthStore }          from '@/stores/auth';

/**
 * Notification types whose arrival means the current user's roles or
 * permissions changed server-side. We refresh the auth snapshot and drop
 * any permission-sensitive caches so RBAC edits take effect immediately.
 */
const RBAC_NOTIFICATION_TYPES = [
    'rbac.role_permissions_changed',
    'rbac.role_created',
    'rbac.role_deleted',
    'rbac.role_updated',
    'user.permission_granted',
    'user.permission_revoked',
];

export function useRealtime() {
    const ticketsStore       = useTicketsStore();
    const notificationsStore = useNotificationsStore();
    const servicesStore      = useServicesStore();
    const uiStore            = useUiStore();
    const authStore          = useAuthStore();

    let rbacRefreshInFlight = false;

    function _handleRbacChange() {
        ticketsStore.clearCanCreateCache();
        servicesStore.invalidateAvailableCache();

        if (rbacRefreshInFlight) return;
        rbacRefreshInFlight = true;
        authStore.fetchMe().finally(() => {
            rbacRefreshInFlight = false;
        });
    }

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
            const n = payload.notification ?? {};
            const type = String(n.type ?? n.data?.action ?? '').toLowerCase();
            if (RBAC_NOTIFICATION_TYPES.includes(type)) {
                _handleRbacChange();
            }
            notificationsStore.pushNotification(n);
        });

        channel.listen('.TicketAssigned', (payload) => {
            uiStore.toastInfo(`Ticket #${payload.ticket_id} has been assigned to you.`);
            ticketsStore.patchTicketFromPush(payload.ticket);
            ticketsStore.fetchAssignedTickets();
            ticketsStore.fetchQueue();
            ticketsStore.fetchNewTicketCount();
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
            _ackDelivered(payload.ticket);
        });

        channel.listen('.TicketStatusChanged', (payload) => {
            ticketsStore.patchTicketFromPush(payload.ticket);
            uiStore.toastInfo(`Ticket status changed to: ${payload.status}`);
        });

        // TicketCommentAdded is handled by the Discussion tab component directly
        // so we only keep it available via the returned channel object
        return channel;
    }

    /**
     * Fire-and-forget delivery acknowledgement for comments that reached this
     * client via the realtime channel. Only other users' comments are acked.
     * This is the "Delivered" state in the sent → delivered → seen chain.
     */
    function _ackDelivered(ticket) {
        const me = authStore.user?.id;
        if (!me || !ticket || !Array.isArray(ticket.comments)) return;

        ticket.comments
            .filter((c) => c?.user?.id && Number(c.user.id) !== Number(me) && !c.delivered_at)
            .forEach((c) => {
                api.post(`/tickets/${ticket.id}/comments/${c.id}/delivered`)
                    .then(({ data }) => ticketsStore.patchCommentState(ticket.id, c.id, {
                        delivered_at: data.delivered_at,
                        seen_at: data.seen_at,
                    }))
                    .catch(() => { /* non-critical, ignore */ });
            });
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
