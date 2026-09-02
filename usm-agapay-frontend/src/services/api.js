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

// ── Response interceptor — handle 401 globally ───────────────
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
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
