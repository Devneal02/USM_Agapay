/**
 * composables/useRealtime.js
 *
 * Manages Laravel Echo (Reverb) WebSocket subscriptions.
 * Subscribes once when a user is authenticated, tears down on logout.
 * Falls back to HTTP polling when WebSocket is unavailable.
 *
 * Public API:
 *   subscribeToUserChannel(userId)   — user.{userId} private channel
 *   subscribeToTicketChannel(id)     — tickets.{id} private channel
 *   unsubscribeFromTicket(id)        — clean up after leaving a ticket page
 *   teardown()                       — disconnect all channels (logout)
 *   onTicketUpdate(callback)         — register a callback for ticket updates
 *   offTicketUpdate(callback)        — unregister a callback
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

    // ── Polling fallback ────────────────────────────────────────
    const NOTIFICATION_POLL_MS  = 30_000;
    const TICKET_POLL_MS        = 10_000;
    let _notifPollTimer         = null;
    let _ticketPollTimers       = new Map();
    let _wsConnected            = false;
    const _ticketUpdateCallbacks = new Set();
    let _activeTicketId         = null;

    function _onWsConnected() {
        _wsConnected = true;
        _stopNotificationPoll();
        _ticketPollTimers.forEach((timer, id) => {
            clearInterval(timer);
            _ticketPollTimers.delete(id);
        });
    }

    function _onWsFailed() {
        _wsConnected = false;
        _startNotificationPoll();
    }

    function _startNotificationPoll() {
        if (_notifPollTimer) return;
        _notifPollTimer = setInterval(() => {
            notificationsStore.fetchNotifications();
        }, NOTIFICATION_POLL_MS);
    }

    function _stopNotificationPoll() {
        if (_notifPollTimer) {
            clearInterval(_notifPollTimer);
            _notifPollTimer = null;
        }
    }

    function _startTicketPoll(ticketId) {
        if (_ticketPollTimers.has(ticketId)) return;
        const timer = setInterval(async () => {
            try {
                const { data } = await api.get(`/tickets/${ticketId}`);
                const ticket = data.data ?? data;
                ticketsStore.patchTicketFromPush(ticket);
                _ticketUpdateCallbacks.forEach((cb) => cb(ticket));
            } catch {
                // non-critical, ignore
            }
        }, TICKET_POLL_MS);
        _ticketPollTimers.set(ticketId, timer);
    }

    function _stopTicketPoll(ticketId) {
        const timer = _ticketPollTimers.get(ticketId);
        if (timer) {
            clearInterval(timer);
            _ticketPollTimers.delete(ticketId);
        }
    }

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
     * Falls back to polling if WebSocket fails to connect.
     */
    function subscribeToUserChannel(userId) {
        const channelName = `users.${userId}`;
        const channel = _subscribe(channelName);

        channel.listen('.NotificationSent', (payload) => {
            _onWsConnected();
            const n = payload.notification ?? {};
            const type = String(n.type ?? n.data?.action ?? '').toLowerCase();
            if (RBAC_NOTIFICATION_TYPES.includes(type)) {
                _handleRbacChange();
            }
            notificationsStore.pushNotification(n);
        });

        channel.listen('.TicketAssigned', (payload) => {
            _onWsConnected();
            uiStore.toastInfo(`Ticket #${payload.ticket_id} has been assigned to you.`);
            ticketsStore.patchTicketFromPush(payload.ticket);
            ticketsStore.fetchAssignedTickets();
            ticketsStore.fetchQueue();
            ticketsStore.fetchNewTicketCount();
        });

        channel.error(() => {
            _onWsFailed();
        });

        // If WebSocket is not configured (empty key), start polling immediately
        if (!import.meta.env.VITE_REVERB_APP_KEY) {
            _onWsFailed();
        }

        return channel;
    }

    /**
     * Subscribe to a specific ticket's private channel.
     * Receives: TicketUpdated, TicketCommentAdded, TicketStatusChanged
     * Falls back to polling if WebSocket is unavailable.
     */
    function subscribeToTicketChannel(ticketId) {
        _activeTicketId = ticketId;
        const channelName = `tickets.${ticketId}`;
        const channel = _subscribe(channelName);

        channel.listen('.TicketUpdated', (payload) => {
            _onWsConnected();
            ticketsStore.patchTicketFromPush(payload.ticket);
            _ticketUpdateCallbacks.forEach((cb) => cb(payload.ticket));
            _ackDelivered(payload.ticket);
        });

        channel.listen('.TicketStatusChanged', (payload) => {
            _onWsConnected();
            ticketsStore.patchTicketFromPush(payload.ticket);
            uiStore.toastInfo(`Ticket status changed to: ${payload.status}`);
        });

        // Start polling if WebSocket is not connected
        if (!_wsConnected) {
            _startTicketPoll(ticketId);
        }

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
        _stopTicketPoll(ticketId);
        _unsubscribe(`tickets.${ticketId}`);
        if (_activeTicketId === ticketId) _activeTicketId = null;
    }

    /** Register a callback for when ticket data arrives via realtime or poll */
    function onTicketUpdate(callback) {
        _ticketUpdateCallbacks.add(callback);
    }

    /** Unregister a ticket update callback */
    function offTicketUpdate(callback) {
        _ticketUpdateCallbacks.delete(callback);
    }

    /** Disconnect all subscriptions (call on logout) */
    function teardown() {
        _channels.forEach((_, name) => echo.leave(name));
        _channels.clear();
        _stopNotificationPoll();
        _ticketPollTimers.forEach((timer) => clearInterval(timer));
        _ticketPollTimers.clear();
        _ticketUpdateCallbacks.clear();
        _activeTicketId = null;
        _wsConnected = false;
    }

    // Auto-teardown when the component using this composable unmounts
    onUnmounted(teardown);

    return {
        subscribeToUserChannel,
        subscribeToTicketChannel,
        unsubscribeFromTicket,
        onTicketUpdate,
        offTicketUpdate,
        teardown,
    };
}
