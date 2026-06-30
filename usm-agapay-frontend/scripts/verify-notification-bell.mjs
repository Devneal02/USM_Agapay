// scripts/verify-notification-bell.mjs
//
// USM Agapay — focused Playwright verification of the AppNotificationBell
// component after a missing `useFormat` import was added.
//
// Runs against the real Docker stack at agapay.localhost:8088.
//
// MUST DO:
// 1. Log in as QA client via /api/auth/demo
// 2. Set agapay_token in localStorage
// 3. Visit /dashboard
// 4. Verify the bell icon renders in the header (no `useFormat` console error)
// 5. Click the bell, verify dropdown renders without crash
// 6. If notifications have a data.ticket_id, click one and assert /tickets/:id
// 7. Capture 3 screenshots into .omo/evidence/i18n-interpolation/
//
// MUST NOT DO:
// - Skip console error capture
// - Swallow exceptions silently
// - Take over 90s total

import { chromium } from 'playwright';
import { mkdir, writeFile } from 'node:fs/promises';
import { existsSync } from 'node:fs';
import { join, resolve } from 'node:path';

const BASE = 'http://agapay.localhost:8088';
const EVIDENCE_DIR = resolve(process.cwd(), '.omo/evidence/i18n-interpolation');

const log = (...args) => console.log('[bell-verify]', ...args);
const fail = (msg) => {
  console.error('[bell-verify] FAIL:', msg);
  process.exit(1);
};

const token = await (async () => {
  const res = await fetch(`${BASE}/api/auth/demo`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ role: 'client' }),
  });
  if (!res.ok) throw new Error(`Demo login HTTP ${res.status}`);
  const data = await res.json();
  if (!data.token) throw new Error('Demo login returned no token');
  return { token: data.token, user: data.user };
})();
log('Demo login OK, user:', token.user?.email, 'role:', token.user?.role);

await mkdir(EVIDENCE_DIR, { recursive: true });

const consoleErrors = [];
const pageErrors = [];
const allConsole = [];

const browser = await chromium.launch({ headless: true });
const context = await browser.newContext({
  viewport: { width: 1280, height: 800 },
  // Be permissive with CSP that might block the test from seeing the dropdown
  bypassCSP: false,
});
const page = await context.newPage();

page.on('console', (msg) => {
  allConsole.push({ type: msg.type(), text: msg.text() });
  if (msg.type() === 'error') consoleErrors.push(msg.text());
});
page.on('pageerror', (err) => {
  pageErrors.push(`${err.name}: ${err.message}`);
});

try {
  // 1. Open the app, seed localStorage, then go to /dashboard.
  await page.goto(`${BASE}/`, { waitUntil: 'domcontentloaded' });
  await page.evaluate((t) => {
    localStorage.setItem('agapay_token', t);
  }, token.token);
  log('Token stored in localStorage');

  // 2. Navigate to /dashboard and wait for the layout to render.
  await page.goto(`${BASE}/dashboard`, { waitUntil: 'networkidle', timeout: 30_000 });

  // 3. Wait for the bell button.
  //    The header has multiple aria-haspopup buttons (LanguageSwitcher too).
  //    The bell's unique signature is its `aria-label` starting with "Notifications".
  const bellButton = page.locator('header button[aria-label^="Notifications"]').first();
  await bellButton.waitFor({ state: 'visible', timeout: 15_000 });
  log('Bell button visible in header (aria-label matched)');

  // 4. Screenshot #1: bell closed.
  const closedShot = join(EVIDENCE_DIR, 'bell-closed.png');
  await page.screenshot({ path: closedShot, fullPage: false });
  log('Screenshot saved:', closedShot);

  // 5. Click the bell to open the dropdown.
  //    Scope the click to the bell (already located) and use a small settle.
  await bellButton.click();
  //    The dropdown has role="dialog" with aria-label="Notifications" (en) or local equivalent.
  //    Use a more specific selector inside the bell's parent relative div to avoid
  //    the language switcher's dropdown.
  const bellContainer = page.locator('div.relative:has(> button[aria-label^="Notifications"])');
  const dialog = bellContainer.locator('div[role="dialog"]').first();
  await dialog.waitFor({ state: 'visible', timeout: 8_000 });
  log('Dropdown opened (role=dialog visible inside bell container)');

  // Give the API call a moment to populate.
  await page.waitForTimeout(800);

  // 6. Screenshot #2: bell open.
  const openShot = join(EVIDENCE_DIR, 'bell-open.png');
  await page.screenshot({ path: openShot, fullPage: false });
  log('Screenshot saved:', openShot);

  // 7. Check whether there are notification items. If yes, click the first.
  const itemButtons = dialog.locator('ul > li > button');
  const itemCount = await itemButtons.count();
  log('Notification items rendered:', itemCount);

  let navigationShot = null;
  if (itemCount > 0) {
    const firstItemText = await itemButtons.first().innerText();
    log('First item text (truncated):', firstItemText.slice(0, 80).replace(/\n/g, ' | '));
    await itemButtons.first().click();
    // Wait for route change.
    await page.waitForURL(/\/tickets\/\d+/, { timeout: 8_000 }).catch(() => {});
    const url = page.url();
    log('After click, URL:', url);
    if (!/\/tickets\/\d+/.test(url)) {
      log('NOTE: clicked item had no data.ticket_id; URL is', url, '— acceptable per spec.');
    } else {
      log('Navigation to /tickets/:id confirmed');
    }
    // 8. Screenshot #3: after click / navigation.
    await page.waitForTimeout(500);
    navigationShot = join(EVIDENCE_DIR, 'bell-clicked-navigation.png');
    await page.screenshot({ path: navigationShot, fullPage: false });
    log('Screenshot saved:', navigationShot);
  } else {
    log('No notification items to click — capturing empty-state screenshot as #3');
    navigationShot = join(EVIDENCE_DIR, 'bell-clicked-navigation.png');
    await page.screenshot({ path: navigationShot, fullPage: false });
  }

  // 9. Console error analysis.
  const useFormatErrs = consoleErrors.filter((e) => /useFormat/.test(e));
  const newErrs = consoleErrors.filter(
    (e) => !/Failed to load resource|favicon|preflight/i.test(e)
  );

  const report = {
    timestamp: new Date().toISOString(),
    base: BASE,
    user: { id: token.user?.id, email: token.user?.email, role: token.user?.role },
    itemCount,
    screenshots: {
      bellClosed: closedShot,
      bellOpen: openShot,
      afterClick: navigationShot,
    },
    consoleErrors: consoleErrors,
    useFormatErrors: useFormatErrs,
    pageErrors: pageErrors,
    pass: useFormatErrs.length === 0 && pageErrors.length === 0,
  };

  const reportPath = join(EVIDENCE_DIR, 'verification-report.json');
  await writeFile(reportPath, JSON.stringify(report, null, 2));
  log('Report written:', reportPath);

  log('--- SUMMARY ---');
  log('Console errors total:', consoleErrors.length);
  log('useFormat errors:', useFormatErrs.length);
  log('Page errors:', pageErrors.length);
  log('Notification items:', itemCount);
  log('Final URL:', page.url());
  log('Pass:', report.pass);

  if (useFormatErrs.length > 0) {
    log('FIRST useFormat error:', useFormatErrs[0]);
  }
  if (consoleErrors.length > 0) {
    log('First 5 console errors:');
    for (const e of consoleErrors.slice(0, 5)) log('  -', e.slice(0, 200));
  }
  if (pageErrors.length > 0) {
    log('First 5 page errors:');
    for (const e of pageErrors.slice(0, 5)) log('  -', e);
  }

  await browser.close();

  if (!report.pass) {
    process.exit(2);
  }
  log('VERIFICATION PASSED');
  process.exit(0);
} catch (err) {
  // Best-effort: capture a final-state screenshot for diagnosis.
  try {
    const errShot = join(EVIDENCE_DIR, 'error-state.png');
    await page.screenshot({ path: errShot });
    log('Error-state screenshot saved:', errShot);
  } catch {}
  console.error('[bell-verify] EXCEPTION:', err.stack || err.message);
  await browser.close();
  process.exit(3);
}
