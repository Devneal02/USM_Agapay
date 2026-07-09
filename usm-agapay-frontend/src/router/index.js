/**
 * router/index.js
 *
 * Vue Router 4 — SPA routing for USM Agapay.
 *
 * Route meta conventions:
 *   requiresAuth  {boolean}   — redirect to /login if not authenticated
 *   roles         {string[]}  — allowed roles; redirect to /dashboard if not in list
 *   layout        {string}    — 'app' | 'client' | 'staff' | 'admin' | 'none'
 *   titleKey      {string}    — i18n key (e.g. 'page.dashboard') resolved
 *                               by the afterEach guard into document.title
 *                               and by AppLayout for the header label.
 */

import { createRouter, createWebHistory } from "vue-router";
import { useAuthStore } from "@/stores/auth";
import { useI18nStore } from "@/stores/i18n";
import { toBcp47 } from "@/i18n/locale-codes";

// ── Lazy-loaded views ─────────────────────────────────────────
// Auth
const LoginView = () => import("@/views/auth/LoginView.vue");
const OAuthCallbackView = () => import("@/views/auth/OAuthCallbackView.vue");
const AccountErrorView = () => import("@/views/auth/AccountErrorView.vue");

// Shared / client
const DashboardView = () => import("@/views/DashboardView.vue");
const TicketsView = () => import("@/views/tickets/TicketsView.vue");
const CreateTicketView = () => import("@/views/tickets/CreateTicketView.vue");
const TicketDetail = () => import("@/views/tickets/TicketDetail.vue");
const NotificationsView = () => import("@/views/NotificationsView.vue");
const ProfileView = () => import("@/views/ProfileView.vue");
const SettingsView = () => import("@/views/SettingsView.vue");
const HelpSupportView = () => import("@/views/HelpSupportView.vue");

// Evaluations
const EvaluationForm = () => import("@/views/evaluations/EvaluationForm.vue");
const EvaluationPrompt = () =>
  import("@/views/evaluations/EvaluationPrompt.vue");
const EvaluationPage = () => import("@/modules/client/EvaluationPage.vue");

// Staff
const QueueView = () => import("@/views/staff/QueueView.vue");
const EvaluationTemplateListPage = () => import("@/views/admin/evaluations/EvaluationTemplateListPage.vue");
const EvaluationTemplateFormPage = () => import("@/views/admin/evaluations/EvaluationTemplateFormPage.vue");
const EvaluationResultsPage = () => import("@/views/admin/evaluations/EvaluationResultsPage.vue");
const EvaluationResultDetailPage = () => import("@/views/admin/evaluations/EvaluationResultDetailPage.vue");

// Office
const OfficeTicketQueuePage = () =>
  import("@/modules/office-admin/OfficeTicketQueuePage.vue");
const OfficeSchedulesView = () =>
  import("@/views/office/OfficeSchedulesView.vue");
const OfficeStaffView = () => import("@/views/office/OfficeStaffView.vue");


// Performance Reports
const StaffPerformanceView = () => import("@/views/reports/StaffPerformanceView.vue");
const OfficeAdminPerformanceView = () => import("@/views/reports/OfficeAdminPerformanceView.vue");
const SystemAdminPerformanceView = () => import("@/views/reports/SystemAdminPerformanceView.vue");
const AuditLogsView = () => import("@/views/reports/AuditLogsView.vue");
const OfficePerformanceMonitorView = () => import("@/views/reports/OfficePerformanceMonitorView.vue");
const TestRoute = () => import("@/views/reports/TestRoute.vue");

// Admin
const AdminDashboard = () => import("@/views/admin/AdminDashboard.vue");
const AdminOffices = () => import("@/views/admin/AdminOffices.vue");
const AdminUsers = () => import("@/views/admin/AdminUsers.vue");
const RoleManagement = () => import("@/views/admin/RoleManagement.vue");
const AdminServices = () => import("@/views/admin/AdminServices.vue");
const AdminStaff = () => import("@/views/admin/AdminStaff.vue");
const AdminAudit = () => import("@/views/admin/AdminAudit.vue");
const AdminARTA = () => import("@/views/admin/AdminARTA.vue");
const AdminHealth = () => import("@/views/admin/AdminHealthView.vue");
const AdminFAQ = () => import("@/views/admin/AdminFAQ.vue");

// Errors
const NotFound = () => import("@/views/NotFound.vue");

// ── Route definitions ─────────────────────────────────────────
const routes = [
  // ── Public / auth ─────────────────────────────────────────
  {
    path: "/login",
    name: "login",
    component: LoginView,
    meta: { layout: "none", titleKey: "page.login" },
  },
  {
    // Google OAuth callback — exchanges ?code= for a Sanctum token
    path: "/auth/callback",
    name: "auth-callback",
    component: OAuthCallbackView,
    meta: { layout: "none", titleKey: "page.signingIn" },
  },
  {
    // Account error page (suspended / disabled / conflict)
    path: "/auth/error",
    name: "auth-error",
    component: AccountErrorView,
    meta: { layout: "none", titleKey: "page.accountError" },
  },
  // ── Shared authenticated routes ────────────────────────────
  {
    path: "/dashboard",
    name: "dashboard",
    component: DashboardView,
    meta: {
      requiresAuth: true,
      layout: "app",
      titleKey: "page.dashboard",
      breadcrumb: [{ label: "Dashboard" }],
    },
  },

  // Tickets
  {
    path: "/tickets/new",
    name: "ticket-create",
    component: CreateTicketView,
    meta: {
      requiresAuth: true,
      roles: ["client"],
      layout: "app",
      titleKey: "page.createTicket",
      breadcrumb: [{ label: "Tickets", to: "/tickets" }, { label: "New" }],
    },
  },
  {
    path: "/tickets",
    name: "tickets",
    component: TicketsView,
    meta: {
      requiresAuth: true,
      layout: "app",
      titleKey: "page.myTickets",
      breadcrumb: [{ label: "Tickets" }],
    },
  },
  {
    path: "/tickets/:id",
    name: "ticket-detail",
    component: TicketDetail,
    props: true,
    meta: {
      requiresAuth: true,
      layout: "app",
      titleKey: "page.ticketDetail",
      breadcrumb: [{ label: "Tickets", to: "/tickets" }, { label: "Detail" }],
    },
    // Tab sub-routes (handled inside TicketDetail with internal tab state)
    // Tabs: Timeline | Details | Discussion
  },

  {
    path: "/notifications",
    name: "notifications",
    component: NotificationsView,
    meta: {
      requiresAuth: true,
      layout: "app",
      titleKey: "page.notifications",
      breadcrumb: [{ label: "Notifications" }],
    },
  },

  {
    path: "/settings",
    name: "settings",
    component: SettingsView,
    meta: {
      requiresAuth: true,
      layout: "app",
      titleKey: "page.settings",
      breadcrumb: [{ label: "Settings" }],
    },
  },
  {
    path: "/help",
    name: "help",
    component: HelpSupportView,
    meta: {
      requiresAuth: true,
      layout: "app",
      titleKey: "page.help",
      breadcrumb: [{ label: "Help" }],
    },
  },

  // ── Profile ────────────────────────────────────────────────
  {
    path: "/profile",
    name: "profile",
    component: ProfileView,
    meta: {
      requiresAuth: true,
      layout: "app",
      titleKey: "page.profile",
      breadcrumb: [{ label: "Profile" }],
    },
  },

  // ── Evaluation (client) ────────────────────────────────────
  {
    path: "/evaluations",
    name: "evaluations-client",
    component: EvaluationPrompt,
    meta: {
      requiresAuth: true,
      roles: ["client"],
      layout: "app",
      titleKey: "page.evaluationRequired",
      breadcrumb: [{ label: "Evaluations" }],
    },
  },
  {
    path: "/evaluations/form",
    name: "evaluation-form",
    component: EvaluationForm,
    meta: {
      requiresAuth: true,
      roles: ["client"],
      layout: "app",
      titleKey: "page.serviceEvaluation",
      breadcrumb: [{ label: "Evaluations" }],
    },
  },

  // ── Client evaluation (scoped to a ticket) ─────────────────
  {
    path: "/tickets/:id/evaluate",
    name: "ticket-evaluate",
    component: EvaluationPage,
    props: true,
    meta: {
      requiresAuth: true,
      roles: ["client"],
      layout: "app",
      titleKey: "page.serviceEvaluation",
      breadcrumb: [{ label: "Tickets", to: "/tickets" }, { label: "Evaluate" }],
    },
  },

  // ── Staff routes ───────────────────────────────────────────
  {
    path: "/staff/assigned",
    name: "staff-assigned",
    component: TicketsView,
    meta: {
      requiresAuth: true,
      roles: ["service_staff"],
      layout: "staff",
      titleKey: "page.myAssignedTickets",
      breadcrumb: [{ label: "My Assigned Tickets" }],
    },
  },
  {
    path: "/admin/evaluations",
    name: "admin-evaluations",
    component: EvaluationTemplateListPage,
    meta: {
      requiresAuth: true,
      roles: ["system_admin"],
      layout: "app",
      titleKey: "page.evaluationBuilder",
      breadcrumb: [{ label: "Evaluations" }],
    },
  },
  {
    path: "/admin/evaluations/create",
    name: "admin-evaluations-create",
    component: EvaluationTemplateFormPage,
    meta: {
      requiresAuth: true,
      roles: ["system_admin"],
      layout: "app",
      titleKey: "page.evaluationBuilder",
      breadcrumb: [{ label: "Evaluations", to: "/admin/evaluations" }, { label: "Create" }],
    },
  },
  {
    path: "/admin/evaluations/:id/edit",
    name: "admin-evaluations-edit",
    component: EvaluationTemplateFormPage,
    meta: {
      requiresAuth: true,
      roles: ["system_admin"],
      layout: "app",
      titleKey: "page.evaluationBuilder",
      breadcrumb: [{ label: "Evaluations", to: "/admin/evaluations" }, { label: "Edit" }],
    },
  },
  {
    path: "/admin/evaluations/:id/assign-services",
    name: "admin-evaluations-assign-services",
    component: () => import('@/views/admin/evaluations/BulkAssignServicesPage.vue'),
    meta: {
      requiresAuth: true,
      roles: ["system_admin"],
      layout: "app",
      titleKey: "page.evaluationBuilder",
      breadcrumb: [{ label: "Evaluations", to: "/admin/evaluations" }, { label: "Assign Services" }],
    },
  },
  {
    path: "/admin/evaluations/results",
    name: "admin-evaluations-results",
    component: EvaluationResultsPage,
    meta: {
      requiresAuth: true,
      roles: ["system_admin", "office_admin"],
      layout: "app",
      titleKey: "page.evaluationResults",
      breadcrumb: [{ label: "Evaluation Results" }],
    },
  },
  {
    path: "/admin/evaluations/results/:id",
    name: "admin-evaluations-results-detail",
    component: EvaluationResultDetailPage,
    meta: {
      requiresAuth: true,
      roles: ["system_admin", "office_admin"],
      layout: "app",
      titleKey: "page.evaluationResults",
      breadcrumb: [{ label: "Evaluation Results", to: "/admin/evaluations/results" }, { label: "Detail" }],
    },
  },
  {
    path: "/queue",
    name: "queue",
    component: QueueView,
    meta: {
      requiresAuth: true,
      roles: ["office_admin", "system_admin"],
      layout: "staff",
      titleKey: "page.ticketQueue",
      breadcrumb: [{ label: "Queue" }],
    },
  },

  // ── Office routes ──────────────────────────────────────────
  {
    path: "/office/queue",
    name: "office-ticket-queue",
    component: OfficeTicketQueuePage,
    meta: {
      requiresAuth: true,
      roles: ["office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.ticketQueue",
      breadcrumb: [{ label: "Office" }, { label: "Queue" }],
    },
  },

  {
    path: "/office/schedules",
    name: "office-schedules-current",
    component: OfficeSchedulesView,
    meta: {
      requiresAuth: true,
      roles: ["office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.officeSchedules",
      breadcrumb: [{ label: "Office" }, { label: "Schedules" }],
    },
  },
  {
    path: "/office/:officeId/schedules",
    name: "office-schedules",
    component: OfficeSchedulesView,
    props: true,
    meta: {
      requiresAuth: true,
      roles: ["office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.officeSchedules",
      breadcrumb: [{ label: "Office" }, { label: "Schedules" }],
    },
  },
  {
    path: "/office/staff",
    name: "office-staff-current",
    component: OfficeStaffView,
    meta: {
      requiresAuth: true,
      roles: ["office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.officeStaff",
      breadcrumb: [{ label: "Office" }, { label: "Staff" }],
    },
  },
  {
    path: "/office/:officeId/staff",
    name: "office-staff",
    component: OfficeStaffView,
    props: true,
    meta: {
      requiresAuth: true,
      roles: ["office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.officeStaff",
      breadcrumb: [{ label: "Office" }, { label: "Staff" }],
    },
  },



  // ── Performance Reports ────────────────────────────────────
  {
    path: "/reports/performance/staff",
    name: "performance-staff",
    component: StaffPerformanceView,
    meta: {
      requiresAuth: true,
      roles: ["service_staff"],
      layout: "app",
      titleKey: "page.staffPerformance",
      breadcrumb: [{ label: "Reports" }, { label: "My Performance" }],
    },
  },
  {
    path: "/reports/performance/office",
    name: "performance-office",
    component: OfficeAdminPerformanceView,
    meta: {
      requiresAuth: true,
      roles: ["office_admin"],
      layout: "app",
      titleKey: "page.officeReports",
      breadcrumb: [{ label: "Reports" }, { label: "Office Performance" }],
    },
  },
  {
    path: "/reports/performance/university",
    name: "performance-university",
    component: SystemAdminPerformanceView,
    meta: {
      requiresAuth: true,
      roles: ["system_admin"],
      layout: "app",
      titleKey: "page.universityPerformance",
      breadcrumb: [{ label: "Reports" }, { label: "University Performance" }],
    },
  },
  {
    path: "/reports/performance/audit",
    name: "performance-audit",
    component: AuditLogsView,
    meta: {
      requiresAuth: true,
      roles: ["system_admin"],
      layout: "app",
      titleKey: "page.auditLogsReports",
      breadcrumb: [{ label: "Reports" }, { label: "Audit Logs" }],
    },
  },


  // ── Admin routes ───────────────────────────────────────────
  {
    path: "/admin",
    name: "admin-dashboard",
    component: AdminDashboard,
    meta: {
      requiresAuth: true,
      roles: ["office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.adminOverview",
      breadcrumb: [{ label: "Admin" }],
    },
  },
  {
    path: "/admin/tickets",
    name: "admin-tickets",
    component: TicketsView,
    meta: {
      requiresAuth: true,
      roles: ["system_admin"],
      layout: "app",
      titleKey: "page.allTickets",
      breadcrumb: [{ label: "Admin", to: "/admin" }, { label: "All Tickets" }],
    },
  },
  {
    path: "/admin/offices",
    name: "admin-offices",
    component: AdminOffices,
    meta: {
      requiresAuth: true,
      roles: ["system_admin", "office_admin", "client"],
      layout: "app",
      titleKey: "page.manageOffices",
      breadcrumb: [{ label: "Admin", to: "/admin" }, { label: "Offices" }],
    },
  },
  {
    path: "/admin/users",
    name: "admin-users",
    component: AdminUsers,
    meta: {
      requiresAuth: true,
      roles: ["system_admin"],
      layout: "app",
      titleKey: "page.manageUsers",
      breadcrumb: [{ label: "Admin", to: "/admin" }, { label: "Users" }],
    },
  },
  {
    path: "/admin/roles",
    name: "admin-roles",
    component: RoleManagement,
    meta: {
      requiresAuth: true,
      roles: ["system_admin"],
      layout: "app",
      titleKey: "page.manageRoles",
      breadcrumb: [{ label: "Admin", to: "/admin" }, { label: "Roles" }],
    },
  },
  {
    path: "/admin/services",
    name: "admin-services",
    component: AdminServices,
    meta: {
      requiresAuth: true,
      roles: ["office_admin", "system_admin", "client"],
      layout: "app",
      titleKey: "page.manageServices",
      breadcrumb: [{ label: "Admin", to: "/admin" }, { label: "Services" }],
    },
  },
  {
    path: "/admin/staff",
    name: "admin-staff",
    component: AdminStaff,
    meta: {
      requiresAuth: true,
      roles: ["office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.manageOfficeStaff",
      breadcrumb: [{ label: "Admin", to: "/admin" }, { label: "Staff" }],
    },
  },
  {
    path: "/admin/audit",
    name: "admin-audit",
    component: AdminAudit,
    meta: {
      requiresAuth: true,
      roles: ["system_admin"],
      layout: "app",
      titleKey: "page.auditLogs",
      breadcrumb: [{ label: "Admin", to: "/admin" }, { label: "Audit" }],
    },
  },
  {
    path: "/admin/arta",
    name: "admin-arta",
    component: AdminARTA,
    meta: {
      requiresAuth: true,
      roles: ["system_admin", "office_admin"],
      layout: "app",
      titleKey: "page.artaCompliance",
      breadcrumb: [{ label: "Admin", to: "/admin" }, { label: "ARTA" }],
    },
  },
  {
    path: "/admin/faq",
    name: "admin-faq",
    component: AdminFAQ,
    meta: {
      requiresAuth: true,
      roles: ["office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.faqManagement",
      breadcrumb: [{ label: "Admin", to: "/admin" }, { label: "FAQ" }],
    },
  },
  {
    path: "/admin/health",
    name: "admin-health",
    component: AdminHealth,
    meta: {
      requiresAuth: true,
      roles: ["system_admin"],
      layout: "app",
      titleKey: "page.systemHealth",
      breadcrumb: [{ label: "Admin", to: "/admin" }, { label: "Health" }],
    },
  },

  // ── Test route ─────────────────────────────────────────────
  {
    path: "/reports/performance/test",
    name: "performance-test",
    component: TestRoute,
    meta: {
      requiresAuth: true,
      roles: ["office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.dashboard",
    },
  },

  // ── Catch-all ──────────────────────────────────────────────
  {
    path: "/",
    redirect: "/dashboard",
  },
  {
    path: "/:pathMatch(.*)*",
    name: "not-found",
    component: NotFound,
    meta: { layout: "none", titleKey: "page.notFound" },
  },
];

// ── Router instance ───────────────────────────────────────────
const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition;
    if (to.hash) return { el: to.hash, behavior: "smooth" };
    return { top: 0 };
  },
});

// ── Global navigation guards ──────────────────────────────────
const routePermissions = {
  dashboard: "dashboard.view",
  "ticket-create": "tickets.create",
  tickets: "tickets.view",
  "ticket-detail": "tickets.view",
  notifications: "notifications.view",
  settings: "settings.view",
  help: "help.view",
  profile: "profile.view",
  "evaluations-client": "evaluations.submit",
  "evaluation-form": "evaluations.submit",
  "ticket-evaluate": "tickets.evaluate",
  "staff-assigned": "tickets.view",
  "admin-evaluations": "evaluations.manage",
  "admin-evaluations-create": "evaluations.manage",
  "admin-evaluations-edit": "evaluations.manage",
  "admin-evaluations-assign-services": "evaluations.manage",
  "admin-evaluations-results": "evaluations.results.view",
  "admin-evaluations-results-detail": "evaluations.results.view",
  queue: "tickets.view",
  "office-ticket-queue": "tickets.view",
  "office-schedules-current": "offices.view",
  "office-schedules": "offices.view",
  "office-staff-current": "offices.view",
  "office-staff": "offices.view",
  "performance-staff": "reports.performance.staff",
  "performance-office": "reports.view",
  "performance-university": "reports.view",
  "performance-audit": "audit.view",
  "admin-dashboard": "dashboard.view",
  "admin-tickets": "tickets.view",
  "admin-offices": "offices.view",
  "admin-users": "users.view",
  "admin-roles": "roles.manage",
  "admin-services": "services.view",
  "admin-staff": "offices.view",
  "admin-audit": "audit.view",
  "admin-arta": "arta.view",
  "admin-health": "health.view",
  "admin-faq": "faq.manage",
  "performance-test": "reports.view",
};

router.beforeEach(async (to) => {
  const auth = useAuthStore();

  // Hydrate user on first navigation if token exists but user not loaded
  // Skip for auth callback routes — the OAuth flow manages its own auth
  // and a stale token should not interfere with the token-exchange request.
  if (auth.token && !auth.user && !['auth-callback', 'auth-error', 'login'].includes(to.name)) {
    try {
      await auth.fetchMe();
    } catch {
      // fetchMe failed (e.g. network error) — let the guard continue
      // so navigation is never permanently blocked by a failed request.
    }
  }

  // Public routes
  if (!to.meta?.requiresAuth) {
    // Redirect authenticated users away from /login
    if (to.name === "login" && auth.isAuthenticated) {
      return "/dashboard";
    }
    return true;
  }

  // Not authenticated → /login
  if (!auth.isAuthenticated) {
    return { name: "login", query: { redirect: to.fullPath } };
  }

  // Role guard
  const allowedRoles = to.meta?.roles ?? [];
  if (allowedRoles.length && !allowedRoles.includes(auth.role)) {
    if (to.name === "dashboard" || to.path === "/dashboard") return false;
    return "/dashboard";
  }

  const requiredPermission = to.meta?.permission ?? routePermissions[to.name];
  if (requiredPermission && !auth.hasPermission(requiredPermission)) {
    if (to.name === "dashboard" || to.path === "/dashboard") return false;
    return "/dashboard";
  }

  return true;
});

// Update document.title and <html lang> after every navigation.
// Pinia is installed before the router, so useI18nStore() is safe here.
router.afterEach((to) => {
  const i18n = useI18nStore();
  const titleKey = to.meta?.titleKey;
  const title = titleKey ? i18n.t(titleKey) : "USM Agapay";
  document.title = title ? `${title} — USM Agapay` : "USM Agapay";

  // Re-apply on every nav so locale switches without a route change
  // (e.g. via the language switcher) still take effect on the next nav.
  const tag = toBcp47(i18n.locale);
  if (document.documentElement.lang !== tag) {
    document.documentElement.lang = tag;
  }
});

export default router;
