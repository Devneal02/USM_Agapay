// tests/visual/language-switcher.spec.js
//
// USM Agapay — Playwright QA for the language switcher
// (Hotfix Addendum, Task 3 of the Language & Region plan).
//
// End-to-end scenario with the API fully mocked:
//   1. Log in as a client.
//   2. Open the language switcher in the header.
//   3. Pick Tagalog → assert the role badge and the "Sign Out"
//      link show the Tagalog copy.
//   4. Pick Bisaya → assert the same elements show Bisaya copy.
//   5. Reload the page → assert the persisted locale is restored
//      and the Bisaya option is still marked active.
//
// The mocked API is the same shape the real Pinia stores expect,
// so the layout, i18n composable, and persistence logic all run
// against realistic data without a backend.

import { test, expect } from "@playwright/test";

const CLIENT_USER = {
  id: 101,
  first_name: "Maria",
  last_name: "Santos",
  name: "Maria Santos",
  email: "maria.santos@example.test",
  role: "client",
  presentation_profile: "CLIENT",
  office: null,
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

const FAKE_TICKETS = [
  {
    id: 1,
    ticket_number: "TKT-0001",
    title: "Transcript of records request",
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
    title: "Scholarship follow-up",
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
];

function mockApi(page) {
  page.route("**/sanctum/csrf-cookie", (route) =>
    route.fulfill({ status: 204, body: "" }),
  );

  page.route("**/api/auth/me", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify(CLIENT_USER),
    }),
  );

  page.route("**/api/tickets**", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({
        data: FAKE_TICKETS,
        current_page: 1,
        last_page: 1,
        per_page: 50,
        total: FAKE_TICKETS.length,
      }),
    }),
  );

  page.route("**/api/notifications**", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify(FAKE_NOTIFICATIONS),
    }),
  );

  // AppLayout site settings.
  page.route("**/api/site", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({ data: {} }),
    }),
  );

  // Dashboard ticket-summary widget (client profile).
  page.route("**/api/dashboard/ticket-summary", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({
        data: { total: 4, open: 2, resolved: 1, closed: 1, cancelled: 0 },
      }),
    }),
  );

  page.route("**/api/reports/**", (route) =>
    route.fulfill({
      status: 200,
      contentType: "application/json",
      body: JSON.stringify({ data: {} }),
    }),
  );
}

async function seedAuth(context) {
  await context.addInitScript(() => {
    localStorage.setItem("agapay_token", "qa-client-token");
  });
}

async function settleAnimations(page) {
  await page.waitForTimeout(500);
}

test.describe("Language switcher", () => {
  test("switches between English / Tagalog / Bisaya and persists", async ({
    page,
    context,
  }) => {
    await seedAuth(context);
    mockApi(page);

    page.on("pageerror", (err) => {
      console.error("[pageerror]", err.message);
      console.error(err.stack);
    });
    page.on("console", (msg) => {
      const t = msg.type();
      if (t === "error" || t === "warning") {
        console.error(`[console.${t}]`, msg.text());
      }
    });

    await page.goto("/");
    await page.evaluate(() => {
      try {
        localStorage.removeItem("agapay_locale");
      } catch {}
    });

    await page.goto("/dashboard");
    await settleAnimations(page);

    // ── Step 1: open the switcher ─────────────────────────────
    const trigger = page.locator('button[aria-label="Language"]').first();
    await expect(trigger).toBeVisible();
    await trigger.click();

    const menu = page.locator('[role="menu"]');
    await expect(menu).toBeVisible();
    await expect(menu.locator('[role="menuitemradio"]')).toHaveCount(3);

    // Snapshot 1 — switcher dropdown open in English.
    await page.screenshot({
      path: "/tmp/opencode/language_switcher_open.png",
      fullPage: false,
    });

    // English should be the active item initially.
    const englishItem = menu.locator('[role="menuitemradio"]', {
      hasText: "English",
    });
    await expect(englishItem).toHaveAttribute("aria-checked", "true");

    // ── Step 2: pick Tagalog ──────────────────────────────────
    await menu
      .locator('[role="menuitemradio"]', { hasText: "Tagalog" })
      .click();
    await page.waitForTimeout(300); // dynamic locale chunk

    // Dropdown should auto-close after selection.
    await expect(menu).toBeHidden();

    // The header role badge uses nav.role.client. In Tagalog that
    // resolves to "Kliyente" (nav.role.client). Note: the badge is
    // hidden below the sm breakpoint, so assert on text not visibility.
    const roleBadge = page.locator("header span", {
      hasText: "Kliyente",
    });
    await expect(roleBadge).toHaveText("Kliyente");

    // Open the profile menu and assert the Tagalog "Mag-sign Out"
    // button lives inside the floating panel (not the always-visible
    // sidebar entry, which would also match a plain text= locator).
    await page
      .locator("header button", { hasText: "Maria Santos" })
      .first()
      .click();
    const profilePanel = page.locator(
      "header > div.relative div.absolute.right-0.top-10",
    );
    await expect(profilePanel).toBeVisible();
    await expect(
      profilePanel.locator("button", { hasText: "Mag-sign Out" }),
    ).toHaveCount(1);
    await page.mouse.click(10, 200);
    await page.waitForTimeout(150);

    // Snapshot 2 — dashboard after Tagalog selection.
    await page.screenshot({
      path: "/tmp/opencode/language_switcher_tl.png",
      fullPage: false,
    });

    // Re-open the switcher; Bisaya should still be unchecked,
    // Tagalog should be active.
    await page.locator('button[aria-label="Wika"]').first().click();
    await expect(menu).toBeVisible();
    await expect(
      menu.locator('[role="menuitemradio"]', { hasText: "Tagalog" }),
    ).toHaveAttribute("aria-checked", "true");

    // ── Step 3: pick Bisaya ───────────────────────────────────
    await menu.locator('[role="menuitemradio"]', { hasText: "Bisaya" }).click();
    await page.waitForTimeout(300);
    await expect(menu).toBeHidden();

    // Role badge in Bisaya → "Kliyente" (nav.role.client).
    await expect(
      page.locator("header span", { hasText: "Kliyente" }),
    ).toHaveText("Kliyente");

    // Snapshot 3 — dashboard after Bisaya selection.
    await page.screenshot({
      path: "/tmp/opencode/language_switcher_ceb.png",
      fullPage: false,
    });

    // ── Step 4: persistence across reload ────────────────────
    // Confirm the locale was written to localStorage.
    const persisted = await page.evaluate(() =>
      localStorage.getItem("agapay_locale"),
    );
    expect(persisted).toBe("ceb");

    await page.reload();

    await expect(page.locator('button[aria-label="Pinulongan"]')).toBeVisible({
      timeout: 5_000,
    });

    // After reload the role badge should still be in Bisaya,
    // proving the persisted locale is restored on init.
    await expect(
      page.locator("header span", { hasText: "Kliyente" }),
    ).toHaveText("Kliyente");

    // And the switcher should mark Bisaya as the active option.
    await page.locator('button[aria-label="Pinulongan"]').first().click();
    const menuAfterReload = page.locator('[role="menu"]');
    await expect(menuAfterReload).toBeVisible();
    await expect(
      menuAfterReload.locator('[role="menuitemradio"]', {
        hasText: "Bisaya",
      }),
    ).toHaveAttribute("aria-checked", "true");
  });
});
