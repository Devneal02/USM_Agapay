// tests/responsive/overflow-scan.spec.js
//
// USM Agapay — Responsive overflow + console-error scan.
//
// For every supported route and every target viewport width this spec
// asserts:
//   1. The page does NOT produce horizontal scroll (documentElement
//      scrollWidth <= window.innerWidth + 1px tolerance).
//   2. No uncaught console errors / page errors.
//
// All API calls are mocked with realistic payloads so real content
// (tables, cards, charts) renders and real overflow is detectable.
// Runs on the desktop Chromium project only; viewport width is driven
// per-iteration so the scan covers 320 → 1280 in one pass.

import { test, expect } from "@playwright/test";

const VIEWPORT_WIDTHS = [320, 375, 390, 414, 768, 1024, 1280, 1536];
const VIEWPORT_HEIGHT = 900;

// Only run on the desktop Chromium project (viewport driven in-spec).
test.skip(({ isMobile }) => isMobile === true);

const ALL_PERMISSIONS = [
  "tickets.view", "tickets.details", "tickets.open", "tickets.transfer",
  "tickets.resolve", "tickets.cancel", "tickets.comment",
  "tickets.add.attachments", "tickets.evaluate", "tickets.assign",
  "offices.view", "offices.create", "offices.edit", "offices.delete",
  "offices.schedule.view", "offices.schedule.edit", "office.staff.view",
  "office.staff.add", "office.staff.remove", "office.services.view",
  "office.services.create", "office.services.edit", "office.services.delete",
  "office.services.view.all", "users.view", "users.edit", "users.delete",
  "users.impersonate", "reports.view", "reports.export", "evaluations.view",
  "evaluations.template.create", "evaluations.template.edit",
  "evaluations.template.delete", "evaluations.template.assign",
  "evaluations.results.view", "evaluations.submit", "faq.view", "faq.create",
  "faq.delete", "faq.view.all", "arta.view", "audit.view",
  "notifications.view", "dashboard.view", "settings.view", "settings.manage",
  "help.view", "health.view", "system.logs.view", "permissions.view",
  "profile.view", "profile.edit", "permissions.edit", "legal.view",
  "legal.create", "legal.edit", "legal.publish", "legal.history",
];

const ADMIN = {
  id: 1,
  name: "System Admin",
  first_name: "System",
  last_name: "Admin",
  email: "admin@usm.test",
  role: "system_admin",
  status: "active",
  presentation_profile: "SYSTEM",
  permissions: ALL_PERMISSIONS,
  offices: [],
};

const NOW = new Date("2026-06-15T08:00:00Z").toISOString();

const TICKETS = [
  { id: 1, ticket_number: "TKT-0001", title: "Request for Transcript of Records and Certification of Enrollment", status: "in_progress", priority: "high", created_at: NOW, service: { id: 1, name: "Registrar's Office Services" }, client: { id: 101, name: "Maria Santos" }, arta_metric: { warned_at: null, breached: false } },
  { id: 2, ticket_number: "TKT-0002", title: "Scholarship application follow-up", status: "submitted", priority: "medium", created_at: NOW, service: { id: 2, name: "Scholarship Office" }, client: { id: 102, name: "Juan Dela Cruz" }, arta_metric: { warned_at: NOW, breached: true } },
  { id: 3, ticket_number: "TKT-0003", title: "Library card renewal request", status: "resolved", priority: "low", created_at: NOW, service: { id: 3, name: "Library Services" }, client: { id: 103, name: "Ana Lim" }, arta_metric: { warned_at: null, breached: false } },
  { id: 4, ticket_number: "TKT-0004", title: "Certificate of Good Moral Character request", status: "open", priority: "medium", created_at: NOW, service: { id: 4, name: "Guidance Office" }, client: { id: 104, name: "Jose Reyes" }, arta_metric: { warned_at: null, breached: false } },
];

const OFFICES = [
  { id: 1, name: "Registrar's Office", code: "REG", description: "Handles student records, transcripts, and certifications.", active: true, services_count: 8, staff_count: 12, performance_score: 95 },
  { id: 2, name: "Finance Office", code: "FIN", description: "Scholarships, financial aid, and account clearing.", active: true, services_count: 5, staff_count: 7, performance_score: 88 },
  { id: 3, name: "Library Services", code: "LIB", description: "Library cards, borrowing, and research assistance.", active: true, services_count: 4, staff_count: 9, performance_score: 99 },
];

const USERS = [
  { id: 1, name: "System Admin", email: "admin@usm.test", role: "system_admin", status: "active" },
  { id: 2, name: "Maria Santos", email: "maria@usm.test", role: "client", status: "active" },
  { id: 3, name: "Jose Reyes", email: "jose@usm.test", role: "service_staff", status: "active" },
  { id: 4, name: "Ana Lim", email: "ana@usm.test", role: "office_admin", status: "inactive" },
];

const SERVICES = [
  { id: 1, name: "Transcript of Records", description: "Certified true copy of academic records.", priority_level: "high", arta_classification: "complex", active: true, required_documents: ["Valid ID", "Application Form"], office_id: 1, office: { id: 1, name: "Registrar's Office", code: "REG" } },
  { id: 2, name: "Certificate of Enrollment", description: "Proof of current enrollment status.", priority_level: "medium", arta_classification: "simple", active: true, required_documents: ["Valid ID"], office_id: 1, office: { id: 1, name: "Registrar's Office", code: "REG" } },
  { id: 3, name: "Scholarship Grant Application", description: "Application for financial assistance.", priority_level: "medium", arta_classification: "simple", active: true, required_documents: ["Valid ID"], office_id: 2, office: { id: 2, name: "Finance Office", code: "FIN" } },
];

const NOTIFICATIONS = [
  { id: 1, type: "TicketUpdated", read_at: null, data: { title: "TKT-0001 status changed to in_progress" }, created_at: NOW },
  { id: 2, type: "EvaluationRequest", read_at: null, data: { title: "Please rate your recent service" }, created_at: NOW },
  { id: 3, type: "TicketResolved", read_at: NOW, data: { title: "TKT-0003 has been resolved" }, created_at: NOW },
];

function paginated(items) {
  return { data: items, current_page: 1, last_page: 1, per_page: 100, total: items.length };
}

function makeApiHandler() {
  return async (route) => {
    const url = new URL(route.request().url());
    const path = url.pathname;
    const method = route.request().method();

    const json = (body) =>
      route.fulfill({ status: 200, contentType: "application/json", body: JSON.stringify(body) });

    if (path === "/api/sanctum/csrf-cookie") return route.fulfill({ status: 204, body: "" });
    if (path === "/api/broadcasting/auth") return json({ auth: "mock-signature" });
    if (path === "/api/locales/en") return json({ data: {} });

    if (path === "/api/auth/me" && method === "GET") return json(ADMIN);
    if (path === "/api/site" && method === "GET") return json({ data: { site_name: "USM Agapay", tagline: "University of Southern Mindanao", footer_text: "© 2026 University of Southern Mindanao" } });
    if (path === "/api/admin/site" && method === "GET") return json({ data: { site_name: "USM Agapay", tagline: "University of Southern Mindanao" } });
    if (path === "/api/settings" && method === "GET") return json({ data: {} });

    if (path === "/api/dashboard/ticket-summary") return json({ data: { total: 412, open: 87, resolved: 318, closed: 7, cancelled: 0 } });
    if (path === "/api/reports/arta") return json({ data: { total_tracked: 148, on_track: 132, warning: 9, breached: 7, compliance_rate: 94 } });
    if (path === "/api/reports/evaluations") return json({ data: { total: 256, average_rating: 4.3, completion_rate: 78 } });
    if (path === "/api/reports/admin-summary") return json({ data: { total_offices: 3, total_services: 12, avg_resolution_time: "6h 12m", total_users: 1204, active_users: 388 } });
    if (path === "/api/reports/tickets") return json(paginated(TICKETS));
    if (path === "/api/reports/offices") return json({ data: OFFICES.map((o) => ({ ...o, metrics: { arta_compliance_rate: 95, resolved_tickets: 142 } })) });
    if (path.startsWith("/api/reports/performance/")) return json({ data: [] });

    if (path === "/api/tickets/new-count") return json({ count: 0 });
    if (path === "/api/tickets/can-create") return json({ data: { can: true } });
    if (path === "/api/tickets/mark-viewed") return route.fulfill({ status: 200, body: "" });
    if (path === "/api/tickets" && method === "GET") return json(paginated(TICKETS));
    if (path.startsWith("/api/tickets/") && path.endsWith("/comments") && method === "GET") return json({ data: [] });
    if (path.startsWith("/api/tickets/") && path.endsWith("/evaluation-template") && method === "GET") return json({ data: null });
    if (path.startsWith("/api/tickets/") && path.endsWith("/attachments") && method === "GET") return json({ data: [] });
    if (path.startsWith("/api/tickets/") && method === "GET") return json({ data: { ...TICKETS[0], comments: [], attachments: [], timeline: [] } });
    if (path === "/api/staff/tickets") return json(paginated(TICKETS));

    if (path === "/api/offices" && method === "GET") return json(paginated(OFFICES));
    if (path === "/api/offices/available") return json({ data: OFFICES });
    if (/^\/api\/offices\/\d+\/staff$/.test(path) && method === "GET") return json({ data: [{ id: 11, name: "Jose Reyes", email: "jose@usm.test", active_ticket_count: 2 }] });
    if (/^\/api\/offices\/\d+\/staff\/search$/.test(path)) return json({ data: [] });
    if (/^\/api\/offices\/\d+\/schedules$/.test(path) && method === "GET") return json({ data: [] });

    if (path === "/api/services" && method === "GET") return json(paginated(SERVICES));
    if (path === "/api/services/available") return json(paginated(SERVICES));
    if (path === "/api/users" && method === "GET") return json(paginated(USERS));
    if (path === "/api/audit" && method === "GET") return json(paginated([]));
    if (path === "/api/arta" && method === "GET") return json({ data: [], current_page: 1, last_page: 1, per_page: 10, total: 0 });
    if (path === "/api/arta/trend") return json({ data: [{ month: "2026-01", compliance_rate: 90, total: 40, on_track: 36 }, { month: "2026-02", compliance_rate: 92, total: 42, on_track: 39 }] });

    if (path === "/api/faqs") return json(paginated([{ id: 1, question: "How do I request a transcript?", answer: "Visit the Registrar's Office." }]));
    if (path === "/api/notifications") return json(paginated(NOTIFICATIONS));
    if (path === "/api/evaluations" && method === "GET") return json(paginated([]));
    if (path === "/api/evaluations/my") return json({ data: [] });
    if (path === "/api/evaluation-templates") return json(paginated([]));

    if (path === "/api/legal/consent/status") return json({ data: { required: false, consented: true } });
    if (path.startsWith("/api/legal/") && method === "GET") return json({ data: { id: 1, type: path.split("/")[3] || "terms", title: "Terms", content: "Legal content.", published: true } });

    if (path === "/api/admin/system-logs") return json(paginated([]));
    if (path === "/api/admin/roles" && method === "GET") return json({ data: [{ id: 1, name: "System Admin", slug: "system_admin", users_count: 1 }, { id: 2, name: "Client", slug: "client", users_count: 100 }] });
    if (path === "/api/admin/roles/permissions") return json({ data: [{ id: 1, slug: "tickets.view", name: "View tickets" }, { id: 2, slug: "users.edit", name: "Edit users" }] });
    if (path === "/api/admin/roles/dependencies") return json({ data: {} });
    if (path === "/api/admin/legal" && method === "GET") return json(paginated([]));

    if (path.startsWith("/api/tickets/") && path.endsWith("/download")) return route.fulfill({ status: 200, body: "mock" });

    // Default: empty success so unmocked endpoints never break the page.
    return json({ data: [] });
  };
}

async function seedAuth(page, context) {
  await context.addInitScript((token) => {
    try { localStorage.setItem("agapay_token", token); } catch { /* ignore */ }
  }, "test-token-responsive-scan");
}

const ROUTES = [
  { path: "/login", name: "Login" },
  { path: "/dashboard", name: "Dashboard" },
  { path: "/tickets", name: "Tickets" },
  { path: "/tickets/new", name: "CreateTicket" },
  { path: "/tickets/1", name: "TicketDetail" },
  { path: "/notifications", name: "Notifications" },
  { path: "/settings", name: "Settings" },
  { path: "/about", name: "About" },
  { path: "/help", name: "HelpSupport" },
  { path: "/faq", name: "FAQ" },
  { path: "/profile", name: "Profile" },
  { path: "/evaluations", name: "MyEvaluations" },
  { path: "/admin/evaluations", name: "EvalTemplates" },
  { path: "/admin/evaluations/results", name: "EvalResults" },
  { path: "/office/schedules", name: "OfficeSchedules" },
  { path: "/office/staff", name: "OfficeStaff" },
  { path: "/office/services", name: "OfficeServices" },
  { path: "/reports", name: "Reports" },
  { path: "/admin/offices", name: "AdminOffices" },
  { path: "/admin/users", name: "AdminUsers" },
  { path: "/admin/roles", name: "RoleManagement" },
  { path: "/admin/services", name: "AdminServices" },
  { path: "/admin/audit", name: "AdminAudit" },
  { path: "/admin/arta", name: "AdminARTA" },
  { path: "/admin/faq", name: "AdminFAQ" },
  { path: "/admin/legal", name: "AdminLegal" },
  { path: "/admin/site", name: "SiteSettings" },
  { path: "/admin/system-logs", name: "SystemLogs" },
  { path: "/terms", name: "Terms" },
  { path: "/nonexistent-page", name: "NotFound" },
];

test.describe("Responsive overflow + console scan", () => {
  for (const { path, name } of ROUTES) {
    for (const width of VIEWPORT_WIDTHS) {
      test(`${name} @ ${width}px — no horizontal overflow, no console errors`, async ({ page, context }) => {
        test.setTimeout(60_000);
        await seedAuth(page, context);
        await page.route("**/api/**", makeApiHandler());
        await page.setViewportSize({ width, height: VIEWPORT_HEIGHT });

        const consoleErrors = [];
        page.on("console", (msg) => {
          if (msg.type() === "error") consoleErrors.push(msg.text());
        });
        const pageErrors = [];
        page.on("pageerror", (err) => pageErrors.push(err.message));

        await page.goto(path, { waitUntil: "networkidle" }).catch(() => {});
        // Let async widgets / tables resolve + entrance animations settle.
        await page.evaluate(() => document.fonts.ready).catch(() => {});
        await page.waitForTimeout(1200);

        const overflow = await page.evaluate(() => {
          const de = document.documentElement;
          return {
            scrollWidth: de.scrollWidth,
            clientWidth: de.clientWidth,
          };
        });

        expect(
          overflow.scrollWidth,
          `${name} @ ${width}px overflows horizontally (scrollWidth=${overflow.scrollWidth}, clientWidth=${overflow.clientWidth})`,
        ).toBeLessThanOrEqual(overflow.clientWidth + 1);

        // HMR / echo / websocket noise is expected in a dev-server run;
        // real Vue/axios errors are assertions.
        const meaningfulPageErrors = pageErrors.filter(
          (e) => !/WebSocket|websocket|socket|closed without opened/i.test(e),
        );
        const meaningfulConsoleErrors = consoleErrors.filter(
          (e) => !/failed to fetch|socket|websocket|echo|pusher|WebSocket/i.test(e),
        );
        expect(meaningfulPageErrors, `${name} @ ${width}px page errors`).toEqual([]);
        expect(meaningfulConsoleErrors, `${name} @ ${width}px console errors`).toEqual([]);
      });
    }
  }
});
