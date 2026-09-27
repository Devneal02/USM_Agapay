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
 *   Events carry refresh signals only. Protected data always comes from the API.
 */

import { onUnmounted }           from 'vue';
import echo                      from '@/services/echo';
import api                      from '@/services/api';
import { useTicketsStore }       from '@/stores/tickets';
import { useNotificationsStore } from '@/stores/notifications';
import { useServicesStore }      from '@/stores/services';
import { useUiStore }            from '@/stores/ui';
import { useAuthStore }          from '@/stores/auth';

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
    let _activeUserId           = null;
    let _connectionBound        = false;
    const _connection = echo.connector?.pusher?.connection;

    function _refreshNotifications() {
        if (_activeUserId && String(authStore.user?.id) === String(_activeUserId)
            && authStore.hasPermission('notifications.view')) {
            notificationsStore.fetchNotifications();
        }
    }

    function _connectionChanged({ current }) {
        if (current !== 'connected') _onWsFailed();
        // The private channel's subscribed callback handles reconnect catch-up.
    }

    function _onWsConnected() {
        _wsConnected = true;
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
        if (_notifPollTimer || !_activeUserId) return;
        _notifPollTimer = setInterval(() => {
            _refreshNotifications();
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
            const sessionToken = authStore.token;
            try {
                const { data } = await api.get(`/tickets/${ticketId}`);
                if (!_ticketPollTimers.has(ticketId) || authStore.token !== sessionToken) return;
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
        if (_activeUserId === userId && _channels.has(channelName)) return _channels.get(channelName);
        if (_activeUserId) _unsubscribe(`users.${_activeUserId}`);
        _activeUserId = userId;
        if (!_connectionBound && _connection) {
            _connection.bind('state_change', _connectionChanged);
            _connectionBound = true;
        }
        // Remain covered until private-channel authorization actually succeeds.
        _startNotificationPoll();
        const channel = _subscribe(channelName);
        channel.subscribed(() => {
            if (_channels.get(channelName) !== channel) return;
            _stopNotificationPoll();
            _refreshNotifications();
        });

        channel.listen('.NotificationSent', () => {
            if (_channels.get(channelName) !== channel) return;
            _handleRbacChange();
            _refreshNotifications();
        });

        channel.listen('.TicketAssigned', () => {
            _onWsConnected();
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

        let refreshing = false;
        let refreshAgain = false;
        async function refreshTicket() {
            if (refreshing) {
                refreshAgain = true;
                return;
            }
            refreshing = true;
            _onWsConnected();
            const sessionToken = authStore.token;
            try {
                do {
                    refreshAgain = false;
                    const { data } = await api.get(`/tickets/${ticketId}`);
                    if (_channels.get(channelName) !== channel || authStore.token !== sessionToken) return;
                    const ticket = data.data ?? data;
                    ticketsStore.patchTicketFromPush(ticket);
                    _ticketUpdateCallbacks.forEach((cb) => cb(ticket));
                    _ackDelivered(ticket);
                } while (refreshAgain);
            } catch (err) {
                if (_channels.get(channelName) !== channel || authStore.token !== sessionToken) return;
                if ([401, 403, 404].includes(err.response?.status)) {
                    _unsubscribe(channelName);
                    _stopTicketPoll(ticketId);
                    if (ticketsStore.current?.id === ticketId) ticketsStore.current = null;
                }
            } finally {
                refreshing = false;
            }
        }
        channel.listen('.TicketUpdated', refreshTicket);
        channel.listen('.TicketStatusChanged', refreshTicket);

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
        _activeUserId = null;
        if (_connectionBound) _connection.unbind('state_change', _connectionChanged);
        _connectionBound = false;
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
