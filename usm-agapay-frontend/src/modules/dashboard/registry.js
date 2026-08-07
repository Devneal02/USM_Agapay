/**
 * modules/dashboard/registry.js
 *
 * Registry-driven dashboard.
 *
 * The Dashboard page renders whatever widgets in this registry are
 * visible to the current user — there is NO role-switch in the page.
 * A widget is visible when:
 *
 *   1. the user holds EVERY permission in `entry.permissions`, AND
 *   2. the user's Presentation Profile is in `entry.profiles`, AND
 *   3. `entry.context(context)` (if present) returns true.
 *
 * `context` predicates receive the business-context bag from
 * usePageContext (canResolveTickets, canManageOffice, canAdminister,
 * hasOffice, ...) and must never receive a role name.
 *
 * `profiles` is the Presentation Profile gate (client | staff | office |
 * system) — see modules/presentation/profiles.js. Profiles are frontend
 * composition metadata, never authorization: a widget is first gated on
 * its permissions, then narrowed to the profiles the role's Presentation
 * Profile includes, then any business-context predicate.
 *
 * Each widget is a lazy component that fetches exactly the endpoint it
 * answers, so one failing widget never blocks its siblings.
 *
 * gridClass uses a 12-column responsive grid (see DashboardView).
 */

export const dashboardWidgets = [
  {
    id: "ticket-summary",
    titleKey: "widgets.ticketSummary.title",
    component: () => import("./widgets/TicketSummaryWidget.vue"),
    permissions: ["tickets.view"],
    profiles: ["client", "staff", "office", "system"],
    gridClass: "col-span-12",
  },
  {
    id: "recent-tickets",
    titleKey: "widgets.recentTickets.title",
    component: () => import("./widgets/RecentTicketsWidget.vue"),
    permissions: ["tickets.view", "tickets.details"],
    profiles: ["client", "staff"],
    // Office managers have their own office-queue widget — skip the
    // generic list so the page does not show two overlapping lists.
    context: (ctx) => !ctx.canManageOffice,
    gridClass: "col-span-12 lg:col-span-6",
  },
  {
    id: "assigned-tickets",
    titleKey: "widgets.assignedTickets.title",
    component: () => import("./widgets/AssignedTicketsWidget.vue"),
    permissions: ["tickets.resolve"],
    profiles: ["staff"],
    gridClass: "col-span-12 lg:col-span-6",
  },
  {
    id: "arta-alert",
    titleKey: "widgets.artaAlert.title",
    component: () => import("./widgets/ArtaAlertWidget.vue"),
    permissions: ["tickets.resolve"],
    profiles: ["staff"],
    gridClass: "col-span-12",
  },
  {
    id: "office-queue",
    titleKey: "widgets.officeQueue.title",
    component: () => import("./widgets/OfficeQueueWidget.vue"),
    permissions: ["tickets.assign"],
    profiles: ["office"],
    context: (ctx) => ctx.hasOffice,
    gridClass: "col-span-12 lg:col-span-6",
  },
  {
    id: "staff-workload",
    titleKey: "widgets.staffWorkload.title",
    component: () => import("./widgets/StaffWorkloadWidget.vue"),
    permissions: ["tickets.assign"],
    profiles: ["office"],
    context: (ctx) => ctx.hasOffice,
    gridClass: "col-span-12 lg:col-span-6",
  },
  {
    id: "office-performance",
    titleKey: "widgets.officePerformance.title",
    component: () => import("./widgets/OfficePerformanceWidget.vue"),
    permissions: ["tickets.assign", "arta.view"],
    profiles: ["office"],
    context: (ctx) => ctx.hasOffice,
    gridClass: "col-span-12",
  },
  {
    id: "office-performance-chart",
    titleKey: "widgets.officePerformanceChart.title",
    component: () => import("./widgets/OfficePerformanceChartWidget.vue"),
    permissions: ["reports.view"],
    profiles: ["system"],
    context: (ctx) => ctx.canAdminister,
    gridClass: "col-span-12 lg:col-span-7",
  },
  {
    id: "arta-compliance",
    titleKey: "widgets.artaCompliance.title",
    component: () => import("./widgets/ArtaComplianceWidget.vue"),
    permissions: ["arta.view"],
    profiles: ["office", "system"],
    // ARTA compliance is office-level and platform-level summary data;
    // any role that can open reports may see it (profiles already narrow
    // the audience to OFFICE / SYSTEM).
    context: (ctx) => ctx.canViewReports,
    gridClass: "col-span-12 lg:col-span-5",
  },
  {
    id: "evaluation-summary",
    titleKey: "widgets.evaluationSummary.title",
    component: () => import("./widgets/EvaluationSummaryWidget.vue"),
    permissions: ["reports.view"],
    profiles: ["office", "system"],
    // Feedback summary belongs to the OFFICE / SYSTEM dashboard; any role
    // that can open reports may see it.
    context: (ctx) => ctx.canViewReports,
    gridClass: "col-span-12 lg:col-span-5",
  },
  {
    id: "system-at-a-glance",
    titleKey: "widgets.systemAtAGlance.title",
    component: () => import("./widgets/SystemAtAGlanceWidget.vue"),
    permissions: ["reports.view"],
    profiles: ["system"],
    context: (ctx) => ctx.canAdminister,
    gridClass: "col-span-12 lg:col-span-7",
  },
];

/**
 * The widgets visible to the current user, in registry order.
 * @param {{ can: (p: string) => boolean, context: object }} view
 *   The `{ can, context }` bag from usePageContext(). `context.profileId`
 *   carries the user's Presentation Profile id.
 * @returns {Array<object>}
 */
export function visibleDashboardWidgets({ can, context }) {
  return dashboardWidgets.filter((entry) => {
    if (entry.permissions && !entry.permissions.every(can)) return false;
    if (entry.profiles && !entry.profiles.includes(context.profileId)) return false;
    if (entry.context && !entry.context(context)) return false;
    return true;
  });
}
