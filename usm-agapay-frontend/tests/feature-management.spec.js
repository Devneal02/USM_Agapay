import { test, expect } from '@playwright/test';

async function setup(page) {
  const feature = { key: 'tickets-view', name: 'Ticket Viewing', group: 'Operations', module: 'Tickets', status: 'active' };
  const state = { feature, historyFails: false, catalogFails: false, history: [] };
  await page.addInitScript(() => localStorage.setItem('agapay_token', 'test-token'));
  await page.route('**/api/**', async route => {
    const path = new URL(route.request().url()).pathname;
    if (path === '/api/auth/me') return route.fulfill({ json: { id: 1, name: 'Administrator', role: 'system_admin', permissions: ['features.view', 'features.status', 'features.history'], offices: [] } });
    if (path === '/api/admin/features' && state.catalogFails) return route.fulfill({ status: 500, json: { message: 'Catalog unavailable' } });
    if (path === '/api/admin/features' || path === '/api/features') return route.fulfill({ json: { data: [feature] } });
    if (path.endsWith('/tickets-view/status')) {
      Object.assign(feature, route.request().postDataJSON());
      state.history = [{ id: 1, status: feature.status, note: feature.note, actor: { name: 'Administrator' }, created_at: '2026-09-27T00:00:00Z' }];
      return route.fulfill({ json: { data: feature } });
    }
    if (path.endsWith('/tickets-view/history')) {
      if (state.historyFails) return route.fulfill({ status: 500, json: { message: 'History unavailable' } });
      return route.fulfill({ json: { data: state.history, current_page: 1, last_page: 1, total: state.history.length } });
    }
    return route.fulfill({ json: { data: [] } });
  });
  await page.goto('/admin/features');
  await expect(page.getByText('Ticket Viewing', { exact: true })).toBeVisible();
  return state;
}

test('change status and inspect recorded history through the page', async ({ page }) => {
  const state = await setup(page);
  await page.getByRole('button', { name: 'Actions', exact: true }).click();
  await page.getByRole('button', { name: 'Change status', exact: true }).click();
  await page.getByRole('dialog').getByRole('combobox', { name: 'Status' }).selectOption('maintenance');
  await page.getByLabel('Maintenance Message', { exact: true }).fill('Scheduled update');
  await page.getByLabel('Note', { exact: true }).fill('Approved maintenance');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.getByRole('dialog')).toHaveCount(0);
  expect(state.feature.status).toBe('maintenance');
  await page.getByRole('button', { name: 'Actions', exact: true }).click();
  await page.getByRole('button', { name: 'History', exact: true }).click();
  await expect(page.getByRole('dialog')).toContainText('Approved maintenance');
});

test('history failure is visible in the dialog and can be retried', async ({ page }) => {
  const state = await setup(page);
  state.historyFails = true;
  await page.getByRole('button', { name: 'Actions', exact: true }).click();
  await page.getByRole('button', { name: 'History', exact: true }).click();
  await expect(page.getByRole('dialog').getByRole('alert')).toContainText('History unavailable');
  state.historyFails = false;
  state.history = [{ id: 1, status: 'active', note: 'Restored history' }];
  await page.getByRole('dialog').getByRole('button', { name: 'Refresh' }).click();
  await expect(page.getByRole('dialog')).toContainText('Restored history');
});

test('refresh updates feature status and recovers from catalog errors', async ({ page }) => {
  const state = await setup(page);
  state.catalogFails = true;
  await page.getByRole('button', { name: 'Refresh' }).click();
  await expect(page.getByRole('alert')).toContainText('Catalog unavailable');
  state.catalogFails = false;
  state.feature.status = 'disabled';
  await page.getByRole('button', { name: 'Refresh' }).click();
  await expect(page.getByRole('alert')).toHaveCount(0);
  expect(await page.evaluate(async () => (await import('/src/stores/features.js')).useFeaturesStore().statusOf('tickets-view'))).toBe('disabled');
});

test('feature management remains reachable when its own catalog entry is disabled', async ({ page }) => {
  await setup(page);
  await page.evaluate(async () => {
    const features = (await import('/src/stores/features.js')).useFeaturesStore();
    features.catalog.push({ key: 'features', status: 'disabled' });
  });
  await page.getByRole('navigation').getByRole('button', { name: 'Site Settings', exact: true }).click();
  await expect(page.getByRole('navigation').getByRole('button', { name: 'Features', exact: true })).toBeVisible();
});
