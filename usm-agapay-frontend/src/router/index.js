/**
 * router/index.js
 *
 * Vue Router 4 — SPA routing for USM Agapay.
 *
 * Route meta conventions:
 *   requiresAuth  {boolean}   — redirect to /login if not authenticated
 *   permission    {string}    — permission slug required; redirect to safeHome if missing
 *   layout        {string}    — 'app' | 'client' | 'staff' | 'admin' | 'none'
 *   titleKey      {string}    — i18n key (e.g. 'page.dashboard') resolved
 *                               by the afterEach guard into document.title
 *                               and by AppLayout for the header label.
 */

import { watch } from "vue";
import { createRouter, createWebHistory } from "vue-router";
import { useAuthStore } from "@/stores/auth";
import { useI18nStore } from "@/stores/i18n";
import { useSiteSettingsStore } from "@/stores/siteSettings";
import { toBcp47 } from "@/i18n/locale-codes";

// ── Lazy-loaded views ─────────────────────────────────────────
// Auth
const LoginView = () => import("@/views/auth/LoginView.vue");
const AdminLoginView = () => import("@/views/auth/AdminLoginView.vue");
const OAuthCallbackView = () => import("@/views/auth/OAuthCallbackView.vue");
const AccountErrorView = () => import("@/views/auth/AccountErrorView.vue");

// Legal
const LegalDocumentView = () => import("@/views/legal/LegalDocumentView.vue");
const ConsentPage = () => import("@/views/legal/ConsentPage.vue");

// Shared / client
const DashboardView = () => import("@/views/DashboardView.vue");
const TicketsView = () => import("@/views/tickets/TicketsView.vue");
const CreateTicketView = () => import("@/views/tickets/CreateTicketView.vue");
const TicketDetail = () => import("@/views/tickets/TicketDetail.vue");
const NotificationsView = () => import("@/views/NotificationsView.vue");
const ProfileView = () => import("@/views/ProfileView.vue");
const SettingsView = () => import("@/views/SettingsView.vue");
const HelpSupportView = () => import("@/views/HelpSupportView.vue");
const FAQView = () => import("@/views/FAQView.vue");
const AboutView = () => import("@/views/AboutView.vue");

// Evaluations
const EvaluationPage = () => import("@/modules/client/EvaluationPage.vue");
const EvaluationsView = () => import("@/views/evaluations/EvaluationsView.vue");


// Staff
const EvaluationTemplateListPage = () => import("@/views/admin/evaluations/EvaluationTemplateListPage.vue");
const EvaluationTemplateFormPage = () => import("@/views/admin/evaluations/EvaluationTemplateFormPage.vue");
const EvaluationResultsPage = () => import("@/views/admin/evaluations/EvaluationResultsPage.vue");
const EvaluationResultDetailPage = () => import("@/views/admin/evaluations/EvaluationResultDetailPage.vue");

// Office
const OfficeSchedulesView = () =>
  import("@/views/office/OfficeSchedulesView.vue");
const OfficeStaffView = () => import("@/views/office/OfficeStaffView.vue");
const OfficeServicesPage = () => import("@/modules/office-admin/OfficeServicesPage.vue");


// Performance Reports
const ReportsView = () => import("@/views/ReportsView.vue");
// Admin
const AdminOffices = () => import("@/views/admin/AdminOffices.vue");
const AdminUsers = () => import("@/views/admin/AdminUsers.vue");
const RoleManagement = () => import("@/views/admin/RoleManagement.vue");
const AdminAudit = () => import("@/views/admin/AdminAudit.vue");
const AdminARTA = () => import("@/views/admin/AdminARTA.vue");
const AdminFAQ = () => import("@/views/admin/AdminFAQ.vue");
const AdminLegalDocuments = () => import("@/views/admin/AdminLegalDocuments.vue");
const SiteSettingsView = () => import("@/views/admin/SiteSettingsView.vue");
const SystemLogsView = () => import("@/views/admin/SystemLogsView.vue");
const SystemHealthView = () => import("@/views/admin/SystemHealthView.vue");

// Errors
const NotFound = () => import("@/views/NotFound.vue");
const SecretView = () => import("@/views/.hidden/SecretView.vue");
const ZefrView = () => import("@/views/.hidden/ZefrView.vue");

// ── Route definitions ─────────────────────────────────────────
const routes = [
  // ── Public / auth ─────────────────────────────────────────
  // Legal (public, no auth)
  {
    path: "/terms",
    name: "terms",
    component: LegalDocumentView,
    meta: { layout: "none", titleKey: "page.terms", public: true },
  },
  {
    path: "/privacy",
    name: "privacy",
    component: LegalDocumentView,
    meta: { layout: "none", titleKey: "page.privacy", public: true },
  },
  {
    path: "/cookies",
    name: "cookies",
    component: LegalDocumentView,
    meta: { layout: "none", titleKey: "page.cookies", public: true },
  },
  {
    path: "/login",
    name: "login",
    component: LoginView,
    meta: { layout: "none", titleKey: "page.login" },
  },
  {
    // Dedicated System Administrator login (non-Google). Not linked from
    // any public page or nav — reached directly at /admin/login.
    path: "/admin/login",
    name: "admin-login",
    component: AdminLoginView,
    meta: { layout: "none", titleKey: "page.adminLogin" },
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
  // Consent (authenticated, no permission required)
  {
    path: "/consent",
    name: "consent",
    component: ConsentPage,
    meta: { requiresAuth: true, layout: "none", titleKey: "page.consent", skipConsent: true },
  },
  // ── Shared authenticated routes ────────────────────────────
  {
    path: "/dashboard",
    name: "dashboard",
    component: DashboardView,
    meta: {
      requiresAuth: true,
      permission: "dashboard.view",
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
      permission: "tickets.create",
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
      permission: "tickets.view",
      layout: "app",
      titleKey: "page.tickets",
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
      permission: "tickets.details",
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
      permission: "notifications.view",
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
      permission: "settings.view",
      layout: "app",
      titleKey: "page.settings",
      breadcrumb: [{ label: "Settings" }],
    },
  },
  {
    path: "/about",
    name: "about",
    component: AboutView,
    meta: {
      requiresAuth: true,
      permission: "about.view",
      layout: "app",
      titleKey: "About",
      breadcrumb: [{ label: "About" }],
    },
  },
  {
    path: "/help",
    name: "help",
    component: HelpSupportView,
    meta: {
      requiresAuth: true,
      permission: "help.view",
      layout: "app",
      titleKey: "page.help",
      breadcrumb: [{ label: "Help" }],
    },
  },
  {
    path: "/faq",
    name: "faq",
    component: FAQView,
    meta: {
      requiresAuth: true,
      permission: "faq.view",
      layout: "app",
      titleKey: "page.faq",
      breadcrumb: [{ label: "FAQ" }],
    },
  },

  // ── Profile ────────────────────────────────────────────────
  {
    path: "/profile",
    name: "profile",
    component: ProfileView,
    meta: {
      requiresAuth: true,
      permission: "profile.view",
      layout: "app",
      titleKey: "page.profile",
      breadcrumb: [{ label: "Profile" }],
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
      permission: "tickets.evaluate",
      layout: "app",
      titleKey: "page.serviceEvaluation",
      breadcrumb: [{ label: "Tickets", to: "/tickets" }, { label: "Evaluate" }],
    },
  },

  // ── My Evaluations (pending + completed) ───────────────────
  {
    path: "/evaluations",
    name: "my-evaluations",
    component: EvaluationsView,
    meta: {
      requiresAuth: true,
      permission: "evaluations.submit",
      layout: "app",
      titleKey: "page.evaluations",
      breadcrumb: [{ label: "Evaluations" }],
    },
  },

  {
    path: "/admin/evaluations",
    name: "admin-evaluations",
    component: EvaluationTemplateListPage,
    meta: {
      requiresAuth: true,
      permission: "evaluations.view",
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
      permission: "evaluations.template.create",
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
      permission: "evaluations.template.edit",
      layout: "app",
      titleKey: "page.evaluationBuilder",
      breadcrumb: [{ label: "Evaluations", to: "/admin/evaluations" }, { label: "Edit" }],
    },
  },
  {
    path: "/admin/evaluations/:id/assign-services",
    name: "admin-evaluations-assign-services",
    component: () => import("@/views/admin/evaluations/BulkAssignServicesPage.vue"),
    meta: {
      requiresAuth: true,
      permission: "evaluations.template.assign",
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
      permission: "evaluations.results.view",
      layout: "app",
      titleKey: "page.evaluationResults",
      breadcrumb: [{ label: "Feedback" }],
    },
  },
  {
    path: "/admin/evaluations/results/:id",
    name: "admin-evaluations-results-detail",
    component: EvaluationResultDetailPage,
    meta: {
      requiresAuth: true,
      permission: "evaluations.results.view",
      layout: "app",
      titleKey: "page.evaluationResults",
      breadcrumb: [{ label: "Feedback", to: "/admin/evaluations/results" }, { label: "Detail" }],
    },
  },
  // ── Office routes ──────────────────────────────────────────
  {
    path: "/office/schedules",
    name: "office-schedules-current",
    component: OfficeSchedulesView,
    meta: {
      requiresAuth: true,
      permission: "offices.schedule.view",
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
      permission: "offices.schedule.view",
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
      permission: "office.staff.view",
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
      permission: "office.staff.view",
      layout: "app",
      titleKey: "page.officeStaff",
      breadcrumb: [{ label: "Office" }, { label: "Staff" }],
    },
  },



  // ── Reports ────────────────────────────────────────────────
  {
    path: "/reports",
    name: "reports",
    component: ReportsView,
    meta: {
      requiresAuth: true,
      permission: "reports.view",
      layout: "app",
      titleKey: "nav.items.reports",
      breadcrumb: [{ label: "Reports" }],
    },
  },
  // Legacy redirects — keep old URLs working
  {
    path: "/reports/performance/staff",
    redirect: "/reports",
  },
  {
    path: "/reports/performance/office",
    redirect: "/reports",
  },
  {
    path: "/reports/performance/university",
    redirect: "/reports",
  },


  // ── Admin routes ───────────────────────────────────────────

  {
    path: "/admin/offices",
    name: "admin-offices",
    component: AdminOffices,
    meta: {
      requiresAuth: true,
      permission: "offices.view",
      layout: "app",
      titleKey: "page.manageOffices",
      breadcrumb: [{ label: "Admin" }, { label: "Offices" }],
    },
  },
  {
    path: "/admin/users",
    name: "admin-users",
    component: AdminUsers,
    meta: {
      requiresAuth: true,
      permission: "users.view",
      layout: "app",
      titleKey: "page.manageUsers",
      breadcrumb: [{ label: "Admin" }, { label: "Users" }],
    },
  },
  {
    path: "/admin/roles",
    name: "admin-roles",
    component: RoleManagement,
    meta: {
      requiresAuth: true,
      permission: "permissions.view",
      layout: "app",
      titleKey: "page.manageRoles",
      breadcrumb: [{ label: "Admin" }, { label: "Roles" }],
    },
  },
  {
    path: "/admin/audit",
    name: "admin-audit",
    component: AdminAudit,
    meta: {
      requiresAuth: true,
      permission: "audit.view",
      layout: "app",
      titleKey: "page.auditLogs",
      breadcrumb: [{ label: "Admin" }, { label: "Audit" }],
    },
  },
  {
    path: "/admin/arta",
    name: "admin-arta",
    component: AdminARTA,
    meta: {
      requiresAuth: true,
      permission: "arta.view",
      layout: "app",
      titleKey: "page.artaCompliance",
      breadcrumb: [{ label: "Admin" }, { label: "ARTA" }],
    },
  },
  {
    path: "/admin/faq",
    name: "admin-faq",
    component: AdminFAQ,
    meta: {
      requiresAuth: true,
      permission: "faq.view.all",
      layout: "app",
      titleKey: "page.faqManagement",
      breadcrumb: [{ label: "Admin" }, { label: "FAQ" }],
    },
  },
  {
    path: "/office/services",
    name: "office-services-current",
    component: OfficeServicesPage,
    meta: {
      requiresAuth: true,
      permission: "office.services.view",
      layout: "app",
      titleKey: "page.officeServices",
      breadcrumb: [{ label: "Office" }, { label: "Services" }],
    },
  },
  {
    path: "/office/:officeId/services",
    name: "office-services",
    component: OfficeServicesPage,
    props: true,
    meta: {
      requiresAuth: true,
      permission: "office.services.view",
      layout: "app",
      titleKey: "page.officeServices",
      breadcrumb: [{ label: "Office" }, { label: "Services" }],
    },
  },
  {
    path: "/admin/legal",
    name: "admin-legal",
    component: AdminLegalDocuments,
    meta: {
      requiresAuth: true,
      permission: "legal.view",
      layout: "app",
      titleKey: "page.legalDocuments",
      breadcrumb: [{ label: "Admin" }, { label: "Legal Documents" }],
    },
  },
  {
    path: "/admin/site",
    name: "admin-site-settings",
    component: SiteSettingsView,
    meta: {
      requiresAuth: true,
      permission: "settings.manage",
      layout: "app",
      titleKey: "Site Settings",
      breadcrumb: [{ label: "Admin" }, { label: "Site Settings" }],
    },
  },
  {
    path: "/admin/system-logs",
    name: "admin-system-logs",
    component: SystemLogsView,
    meta: {
      requiresAuth: true,
      permission: "system.logs.view",
      layout: "app",
      titleKey: "page.systemLogs",
      breadcrumb: [{ label: "Admin" }, { label: "System Logs" }],
    },
  },
  {
    path: "/admin/health",
    name: "admin-system-health",
    component: SystemHealthView,
    meta: {
      requiresAuth: true,
      permission: "health.view",
      layout: "app",
      titleKey: "page.systemHealth",
      breadcrumb: [{ label: "Admin" }, { label: "System Health" }],
    },
  },

  // ── Hidden page ─────────────────────────────────────────────
  // Easter egg reachable only by typing the URL. Deliberately has NO
  // navigation entry and NO permission gate (any authenticated user can
  // open it) — it is absent from every sidebar config on purpose.
  {
    path: "/scrt",
    name: "scrt",
    component: SecretView,
    meta: { requiresAuth: true, layout: "none", titleKey: "Secret" },
  },
  // Full-word alias the owner may also type.
  {
    path: "/secret",
    redirect: "/scrt",
  },
  // Zefr easter egg — public, no nav entry.
  {
    path: "/zefr",
    name: "zefr",
    component: ZefrView,
    meta: { layout: "none", titleKey: "Zefr", public: true },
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
import { useRouteProgress } from '@/composables/useRouteProgress';
import api from '@/services/api';

// Cache for consent status to avoid API calls on every navigation.
// Reset on logout or after consent acceptance.
let consentCache = { result: null, timestamp: 0 };
const CONSENT_CACHE_TTL = 30_000; // 30 seconds

router.beforeEach(async (to) => {
  const { start } = useRouteProgress();
  start();

  const auth = useAuthStore();

  // Hydrate user on first navigation if token exists but user not loaded
  // Skip for auth callback routes — the OAuth flow manages its own auth
  // and a stale token should not interfere with the token-exchange request.
  if (auth.token && !auth.user && !['auth-callback', 'auth-error', 'login', 'admin-login'].includes(to.name)) {
    try {
      await auth.fetchMe();
    } catch {
      // fetchMe failed (e.g. network error) — let the guard continue
      // so navigation is never permanently blocked by a failed request.
    }
  }

  // Public routes
  if (!to.meta?.requiresAuth) {
    // Redirect authenticated users away from /login and /admin/login
    // (but not if safeHome() would send them back here)
    if (['login', 'admin-login'].includes(to.name) && auth.isAuthenticated) {
      const home = auth.safeHome();
      return home === '/login' ? true : home;
    }
    return true;
  }

  // Not authenticated → /login
  if (!auth.isAuthenticated) {
    return { name: "login", query: { redirect: to.fullPath } };
  }

  // Permission guard — reads directly from route meta
  const requiredPermission = to.meta?.permission;
  if (requiredPermission && !auth.hasPermission(requiredPermission)) {
    return auth.safeHome();
  }


  return true;
});

// Update document.title and <html lang> after every navigation.
// Pinia is installed before the router, so useI18nStore() is safe here.
let titleWatcherSetup = false;
function applyDocumentTitle() {
  const i18n = useI18nStore();
  const siteSettings = useSiteSettingsStore();
  const brandName = siteSettings.siteName || "USM Agapay";
  const titleKey = router.currentRoute.value.meta?.titleKey;
  const title = titleKey ? i18n.t(titleKey) : brandName;
  document.title = title ? `${title} — ${brandName}` : brandName;
}

// Site settings load asynchronously, so re-apply the title once the brand name
// arrives (e.g. "Sign In — <site name>" instead of the fallback).
function setupTitleWatcher() {
  if (titleWatcherSetup) return;
  titleWatcherSetup = true;
  const siteSettings = useSiteSettingsStore();
  watch(() => siteSettings.siteName, applyDocumentTitle);
}

router.afterEach((to) => {
  const { done } = useRouteProgress();
  done();

  setupTitleWatcher();
  applyDocumentTitle();

  // Re-apply on every nav so locale switches without a route change
  // (e.g. via the language switcher) still take effect on the next nav.
  const i18n = useI18nStore();
  const tag = toBcp47(i18n.locale);
  if (document.documentElement.lang !== tag) {
    document.documentElement.lang = tag;
  }
});

// Reset consent cache on logout so next login re-checks.
// Exposed via resetConsentCache() so the consent page can force-refresh.
function resetConsentCache() {
  consentCache = { result: null, timestamp: 0 };
}

// Expose for use by consent page and auth store logout
router.resetConsentCache = resetConsentCache;

export default router;
