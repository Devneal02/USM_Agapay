// tests/visual/dashboard.spec.js
//
// USM Agapay — Visual regression tests for the four role-based dashboards
// and the dashboard's loading / navigation / reduced-motion behaviour.
//
// All API calls are mocked with `page.route()` — no backend is required
// and no real user data ever lands in a screenshot baseline.

import { test, expect } from "@playwright/test";

// ── Fixture: mock data for a single role ────────────────────────
//
// Each role has its own user object. The dashboards key off
// `auth.role` (and the booleans `isClient` / `isStaff` /
// `isOfficeAdmin` / `isAdmin` derived from it) to choose which
// variant to render. Keeping the role string explicit avoids any
// pinia-state drift between tests.

const ROLES = {
  client: {
    id: 101,
    first_name: "Maria",
    last_name: "Santos",
    name: "Maria Santos",
    email: "maria.santos@example.test",
    role: "client",
    office: null,
  },
  staff: {
    id: 202,
    first_name: "Jose",
    last_name: "Reyes",
    name: "Jose Reyes",
    email: "jose.reyes@example.test",
    role: "service_staff",
    office: { id: 1, name: "Registrar Office" },
  },
  office_admin: {
    id: 303,
    first_name: "Ana",
    last_name: "Lim",
    name: "Ana Lim",
    email: "ana.lim@example.test",
    role: "office_admin",
    office: { id: 1, name: "Registrar Office" },
  },
  executive: {
    id: 404,
    first_name: "Carlos",
    last_name: "Cruz",
    name: "Carlos Cruz",
    email: "carlos.cruz@example.test",
    role: "system_admin",
    office: null,
  },
};

// Generic fake datasets reused across roles. Names are obviously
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
    status: "waiting_for_claim",
    priority: "high",
    created_at: "2026-06-11T09:30:00Z",
    service: { id: 22, name: "Scholarship Office" },
    client: { id: 999, name: "Juan Dela Cruz" },
    arta_metric: { warned_at: "2026-06-12T10:00:00Z", breached: false },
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

// ── Helpers ────────────────────────────────────────────────────

/**
 * Install a route handler that mocks every `/api/**` request with
 * a minimal but realistic JSON payload. The shape matches what the
 * real Pinia stores consume.
 *
 * @param {import('@playwright/test').Page} page
 * @param {object} user - A role entry from the ROLES map.
 */
function mockApi(page, user) {
  // Sanctum CSRF cookie — axios with withXSRFToken: true hits this
  // before any state-changing request. Return 204 No Content.
  page.route("**/sanctum/csrf-cookie", (route) =>
    route.fulfill({ status: 204, body: "" }),
  );

  // Authenticated user
  page.route("**/api/auth/me", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify(user),
    }),
  );

  // Paginated tickets — used by ClientDashboard, StaffDashboard, OfficeAdminDashboard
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

  // Notifications
  page.route("**/api/notifications**", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify(FAKE_NOTIFICATIONS),
    }),
  );

  // Reports — tickets / ARTA / offices / evaluations
  page.route("**/api/reports/tickets", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({
        data: {
          total: 412,
          open: 87,
          by_status: { waiting_for_claim: 14, resolved: 318, closed: 7 },
        },
      }),
    }),
  );

  page.route("**/api/reports/arta", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({
        data: { compliance_rate: 94, warning: 6, breached: 2 },
      }),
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
        data: { total: 256, average_rating: 4.3 },
      }),
    }),
  );
}

/**
 * Inject a fake Sanctum token into localStorage before any SPA
 * script runs. The auth store checks `localStorage.getItem('agapay_token')`
 * and short-circuits the login flow when present.
 */
async function seedAuth(context, role) {
  await context.addInitScript((token) => {
    localStorage.setItem("agapay_token", token);
  }, `test-token-${role}`);
}

/**
 * Wait for all entrance animations (`animate-slide-up`,
 * `animate-slide-down`, `animate-scale-in`) to complete. The
 * keyframe durations in `app.css` top out at ~300ms; we wait
 * a generous 600ms so transition-group + stagger finishes.
 */
async function settleAnimations(page) {
  await page.waitForTimeout(600);
}

// ── Tests ──────────────────────────────────────────────────────

test.describe("Dashboard", () => {
  test.describe.configure({ mode: "serial" });

  test("loads with skeleton then animates into content cards (client)", async ({
    page,
    context,
  }) => {
    await seedAuth(context, "client");
    mockApi(page, ROLES.client);

    // Block the ticket response so the skeleton placeholder
    // (`v-if="tickets.loading && tickets.items.length === 0"`)
    // is visible when we take the first screenshot.
    await page.route("**/api/tickets**", async (route) => {
      await new Promise((r) => setTimeout(r, 1500));
      await route.fulfill({
        status: 200,
        contentType: "application/json",
        body: JSON.stringify({
          data: FAKE_TICKETS,
          current_page: 1,
          last_page: 1,
          per_page: 50,
          total: FAKE_TICKETS.length,
        }),
      });
    });

    await page.goto("/dashboard");

    // Skeleton state — before the delayed tickets response resolves.
    // We scope the snapshot to the main grid so the test isn't
    // thrown off by the sidebar or any future chrome.
    const mainGrid = page.locator("[data-stagger]").first();
    await expect(mainGrid).toBeVisible();
    await expect(page).toHaveScreenshot("dashboard-skeleton.png", {
      fullPage: false,
      clip: { x: 256, y: 0, width: 1024, height: 400 },
    });

    // Now let the data resolve and wait for the staggered card
    // entrance animations (delays of 0/60/120/180ms) to finish.
    await settleAnimations(page);

    await expect(page).toHaveScreenshot("dashboard-client-loaded.png", {
      fullPage: false,
    });
  });

  test("client dashboard renders correctly", async ({ page, context }) => {
    await seedAuth(context, "client");
    mockApi(page, ROLES.client);
    await page.goto("/dashboard");
    await settleAnimations(page);
    await expect(page).toHaveScreenshot("dashboard-client.png");
  });

  test("staff dashboard renders correctly", async ({ page, context }) => {
    await seedAuth(context, "staff");
    mockApi(page, ROLES.staff);
    await page.goto("/dashboard");
    await settleAnimations(page);
    await expect(page).toHaveScreenshot("dashboard-staff.png");
  });

  test("office admin dashboard renders correctly", async ({
    page,
    context,
  }) => {
    await seedAuth(context, "office_admin");
    mockApi(page, ROLES.office_admin);
    await page.goto("/dashboard");
    await settleAnimations(page);
    await expect(page).toHaveScreenshot("dashboard-office-admin.png");
  });

  test("executive dashboard renders correctly", async ({ page, context }) => {
    await seedAuth(context, "executive");
    mockApi(page, ROLES.executive);
    await page.goto("/dashboard");
    await settleAnimations(page);
    await expect(page).toHaveScreenshot("dashboard-executive.png");
  });

  test("navigation between dashboard and tickets animates", async ({
    page,
    context,
  }) => {
    await seedAuth(context, "client");
    mockApi(page, ROLES.client);

    await page.goto("/dashboard");
    await settleAnimations(page);

    // Capture the dashboard first so the baseline shows the
    // starting point of the transition.
    await expect(page).toHaveScreenshot("nav-start-dashboard.png");

    // Trigger the route change. Vue Router applies the
    // `role-switch` / page-level transitions on the new view.
    // The sidebar renders nav items as <button> elements (RouterLink
    // with v-slot + custom markup) so target by aria-label.
    await page.locator('button[aria-label="My Tickets"]').first().click();
    await page.waitForURL("**/tickets");

    // Mid-transition snapshot — wait a fraction of the
    // transition duration so the new view is partially visible.
    // The role-switch transition is 200ms, so 60ms in we should
    // still see partial opacity / slide-up on the new view.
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
    mockApi(page, ROLES.client);
    await page.goto("/dashboard");

    // With reduced-motion, the entrance animations should be
    // a no-op. Wait only a tiny slice of the normal animation
    // window — if any entrance is still running, this test
    // will fail on screenshot diff.
    await page.waitForTimeout(50);
    await settleAnimations(page);

    // Assertion 1 — the rendered content should match the
    // reduced-motion baseline exactly because the staggered
    // keyframes collapse to 0.01ms via app.css.
    await expect(page).toHaveScreenshot("dashboard-reduced-motion.png");

    // Assertion 2 — confirm the CSS variable is in fact
    // collapsed. app.css defines a global override that sets
    // animation/transition durations to ~0.01ms under reduced
    // motion (browsers report this as "1e-05s" or similar).
    // The StatCard is the first non-skeleton element to appear,
    // so we check that its animation-duration is sub-millisecond.
    const cardDuration = await page
      .locator("[data-stagger] > div")
      .first()
      .evaluate((el) => getComputedStyle(el).animationDuration);
    const cardDurationMs = parseFloat(cardDuration) * 1000;
    expect(Number.isFinite(cardDurationMs)).toBe(true);
    expect(cardDurationMs).toBeLessThan(1);

    await context.close();
  });
});
