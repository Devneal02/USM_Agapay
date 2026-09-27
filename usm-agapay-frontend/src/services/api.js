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
  const token = config.authToken ?? localStorage.getItem("agapay_token");
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  config.headers["Accept-Language"] = toBcp47(readActiveLocale());

  return config;
});

// ── Response interceptor — handle 401s globally ───────────────────────
api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status;
    const body = error.response?.data;

    if (status === 401) {
      // Identity probes and stop/recovery handle their own failures without
      // tearing down the currently active session.
      const url = error.config?.url ?? '';
      if (error.config?.skipSessionHandling || ['/auth/token', '/auth/login', '/auth/demo'].some(path => url.endsWith(path))) {
        return Promise.reject(error);
      }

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

      if (!requestToken || requestToken !== currentToken) {
        return Promise.reject(error);
      }

      localStorage.removeItem("agapay_token");
      localStorage.removeItem("agapay_admin_token");
      localStorage.removeItem("agapay_impersonator");
      window.dispatchEvent(new Event('agapay:session-ended'));
      // Avoid circular import — navigate via window.location
      if (window.location.pathname !== "/login") {
        window.location.href = "/login";
      }
    }
    return Promise.reject(error);
  },
);

export default api;
