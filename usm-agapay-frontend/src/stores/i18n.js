/**
 * stores/i18n.js
 *
 * Pinia store - dependency-free internationalization for the USM Agapay frontend.
 *
 * Supported locales:
 *   en  - English (default, eagerly loaded)
 *   tl  - Tagalog (Filipino)
 *   ceb - Cebuano / Bisaya
 *
 * State shape:
 *   locale           - active locale code (one of SUPPORTED_LOCALES)
 *   messages         - { [locale]: messagesTree } - dynamically loaded
 *   isReady          - true once the active locale messages are available
 *   availableLocales - frozen list of { code, label } for switchers
 *
 * Storage:
 *   localStorage 'agapay_locale' - last user-selected locale, restored on reload.
 *
 * API integration:
 *   On setLocale(), the active code is mirrored to the shared axios instance's
 *   'Accept-Language' header so the backend can localize validation messages
 *   via Laravel's `app()->setLocale()` (see plan addendum Task 5).
 *
 * Constraints:
 *   - No external i18n packages (no vue-i18n). All hand-rolled.
 *   - English messages are eagerly imported so the first render is never empty.
 *   - tl / ceb are dynamically imported the first time they're requested.
 */

import { defineStore } from "pinia";
import { ref } from "vue";

import api from "@/services/api";
import en from "@/locales/en.json";
import {
  SUPPORTED_LOCALES,
  FALLBACK_LOCALE,
  toBcp47,
} from "@/i18n/locale-codes";

const STORAGE_KEY = "agapay_locale";

// Dynamic loaders for non-default locales. Vite splits these into separate
// chunks, so users who never pick tl/ceb never download those JSON files.
const LOCALE_LOADERS = {
  en: () => import("@/locales/en.json"),
  tl: () => import("@/locales/tl.json"),
  ceb: () => import("@/locales/ceb.json"),
};

export const useI18nStore = defineStore("i18n", () => {
  // ── State ────────────────────────────────────────────────────
  const stored = (() => {
    try {
      return localStorage.getItem(STORAGE_KEY);
    } catch {
      // localStorage unavailable (SSR / privacy mode) - silently fall through
      return null;
    }
  })();

  const initial = SUPPORTED_LOCALES.includes(stored) ? stored : FALLBACK_LOCALE;

  const locale = ref(initial);
  const messages = ref({ en }); // English eagerly loaded
  const isReady = ref(true); // English is always ready

  // Mirror the active locale onto the shared axios instance so every request
  // carries the correct Accept-Language. The api.js module is loaded before
  // any store is instantiated, so api.defaults is safe to mutate here.
  api.defaults.headers.common["Accept-Language"] = toBcp47(initial);

  // Frozen list - Task 3's language switcher renders labels from this.
  const availableLocales = Object.freeze([
    { code: "en", label: "English" },
    { code: "tl", label: "Tagalog" },
    { code: "ceb", label: "Bisaya" },
  ]);

  // ── Helpers ──────────────────────────────────────────────────

  /**
   * Walk a dot-notation key against a nested messages object.
   * Returns undefined for any miss (key absent, intermediate non-object, etc.)
   */
  function lookup(obj, key) {
    if (!obj || typeof key !== "string") return undefined;
    const parts = key.split(".");
    let cur = obj;
    for (const part of parts) {
      if (cur == null || typeof cur !== "object") return undefined;
      cur = cur[part];
    }
    return cur;
  }

  // ── Actions ──────────────────────────────────────────────────

  /**
   * Translate a key against the active locale, with English as a fallback.
   *
   * Supports named-parameter interpolation, e.g. a message of
   *   "Showing {count} of {total} tickets"
   * is rendered with `t('ticket.list.showingOf', { count: 3, total: 10 })`
   * as "Showing 3 of 10 tickets". Unknown placeholders are left intact.
   *
   * Two call signatures are supported (backward compatible):
   *   t(key, fallback)            - plain lookup with caller fallback string
   *   t(key, params, fallback)    - lookup with interpolation params
   * The second argument is disambiguated by type: an object is treated as
   * interpolation params, anything else (string / undefined / null) is
   * treated as the fallback.
   *
   * @param {string} key                        - dot-notation key, e.g. 'login.title'
   * @param {string|object} [paramsOrFallback]  - interpolation params OR fallback string
   * @param {string} [fallback]                 - fallback string (only when 2nd arg is params)
   * @returns {string}
   */
  function t(key, paramsOrFallback, fallback) {
    let params = null;
    let fallbackStr;
    if (
      paramsOrFallback !== null &&
      typeof paramsOrFallback === "object" &&
      !Array.isArray(paramsOrFallback)
    ) {
      params = paramsOrFallback;
      fallbackStr = fallback;
    } else {
      fallbackStr = paramsOrFallback;
    }

    // 1) Active locale
    let value = lookup(messages.value[locale.value], key);

    // 2) English fallback
    if (value === undefined && locale.value !== FALLBACK_LOCALE) {
      value = lookup(messages.value[FALLBACK_LOCALE], key);
    }

    // 3) Caller-supplied fallback, or the raw key as last resort
    if (value === undefined) {
      value = fallbackStr ?? key;
    }

    // Apply interpolation only when params were provided AND the resolved
    // value is a string (the messages tree may hold non-string values).
    if (params && typeof value === "string") {
      value = value.replace(/\{(\w+)\}/g, (_, k) => params[k] ?? `{${k}}`);
    }

    return value;
  }

  /**
   * Switch the active locale.
   * - validates against SUPPORTED_LOCALES (warns and bails on unknown codes)
   * - persists to localStorage
   * - mirrors to the axios Accept-Language header
   * - dynamically imports messages for non-default locales
   * - reverts to English on load failure so the UI never breaks
   *
   * @param {'en' | 'tl' | 'ceb'} code
   */
  async function setLocale(code) {
    if (!SUPPORTED_LOCALES.includes(code)) {
      console.warn(
        `[i18n] Unsupported locale: "${code}". Supported: ${SUPPORTED_LOCALES.join(", ")}`,
      );
      return;
    }

    // Update reactive state + persistence + header immediately so the
    // UI doesn't flicker while the new messages load.
    const wasAlreadyActive = code === locale.value;
    locale.value = code;
    try {
      localStorage.setItem(STORAGE_KEY, code);
    } catch {
      // ignore - storage may be disabled
    }
    api.defaults.headers.common["Accept-Language"] = toBcp47(code);

    // Already loaded this locale's messages? Done.
    if (messages.value[code]) {
      isReady.value = true;
      return;
    }

    // English is eagerly loaded at store init; if we got here with en,
    // something is wrong - re-mark ready and bail.
    if (code === FALLBACK_LOCALE) {
      isReady.value = true;
      return;
    }

    // Dynamic import for tl / ceb.
    isReady.value = false;
    try {
      const mod = await LOCALE_LOADERS[code]();
      // Vite ESM imports expose JSON as { default: {...} }
      const tree = mod.default ?? mod;
      messages.value = { ...messages.value, [code]: tree };
      isReady.value = true;
    } catch (err) {
      console.error(`[i18n] Failed to load locale "${code}":`, err);
      // Revert to English so existing strings still render.
      locale.value = FALLBACK_LOCALE;
      try {
        localStorage.setItem(STORAGE_KEY, FALLBACK_LOCALE);
      } catch {
        /* ignore */
      }
      api.defaults.headers.common["Accept-Language"] = toBcp47(FALLBACK_LOCALE);
      isReady.value = true;
    }
  }

  // If the user previously selected a non-English locale, load its messages
  // so the first render is localized instead of falling back to English.
  if (initial !== FALLBACK_LOCALE) {
    setLocale(initial);
  }

  return {
    // state
    locale,
    messages,
    isReady,
    // static
    availableLocales,
    // actions
    t,
    setLocale,
  };
});
