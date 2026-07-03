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


// Office
const OfficeReports = () => import("@/views/office/OfficeReports.vue");
const OfficeTicketQueuePage = () =>
  import("@/modules/office-admin/OfficeTicketQueuePage.vue");
const OfficeSchedulesView = () =>
  import("@/views/office/OfficeSchedulesView.vue");
const OfficeStaffView = () => import("@/views/office/OfficeStaffView.vue");

// Reports
const OfficeReportsView = () => import("@/views/reports/OfficeReportsView.vue");
const StaffReportsView = () => import("@/views/reports/StaffReportsView.vue");
const UniversityDashboardView = () =>
  import("@/views/reports/UniversityDashboardView.vue");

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
    path: "/office/reports",
    name: "office-reports",
    component: OfficeReports,
    meta: {
      requiresAuth: true,
      roles: ["service_staff", "office_admin", "system_admin"],
      layout: "staff",
      titleKey: "page.officeReports",
      breadcrumb: [{ label: "Office" }, { label: "Reports" }],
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

  // ── Reports ──────────────────────────────────────────────
  {
    path: "/reports/office",
    name: "reports-office",
    component: OfficeReportsView,
    meta: {
      requiresAuth: true,
      roles: ["service_staff", "office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.officeReports",
      breadcrumb: [{ label: "Reports" }, { label: "Office" }],
    },
  },
  {
    path: "/reports/staff/:staffId?",
    name: "reports-staff",
    component: StaffReportsView,
    props: true,
    meta: {
      requiresAuth: true,
      roles: ["service_staff", "office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.staffReports",
      breadcrumb: [{ label: "Reports" }, { label: "Staff" }],
    },
  },
  {
    path: "/reports/university",
    name: "reports-university",
    component: UniversityDashboardView,
    meta: {
      requiresAuth: true,
      roles: ["system_admin"],
      layout: "app",
      titleKey: "page.universityDashboard",
      breadcrumb: [{ label: "Reports" }, { label: "University" }],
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
      roles: ["office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.officePerformance",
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
  {
    path: "/reports/performance/offices",
    name: "performance-offices",
    component: OfficePerformanceMonitorView,
    meta: {
      requiresAuth: true,
      roles: ["office_admin", "system_admin"],
      layout: "app",
      titleKey: "page.officeMonitor",
      breadcrumb: [{ label: "Reports" }, { label: "Office Monitor" }],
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
      roles: ["system_admin"],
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
      roles: ["office_admin", "system_admin"],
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
router.beforeEach(async (to, from, next) => {
  const auth = useAuthStore();

  // Hydrate user on first navigation if token exists but user not loaded
  if (auth.token && !auth.user) {
    await auth.fetchMe();
  }

  // Public routes
  if (!to.meta?.requiresAuth) {
    // Redirect authenticated users away from /login
    if (to.name === "login" && auth.isAuthenticated) {
      return next("/dashboard");
    }
    return next();
  }

  // Not authenticated → /login
  if (!auth.isAuthenticated) {
    return next({ name: "login", query: { redirect: to.fullPath } });
  }

  // Role guard
  const allowedRoles = to.meta?.roles ?? [];
  if (allowedRoles.length && !allowedRoles.includes(auth.role)) {
    return next("/dashboard");
  }

  next();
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
