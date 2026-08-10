// tests/visual/dashboard.spec.js
//
// USM Agapay — Visual regression tests for the registry-driven dashboard.
//
// The Dashboard page is a single view (src/views/DashboardView.vue) that
// composes widgets from the registry (src/modules/dashboard/registry.js).
// A widget renders only when the user's permissions AND Presentation
// Profile (CLIENT | STAFF | OFFICE | SYSTEM) AND business context all
// match — there is no role switch in the page itself.
//
// Each mock user below mirrors a built-in role's permission set (from
// database/seeders/RolePermissionSeeder.php) plus its presentation_profile,
// so the expected widget set per profile is:
//
//   client: ticket-summary, recent-tickets
//   staff : arta-alert, ticket-summary, assigned-tickets
//   office: ticket-summary, office-queue, staff-workload, arta-compliance,
//           evaluation-summary, office-performance
//   system: ticket-summary, office-performance-chart, arta-compliance,
//           system-users, office-performance-leaderboard, system-health
//
// All API calls are mocked with `page.route()` — no backend is required
// and no real user data ever lands in a screenshot baseline.

import { test, expect } from "@playwright/test";

// ── Fixture: mock user per Presentation Profile ──────────────────
//
// The dashboards key off `user.presentation_profile` and
// `user.permissions` (via usePageContext), never the role string.
// Keeping every permission explicit avoids any pinia-state drift.

const ALL_PERMISSIONS = [
  "tickets.view",
  "tickets.details",
  "tickets.create",
  "tickets.open",
  "tickets.transfer",
  "tickets.resolve",
  "tickets.cancel",
  "tickets.comment",
  "tickets.add.attachments",
  "tickets.evaluate",
  "tickets.assign",
  "offices.view",
  "offices.create",
  "offices.edit",
  "offices.delete",
  "offices.schedule.view",
  "offices.schedule.edit",
  "office.staff.view",
  "office.staff.add",
  "office.staff.remove",
  "office.services.view",
  "office.services.create",
  "office.services.edit",
  "office.services.delete",
  "office.services.view.all",
  "users.view",
  "users.edit",
  "users.delete",
  "users.impersonate",
  "reports.view",
  "reports.export",
  "evaluations.view",
  "evaluations.template.create",
  "evaluations.template.edit",
  "evaluations.template.delete",
  "evaluations.template.assign",
  "evaluations.results.view",
  "evaluations.submit",
  "faq.view",
  "faq.create",
  "faq.delete",
  "faq.view.all",
  "arta.view",
  "audit.view",
  "notifications.view",
  "dashboard.view",
  "settings.view",
  "settings.manage",
  "help.view",
  "health.view",
  "system.logs.view",
  "permissions.view",
  "profile.view",
  "profile.edit",
  "permissions.edit",
  "legal.view",
  "legal.create",
  "legal.edit",
  "legal.publish",
  "legal.history",
];

const USERS = {
  client: {
    id: 101,
    first_name: "Maria",
    last_name: "Santos",
    name: "Maria Santos",
    email: "maria.santos@example.test",
    role: "client",
    presentation_profile: "CLIENT",
    permissions: [
      "tickets.view",
      "tickets.details",
      "tickets.create",
      "tickets.comment",
      "tickets.add.attachments",
      "tickets.cancel",
      "tickets.evaluate",
      "evaluations.submit",
      "faq.view",
      "dashboard.view",
      "profile.view",
      "profile.edit",
      "notifications.view",
      "settings.view",
      "help.view",
    ],
    offices: [],
  },
  staff: {
    id: 202,
    first_name: "Jose",
    last_name: "Reyes",
    name: "Jose Reyes",
    email: "jose.reyes@example.test",
    role: "service_staff",
    presentation_profile: "STAFF",
    permissions: [
      "tickets.view",
      "tickets.details",
      "tickets.comment",
      "tickets.add.attachments",
      "tickets.resolve",
      "tickets.cancel",
      "faq.view",
      "dashboard.view",
      "profile.view",
      "profile.edit",
      "notifications.view",
      "help.view",
      "reports.view",
      "settings.view",
    ],
    offices: [{ id: 1, name: "Registrar Office" }],
  },
  office: {
    id: 303,
    first_name: "Ana",
    last_name: "Lim",
    name: "Ana Lim",
    email: "ana.lim@example.test",
    role: "office_admin",
    presentation_profile: "OFFICE",
    permissions: [
      "tickets.view",
      "tickets.details",
      "tickets.comment",
      "tickets.add.attachments",
      "tickets.open",
      "tickets.transfer",
      "tickets.assign",
      "tickets.cancel",
      "faq.view",
      "dashboard.view",
      "profile.view",
      "profile.edit",
      "notifications.view",
      "help.view",
      "reports.view",
      "reports.export",
      "arta.view",
      "settings.view",
      "offices.schedule.view",
      "offices.schedule.edit",
      "office.staff.view",
      "office.staff.add",
      "office.staff.remove",
      "office.services.view",
      "office.services.create",
      "office.services.edit",
      "office.services.delete",
    ],
    offices: [{ id: 1, name: "Registrar Office" }],
  },
  system: {
    id: 404,
    first_name: "Carlos",
    last_name: "Cruz",
    name: "Carlos Cruz",
    email: "carlos.cruz@example.test",
    role: "system_admin",
    presentation_profile: "SYSTEM",
    permissions: ALL_PERMISSIONS.filter((p) => p !== "tickets.create"),
    offices: [],
  },
};

// Generic fake datasets reused across profiles. Names are obviously
// fake so reviewers can spot them in a committed baseline.
const FAKE_TICKETS = [
  {
    id: 1,
    ticket_number: "TKT-0001",
    title: "Request for transcript of records",
    status: "in_progress",
    priority: "medium",
    created_at: "2026-06-10T08:00:00Z",
    service: { id: 11, name: "Registrar Services" },
    client: { id: 101, name: "Maria Santos" },
    arta_metric: { warned_at: null, breached: false },
  },
  {
    id: 2,
    ticket_number: "TKT-0002",
    title: "Scholarship application follow-up",
    status: "in_progress",
    priority: "high",
    created_at: "2026-06-11T09:30:00Z",
    service: { id: 22, name: "Scholarship Office" },
    client: { id: 999, name: "Juan Dela Cruz" },
    arta_metric: { warned_at: "2026-06-12T10:00:00Z", breached: true },
  },
  {
    id: 3,
    ticket_number: "TKT-0003",
    title: "Library card renewal",
    status: "resolved",
    priority: "low",
    created_at: "2026-06-08T14:15:00Z",
    resolved_at: "2026-06-09T16:00:00Z",
    service: { id: 33, name: "Library Services" },
    client: { id: 101, name: "Maria Santos" },
    arta_metric: { warned_at: null, breached: false },
  },
  {
    id: 4,
    ticket_number: "TKT-0004",
    title: "Enrollment certificate request",
    status: "submitted",
    priority: "medium",
    created_at: "2026-06-12T07:45:00Z",
    service: { id: 11, name: "Registrar Services" },
    client: { id: 101, name: "Maria Santos" },
    arta_metric: { warned_at: null, breached: false },
  },
];

const FAKE_NOTIFICATIONS = [
  {
    id: 1,
    type: "TicketUpdated",
    read_at: null,
    data: { title: "TKT-0001 status changed to in_progress" },
    created_at: "2026-06-12T08:00:00Z",
  },
  {
    id: 2,
    type: "EvaluationRequest",
    read_at: "2026-06-11T08:00:00Z",
    data: { title: "Please rate your recent service" },
    created_at: "2026-06-10T08:00:00Z",
  },
  {
    id: 3,
    type: "TicketResolved",
    read_at: null,
    data: { title: "TKT-0003 has been resolved" },
    created_at: "2026-06-09T16:05:00Z",
  },
];

const FAKE_OFFICES = [
  {
    id: 1,
    name: "Registrar Office",
    metrics: { arta_compliance_rate: 97, resolved_tickets: 142 },
  },
  {
    id: 2,
    name: "Scholarship Office",
    metrics: { arta_compliance_rate: 92, resolved_tickets: 88 },
  },
  {
    id: 3,
    name: "Library Services",
    metrics: { arta_compliance_rate: 99, resolved_tickets: 210 },
  },
  {
    id: 4,
    name: "Accounting Office",
    metrics: { arta_compliance_rate: 85, resolved_tickets: 64 },
  },
  {
    id: 5,
    name: "Guidance Office",
    metrics: { arta_compliance_rate: 90, resolved_tickets: 47 },
  },
];

const FAKE_OFFICE_STAFF = [
  {
    id: 11,
    name: "Jose Reyes",
    email: "jose.reyes@example.test",
    active_ticket_count: 2,
  },
  {
    id: 12,
    name: "Liza Morales",
    email: "liza.morales@example.test",
    active_ticket_count: 0,
  },
];

const FAKE_ARTA = {
  total_tracked: 148,
  on_track: 132,
  warning: 9,
  breached: 7,
  compliance_rate: 94,
};

const FAKE_ADMIN_SUMMARY = {
  total_offices: 5,
  total_services: 23,
  avg_resolution_time: "6h 12m",
  total_users: 1204,
  active_users: 388,
};

// ── Helpers ────────────────────────────────────────────────────

/**
 * Install a route handler that mocks every `/api/**` request with a
 * minimal but realistic JSON payload. The shape matches what the real
 * widget loaders and Pinia stores consume.
 *
 * @param {import('@playwright/test').Page} page
 * @param {object} user - A user entry from the USERS map.
 */
function mockApi(page, user) {
  // Hermetic catch-all — registered FIRST so the specific routes below
  // (registered later, so they win) override it. Without it, any unmocked
  // call that reaches the real backend could 401 the fake test token and
  // the global axios interceptor hard-redirects the page to /login.
  page.route("**/api/**", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({ data: [] }),
    }),
  );

  // Sanctum CSRF cookie — axios with withXSRFToken: true hits this
  // before any state-changing request. Return 204 No Content.
  page.route("**/sanctum/csrf-cookie", (route) =>
    route.fulfill({ status: 204, body: "" }),
  );

  // Echo private-channel auth — the Office Performance widget subscribes
  // to `office.{id}`, which triggers a channel-auth POST. A fake signature
  // keeps Echo happy so no request ever reaches the real backend.
  page.route("**/api/broadcasting/auth", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({ auth: "mock-signature" }),
    }),
  );

  // Authenticated user — GET /auth/me returns the user object directly
  // (the auth store assigns `user.value = data`).
  page.route("**/api/auth/me", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify(user),
    }),
  );

  // Ticket summary — shared by every profile.
  page.route("**/api/dashboard/ticket-summary", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({
        data: { total: 412, open: 87, resolved: 318, closed: 7, cancelled: 0 },
      }),
    }),
  );

  // Paginated tickets — used by RecentTickets / ArtaAlert / OfficeQueue.
  // Registered before the specific sub-routes so those can override it.
  page.route("**/api/tickets**", (route) => {
    const url = new URL(route.request().url());
    const statusParam = url.searchParams.get("status");

    let filtered = FAKE_TICKETS;
    if (statusParam) {
      const allowed = statusParam.split(",");
      filtered = FAKE_TICKETS.filter((t) => allowed.includes(t.status));
    }

    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({
        data: filtered,
        current_page: 1,
        last_page: 1,
        per_page: 50,
        total: filtered.length,
      }),
    });
  });

  // Unread-ticket badge count (AppLayout fetches for non-clients).
  // Registered last so it overrides the generic `/api/tickets**` rule.
  page.route("**/api/tickets/new-count", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({ count: 0 }),
    }),
  );

  // Assigned tickets (staff widget).
  page.route("**/api/staff/tickets**", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({
        data: FAKE_TICKETS,
        current_page: 1,
        last_page: 1,
        per_page: 4,
        total: FAKE_TICKETS.length,
      }),
    }),
  );

  // Staff workload by office (office widget).
  page.route("**/api/offices/**/staff", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({ data: FAKE_OFFICE_STAFF }),
    }),
  );

  // Report endpoints backing the system/office widgets.
  page.route("**/api/reports/arta", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({ data: FAKE_ARTA }),
    }),
  );

  page.route("**/api/reports/offices", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({ data: FAKE_OFFICES }),
    }),
  );

  page.route("**/api/reports/evaluations", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({
        data: { total: 256, average_rating: 4.3, completion_rate: 78 },
      }),
    }),
  );

  page.route("**/api/reports/admin-summary", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({ data: FAKE_ADMIN_SUMMARY }),
    }),
  );

  // Notifications (AppLayout bell).
  page.route("**/api/notifications**", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify(FAKE_NOTIFICATIONS),
    }),
  );
}

/**
 * Inject a fake Sanctum token into localStorage before any SPA
 * script runs. The auth store checks `localStorage.getItem('agapay_token')`
 * and hydrates the user from /auth/me when present.
 */
async function seedAuth(context, role) {
  await context.addInitScript((token) => {
    localStorage.setItem("agapay_token", token);
  }, `test-token-${role}`);
}

/**
 * Wait for the staggered entrance animations to finish. Widgets use
 * `animate-slide-up` (0.4s) with per-card delays and the WidgetShell
 * TransitionGroup is 200ms. We first wait for all web fonts to settle
 * (a mid-swap font changes text metrics and flips screenshots), then
 * wait a generous margin so nothing is mid-flight in a baseline.
 */
async function settleAnimations(page) {
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(1000);
}

/**
 * Pin the page clock so the time-of-day greeting in DashboardView
 * ("Good morning / afternoon / evening", derived from `new Date().getHours()`)
 * is deterministic across snapshot runs. Only `Date.now`/`new Date()` are
 * faked; timers keep running normally. Call before `goto('/dashboard')`.
 */
async function pinDashboardClock(page) {
  await page.clock.setFixedTime(new Date("2026-06-15T10:00:00"));
}

/**
 * Assert the expected widget headings are present for a profile, in
 * registry order. Headings are the rendered `widgets.*` titles.
 *
 * @param {import('@playwright/test').Page} page
 * @param {string[]} headings - Widget titles, e.g. "Ticket Summary".
 */
async function expectWidgetTitles(page, headings) {
  const headers = page.locator("section header h2");
  await expect(headers).toHaveCount(headings.length);
  for (const heading of headings) {
    await expect(page.locator("section", { hasText: heading })).toHaveCount(1);
  }
}

// ── Tests ──────────────────────────────────────────────────────

test.describe("Dashboard", () => {
  test.describe.configure({ mode: "serial" });

  test("loads with skeleton then animates into content cards (client)", async ({
    page,
    context,
  }) => {
    await seedAuth(context, "client");
    mockApi(page, USERS.client);

    // Delay the ticket-summary response so the widget's skeleton
    // (`animate-pulse` bars inside WidgetShell) is visible when we
    // take the first screenshot.
    await page.route("**/api/dashboard/ticket-summary", async (route) => {
      await new Promise((r) => setTimeout(r, 3000));
      await route.fulfill({
        status: 200,
        contentType: "application/json",
        body: JSON.stringify({
          data: { total: 412, open: 87, resolved: 318, closed: 7, cancelled: 0 },
        }),
      });
    });

    await page.goto("/dashboard");

    // Skeleton state — before the delayed response resolves. Scope the
    // snapshot to the Ticket Summary widget.
    const summaryCard = page
      .locator("section", { hasText: "Ticket Summary" })
      .first();
    await expect(summaryCard.locator(".animate-pulse").first()).toBeVisible();

    // Let the widget-column entrance animation (0.4s slide-up + 200ms
    // TransitionGroup) settle before capturing. Otherwise the bounding
    // box is measured mid-transition, and when toHaveScreenshot disables
    // CSS animations the section snaps to its final position so the clip
    // misaligns. Fonts are awaited too so the header metrics are stable.
    await page.evaluate(() => document.fonts.ready);
    await page.waitForTimeout(800);

    const box = await summaryCard.boundingBox();
    await expect(page).toHaveScreenshot("dashboard-skeleton.png", {
      clip: box ? { x: box.x, y: box.y, width: box.width, height: box.height } : undefined,
    });

    // Now let the data resolve and wait for the staggered card
    // entrance animations to finish.
    await settleAnimations(page);
    await expect(summaryCard).toContainText("412");
  });

  test("client dashboard renders correctly", async ({ page, context }) => {
    await seedAuth(context, "client");
    await pinDashboardClock(page);
    mockApi(page, USERS.client);
    await page.goto("/dashboard");
    await settleAnimations(page);
    await expectWidgetTitles(page, [
      "Ticket Summary",
      "Recent Tickets",
    ]);
    await expect(page).toHaveScreenshot("dashboard-client.png");
  });

  test("staff dashboard renders correctly", async ({ page, context }) => {
    await seedAuth(context, "staff");
    mockApi(page, USERS.staff);
    await page.goto("/dashboard");
    await settleAnimations(page);
    await expectWidgetTitles(page, [
      "Deadline Alert",
      "Ticket Summary",
      "My Assigned Tickets",
    ]);
    await expect(page).toHaveScreenshot("dashboard-staff.png");
  });

  test("office dashboard renders correctly", async ({ page, context }) => {
    await seedAuth(context, "office");
    mockApi(page, USERS.office);
    await page.goto("/dashboard");
    await settleAnimations(page);
    await expectWidgetTitles(page, [
      "Ticket Summary",
      "Open Queue",
      "Staff Workload",
      "ARTA Snapshot",
      "Evaluation Summary",
      "Office Performance",
    ]);
    await expect(page).toHaveScreenshot("dashboard-office.png");
  });

  test("system dashboard renders correctly", async ({ page, context }) => {
    await seedAuth(context, "system");
    mockApi(page, USERS.system);
    await page.goto("/dashboard");
    await settleAnimations(page);
    await expectWidgetTitles(page, [
      "Ticket Summary",
      "Office Performance",
      "ARTA Snapshot",
      "System Users",
      "Office Performance Leaderboard",
      "System Health",
    ]);
    await expect(page).toHaveScreenshot("dashboard-system.png");
  });

  test("navigation between dashboard and tickets animates", async ({
    page,
    context,
  }) => {
    await seedAuth(context, "client");
    await pinDashboardClock(page);
    mockApi(page, USERS.client);

    await page.goto("/dashboard");
    await settleAnimations(page);

    // Capture the dashboard first so the baseline shows the
    // starting point of the transition.
    await expect(page).toHaveScreenshot("nav-start-dashboard.png");

    // Trigger the route change. The sidebar renders nav items as
    // <button> elements (RouterLink with v-slot + custom markup) so
    // target by aria-label. The tickets nav item is labelled "Tickets".
    // On mobile the sidebar is off-canvas, so open the hamburger drawer
    // first; the header badge button is md:hidden on desktop.
    const menuToggle = page.locator("header button.md\\:hidden").first();
    if (await menuToggle.isVisible()) {
      await menuToggle.click();
      await expect(
        page.locator('button[aria-label="Tickets"]').first(),
      ).toBeVisible();
    }
    await page.locator('button[aria-label="Tickets"]').first().click();
    await page.waitForURL("**/tickets");

    // Mid-transition snapshot — wait a fraction of the transition
    // duration so the new view is partially visible.
    await page.waitForTimeout(60);
    await expect(page).toHaveScreenshot("nav-mid-transition.png");

    // End of transition.
    await settleAnimations(page);
    await expect(page).toHaveScreenshot("nav-end-tickets.png");
  });

  test("reduced-motion preference disables animations", async ({ browser }) => {
    const context = await browser.newContext({
      reducedMotion: "reduce",
    });
    const page = await context.newPage();

    await seedAuth(context, "client");
    await pinDashboardClock(page);
    mockApi(page, USERS.client);
    await page.goto("/dashboard");

    // With reduced-motion, the entrance animations should be a no-op.
    // The dashboard widget columns apply `motion-reduce:[animation:none!important]`,
    // so their computed animation name collapses to "none".
    await settleAnimations(page);

    // Assertion 1 — the rendered content should match the reduced-motion
    // baseline exactly.
    await expect(page).toHaveScreenshot("dashboard-reduced-motion.png");

    // Assertion 2 — confirm the widget-column animation is in fact
    // disabled under `prefers-reduced-motion: reduce`.
    const animationName = await page
      .locator(".animate-slide-up")
      .first()
      .evaluate((el) => getComputedStyle(el).animationName);
    expect(animationName).toBe("none");

    await context.close();
  });
});
