// tests/visual/tickets.spec.js
//
// Playwright interaction tests for the USM Agapay ticket workflow.
// Covers the visual feedback paths in CreateTicketView + TicketDetail:
//
//   1. CreateTicket — form validation shake animation (3-step wizard)
//   2. CreateTicket — file drag-drop visual feedback
//   3. CreateTicket — submit button spinner during upload
//   4. TicketDetail — timeline and discussion panels render
//   5. TicketDetail — comment list slide-in
//   6. TicketDetail — status badge color transition
//
// All API calls are mocked via `page.route('**/api/**', ...)` — no real
// network or backend is touched. We do NOT use real user credentials;
// the auth token is a fake value placed in localStorage and /api/auth/me
// is mocked to return a synthetic client user.

import { test, expect } from "@playwright/test";

// ────────────────────────────────────────────────────────────────────
// Shared mock factories
// ────────────────────────────────────────────────────────────────────

const FAKE_TOKEN = "test-token-not-a-real-secret";

const FAKE_CLIENT = {
  id: 1,
  name: "Test Client",
  email: "client@test.local",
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
};

const FAKE_SERVICE = {
  id: 42,
  name: "Transcript Request",
  description: "Request a certified copy of your transcript.",
  office: { id: 7, name: "Office of the Registrar" },
  required_documents: ["Valid ID", "Proof of payment"],
};

function buildTicket(overrides = {}) {
  return {
    id: 101,
    title: "Need my transcript for job application",
    description:
      "Please process my transcript request at your earliest convenience.",
    status: "in_progress",
    service: FAKE_SERVICE,
    current_office: { id: 7, name: "Office of the Registrar" },
    client: { id: 1, name: "Test Client", email: "client@test.local" },
    claim: { claimed_by: { id: 9, name: "Staff Member" } },
    transfer_count: 0,
    created_at: "2026-06-10T08:00:00Z",
    updated_at: "2026-06-12T09:30:00Z",
    resolution_note: null,
    attachments: [],
    activities: [
      {
        id: 1,
        action: "ticket.created",
        actor: { name: "Test Client" },
        created_at: "2026-06-10T08:00:00Z",
        payload: {},
      },
      {
        id: 2,
        action: "ticket.assigned",
        actor: { name: "Staff Member" },
        created_at: "2026-06-11T10:15:00Z",
        payload: {},
      },
    ],
    comments: [
      {
        id: "c1",
        body: "Hi! We have received your request and will process it shortly.",
        user: { id: 9, name: "Staff Member", role: "service_staff" },
        created_at: "2026-06-11T10:20:00Z",
      },
    ],
    arta_metric: null,
    ...overrides,
  };
}

/**
 * Build a route handler that responds to API calls with deterministic
 * fixtures. `slowMs` holds responses open so tests can capture
 * mid-animation states (spinner, slide-in, etc).
 *
 * The handler is stateful: it tracks the "current" ticket in a closure
 * so mutations (new comments) are reflected in subsequent GETs — the
 * way a real backend would behave.
 */
function makeApiHandler({ slowMs = 0, ticket } = {}) {
  let current = ticket
    ? { ...ticket, comments: [...ticket.comments] }
    : buildTicket();

  return async (route) => {
    const req = route.request();
    const url = new URL(req.url());
    const path = url.pathname;
    const method = req.method();

    // Helper: respond after `slowMs` (or immediately when 0).
    const respond = (body, { status = 200 } = {}) => {
      const payload = JSON.stringify(body);
      if (slowMs <= 0) {
        return route.fulfill({
          status,
          contentType: "application/json",
          body: payload,
        });
      }
      return new Promise((resolve) => {
        setTimeout(() => {
          resolve(
            route.fulfill({
              status,
              contentType: "application/json",
              body: payload,
            }),
          );
        }, slowMs);
      });
    };

    // ── Auth ───────────────────────────────────────────────
    if (path.endsWith("/api/auth/me") && method === "GET") {
      return respond(FAKE_CLIENT);
    }

    // ── CreateTicket prerequisites ────────────────────────
    if (path.endsWith("/api/tickets/can-create") && method === "GET") {
      return respond({ allowed: true, reason: null });
    }

    if (path.startsWith("/api/services") && method === "GET") {
      return respond({
        data: [FAKE_SERVICE],
        current_page: 1,
        last_page: 1,
        per_page: 20,
        total: 1,
      });
    }

    // ── Ticket CRUD ───────────────────────────────────────
    if (path === "/api/tickets" && method === "POST") {
      const created = { ...current, id: 999, status: "submitted" };
      return respond({ data: created }, { status: 201 });
    }

    // ── Ticket detail / actions ───────────────────────────
    const detailMatch = path.match(/^\/api\/tickets\/(\d+)$/);
    if (detailMatch && method === "GET") {
      return respond({ data: current });
    }

    const commentMatch = path.match(/^\/api\/tickets\/(\d+)\/comments$/);
    if (commentMatch && method === "POST") {
      const newComment = {
        id: `c-${Date.now()}`,
        body: "Thanks for the quick response!",
        user: { id: 1, name: "Test Client", role: "client" },
        created_at: new Date().toISOString(),
      };
      current = { ...current, comments: [...current.comments, newComment] };
      return respond({ data: current });
    }

    // Any ticket sub-action (claim / in-progress / resolve / transfer / etc.)
    if (/^\/api\/tickets\/\d+\/[a-z-]+$/.test(path) && method === "POST") {
      return respond({ data: current });
    }

    const attachmentMatch = path.match(/^\/api\/tickets\/(\d+)\/attachments$/);
    if (attachmentMatch && method === "POST") {
      return respond({ data: current });
    }

    // Default: empty JSON 200 (avoids console noise from un-mocked calls).
    return respond({});
  };
}

/**
 * Install a fresh API mock handler. Always replaces any previously
 * registered handler so per-test options (slowMs, etc.) take effect.
 */
async function installApiMocks(page, options = {}) {
  await page.unroute("**/api/**").catch(() => {});
  await page.route("**/api/**", makeApiHandler(options));
}

/**
 * Inject a fake auth token into localStorage BEFORE any page script runs
 * so the router guard treats the browser as already authenticated.
 */
async function seedAuth(page) {
  await page.addInitScript((token) => {
    try {
      localStorage.setItem("agapay_token", token);
    } catch {
      // ignore (private mode etc.)
    }
  }, FAKE_TOKEN);
}

// ────────────────────────────────────────────────────────────────────
// Tests
// ────────────────────────────────────────────────────────────────────

test.describe("Ticket workflow — visual interactions", () => {
  test.beforeEach(async ({ page }) => {
    await seedAuth(page);
    await installApiMocks(page);
  });

  test("CreateTicket — form validation shake animation", async ({ page }) => {
    await page.goto("/tickets/new");
    await page.waitForLoadState("networkidle");

    // Wizard step 1: pick a service so we can advance to the details step.
    const serviceButton = page.locator('button:has-text("Transcript Request")');
    await expect(serviceButton).toBeVisible();
    await serviceButton.click();
    await page.locator('button:has-text("Next")').click();

    // Submit the empty details step — title and description fail
    // validation (min 5 / min 10 chars), which triggers the shake
    // animation on the surrounding FeedbackInput wrapper.
    await page.locator('button:has-text("Next")').click();

    // The form is rejected client-side so the title/description fields
    // should show their error state immediately.
    const titleError = page.locator('[role="alert"]').first();
    await expect(titleError).toBeVisible();

    const titleInput = page.locator("#ticket-title");
    const shakingWrapper = titleInput.locator(
      'xpath=ancestor::div[contains(@class, "rounded-lg")][1]',
    );

    // Mid-animation capture: 150ms in we expect the wrapper to carry
    // the shake utility class (animation is 400ms total).
    await page.waitForTimeout(150);
    await expect(shakingWrapper).toHaveClass(/animate-shake/);

    // Sanity — the Next button is still enabled (validation failure
    // does not push the form into a loading state).
    await expect(page.locator('button:has-text("Next")')).toBeEnabled();
  });

  test("CreateTicket — file drag-drop visual feedback", async ({ page }) => {
    await page.goto("/tickets/new");
    await page.waitForLoadState("networkidle");

    // Wizard step 1: pick a service so we reach the attachments step.
    const serviceButton = page.locator('button:has-text("Transcript Request")');
    await expect(serviceButton).toBeVisible();
    await serviceButton.click();
    await page.locator('button:has-text("Next")').click();

    const dropZone = page.locator("label.rounded-xl.border-dashed");
    await expect(dropZone).toBeVisible();
    await expect(dropZone).toContainText(/Choose files/);

    // Dispatch real DragEvents with a DataTransfer object — Playwright's
    // locator.dispatchEvent cannot construct DragEventInit.dataTransfer
    // (it expects a real DataTransfer instance).
    await dropZone.evaluate((el) => {
      const dt = new DataTransfer();
      el.dispatchEvent(
        new DragEvent("dragenter", {
          bubbles: true,
          cancelable: true,
          dataTransfer: dt,
        }),
      );
      el.dispatchEvent(
        new DragEvent("dragover", {
          bubbles: true,
          cancelable: true,
          dataTransfer: dt,
        }),
      );
    });

    // 150ms in: catch the isDragging styling swap mid-transition (~200ms).
    await page.waitForTimeout(150);
    await expect(dropZone).toHaveClass(/border-primary/);
    await expect(dropZone).toContainText(/Release to upload/);

    await dropZone.evaluate((el) => {
      const dt = new DataTransfer();
      el.dispatchEvent(
        new DragEvent("dragleave", {
          bubbles: true,
          cancelable: true,
          dataTransfer: dt,
        }),
      );
    });
    await expect(dropZone).toHaveClass(/border-border/);
  });

  test("CreateTicket — submit button spinner during upload", async ({
    page,
  }) => {
    // Re-install mocks with a slow POST so we can observe the spinner.
    await installApiMocks(page, { slowMs: 1200 });

    await page.goto("/tickets/new");
    await page.waitForLoadState("networkidle");

    // Wizard step 1: pick a service so the details form renders.
    const serviceButton = page.locator('button:has-text("Transcript Request")');
    await expect(serviceButton).toBeVisible();
    await serviceButton.click();
    await page.locator('button:has-text("Next")').click();

    // Fill required text fields.
    await page.locator("#ticket-title").fill("Sample ticket title");
    await page
      .locator("#ticket-description")
      .fill("This is a long enough description for validation.");

    // Attach a file via the hidden file input.
    const fileInput = page.locator('input[type="file"]');
    await fileInput.setInputFiles({
      name: "sample.pdf",
      mimeType: "application/pdf",
      buffer: Buffer.from("%PDF-1.4 mock"),
    });

    // Advance to the review step.
    await page.locator('button:has-text("Next")').click();

    // Submit. The POST is delayed 1200ms by our mock — perfect for
    // catching the spinner mid-flight.
    const submitButton = page.locator(
      'button[type="submit"]:has-text("Submit Ticket")',
    );
    await submitButton.click();

    // Mid-animation capture: ~150ms after click, the button should
    // show the Loader2 spinner with the animate-spin utility.
    await page.waitForTimeout(150);
    const spinner = submitButton.locator(
      'svg.animate-spin, [aria-hidden="true"].animate-spin',
    );
    await expect(spinner).toBeVisible();
    await expect(submitButton).toBeDisabled();
  });

  test("TicketDetail — timeline and discussion panels render", async ({
    page,
  }) => {
    await page.goto("/tickets/101");
    await page.waitForLoadState("networkidle");

    // Wait for the ticket to load (AppPageHeader h1).
    const heading = page.locator("h1");
    await expect(heading).toContainText("Need my transcript");

    // There is no tab interface anymore — the timeline and discussion
    // panels are always visible, each in its own .panel with a
    // .panel-title heading.
    const timelineHeading = page.locator("h2.panel-title", {
      hasText: "Timeline",
    });
    await expect(timelineHeading).toBeVisible();

    const discussionHeading = page.locator("h2.panel-title", {
      hasText: "Discussion",
    });
    await expect(discussionHeading).toBeVisible();

    // The timeline renders the creation event for the ticket.
    await expect(page.locator("text=Ticket created")).toBeVisible();
  });

  test("TicketDetail — comment list slide-in", async ({ page }) => {
    // Slow POST so the new bubble lands AFTER the click (lets us catch the
    // TransitionGroup enter mid-flight).
    await installApiMocks(page, { slowMs: 300 });

    await page.goto("/tickets/101");
    await page.waitForLoadState("networkidle");

    const existingComment = page.locator("text=We have received your request");
    await expect(existingComment).toBeVisible();

    const beforeCount = await page.locator(".rounded-2xl").count();
    expect(beforeCount).toBe(1);

    const composer = page.locator("textarea").last();
    await composer.fill("Thanks for the quick response!");

    const sendButton = page
      .locator('button[aria-label*="Send" i], button:has-text("Send")')
      .last();
    await sendButton.click();

    // Wait for the new bubble to land, then 150ms more for mid-TransitionGroup enter.
    const newBubble = page
      .locator(".rounded-2xl")
      .filter({ hasText: "Thanks for the quick response!" });
    await expect(newBubble).toBeVisible();
    await page.waitForTimeout(150);

    const midCount = await page.locator(".rounded-2xl").count();
    expect(midCount).toBe(2);
  });

  test("TicketDetail — status badge color transition", async ({ page }) => {
    await page.goto("/tickets/101");
    await page.waitForLoadState("networkidle");

    // StatusBadge renders with role="status" inside the discussion
    // panel header. in_progress maps to the amber tone; the component
    // applies a CSS transition on background-color / color /
    // border-color (transition-colors duration-300).
    const pill = page
      .locator(".panel-header")
      .filter({ hasText: "Discussion" })
      .locator('[role="status"]')
      .first();
    await expect(pill).toBeVisible();
    await expect(pill).toHaveClass(/bg-amber-100/);

    const beforeColor = await pill.evaluate(
      (el) => getComputedStyle(el).backgroundColor,
    );
    const transition = await pill.evaluate(
      (el) => getComputedStyle(el).transition,
    );

    // CSS transition must cover color properties.
    expect(transition).toMatch(/background-color/);
    expect(transition).toMatch(/color/);

    // Status badge mid-transition capture — swap the tone classes to a
    // different color and sample while the 300ms transition runs.
    await pill.evaluate((el) => {
      el.classList.remove("bg-amber-100", "text-amber-700", "border-amber-200");
      el.classList.add("bg-emerald-100", "text-emerald-700", "border-emerald-200");
    });
    await page.waitForTimeout(150);

    const midColor = await pill.evaluate(
      (el) => getComputedStyle(el).backgroundColor,
    );
    expect(midColor).not.toBe(beforeColor);
  });

  test("TicketDetail — seen-by popover lists who read the message", async ({
    page,
  }) => {
    // The discussion contains the client's own message (already seen by
    // the staff) so the "Seen" indicator + seen-by popover render.
    const ticket = buildTicket({
      comments: [
        {
          id: "c1",
          body: "We have received your request and will process it shortly.",
          user: { id: 9, name: "Staff Member", role: "service_staff" },
          created_at: "2026-06-11T10:20:00Z",
        },
        {
          id: "c2",
          body: "Thanks! I will wait for your update.",
          user: { id: 1, name: "Test Client", role: "client" },
          delivered_at: "2026-06-11T10:25:00Z",
          seen_at: "2026-06-11T10:30:00Z",
          created_at: "2026-06-11T10:24:00Z",
        },
      ],
    });

    await page.unroute("**/api/**").catch(() => {});
    await page.route("**/api/**", async (route) => {
      const req = route.request();
      const url = new URL(req.url());
      const path = url.pathname;
      const method = req.method();

      const respond = (body, { status = 200 } = {}) =>
        route.fulfill({
          status,
          contentType: "application/json",
          body: JSON.stringify(body),
        });

      if (path.endsWith("/api/auth/me") && method === "GET") {
        return respond(FAKE_CLIENT);
      }

      const detailMatch = path.match(/^\/api\/tickets\/(\d+)$/);
      if (detailMatch && method === "GET") {
        return respond({ data: ticket });
      }

      const seenByMatch = path.match(
        /^\/api\/tickets\/(\d+)\/comments\/([\w-]+)\/seen-by$/,
      );
      if (seenByMatch && method === "GET") {
        return respond({
          data: [
            {
              user_id: 9,
              name: "Staff Member",
              role: "service_staff",
              read_at: "2026-06-11T10:30:00Z",
            },
          ],
        });
      }

      return respond({});
    });

    await page.goto("/tickets/101");
    await page.waitForLoadState("networkidle");

    // The client's own bubble renders with a "Seen" indicator.
    const ownBubble = page
      .locator(".rounded-2xl")
      .filter({ hasText: "Thanks! I will wait for your update." });
    await expect(ownBubble).toBeVisible();

    const seenButton = ownBubble
      .locator("..")
      .locator('button:has-text("Seen")');
    await expect(seenButton).toBeVisible();

    // Hovering the indicator reveals the popover with the reader.
    await seenButton.hover();

    const popover = page.locator('[role="tooltip"]');
    await expect(popover).toBeVisible();
    await expect(popover).toContainText("Seen by");
    await expect(popover).toContainText("Staff Member");
  });
});
