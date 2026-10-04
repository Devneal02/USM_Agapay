import { test, expect } from '@playwright/test';

async function setup(page, role, profile, offices = [{ id: 1, name: 'Student Records Office' }]) {
  const state = { summaryRequests: 0, reportRequests: [], fail: false };
  const metrics = { total_tickets: 12, total_assigned: 12, active_tickets: 5, total_open: 3, total_in_progress: 2, resolved_tickets: 6, total_resolved: 6, cancelled_tickets: 1, total_closed: 2, average_resolution_time_hours: 8,
    status_distribution: [{ status: 'open', count: 3 }, { status: 'in_progress', count: 2 }, { status: 'resolved', count: 4 }, { status: 'closed', count: 2 }, { status: 'cancelled_by_client', count: 1 }],
    monthly_trends: [{ month: '2026-10', count: 12 }], monthly_tickets: [{ month: '2026-10', total: 12 }], monthly_ticket_volume: [{ month: '2026-10', total: 12 }],
    ticket_categories: [{ category: 'Academic records', count: 12 }], category_distribution: [{ category: 'Academic records', count: 12 }],
    ticket_aging: { under_24h: 2, '1_3_days': 3 }, staff_workload_distribution: [{ staff_name: 'Office Staff', active_tickets: 5 }],
    office_comparisons: [{ office_id: 1, office_name: 'Student Records Office', total_tickets: 12, resolved_tickets: 6, cancelled_tickets: 1 }] };
  await page.addInitScript(() => { localStorage.setItem('agapay_token', 'report-test'); localStorage.setItem('agapay_cookie_notice:v1:user:1', 'acknowledged'); });
  await page.route('**/src/services/echo.js*', route => route.fulfill({ contentType: 'application/javascript', body: 'const channel={listen(){return this},subscribed(){return this},error(){return this},stopListening(){return this}}; export default {connector:{},private(){return channel},leave(){}};' }));
  await page.route('**/api/**', route => {
    const url = new URL(route.request().url());
    const path = url.pathname;
    if (path === '/api/auth/me') return route.fulfill({ json: { id: 1, name: 'Maria Dela Cruz', role, presentation_profile: profile, offices, permissions: ['dashboard.view', 'tickets.view', 'tickets.details', 'reports.view', 'reports.export', ...(profile === 'STAFF' ? ['tickets.resolve'] : []), ...(profile === 'OFFICE' ? ['tickets.assign', 'arta.view'] : [])] } });
    if (path.startsWith('/api/reports/performance/')) {
      state.reportRequests.push(Object.fromEntries(url.searchParams));
      if (state.fail) return route.fulfill({ status: 500, json: { message: 'Temporarily unavailable' } });
      return route.fulfill({ json: { data: metrics } });
    }
    if (path === '/api/dashboard/ticket-summary' || path === '/api/reports/tickets') {
      state.summaryRequests++;
      return route.fulfill({ json: { data: { total: 12, open: 5, resolved: 4, closed: 2, cancelled: 1, by_status: { open: 3, in_progress: 2, resolved: 4, closed: 2, cancelled_by_client: 1 } } } });
    }
    if (path === '/api/reports/arta') return route.fulfill({ json: { data: { total_tracked: 12, on_track: 10, warning: 1, breached: 1 } } });
    if (path === '/api/reports/evaluations') return route.fulfill({ json: { data: { total: 6, completion_rate: 50, average_satisfaction: 4.5 } } });
    if (path === '/api/reports/offices' || path === '/api/offices') return route.fulfill({ json: { data: offices.map(office => ({ ...office, active: true, open_tickets_count: 5, staff_count: 2, services_count: 3 })) } });
    if (['/api/tickets', '/api/staff/tickets', '/api/office/tickets'].includes(path)) return route.fulfill({ json: { data: [{ id: 'ticket-1', title: 'Request for academic records', ticket_number: 'USM-001', status: url.searchParams.get('status') === 'resolved' ? 'resolved' : 'open', created_at: '2026-10-01T08:00:00Z' }] } });
    return route.fulfill({ json: { data: [] } });
  });
  return state;
}

for (const [role, profile, heading] of [['client', 'CLIENT', 'My request overview'], ['service_staff', 'STAFF', 'My work report'], ['office_admin', 'OFFICE', 'Office performance'], ['system_admin', 'SYSTEM', 'University service overview']]) {
  test(`${profile} reports and dashboard on phone and desktop`, async ({ page }, testInfo) => {
    test.setTimeout(90000);
    const state = await setup(page, role, profile);
    const errors = [];
    page.on('pageerror', error => { if (!error.message.includes('WebSocket closed without opened')) errors.push(error.message); });
    for (const width of [375, 1280]) {
      await page.setViewportSize({ width, height: 900 });
      await page.goto('/reports');
      await expect(page.getByRole('heading', { name: heading, exact: true })).toBeVisible();
      await expect(page.getByRole('heading', { name: 'Completion rate', exact: true })).toBeVisible();
      expect(await page.locator('main').evaluate(el => el.scrollWidth <= el.clientWidth + 1)).toBe(true);
      await page.screenshot({ path: testInfo.outputPath(`reports-${profile}-${width}.png`) });
      await page.goto('/dashboard');
      await expect(page.getByRole('link', { name: 'Review open tickets' })).toBeVisible();
      const before = state.summaryRequests;
      await page.getByRole('button', { name: 'Refresh dashboard' }).click();
      await expect.poll(() => state.summaryRequests).toBeGreaterThan(before);
      expect(await page.locator('main').evaluate(el => el.scrollWidth <= el.clientWidth + 1)).toBe(true);
      await page.screenshot({ path: testInfo.outputPath(`dashboard-${profile}-${width}.png`) });
    }
    expect(errors).toEqual([]);
  });
}

test('office assignment is automatic; missing assignment shows an explanation', async ({ page }) => {
  const state = await setup(page, 'office_admin', 'OFFICE', []);
  await page.goto('/reports');
  await expect(page.getByRole('heading', { name: 'No office assigned' })).toBeVisible();
  expect(state.reportRequests).toHaveLength(0);
});

test('applied filters and failed refresh keep the last report consistent', async ({ page }) => {
  const state = await setup(page, 'service_staff', 'STAFF');
  await page.goto('/reports');
  await expect(page.getByRole('heading', { name: 'Completion rate', exact: true })).toBeVisible();
  await page.getByRole('button', { name: 'All time', exact: true }).click();
  await page.getByRole('combobox', { name: 'Status', exact: true }).selectOption('resolved');
  await page.getByRole('button', { name: 'Apply filters', exact: true }).click();
  await expect.poll(() => state.reportRequests.at(-1)).toEqual({ status: 'resolved' });
  await expect(page.getByRole('button', { name: 'Refresh', exact: true })).toBeEnabled();
  state.fail = true;
  await page.getByRole('button', { name: 'Refresh', exact: true }).click();
  await expect(page.getByRole('alert')).toContainText('last successful report');
  await expect(page.getByRole('heading', { name: 'Completion rate', exact: true })).toBeVisible();
});
