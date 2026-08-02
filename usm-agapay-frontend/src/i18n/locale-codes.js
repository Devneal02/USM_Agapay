/**
 * i18n/locale-codes.js
 *
 * Single source of truth for the frontend's locale short codes and the
 * BCP-47 tags they map to. Pure module - no imports, no side effects,
 * safe to import from stores, services, composables, utils, and views.
 *
 * Why this module exists:
 *   The mapping "en" → "en-PH", "tl" → "tl-PH", "ceb" → "ceb-PH" was
 *   previously duplicated across `stores/i18n.js`, `services/api.js`,
 *   `composables/useFormat.js`, `utils/format.js`, and
 *   `views/tickets/TicketsView.vue`. Adding (or removing) a locale meant
 *   touching all of those files. This module centralizes the mapping.
 *
 * Consumers:
 *   - stores/i18n.js          - validates `setLocale()` input, mirrors
 *                                BCP-47 onto the axios Accept-Language
 *                                header, chooses the initial locale.
 *   - services/api.js         - derives Accept-Language from localStorage
 *                                (avoiding a circular import on the store).
 *   - composables/useFormat.js - feeds BCP-47 into `Intl.DateTimeFormat`
 *                                and `Intl.NumberFormat`.
 *   - utils/format.js         - same Intl formatters used outside
 *                                component setup().
 *   - views/tickets/TicketsView.vue - one-off date formatter.
 *
 * Constraints:
 *   - No dependencies.
 *   - FALLBACK_LOCALE must be a member of SUPPORTED_LOCALES.
 *   - Adding a locale is a one-line change here plus a JSON file in
 *     `locales/` and a dynamic loader in `stores/i18n.js`.
 */

/**
 * The set of locale short codes the app supports.
 * Frozen so consumers can rely on the reference not mutating.
 * Order is significant: it's the order shown in language switchers.
 */
export const SUPPORTED_LOCALES = Object.freeze(["en", "tl", "ceb"]);

/**
 * The locale used when the user's stored or selected locale is unknown
 * or not in SUPPORTED_LOCALES. Must be a member of SUPPORTED_LOCALES.
 */
export const FALLBACK_LOCALE = "en";

/**
 * Short code → BCP-47 tag. Frozen so consumers can rely on the
 * reference not mutating. "en" intentionally maps to "en-PH" so that
 * every Intl formatter and Accept-Language header is consistently
 * Philippine-locale - the USM Agapay system is Philippine-only.
 */
const BCP47_MAP = Object.freeze({
    en: "en-PH",
    tl: "tl-PH",
    ceb: "ceb-PH",
});

/**
 * BCP-47 tag returned for unknown / null / undefined input. Mirrors
 * `FALLBACK_LOCALE`'s BCP-47 form so the result is always a valid
 * Philippine-region tag.
 */
const DEFAULT_BCP47 = "en-PH";

/**
 * Convert a short locale code to a BCP-47 language tag.
 *
 *   toBcp47("en")  → "en-PH"
 *   toBcp47("tl")  → "tl-PH"
 *   toBcp47("ceb") → "ceb-PH"
 *   toBcp47("xx")  → "en-PH"   (unknown → default)
 *   toBcp47(null)  → "en-PH"   (nullish → default)
 *   toBcp47()      → "en-PH"   (missing → default)
 *
 * @param {string|null|undefined} code
 * @returns {string} BCP-47 language tag, never empty
 */
export function toBcp47(code) {
    if (code == null) return DEFAULT_BCP47;
    return BCP47_MAP[code] ?? DEFAULT_BCP47;
}
