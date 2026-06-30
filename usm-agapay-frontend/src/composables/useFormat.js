/**
 * composables/useFormat.js
 *
 * Locale-aware date / time / number / currency formatting using native
 * `Intl` APIs. Reads the active locale from the `useI18n` composable so
 * output follows whatever language the user has selected
 * (`en`, `tl`, `ceb` → `en-PH`, `tl-PH`, `ceb-PH`).
 *
 * No new dependencies. The Intl spec covers all three locales we ship —
 * the browser/V8 handles Cebuano via `ceb-PH` (falls back to root locale
 * data but produces sensible output for date/number formatting).
 *
 * The Intl formatters are created lazily and cached per (kind, locale,
 * options) so repeated calls in render loops don't pay construction cost.
 *
 * Functions:
 *   formatDate(value, options?)         — `Intl.DateTimeFormat` date
 *   formatTime(value, options?)         — `Intl.DateTimeFormat` time
 *   formatDateTime(value, options?)     — `Intl.DateTimeFormat` date+time
 *   formatNumber(value, options?)       — `Intl.NumberFormat`
 *   formatCurrency(value, currency?, options?) — `Intl.NumberFormat` currency
 *
 * Each returns `'—'` for null/undefined/invalid input so the visual
 * placeholder stays consistent with the previous hardcoded behavior.
 */

import { useI18n } from "@/composables/useI18n";
import { toBcp47 } from "@/i18n/locale-codes";

/**
 * Safely parse a date input. Returns null for nullish / NaN values.
 */
function toDate(value) {
  if (value == null) return null;
  const d = value instanceof Date ? value : new Date(value);
  return Number.isNaN(d.getTime()) ? null : d;
}

/**
 * Tiny LRU-ish cache for Intl formatter instances. Keys combine kind,
 * locale, and a JSON fingerprint of the options object so different
 * option sets don't collide.
 */
const formatterCache = new Map();
const CACHE_LIMIT = 32;

function fingerprint(options) {
  // Stable string key for the options object — Intl option keys are
  // a small fixed set, so this is fine.
  if (!options) return "";
  const keys = Object.keys(options).sort();
  return keys.map((k) => `${k}:${options[k]}`).join("|");
}

function getFormatter(kind, locale, options) {
  const fp = fingerprint(options);
  const key = `${kind}|${locale}|${fp}`;
  let cached = formatterCache.get(key);
  if (cached) return cached;

  if (kind === "date") {
    cached = new Intl.DateTimeFormat(locale, options);
  } else if (kind === "number") {
    cached = new Intl.NumberFormat(locale, options);
  }

  if (cached && formatterCache.size >= CACHE_LIMIT) {
    // Drop the oldest entry — Map iteration order is insertion order.
    const firstKey = formatterCache.keys().next().value;
    formatterCache.delete(firstKey);
  }
  if (cached) formatterCache.set(key, cached);
  return cached;
}

/**
 * Clear the formatter cache. Exposed for tests or hot-reload scenarios;
 * not needed in normal app use because the cache is bounded.
 */
export function clearFormatCache() {
  formatterCache.clear();
}

export function useFormat() {
  const { locale } = useI18n();

  /**
   * Format a date value using `Intl.DateTimeFormat`.
   * @param {Date|string|number} value
   * @param {Intl.DateTimeFormatOptions} [options]
   * @returns {string}
   */
  function formatDate(value, options = { dateStyle: "medium" }) {
    const d = toDate(value);
    if (!d) return "—";
    return getFormatter("date", toBcp47(locale.value), options).format(d);
  }

  /**
   * Format a time value using `Intl.DateTimeFormat`.
   * Defaults to short time style (locale-appropriate, e.g. 12h for tl-PH,
   * 24h for en-PH by default — explicit options can override).
   * @param {Date|string|number} value
   * @param {Intl.DateTimeFormatOptions} [options]
   * @returns {string}
   */
  function formatTime(value, options = { timeStyle: "short" }) {
    const d = toDate(value);
    if (!d) return "—";
    return getFormatter("date", toBcp47(locale.value), options).format(d);
  }

  /**
   * Format a date + time value using `Intl.DateTimeFormat`.
   * @param {Date|string|number} value
   * @param {Intl.DateTimeFormatOptions} [options]
   * @returns {string}
   */
  function formatDateTime(
    value,
    options = { dateStyle: "medium", timeStyle: "short" },
  ) {
    const d = toDate(value);
    if (!d) return "—";
    return getFormatter("date", toBcp47(locale.value), options).format(d);
  }

  /**
   * Format a number using `Intl.NumberFormat`.
   * Defaults to locale's decimal grouping (e.g. "1,234.56" in en-PH,
   * "1.234,56" in tl-PH / ceb-PH).
   * @param {number|string} value
   * @param {Intl.NumberFormatOptions} [options]
   * @returns {string}
   */
  function formatNumber(value, options = {}) {
    const n = Number(value ?? 0);
    if (Number.isNaN(n)) return "—";
    return getFormatter("number", toBcp47(locale.value), options).format(n);
  }

  /**
   * Format a currency value using `Intl.NumberFormat`.
   * Defaults to PHP (₱) since the USM Agapay system is Philippine-only.
   * @param {number|string} value
   * @param {string} [currency='PHP']
   * @param {Intl.NumberFormatOptions} [options]
   * @returns {string}
   */
  function formatCurrency(value, currency = "PHP", options = {}) {
    const n = Number(value ?? 0);
    if (Number.isNaN(n)) return "—";
    return getFormatter("number", toBcp47(locale.value), {
      style: "currency",
      currency,
      ...options,
    }).format(n);
  }

  return {
    formatDate,
    formatTime,
    formatDateTime,
    formatNumber,
    formatCurrency,
  };
}
