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
 * LAYOUT: every widget declares `cols` (desktop 12-column span), `rows`
 * (desktop row span) and `priority` (render order). The shared layout
 * engine (modules/layout/layout.js) filters, sorts by priority, and merges
 * per-profile overrides from `dashboardLayouts`; RegistryGrid renders the
 * result. Below the `lg` breakpoint every widget is full width.
 */

import { resolveLayoutEntries } from "@/modules/layout/layout";

export const dashboardWidgets = [
  {
    id: 'resolved-follow-up', component: () => import('./widgets/FollowUpWidget.vue'),
    permissions: ['tickets.view', 'tickets.details'], profiles: ['client'],
    cols: 6, rows: 1, priority: 15,
  },
  {
    id: 'work-outcomes', component: () => import('./widgets/WorkOutcomesWidget.vue'),
    permissions: ['reports.view', 'tickets.view'], profiles: ['staff'],
    cols: 6, rows: 1, priority: 40,
  },
  {
    id: "ticket-summary",
    titleKey: "widgets.ticketSummary.title",
    component: () => import("./widgets/TicketSummaryWidget.vue"),
    permissions: ["tickets.view"],
    profiles: ["client", "staff", "office", "system"],
    cols: 12,
    rows: 1,
    priority: 10,
  },
  {
    id: "recent-tickets",
    titleKey: "widgets.recentTickets.title",
    component: () => import("./widgets/RecentTicketsWidget.vue"),
    permissions: ["tickets.view", "tickets.details"],
    profiles: ["client"],
    // Client-only: staff use My Assigned Tickets, office managers their own
    // office-queue widget — the generic list is not shown on staff/office.
    context: (ctx) => !ctx.canManageOffice,
    cols: 6,
    rows: 1,
    priority: 20,
  },
  {
    id: "assigned-tickets",
    titleKey: "widgets.assignedTickets.title",
    component: () => import("./widgets/AssignedTicketsWidget.vue"),
    permissions: ["tickets.resolve", "tickets.view", "tickets.details"],
    profiles: ["staff"],
    cols: 6,
    rows: 1,
    priority: 30,
  },
  {
    id: "arta-alert",
    titleKey: "widgets.artaAlert.title",
    component: () => import("./widgets/ArtaAlertWidget.vue"),
    permissions: ["tickets.resolve"],
    profiles: ["staff"],
    // Alert banner — sits above the rest whenever it has content.
    cols: 12,
    rows: 1,
    priority: 5,
  },
  {
    id: "office-queue",
    titleKey: "widgets.officeQueue.title",
    component: () => import("./widgets/OfficeQueueWidget.vue"),
    permissions: ["tickets.view", "tickets.details", "tickets.assign"],
    profiles: ["client", "staff", "office", "system"],
    context: (ctx) => ctx.hasOffice,
    cols: 6,
    rows: 1,
    priority: 20,
  },
  {
    id: "staff-workload",
    titleKey: "widgets.staffWorkload.title",
    component: () => import("./widgets/StaffWorkloadWidget.vue"),
    permissions: ["tickets.view", "tickets.assign"],
    profiles: ["client", "staff", "office", "system"],
    context: (ctx) => ctx.hasOffice,
    cols: 6,
    rows: 1,
    priority: 30,
  },
  {
    id: "arta-compliance",
    titleKey: "widgets.artaCompliance.title",
    component: () => import("./widgets/ArtaComplianceWidget.vue"),
    permissions: ["arta.view"],
    profiles: ["office", "system"],
    // ARTA compliance is office-level summary data; it pairs with the
    // evaluation readout on the OFFICE dashboard and the platform-wide
    // user readout on the SYSTEM dashboard.
    context: (ctx) => ctx.canViewReports,
    cols: 5,
    rows: 1,
    priority: 30,
  },
  {
    id: "evaluation-summary",
    titleKey: "widgets.evaluationSummary.title",
    component: () => import("./widgets/EvaluationSummaryWidget.vue"),
    permissions: ["reports.view"],
    profiles: ["office", "system"],
    // Feedback summary belongs to the OFFICE dashboard; any role that can
    // open reports may see it.
    context: (ctx) => ctx.canViewReports,
    cols: 5,
    rows: 1,
    priority: 40,
  },
  {
    id: "system-users",
    titleKey: "widgets.systemUsers.title",
    component: () => import("./widgets/SystemUsersWidget.vue"),
    permissions: ["reports.view"],
    profiles: ["system"],
    // Platform-wide user readout for the SYSTEM dashboard — pairs with the
    // restored ARTA Snapshot on the second row.
    context: (ctx) => ctx.canAdminister,
    cols: 7,
    rows: 1,
    priority: 40,
  },
  {
    id: "office-performance-leaderboard",
    titleKey: "widgets.officePerformanceChart.title",
    component: () => import("./widgets/OfficePerformanceLeaderboardWidget.vue"),
    permissions: ["reports.view"],
    profiles: ["system"],
    // Cross-office performance leaderboard for the SYSTEM dashboard. Ranks
    // every active office by performance score (worst first) so at-risk
    // ARTA compliance is visible at a glance.
    context: (ctx) => ctx.canViewReports,
    cols: 7,
    rows: 1,
    priority: 50,
  },
  {
    id: "system-health",
    titleKey: "widgets.systemHealth.title",
    component: () => import("./widgets/SystemHealthWidget.vue"),
    permissions: ["health.view"],
    profiles: ["system"],
    // Live dependency liveness (database / storage / reverb) — auto-polls
    // every 30 seconds. Only the system profile is granted health.view.
    cols: 5,
    rows: 1,
    priority: 51,
  },
];

/**
 * Per-presentation-profile layout overrides. Widgets keep their defaults
 * unless a profile needs a different size/order so every profile renders
 * rows that sum to 12 columns — no trailing gaps or scrambled rows.
 *
 * @type {Record<string, Record<string, { cols?: number, rows?: number, priority?: number }>>}
 */
export const dashboardLayouts = {
  client: {
    // A lone recent-tickets list on the client dashboard — stretch it so
    // the row does not end with an empty half.
    "recent-tickets": { cols: 6 },
  },
  staff: {
    // No Recent Tickets on the staff dashboard — My Assigned Tickets is
    // the only list, so it stretches across the full row (6 -> 12).
    "assigned-tickets": { cols: 6 },
  },
  office: {
    // Compliance + evaluation readouts pair with the half-width queue and
    // workload cards; 6+6 fills the row where 5+5 left a two-column gap.
    "arta-compliance": { cols: 6 },
    "evaluation-summary": { cols: 6, priority: 35 },
  },
  system: {
    // Reordered widgets and equal widths (6 columns each)
    //   row 1 (12) Ticket Summary
    //   row 2 (6+6) Platform Users + System Health
    //   row 3 (6+6) Office Performance Leaderboard + ARTA Snapshot
    "system-users": { priority: 70, cols: 6 },
    "system-health": { priority: 80, cols: 6 },
    "office-performance-leaderboard": { priority: 20, cols: 6 },
    "arta-compliance": { priority: 30, cols: 6 },
    "evaluation-summary": { priority: 60, cols: 12 },
  },
};

/**
 * The widgets visible to the current user, sorted by layout priority and
 * merged with the active Presentation Profile's layout overrides.
 * @param {{ can: (p: string) => boolean, context: object }} view
 *   The `{ can, context }` bag from usePageContext(). `context.profileId`
 *   carries the user's Presentation Profile id.
 * @returns {Array<object>} Widgets with resolved `cols` / `rows` / `priority`.
 */
export function visibleDashboardWidgets({ can, context }) {
  return resolveLayoutEntries(dashboardWidgets, {
    can,
    context,
    layouts: dashboardLayouts,
  });
}
