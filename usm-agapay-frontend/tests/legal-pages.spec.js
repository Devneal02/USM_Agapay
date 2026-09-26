import { test, expect } from '@playwright/test';

test.beforeEach(async ({ page }) => {
  await page.route('**/api/**', async route => {
    const path = new URL(route.request().url()).pathname;
    const type = path.match(/\/legal\/(terms|privacy|cookie)$/)?.[1];
    if (type) {
      await route.fulfill({ json: { data: { type, title: `${type} published policy`, version: 2,
        content: `## ${type} content\n\n[Unsafe](javascript:alert)\n\n- First\n- Second`, published_at: '2026-09-26T00:00:00Z' } } });
    } else await route.fulfill({ json: { data: {} } });
  });
});

test('login has no consent popup and legal pages switch in place', async ({ page }) => {
  await page.goto('/login');
  await expect(page.getByRole('region', { name: 'Cookie notice' })).toHaveCount(0);
  await page.locator('a[href="/cookies"]').click();
  await expect(page.getByRole('heading', { name: 'cookie published policy', exact: true })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Cookies and browser storage' })).toBeVisible();
  await expect(page.locator('a[href^="javascript:"]')).toHaveCount(0);
  await page.getByRole('navigation', { name: 'Legal documents' }).getByRole('link', { name: 'Privacy Policy' }).click();
  await expect(page.getByRole('heading', { name: 'privacy published policy', exact: true })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'cookie content', exact: true })).toHaveCount(0);
  await page.getByRole('link', { name: 'Terms & Conditions', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'terms published policy', exact: true })).toBeVisible();
  await expect(page.locator('html')).toHaveJSProperty('scrollWidth', await page.locator('html').evaluate(el => el.clientWidth));
});

test('missing policies and failed requests retain navigation and recovery', async ({ page }) => {
  await page.route('**/api/legal/cookie', route => route.fulfill({ status: 404, json: { message: 'Not found' } }));
  await page.goto('/cookies');
  await expect(page.getByText('No published cookie policy is available yet.', { exact: false })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Cookies and browser storage' })).toBeVisible();
  await page.route('**/api/legal/privacy', route => route.fulfill({ status: 503, json: {} }));
  await page.getByRole('link', { name: 'Privacy Policy', exact: true }).click();
  await expect(page.getByRole('button', { name: 'Try again' })).toBeVisible();
  await page.unroute('**/api/legal/privacy');
  await page.getByRole('button', { name: 'Try again' }).click();
  await expect(page.getByRole('heading', { name: 'privacy published policy', exact: true })).toBeVisible();
});
