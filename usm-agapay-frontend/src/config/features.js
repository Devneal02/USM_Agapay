/**
 * config/features.js
 *
 * Mirrors the backend FeatureSeeder catalog: every permission slug maps to
 * the feature that governs it, so the frontend can hide navigation or redirect
 * when a feature is disabled / under maintenance.
 *
 * IMPORTANT: keep this in sync with `database/seeders/FeatureSeeder.php`.
 */

export const FEATURE_PERMISSIONS = {
  dashboard: ["dashboard.view"],
  notifications: ["notifications.view"],

  "tickets-view": ["tickets.view"],
  "tickets-management": [
    "tickets.details",
    "tickets.open",
    "tickets.transfer",
    "tickets.assign",
    "tickets.resolve",
    "tickets.cancel",
  ],
  "tickets-comments": ["tickets.comment", "tickets.add.attachments"],
  "tickets-creation": ["tickets.create"],
  "tickets-evaluations": ["tickets.evaluate"],

  "evaluations-templates": [
    "evaluations.view",
    "evaluations.template.create",
    "evaluations.template.edit",
    "evaluations.template.delete",
    "evaluations.template.assign",
  ],
  "evaluations-results": ["evaluations.results.view"],
  "evaluations-submit": ["evaluations.submit"],

  reports: ["reports.view", "reports.export"],
  arta: ["arta.view"],
  "faq-view": ["faq.view"],
  "faq-management": ["faq.create", "faq.delete", "faq.view.all"],

  "users-view": ["users.view"],
  "users-management": ["users.edit", "users.delete"],
  "users-impersonation": ["users.impersonate"],
  "roles-permissions": [
    "permissions.view",
    "permissions.edit",
    "roles.create",
    "roles.edit",
    "roles.clone",
    "roles.delete",
    "roles.assign_role",
    "roles.restore",
  ],
  "offices-view": ["offices.view"],
  "offices-management": ["offices.create", "offices.edit", "offices.delete"],
  "office-schedules": ["offices.schedule.view", "offices.schedule.edit"],
  "office-staff": ["office.staff.view", "office.staff.add", "office.staff.remove"],
  "office-services": [
    "office.services.view",
    "office.services.create",
    "office.services.edit",
    "office.services.delete",
  ],
  "services-availability": ["services.available"],

  "audit-logs": ["audit.view"],
  "system-logs": ["system.logs.view"],
  health: ["health.view"],
  "legal-manage": [
    "legal.view",
    "legal.create",
    "legal.edit",
    "legal.publish",
    "legal.history",
  ],
  "legal-public": ["legal.public.view"],
  consent: ["consent.view", "consent.accept"],
  settings: ["settings.view", "settings.manage"],
  profile: ["profile.view", "profile.edit"],
  about: ["about.view"],
  features: ["features.view", "features.status", "features.history"],
};

const PERMISSION_TO_FEATURE = new Map(
  Object.entries(FEATURE_PERMISSIONS).flatMap(([featureKey, perms]) =>
    perms.map((perm) => [perm, featureKey]),
  ),
);

/**
 * Returns the feature key governing a permission slug, or null when the
 * permission is not governed by any feature (always enabled).
 */
export function featureKeyForPermission(permissionSlug) {
  // Match the API's non-blockable recovery and consent routes.
  if (permissionSlug?.startsWith('features.') || permissionSlug?.startsWith('consent.')) return null;
  return PERMISSION_TO_FEATURE.get(permissionSlug) ?? null;
}
