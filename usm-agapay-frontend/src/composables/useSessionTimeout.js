/**
 * composables/useSessionTimeout.js
 *
 * Idle-session timeout for the authenticated SPA shell.
 *
 * Semantics (matches backend `EnsureSessionActive` + `/auth/pulse`):
 *   • Only REAL user input resets the idle clock. Background API polling and
 *     websocket traffic MUST NOT keep the session alive.
 *   • After `idleMinutes` of no user input, the session is considered idle.
 *     A warning modal is shown `warningSeconds` before that point with a
 *     countdown + "Stay signed in" action.
 *   • "Stay signed in" (or any subsequent user input) refreshes the backend
 *     token's `last_used_at` via POST /api/auth/pulse.
 *   • If the countdown reaches zero, the session expires and the SPA logs out.
 *
 * The backend independently enforces the same window: any request carrying an
 * idle token past the threshold is rejected with 401. The frontend therefore
 * is a UX layer on top of the authoritative backend check.
 */

import { onBeforeUnmount, ref } from 'vue';
import { useAuthStore } from '@/stores/auth';
import api from '@/services/api';

const DEFAULT_IDLE_MINUTES = 60;
const DEFAULT_WARNING_SECONDS = 60;
// Debounce real-user-input pulses so an active user generates at most one
// request per minute — plenty to stay far inside the backend idle window
// while avoiding a request on every keystroke / scroll.
const PULSE_DEBOUNCE_MS = 60_000;

// User-input events only. Background traffic (polling / websocket) never
// touches this clock. `scroll` uses capture to catch wheel-scroll on inner
// containers (window scroll does not bubble).
const USER_EVENTS = [
  'mousedown',
  'pointerdown',
  'keydown',
  'touchstart',
  'wheel',
  'scroll',
];

export function useSessionTimeout(options = {}) {
  const idleMinutes = options.idleMinutes ?? DEFAULT_IDLE_MINUTES;
  const warningSeconds = options.warningSeconds ?? DEFAULT_WARNING_SECONDS;

  const showWarning = ref(false);
  const secondsRemaining = ref(0);

  let active = false;
  let userEventsBound = false;
  let lastActivityAt = 0;
  let lastPulseAt = 0;
  let tickTimer = null;

  // ── Activity clock ────────────────────────────────────────────────

  function onUserActivity() {
    lastActivityAt = Date.now();
    if (showWarning.value) {
      hideWarning();
    }
    maybePulse();
  }

  function maybePulse() {
    const now = Date.now();
    if (now - lastPulseAt >= PULSE_DEBOUNCE_MS) {
      lastPulseAt = now;
      sendPulse();
    }
  }

  function sendPulse() {
    const auth = useAuthStore();
    if (!auth.token) return;
    // fire-and-forget — a stale/idle 401 is handled by the api.js interceptor
    api.post('/auth/pulse').catch(() => {});
  }

  function hideWarning() {
    showWarning.value = false;
    secondsRemaining.value = 0;
  }

  // ── Timeout computation ───────────────────────────────────────────

  function idleMs() {
    return idleMinutes * 60_000;
  }

  function remainingMs() {
    return Math.max(0, idleMs() - (Date.now() - lastActivityAt));
  }

  function evaluate() {
    if (!active) return;

    const remaining = remainingMs();

    if (showWarning.value) {
      secondsRemaining.value = Math.ceil(remaining / 1000);
      if (remaining <= 0) {
        expire();
      }
      return;
    }

    if (remaining <= warningSeconds * 1000) {
      showWarning.value = true;
      secondsRemaining.value = Math.ceil(remaining / 1000);
    }
  }

  function tick() {
    if (!active) return;
    evaluate();
  }

  // ── Public actions ────────────────────────────────────────────────

  /**
   * User clicked "Stay signed in" in the warning modal — reset the clock and
   * pulse the backend immediately so last_used_at is refreshed.
   */
  function stayLoggedIn() {
    lastActivityAt = Date.now();
    lastPulseAt = 0; // force a fresh pulse now, regardless of debounce
    sendPulse();
    hideWarning();
  }

  /**
   * Idle window elapsed with no user input. Clear local state and hard-navigate
   * to /login so the whole SPA (stores, realtime, timers) is torn down. The
   * backend has already revoked the token by this point (or will reject the
   * logout call), so the 401 interceptor keeps us safe.
   */
  function expire() {
    stop();
    const auth = useAuthStore();
    auth
      .logout()
      .catch(() => {})
      .finally(() => {
        if (window.location.pathname !== '/login') {
          window.location.href = '/login?session=expired';
        }
      });
  }

  // ── Lifecycle ─────────────────────────────────────────────────────

  function start() {
    const auth = useAuthStore();
    if (active || !auth.token) return;

    active = true;
    lastActivityAt = Date.now();
    lastPulseAt = Date.now();
    bindUserEvents();
    tickTimer = window.setInterval(tick, 1000);
  }

  function stop() {
    active = false;
    if (tickTimer) {
      window.clearInterval(tickTimer);
      tickTimer = null;
    }
    unbindUserEvents();
    hideWarning();
  }

  function bindUserEvents() {
    if (userEventsBound || typeof window === 'undefined') return;
    userEventsBound = true;
    for (const eventName of USER_EVENTS) {
      window.addEventListener(eventName, onUserActivity, {
        passive: true,
        capture: eventName === 'scroll',
      });
    }
    document.addEventListener('visibilitychange', onVisibilityChange);
  }

  function unbindUserEvents() {
    if (!userEventsBound) return;
    userEventsBound = false;
    for (const eventName of USER_EVENTS) {
      window.removeEventListener(eventName, onUserActivity, {
        passive: true,
        capture: eventName === 'scroll',
      });
    }
    document.removeEventListener('visibilitychange', onVisibilityChange);
  }

  /**
   * When the tab becomes visible again after being hidden, browser timers were
   * throttled, so evaluate immediately whether the idle window has actually
   * elapsed. Returning to the tab is NOT itself "activity" — a user who has
   * been away for two hours should expire, not get a fresh clock.
   */
  function onVisibilityChange() {
    if (document.visibilityState === 'visible') {
      tick();
    }
  }

  onBeforeUnmount(stop);

  return {
    showWarning,
    secondsRemaining,
    start,
    stop,
    stayLoggedIn,
    isActive: () => active,
  };
}

export { DEFAULT_IDLE_MINUTES, DEFAULT_WARNING_SECONDS };