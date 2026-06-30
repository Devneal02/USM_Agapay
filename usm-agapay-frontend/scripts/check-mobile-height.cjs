const { chromium } = require('playwright');
(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 375, height: 667 } });
  const page = await ctx.newPage();
  await page.addInitScript(() => { try { localStorage.setItem('agapay_token', 'test-token'); } catch {} });
  await page.route('**/api/**', async (route) => {
    const url = new URL(route.request().url());
    if (url.pathname.endsWith('/api/auth/me')) return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ id: 1, name: 'Maria Santos', email: 'maria@test.local', role: 'client' }) });
    if (url.pathname.startsWith('/api/services')) return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [{ id: 1, name: 'Service' }], current_page: 1, last_page: 1, per_page: 20, total: 1 }) });
    if (url.pathname === '/api/tickets') return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [
      { id: '01HZTKMOBILE0001', title: 'Need my transcript for job application', status: 'in_progress', service: { id: 42, name: 'Transcript Request' }, current_office: { id: 7, name: 'Office of the Registrar' }, client: { id: 1, name: 'Maria Santos' }, created_at: '2026-06-10T08:00:00Z', updated_at: '2026-06-12T09:30:00Z' },
      { id: '01HZTKMOBILE0002', title: 'Library card renewal', status: 'open', service: { id: 43, name: 'Library Services' }, current_office: { id: 8, name: 'University Library' }, client: { id: 1, name: 'Maria Santos' }, created_at: '2026-06-11T08:00:00Z', updated_at: '2026-06-12T10:00:00Z' },
      { id: '01HZTKMOBILE0003', title: 'Request for certification of enrollment', status: 'waiting_for_claim', service: { id: 44, name: 'Certification Services' }, current_office: { id: 7, name: 'Office of the Registrar' }, client: { id: 1, name: 'Maria Santos' }, created_at: '2026-06-09T08:00:00Z', updated_at: '2026-06-12T11:00:00Z' },
    ], current_page: 1, last_page: 1, per_page: 15, total: 3 }) });
    return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({}) });
  });
  await page.goto('http://localhost:5173/tickets', { waitUntil: 'networkidle' });
  await page.waitForTimeout(500);
  const data = await page.evaluate(() => {
    const doc = document.documentElement;
    const body = document.body;
    const mobileBlock = document.querySelector('div.md\\:hidden.space-y-3');
    return {
      docScrollHeight: doc.scrollHeight,
      docClientHeight: doc.clientHeight,
      bodyScrollHeight: body.scrollHeight,
      bodyClientHeight: body.clientHeight,
      innerHeight: window.innerHeight,
      mobileBlockHeight: mobileBlock ? mobileBlock.getBoundingClientRect().height : null,
      mobileBlockScrollHeight: mobileBlock ? mobileBlock.scrollHeight : null,
      mobileBlockChildren: mobileBlock ? mobileBlock.children.length : 0,
      overflow: getComputedStyle(doc).overflow,
      bodyOverflow: getComputedStyle(body).overflow,
      htmlOverflow: getComputedStyle(document.documentElement).overflow,
    };
  });
  console.log(JSON.stringify(data, null, 2));
  await page.screenshot({ path: '/tmp/mobile-fullpage-test.png', fullPage: true });
  const fs = require('fs');
  const stat = fs.statSync('/tmp/mobile-fullpage-test.png');
  console.log('screenshot size:', stat.size, 'bytes');
  await browser.close();
})();
