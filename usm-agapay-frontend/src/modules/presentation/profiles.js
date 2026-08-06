/**
 * modules/presentation/profiles.js
 *
 * Presentation Profiles — frontend composition metadata.
 *
 * A Presentation Profile is a "UI persona" (CLIENT | STAFF | OFFICE |
 * SYSTEM) that decides which dashboard widgets and report modules are
 * composed for the current user. It is NOT an authorization mechanism:
 * every action stays gated by Spatie permissions and the Laravel policies.
 * A widget or report renders only when:
 *
 *   1. the user holds every required permission, AND
 *   2. the user's Presentation Profile includes the entry, AND
 *   3. the entry's optional business-context predicate returns true.
 *
 * The profile is persisted on the Role model (`presentation_profile`
 * column) and surfaced to the browser via `/auth/me` as
 * `user.presentation_profile`. This module normalizes that value to a
 * lowercase frontend id and exposes per-profile display metadata.
 */

/** The four profile ids, lowercase (the frontend-facing keys). */
export const PRESENTATION_PROFILE_IDS = ["client", "staff", "office", "system"];

/**
 * Per-profile display metadata. Labels resolve through i18n keys so the
 * names/descriptions stay localizable.
 * @typedef {object} PresentationProfileMeta
 * @property {string} id
 * @property {string} labelKey
 * @property {string} descriptionKey
 */

/** @type {PresentationProfileMeta[]} */
export const PRESENTATION_PROFILES = [
  {
    id: "client",
    labelKey: "presentationProfiles.client.name",
    descriptionKey: "presentationProfiles.client.description",
  },
  {
    id: "staff",
    labelKey: "presentationProfiles.staff.name",
    descriptionKey: "presentationProfiles.staff.description",
  },
  {
    id: "office",
    labelKey: "presentationProfiles.office.name",
    descriptionKey: "presentationProfiles.office.description",
  },
  {
    id: "system",
    labelKey: "presentationProfiles.system.name",
    descriptionKey: "presentationProfiles.system.description",
  },
];

/**
 * Normalize any profile value (DB value is uppercase, but tolerate mixed
 * case / undefined) to a lowercase frontend id. Unknown values fall back
 * to the CLIENT profile so an unassigned role always composes something.
 *
 * @param {string|undefined|null} value
 * @returns {string}
 */
export function normalizeProfile(value) {
  const id = String(value ?? "").toLowerCase();
  return PRESENTATION_PROFILE_IDS.includes(id) ? id : "client";
}

/**
 * Look up profile display metadata by id (case-insensitive).
 *
 * @param {string} id
 * @returns {PresentationProfileMeta|undefined}
 */
export function profileById(id) {
  return PRESENTATION_PROFILES.find((p) => p.id === normalizeProfile(id));
}

/**
 * Built-in role slugs → predefined profile. Mirrors the backend seeder and
 * the presentation_profile migration; used to lock built-in roles in the
 * Role Management UI and to provide a sensible create-time default.
 * @type {Record<string, string>}
 */
export const BUILT_IN_ROLE_PROFILES = {
  client: "client",
  service_staff: "staff",
  office_admin: "office",
  system_admin: "system",
};

/**
 * Whether a role slug is one of the four built-in roles.
 *
 * @param {string|undefined|null} slug
 * @returns {boolean}
 */
export function isBuiltInRole(slug) {
  return Object.prototype.hasOwnProperty.call(BUILT_IN_ROLE_PROFILES, slug ?? "");
}

/**
 * The predefined profile id for a built-in role slug (fallback: "client").
 *
 * @param {string|undefined|null} slug
 * @returns {string}
 */
export function defaultProfileForRole(slug) {
  return BUILT_IN_ROLE_PROFILES[slug ?? ""] ?? "client";
}
