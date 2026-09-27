import { test, expect } from '@playwright/test';

for (const [role, profile, scope] of [
  ['system_admin', 'SYSTEM', 'university'],
  ['office_admin', 'OFFICE', 'office'],
  ['service_staff', 'STAFF', 'staff'],
]) {
  test(`${scope} reports show skeletons immediately and survive filter lookup failures`, async ({ page }) => {
    let releaseReport;
    const reportReady = new Promise(resolve => { releaseReport = resolve; });
    await page.addInitScript(() => {
      localStorage.setItem('agapay_token', 'test-token');
      localStorage.setItem('agapay_cookie_notice:v1:user:1', 'acknowledged');
    });
    await page.route('**/api/**', async route => {
      const path = new URL(route.request().url()).pathname;
      if (path === '/api/auth/me') return route.fulfill({ json: { id: 1, role, presentation_profile: profile, name: 'Reporter', permissions: ['reports.view'], offices: [{ id: 1, name: 'Assigned office' }] } });
      if (path === `/api/reports/performance/${scope}`) {
        await reportReady;
        return route.fulfill({ json: { data: {} } });
      }
      if (path === '/api/services' || path === '/api/offices') return route.fulfill({ status: 500, json: { message: 'Lookup unavailable' } });
      return route.fulfill({ json: { data: [] } });
    });
    try {
      await page.goto('/reports');
      await expect(page.getByRole('status', { name: 'Loading reports' })).toBeVisible();
      releaseReport();
      await expect(page.getByRole('status', { name: 'Loading reports' })).toHaveCount(0);
      await expect(page.getByRole('button', { name: 'Refresh', exact: true })).toBeEnabled();
    } finally { releaseReport(); }
  });
}
