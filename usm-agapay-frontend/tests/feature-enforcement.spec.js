import { test, expect } from '@playwright/test';

async function setup(page) {
  const feature = { key: 'faq-view', name: 'FAQ', status: 'active', maintenance_message: 'Scheduled maintenance' };
  await page.addInitScript(() => localStorage.setItem('agapay_token', 'client-test'));
  await page.route('**/api/**', async route => {
    const path = new URL(route.request().url()).pathname;
    if (path === '/api/auth/me') return route.fulfill({ json: { id: 2, name: 'Client', role: 'client', permissions: ['faq.view'], offices: [] } });
    if (path === '/api/features') return route.fulfill({ json: { data: [feature] } });
    return route.fulfill({ json: { data: [] } });
  });
  await page.goto('/no-access');
  await expect(page.getByRole('heading', { name: 'No pages available' })).toBeVisible();
  return feature;
}

for (const status of ['maintenance', 'disabled']) {
  test(`an already signed-in client sees a new ${status} restriction on navigation`, async ({ page }) => {
    const feature = await setup(page);
    feature.status = status;
    await page.evaluate(() => document.querySelector('#app').__vue_app__.config.globalProperties.$router.push('/faq'));
    await expect(page).toHaveURL(/\/maintenance\/faq-view$/);
  });
}

test('returning to a tab rechecks access to its currently open feature', async ({ page }) => {
  const feature = await setup(page);
  await page.evaluate(() => document.querySelector('#app').__vue_app__.config.globalProperties.$router.push('/faq'));
  await expect(page).toHaveURL(/\/faq$/);
  feature.status = 'maintenance';
  await page.evaluate(() => window.dispatchEvent(new Event('focus')));
  await expect(page).toHaveURL(/\/maintenance\/faq-view$/);
});
