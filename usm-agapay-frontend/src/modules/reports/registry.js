/**
 * modules/reports/registry.js
 *
 * Registry-driven reports page.
 *
 * The Reports page renders every report module in this registry that the
 * current user may view — there is NO role-switch in the page. Visibility
 * is decided exactly like the dashboard registry: permissions + the user's
 * Presentation Profile + business context (never a role name).
 *
 * Report modules are full-page analytics sections, so each is laid out as
 * a full-width, tall cell (cols 12 / rows 2) via the shared layout engine
 * (modules/layout/layout.js + RegistryGrid). Same registry metadata as
 * dashboard widgets — cols, rows, priority — so future compositions stay
 * balanced regardless of the active Presentation Profile.
 */

import { resolveLayoutEntries } from "@/modules/layout/layout";

export const reportModules = [
  {
    id: "staff-performance",
    titleKey: "performance.staff.title",
    component: () => import("@/views/reports/StaffPerformanceView.vue"),
    permissions: ["reports.view"],
    profiles: ["staff"],
    context: (ctx) => ctx.canResolveTickets,
    cols: 12,
    rows: 2,
    priority: 10,
  },
  {
    id: "office-performance",
    titleKey: "performance.office.title",
    component: () => import("@/views/reports/OfficeAdminPerformanceView.vue"),
    permissions: ["reports.view"],
    profiles: ["office"],
    context: (ctx) => ctx.canManageOffice,
    cols: 12,
    rows: 2,
    priority: 20,
  },
  {
    id: "university-performance",
    titleKey: "performance.university.title",
    component: () => import("@/views/reports/UniversityPerformanceView.vue"),
    permissions: ["reports.view"],
    profiles: ["system"],
    context: (ctx) => ctx.canAdminister,
    cols: 12,
    rows: 2,
    priority: 30,
  },
];

/**
 * Per-presentation-profile layout overrides for report modules. Each
 * profile currently composes a single module; overrides allow future
 * multi-module profiles to rebalance without touching visibility rules.
 *
 * @type {Record<string, Record<string, { cols?: number, rows?: number, priority?: number }>>}
 */
export const reportLayouts = {
  client: {},
  staff: {},
  office: {},
  system: {},
};

/**
 * The report modules the current user may view, sorted by layout priority.
 * @param {{ can: (p: string) => boolean, context: object }} view
 *   The `{ can, context }` bag from usePageContext(). `context.profileId`
 *   carries the user's Presentation Profile id.
 * @returns {Array<object>} Modules with resolved `cols` / `rows` / `priority`.
 */
export function visibleReportModules({ can, context }) {
  return resolveLayoutEntries(reportModules, {
    can,
    context,
    layouts: reportLayouts,
  });
}
