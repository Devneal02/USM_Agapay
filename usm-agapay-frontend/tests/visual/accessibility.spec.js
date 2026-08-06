// tests/visual/accessibility.spec.js
//
// USM Agapay — Minimal accessibility tests for task 31.
//   1. Dashboard renders with no stuck (opacity:0) elements under reduced-motion.
//   2. Keyboard tab reaches the Google sign-in button on /login.
//   3. The Google sign-in button shows a visible focus indicator when focused.
//   4. The browser context honours the prefers-reduced-motion media feature.
//
// All API calls are mocked — no real backend is touched.

import { test, expect } from "@playwright/test";

const MOCK_USER = {
  id: 1,
  name: "A11y Test User",
  email: "a11y@usm.edu.ph",
  role: "client",
  presentation_profile: "CLIENT",
  warning: false,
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

async function installApiMocks(context) {
  await context.route("**/api/**", (route) => {
    const url = route.request().url();
    if (url.includes("/api/auth/me")) {
      return route.fulfill({
        status: 200,
        contentType: "application/json",
        headers: { "access-control-allow-origin": "*" },
        body: JSON.stringify(MOCK_USER),
      });
    }
    if (url.includes("/api/dashboard/ticket-summary")) {
      return route.fulfill({
        status: 200,
        contentType: "application/json",
        headers: { "access-control-allow-origin": "*" },
        body: JSON.stringify({
          data: { total: 10, open: 2, resolved: 7, closed: 1, cancelled: 0 },
        }),
      });
    }
    if (url.includes("/api/auth/google/redirect")) {
      return route.fulfill({
        status: 200,
        contentType: "application/json",
        headers: { "access-control-allow-origin": "*" },
        body: JSON.stringify({ redirect_url: "about:blank" }),
      });
    }
    return route.fulfill({
      status: 200,
      contentType: "application/json",
      headers: { "access-control-allow-origin": "*" },
      body: JSON.stringify({ data: [], meta: { total: 0 } }),
    });
  });
}

async function seedAuth(context) {
  await context.addInitScript(() => {
    localStorage.setItem("agapay_token", "mock-test-token");
  });
}

// Walk visible elements and return the first one stuck at opacity:0
// with a non-zero footprint — animation-related reveal failures.
async function findStuckInvisible(page) {
  return await page.evaluate(() => {
    const all = Array.from(
      document.querySelectorAll(
        "h1, h2, h3, p, button, a, input, .panel, .card, .metric-card, .empty-state, .nav-item",
      ),
    );
    for (const el of all) {
      const rect = el.getBoundingClientRect();
      if (rect.width === 0 || rect.height === 0) continue;
      const cs = getComputedStyle(el);
      if (cs.display === "none" || cs.visibility === "hidden") continue;
      if (parseFloat(cs.opacity) === 0) {
        return {
          tag: el.tagName.toLowerCase(),
          cls: (el.className || "").toString().slice(0, 80),
          text: (el.textContent || "").trim().slice(0, 60),
        };
      }
    }
    return null;
  });
}

test.describe("Accessibility", () => {
  test("reduced-motion: dashboard renders with no stuck invisible elements", async ({
    context,
    page,
  }) => {
    await installApiMocks(context);
    await seedAuth(context);
    await page.emulateMedia({ reducedMotion: "reduce" });
    await page.goto("/dashboard");
    await page.waitForLoadState("networkidle");
    await page.waitForTimeout(200);

    const stuck = await findStuckInvisible(page);
    expect(stuck, `stuck element: ${JSON.stringify(stuck)}`).toBeNull();
  });

  test("reduced-motion: media feature is honoured by the browser context", async ({
    page,
  }) => {
    await page.emulateMedia({ reducedMotion: "reduce" });
    const matches = await page.evaluate(
      () => window.matchMedia("(prefers-reduced-motion: reduce)").matches,
    );
    expect(matches).toBe(true);
  });

  test("keyboard: Tab reaches the Google sign-in button on /login", async ({
    context,
    page,
  }) => {
    await installApiMocks(context);
    await page.goto("/login");
    await page.waitForLoadState("networkidle");

    // Walk up to 12 tabs collecting focused elements.
    const focused = [];
    let reachedGoogle = false;
    for (let i = 0; i < 12; i += 1) {
      await page.keyboard.press("Tab");
      const info = await page.evaluate(() => {
        const f = document.activeElement;
        if (!f || f === document.body) return null;
        return {
          tag: f.tagName.toLowerCase(),
          text: (f.textContent || "").trim().slice(0, 50),
        };
      });
      focused.push(info);
      if (info && info.tag === "button" && /google|usm/i.test(info.text)) {
        reachedGoogle = true;
        break;
      }
    }

    expect(
      reachedGoogle,
      `Google button not reached. Focused: ${JSON.stringify(focused)}`,
    ).toBe(true);
  });

  test("focus ring: Google sign-in button shows a visible focus indicator", async ({
    context,
    page,
  }) => {
    await installApiMocks(context);
    await page.goto("/login");
    await page.waitForLoadState("networkidle");

    const googleButton = page.locator("button", {
      hasText: /Continue with Google/i,
    });
    await googleButton.focus();

    const style = await page.evaluate(() => {
      const f = document.activeElement;
      if (!f) return null;
      const cs = getComputedStyle(f);
      return {
        outlineWidth: cs.outlineWidth,
        outlineStyle: cs.outlineStyle,
        boxShadow: cs.boxShadow,
      };
    });

    const hasVisibleFocus =
      style &&
      ((style.outlineStyle &&
        style.outlineStyle !== "none" &&
        style.outlineWidth &&
        !/^0(px)?$/i.test(style.outlineWidth)) ||
        (style.boxShadow && style.boxShadow !== "none"));

    expect(
      hasVisibleFocus,
      `expected visible focus indicator, got ${JSON.stringify(style)}`,
    ).toBe(true);
  });
});
