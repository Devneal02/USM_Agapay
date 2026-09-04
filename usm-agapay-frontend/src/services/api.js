/**
 * resources/js/services/api.js
 *
 * Axios instance pre-configured for the USM Agapay Laravel backend.
 *   • Base URL  → VITE_API_URL env var or same-origin /api
 *   • Sanctum CSRF cookie handshake on every request
 *   • Bearer token injected automatically from localStorage
 *   • 401 handling: clears token and redirects to /login
 */

import axios from "axios";
import {
  SUPPORTED_LOCALES,
  FALLBACK_LOCALE,
  toBcp47,
} from "@/i18n/locale-codes";

/**
 * Read the active locale directly from localStorage. The i18n store is the
 * sole writer of `agapay_locale`, so reading it here is safe and avoids a
 * circular import (stores/i18n imports this file). Validation against
 * SUPPORTED_LOCALES and the BCP-47 conversion are centralized in
 * `@/i18n/locale-codes`.
 */
function readActiveLocale() {
  try {
    const stored = localStorage.getItem("agapay_locale");
    if (SUPPORTED_LOCALES.includes(stored)) {
      return stored;
    }
  } catch {
    // localStorage unavailable — fall through to default
  }
  return FALLBACK_LOCALE;
}

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? "/api",
  withCredentials: true, // send cookies (Sanctum CSRF)
  withXSRFToken: true, // let Axios handle XSRF-TOKEN → X-XSRF-TOKEN header
  headers: {
    Accept: "application/json",
    "X-Requested-With": "XMLHttpRequest",
    // Default locale; the i18n store overrides this on construction and
    // on every setLocale() call. The request interceptor below also
    // re-syncs per request as a safety net.
    "Accept-Language": toBcp47(readActiveLocale()),
  },
});

// ── Request interceptor — attach Bearer token + sync locale ───
api.interceptors.request.use((config) => {
  const token = localStorage.getItem("agapay_token");
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  config.headers["Accept-Language"] = toBcp47(readActiveLocale());

  return config;
});

// ── Response interceptor — handle 401 + consent_required globally ───────
api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status;
    const body = error.response?.data;

    // Consent enforcement safety net — if the backend reports that terms /
    // privacy consent is pending (e.g. the user arrived via a deep link past
    // the router guard, or the consent cache was stale), send them to the
    // consent page. Consent endpoints themselves are excluded to avoid a loop.
    if (status === 403 && body?.type === 'consent_required') {
      const url = error.config?.url ?? '';
      const isConsentEndpoint =
        url.includes('/legal/consent/status') || url.includes('/legal/consent/accept');
      if (!isConsentEndpoint && window.location.pathname !== '/consent') {
        window.location.href = '/consent';
      }
      return Promise.reject(error);
    }

    if (status === 401) {
      // Don't intercept the OAuth token-exchange endpoint —
      // OAuthCallbackView handles those errors itself.
      const url = error.config?.url ?? '';
      if (url.endsWith('/auth/token')) {
        return Promise.reject(error);
      }

      // While impersonating, an otherwise-legit 401 can surface from a request
      // that raced the admin→impersonation token swap (e.g. an in-flight poll
      // or a request issued just around the swap). The impersonation token
      // itself is valid server-side, so we must NOT treat this as a session
      // loss: clearing the token and hard-reloading to /login would destroy
      // the impersonation that was just started (and leave the "show banner
      // again after re-login" mess). Instead, leave state untouched and let
      // the caller handle the error.
      let impersonating = false;
      try {
        const raw = localStorage.getItem("agapay_impersonator");
        impersonating = !!raw && raw !== "null" && raw !== "undefined";
      } catch {
        // localStorage unavailable — treat as not impersonating
      }
      if (impersonating) {
        return Promise.reject(error);
      }

      // A 401 can also arrive from a request that raced an impersonation
      // STOP: the stop endpoint revokes the impersonation token, but any
      // request already in flight (a ticket poll, a notification refresh, a
      // Realtime channel subscription) still carries that revoked token and
      // will be rejected with 401. By that point the impersonator banner flag
      // has already been cleared and the admin token restored, so the guard
      // above no longer applies. Such a stale 401 is NOT a session loss —
      // the freshly-restored admin session is healthy.
      //
      // Detect it by comparing the bearer token the failing request used
      // against the CURRENT token. If they differ, the request was issued
      // with an outdated token (the revoked impersonation token) and must not
      // destroy the restored session. Only when the failing token still
      // matches the current one is this a genuine session loss.
      let requestToken = null;
      let currentToken = null;
      try {
        const auth = error.config?.headers?.Authorization ?? "";
        requestToken = String(auth).replace(/^Bearer\s+/i, "") || null;
      } catch {
        // ignore malformed Authorization header
      }
      try {
        currentToken = localStorage.getItem("agapay_token");
      } catch {
        // localStorage unavailable — treat as no current token
      }

      if (requestToken && currentToken && requestToken !== currentToken) {
        return Promise.reject(error);
      }

      localStorage.removeItem("agapay_token");
      // Avoid circular import — navigate via window.location
      if (window.location.pathname !== "/login") {
        window.location.href = "/login";
      }
    }
    return Promise.reject(error);
  },
);

export default api;
