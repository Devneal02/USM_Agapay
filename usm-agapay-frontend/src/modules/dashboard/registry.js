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
    permissions: ["tickets.resolve"],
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
    permissions: ["tickets.assign"],
    profiles: ["office"],
    context: (ctx) => ctx.hasOffice,
    cols: 6,
    rows: 1,
    priority: 20,
  },
  {
    id: "staff-workload",
    titleKey: "widgets.staffWorkload.title",
    component: () => import("./widgets/StaffWorkloadWidget.vue"),
    permissions: ["tickets.assign"],
    profiles: ["office"],
    context: (ctx) => ctx.hasOffice,
    cols: 6,
    rows: 1,
    priority: 30,
  },
  {
    id: "office-performance",
    titleKey: "widgets.officePerformance.title",
    component: () => import("./widgets/OfficePerformanceWidget.vue"),
    permissions: ["tickets.assign", "arta.view"],
    profiles: ["office"],
    context: (ctx) => ctx.hasOffice,
    cols: 12,
    rows: 1,
    priority: 40,
  },
  {
    id: "office-performance-chart",
    titleKey: "widgets.officePerformanceChart.title",
    component: () => import("./widgets/OfficePerformanceChartWidget.vue"),
    permissions: ["reports.view"],
    profiles: ["system"],
    context: (ctx) => ctx.canAdminister,
    cols: 7,
    rows: 1,
    priority: 20,
  },
  {
    id: "arta-compliance",
    titleKey: "widgets.artaCompliance.title",
    component: () => import("./widgets/ArtaComplianceWidget.vue"),
    permissions: ["arta.view"],
    profiles: ["office"],
    // ARTA compliance is office-level summary data; it pairs with the
    // evaluation readout on the OFFICE dashboard. Removed from SYSTEM —
    // the platform view focuses on performance + evaluation + at-a-glance.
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
    // Feedback summary belongs to the OFFICE / SYSTEM dashboard; any role
    // that can open reports may see it.
    context: (ctx) => ctx.canViewReports,
    cols: 5,
    rows: 1,
    priority: 40,
  },
  {
    id: "system-at-a-glance",
    titleKey: "widgets.systemAtAGlance.title",
    component: () => import("./widgets/SystemAtAGlanceWidget.vue"),
    permissions: ["reports.view"],
    profiles: ["system"],
    context: (ctx) => ctx.canAdminister,
    cols: 7,
    rows: 1,
    priority: 50,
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
    "recent-tickets": { cols: 12 },
  },
  staff: {
    // No Recent Tickets on the staff dashboard — My Assigned Tickets is
    // the only list, so it stretches across the full row (6 -> 12).
    "assigned-tickets": { cols: 12 },
  },
  office: {
    // Compliance + evaluation readouts pair with the half-width queue and
    // workload cards; 6+6 fills the row where 5+5 left a two-column gap.
    // Evaluation must also sort BEFORE the 12-wide office-performance card,
    // otherwise CSS auto-placement strands each 6-wide card in its own
    // half-empty row.
    "arta-compliance": { cols: 6 },
    "evaluation-summary": { cols: 6, priority: 35 },
  },
  system: {
    // ARTA Snapshot is not part of the SYSTEM dashboard — the Office
    // Performance chart stretches across the freed row (7 -> 12).
    "office-performance-chart": { cols: 12 },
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
