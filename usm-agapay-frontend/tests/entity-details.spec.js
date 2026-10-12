import { test, expect } from '@playwright/test';

async function setup(page, allowDetails = true) {
  const office = { id: 1, name: 'Registrar', code: 'REG', active: true, description: 'Academic records', staff_count: 3, services_count: 2 };
  const user = { id: 2, name: 'Maria Cruz', email: 'maria@example.test', role: 'client', role_label: 'Client', status: 'active', offices: [], office: null, email_verified: true, created_at: '2026-06-15T08:00:00Z' };
  const state = { fail: false };
  await page.addInitScript(() => { localStorage.setItem('agapay_token', 'details-test'); localStorage.setItem('agapay_cookie_notice:v1:user:1', 'acknowledged'); });
  await page.route('**/src/services/echo.js*', route => route.fulfill({ contentType: 'application/javascript', body: 'const c={listen(){return this},subscribed(){return this},error(){return this},stopListening(){return this}}; export default {connector:{},private(){return c},leave(){}};' }));
  await page.route('**/api/**', route => {
    const path = new URL(route.request().url()).pathname;
    if (path === '/api/auth/me') return route.fulfill({ json: { id: 1, name: 'Reviewer', role: 'custom_reviewer', presentation_profile: 'SYSTEM', offices: [], permissions: ['users.view', 'offices.view', ...(allowDetails ? ['users.view.details', 'offices.view.details'] : [])] } });
    if (path.endsWith('/details')) {
      if (state.fail) return route.fulfill({ status: 500, json: { message: 'Details temporarily unavailable' } });
      return route.fulfill({ json: { data: path.includes('/users/') ? user : { ...office, tickets: { total: 12, active: 5, completed: 6, cancelled: 1 }, can_view_schedule: true, schedules: [{ day_of_week: 1, open_time: '08:00:00', close_time: '17:00:00', is_closed: false }, { day_of_week: 0, is_closed: true }] } } });
    }
    if (path === '/api/users') return route.fulfill({ json: { data: [user], total: 1 } });
    if (path === '/api/offices') return route.fulfill({ json: { data: [office], total: 1 } });
    return route.fulfill({ json: { data: [] } });
  });
  return state;
}

for (const [pageName, title] of [['users', 'User details'], ['offices', 'Office details']]) {
  test(`${pageName} details work on mobile and desktop with keyboard closing`, async ({ page }) => {
    await setup(page);
    for (const width of [375, 1280]) {
      await page.setViewportSize({ width, height: 850 });
      await page.goto(`/admin/${pageName}`);
      const trigger = page.getByRole('button', { name: 'Actions', exact: true }).first();
      await trigger.click();
      await page.getByRole('button', { name: 'View details', exact: true }).click();
      const modal = page.getByRole('dialog', { name: title });
      await expect(modal).toBeVisible();
      if (pageName === 'users') await expect(modal).toContainText('No office assigned');
      else {
        await expect(modal).toContainText('Tickets · All time');
        await expect(modal).toContainText('8:00 AM – 5:00 PM');
        await expect(modal).toContainText('Not configured');
        await expect(modal).toContainText('Closed');
      }
      expect(await modal.evaluate(el => el.scrollWidth <= el.clientWidth + 1)).toBe(true);
      await page.keyboard.press('Escape');
      await expect(modal).not.toBeVisible();
      await expect(trigger).toBeFocused();
    }
  });
}

test('detail permissions hide the action; failed requests can be retried', async ({ page }) => {
  await setup(page, false);
  await page.goto('/admin/users');
  await page.getByRole('button', { name: 'Actions', exact: true }).first().click();
  await expect(page.getByRole('button', { name: 'View details', exact: true })).toHaveCount(0);
  await page.unroute('**/api/**');
  const state = await setup(page);
  state.fail = true;
  await page.goto('/admin/offices');
  await page.getByRole('button', { name: 'Actions', exact: true }).first().click();
  await page.getByRole('button', { name: 'View details', exact: true }).click();
  await expect(page.getByRole('dialog')).toContainText('Details temporarily unavailable');
  state.fail = false;
  await page.getByRole('button', { name: 'Try again', exact: true }).click();
  await expect(page.getByRole('dialog')).toContainText('Tickets · All time');
});
