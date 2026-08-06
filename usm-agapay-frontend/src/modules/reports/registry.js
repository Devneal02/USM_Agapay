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
 * Report modules are full-page analytics sections; the page stacks the
 * matching ones vertically.
 */

export const reportModules = [
  {
    id: "staff-performance",
    titleKey: "performance.staff.title",
    component: () => import("@/views/reports/StaffPerformanceView.vue"),
    permissions: ["reports.view"],
    profiles: ["staff"],
    context: (ctx) => ctx.canResolveTickets,
  },
  {
    id: "office-performance",
    titleKey: "performance.office.title",
    component: () => import("@/views/reports/OfficeAdminPerformanceView.vue"),
    permissions: ["reports.view"],
    profiles: ["office"],
    context: (ctx) => ctx.canManageOffice,
  },
  {
    id: "university-performance",
    titleKey: "performance.university.title",
    component: () => import("@/views/reports/UniversityPerformanceView.vue"),
    permissions: ["reports.view"],
    profiles: ["system"],
    context: (ctx) => ctx.canAdminister,
  },
];

/**
 * The report modules the current user may view, in registry order.
 * @param {{ can: (p: string) => boolean, context: object }} view
 *   The `{ can, context }` bag from usePageContext(). `context.profileId`
 *   carries the user's Presentation Profile id.
 * @returns {Array<object>}
 */
export function visibleReportModules({ can, context }) {
  return reportModules.filter((entry) => {
    if (entry.permissions && !entry.permissions.every(can)) return false;
    if (entry.profiles && !entry.profiles.includes(context.profileId)) return false;
    if (entry.context && !entry.context(context)) return false;
    return true;
  });
}
