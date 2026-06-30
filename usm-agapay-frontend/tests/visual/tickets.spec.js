// tests/visual/tickets.spec.js
//
// Playwright interaction tests for the USM Agapay ticket workflow.
// Covers the visual feedback paths in CreateTicketView + TicketDetail:
//
//   1. CreateTicket — form validation shake animation
//   2. CreateTicket — file drag-drop visual feedback
//   3. CreateTicket — submit button spinner during upload
//   4. TicketDetail — tab transitions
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
        action: "submitted",
        actor: { name: "Test Client" },
        created_at: "2026-06-10T08:00:00Z",
        payload: {},
      },
      {
        id: 2,
        action: "claimed",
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

    // Wait for the page to finish its can-create check.
    const submitButton = page.locator(
      'button[type="submit"]:has-text("Submit Ticket")',
    );
    await expect(submitButton).toBeVisible();

    // Submit the empty form — every field will fail validation.
    await submitButton.click();

    // The form is rejected client-side so the title/description fields
    // should show their error state immediately, which triggers the
    // shake animation on the surrounding FeedbackInput wrapper.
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

    // Sanity — the submit button is still in idle (no spinner).
    await expect(submitButton.locator("svg").first()).not.toHaveClass(
      /animate-spin/,
    );
  });

  test("CreateTicket — file drag-drop visual feedback", async ({ page }) => {
    await page.goto("/tickets/new");
    await page.waitForLoadState("networkidle");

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

    // Search for a service so the result list renders.
    await page.locator("#service-search").fill("transcript");
    const serviceButton = page.locator('button:has-text("Transcript Request")');
    await expect(serviceButton).toBeVisible();
    await serviceButton.click();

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

  test("TicketDetail — tab transitions", async ({ page }) => {
    await page.goto("/tickets/101");
    await page.waitForLoadState("networkidle");

    // Wait for the ticket to load.
    const heading = page.locator("h1.page-heading");
    await expect(heading).toContainText("Need my transcript");

    const timelineTab = page.locator('button.tab-btn:has-text("Timeline")');
    const detailsTab = page.locator('button.tab-btn:has-text("Details")');

    // Timeline is the default — assert it is active.
    await expect(timelineTab).toHaveClass(/active/);

    // Switch to Details.
    await detailsTab.click();

    // Mid-transition capture (tab-btn transition is 200ms).
    await page.waitForTimeout(150);
    await expect(detailsTab).toHaveClass(/active/);
    await expect(timelineTab).not.toHaveClass(/active/);

    // The details panel rendered — check for the Description heading.
    await expect(page.locator('h2:has-text("Description")')).toBeVisible();

    // Switch back to Timeline.
    await timelineTab.click();
    await expect(timelineTab).toHaveClass(/active/);
    await expect(detailsTab).not.toHaveClass(/active/);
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

    // The status pill should be rendered with the in_progress tone
    // (emerald in this codebase). The component applies a CSS
    // transition on background-color / color / border-color (300ms).
    const pill = page.locator(".status-pill").first();
    await expect(pill).toBeVisible();
    await expect(pill).toHaveClass(/status-pill-emerald/);

    const beforeColor = await pill.evaluate(
      (el) => getComputedStyle(el).backgroundColor,
    );
    const transition = await pill.evaluate(
      (el) => getComputedStyle(el).transition,
    );

    // CSS transition must cover color properties.
    expect(transition).toMatch(/background-color/);
    expect(transition).toMatch(/color/);

    // Status pill mid-transition capture — toggle the parent class to
    // a different tone and sample color while the 300ms transition
    // is still running.
    await pill.evaluate((el) => {
      el.classList.remove("status-pill-emerald");
      el.classList.add("status-pill-amber");
    });
    await page.waitForTimeout(150);

    const midColor = await pill.evaluate(
      (el) => getComputedStyle(el).backgroundColor,
    );
    expect(midColor).not.toBe(beforeColor);
  });
});
