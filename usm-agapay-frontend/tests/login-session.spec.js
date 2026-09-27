import { test, expect } from '@playwright/test';

async function mockLogin(page, { staleToken = false, expired = false } = {}) {
  let exchanges = 0;
  if (staleToken) await page.addInitScript(() => localStorage.setItem('agapay_token', 'expired-token'));
  await page.route('**/api/**', async route => {
    const path = new URL(route.request().url()).pathname;
    if (path === '/api/auth/token') {
      exchanges++;
      if (expired) return route.fulfill({ status: 410, json: { message: 'Sign-in session expired. Please try again.' } });
      return route.fulfill({ json: { token: 'fresh-token', user: { id: 7, name: 'Signed-in user', role: 'client', permissions: [], offices: [] } } });
    }
    if (path === '/api/auth/me') return route.fulfill({ status: 401, json: {} });
    return route.fulfill({ json: { data: [] } });
  });
  await page.goto('/login?code=' + 'a'.repeat(64));
  return () => exchanges;
}

test('Google callback exchanges the code even when an expired token remains', async ({ page }) => {
  const exchanges = await mockLogin(page, { staleToken: true });
  await expect(page.getByRole('heading', { name: 'No pages available' })).toBeVisible();
  expect(exchanges()).toBe(1);
  expect(await page.evaluate(() => localStorage.getItem('agapay_token'))).toBe('fresh-token');
  await expect(page).toHaveURL(/\/no-access$/);
});

test('expired Google code shows a retryable error and removes the consumed code', async ({ page }) => {
  const exchanges = await mockLogin(page, { expired: true });
  await expect(page.getByRole('alert')).toContainText('Sign-in session expired');
  await expect(page).toHaveURL(/\/login$/);
  await expect(page.getByRole('button', { name: 'Continue with Google' })).toBeEnabled();
  await expect(page.getByRole('dialog', { name: 'Completing sign-in' })).toHaveCount(0);
  expect(exchanges()).toBe(1);
});
