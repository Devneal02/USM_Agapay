import { test, expect } from '@playwright/test';

const banner = page => page.getByRole('region', { name: 'Cookies and browser storage' })
  .filter({ has: page.getByRole('button', { name: 'Got it', exact: true }) });

async function setup(page, { signedIn = true, impersonating = false } = {}) {
  const state = { user: { id: 1, name: 'Test user', role: 'client', permissions: [], offices: [],
    impersonator: impersonating ? { id: 99, name: 'Administrator' } : null } };
  if (signedIn) await page.addInitScript(() => localStorage.setItem('agapay_token', 'test-token'));
  await page.route('**/api/**', async route => {
    const path = new URL(route.request().url()).pathname;
    if (path === '/api/auth/me') return route.fulfill({ json: state.user });
    if (path === '/api/auth/token') return route.fulfill({ json: { token: 'new-token', user: state.user } });
    return route.fulfill({ json: { data: [] } });
  });
  return state;
}

test('notice appears after Google login, not on login or public pages', async ({ page }) => {
  await setup(page, { signedIn: false });
  await page.goto('/login');
  await expect(page.getByRole('button', { name: 'Continue with Google' })).toBeVisible();
  await expect(banner(page)).toHaveCount(0);
  await page.goto('/login?code=' + 'a'.repeat(64));
  await expect(banner(page)).toBeVisible();
  await banner(page).getByRole('link', { name: 'Read cookie policy' }).click();
  await expect(page).toHaveURL(/\/cookies$/);
  await expect(banner(page)).toHaveCount(0);
  await page.getByRole('link', { name: 'Back to Dashboard' }).click();
  await expect(banner(page)).toBeVisible();
});

test('acknowledgement survives reload and is scoped to each account', async ({ page }) => {
  const state = await setup(page);
  await page.goto('/no-access');
  await expect(banner(page)).toBeVisible();
  await banner(page).getByRole('button', { name: 'Got it' }).click();
  await expect(banner(page)).toHaveCount(0);
  await page.reload();
  await expect(page.getByRole('heading', { name: 'No pages available' })).toBeVisible();
  await expect(banner(page)).toHaveCount(0);
  state.user = { ...state.user, id: 2 };
  await page.reload();
  await expect(banner(page)).toBeVisible();
});

test('impersonation cannot acknowledge the notice for another user', async ({ page }) => {
  await setup(page, { impersonating: true });
  await page.goto('/no-access');
  await expect(page.getByRole('button', { name: 'Stop Impersonating' })).toBeVisible();
  await expect(banner(page)).toHaveCount(0);
});

test('notice can be dismissed when saving its acknowledgement is blocked', async ({ page }) => {
  await setup(page);
  await page.goto('/no-access');
  await expect(banner(page)).toBeVisible();
  await page.evaluate(() => {
    const original = Storage.prototype.setItem;
    Storage.prototype.setItem = function (key, value) {
      if (key.startsWith('agapay_cookie_notice:')) throw new DOMException('Storage blocked', 'SecurityError');
      return original.call(this, key, value);
    };
  });
  await banner(page).getByRole('button', { name: 'Got it' }).click();
  await expect(banner(page)).toHaveCount(0);
});
