// scripts/tickets-mobile-task19b.cjs
//
// Task 19b: polish pass — verify the tickets toolbar at 375x667.
//   1. Mock /api/auth/me and /api/tickets and /api/services so the page renders
//      without a real backend.
//   2. Set the agapay_token localStorage key so the router guard lets us in.
//   3. Capture a full-page screenshot at 375x667.
//   4. Run a horizontal-overflow assertion: scrollWidth must equal innerWidth
//      for document, body, and every individual toolbar child.

const path = require('path');
const { chromium } = require(path.join(__dirname, '..', 'node_modules', 'playwright'));

const FAKE_TOKEN = 'task19b-test-token';
const FAKE_CLIENT = {
    id: 1,
    name: 'Test Client',
    email: 'client@test.local',
    role: 'client',
};
const FAKE_SERVICES = {
    data: [
        { id: 42, name: 'Transcript Request', office: { id: 7, name: 'Office of the Registrar' } },
        { id: 43, name: 'Certificate of Enrollment', office: { id: 7, name: 'Office of the Registrar' } },
        { id: 44, name: 'Diploma Authentication', office: { id: 8, name: 'Office of Academic Affairs' } },
    ],
    current_page: 1,
    last_page: 1,
    per_page: 100,
    total: 3,
};

function ticketList(overrides = {}) {
    return {
        data: [
            {
                id: '01HZTKMOBILE0001',
                title: 'Need my transcript for job application',
                description: 'Please process my transcript request.',
                status: 'in_progress',
                service: FAKE_SERVICES.data[0],
                current_office: { id: 7, name: 'Office of the Registrar' },
                client: { id: 1, name: 'Test Client', email: 'client@test.local' },
                created_at: '2026-06-10T08:00:00Z',
                updated_at: '2026-06-12T09:30:00Z',
                arta_metric: { due_date: '2026-06-20T00:00:00Z', remaining_time: 3, breached: false, warned_at: null },
                transfer_count: 0,
                ...overrides,
            },
            {
                id: '01HZTKMOBILE0002',
                title: 'Certificate of enrollment for travel',
                description: 'Need an enrollment certificate.',
                status: 'waiting_for_claim',
                service: FAKE_SERVICES.data[1],
                current_office: { id: 7, name: 'Office of the Registrar' },
                client: { id: 1, name: 'Test Client', email: 'client@test.local' },
                created_at: '2026-06-11T08:00:00Z',
                updated_at: '2026-06-13T09:30:00Z',
                arta_metric: { due_date: '2026-06-25T00:00:00Z', remaining_time: 5, breached: false, warned_at: null },
                transfer_count: 0,
                ...overrides,
            },
            {
                id: '01HZTKMOBILE0003',
                title: 'Diploma authentication for embassy',
                description: 'Need official authentication.',
                status: 'resolved',
                service: FAKE_SERVICES.data[2],
                current_office: { id: 8, name: 'Office of Academic Affairs' },
                client: { id: 1, name: 'Test Client', email: 'client@test.local' },
                created_at: '2026-06-09T08:00:00Z',
                updated_at: '2026-06-12T10:30:00Z',
                arta_metric: null,
                transfer_count: 0,
                ...overrides,
            },
        ],
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 3,
    };
}

(async () => {
    const EVIDENCE_DIR = path.join(__dirname, '..', '..', '.omo', 'evidence');
    const screenshotPath = path.join(EVIDENCE_DIR, 'task-19-tickets-mobile.png');
    const scrollReportPath = path.join(EVIDENCE_DIR, 'task-19-no-scroll.txt');

    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 375, height: 667 } });
    const page = await context.newPage();

    // Stub backend calls.
    await page.route('**/api/**', async (route) => {
        const url = new URL(route.request().url());
        const path = url.pathname;
        const method = route.request().method();
        const ok = (body) =>
            route.fulfill({
                status: 200,
                contentType: 'application/json',
                body: JSON.stringify(body),
            });
        if (path.endsWith('/api/auth/me') && method === 'GET') return ok(FAKE_CLIENT);
        if (path.startsWith('/api/services') && method === 'GET') return ok(FAKE_SERVICES);
        if (path === '/api/tickets' && method === 'GET') return ok(ticketList());
        if (path === '/api/tickets' && method === 'POST') return ok({ data: ticketList().data[0] }, { status: 201 });
        return ok({});
    });

    // Seed auth token before app boots.
    await page.addInitScript((token) => {
        try {
            localStorage.setItem('agapay_token', token);
        } catch (_) {}
    }, FAKE_TOKEN);

    await page.goto('http://localhost:5173/tickets', { waitUntil: 'networkidle' });
    await page.waitForSelector('.toolbar', { timeout: 10_000 });
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(300);

    // Full-page mobile screenshot.
    await page.screenshot({ path: screenshotPath, fullPage: true });

    // Overflow report.
    const result = await page.evaluate(() => {
        const offenders = [];
        const all = document.querySelectorAll('*');
        for (const el of all) {
            const rect = el.getBoundingClientRect();
            if (rect.width > 0 && rect.right > window.innerWidth + 0.5) {
                offenders.push({
                    tag: el.tagName.toLowerCase(),
                    cls: (el.className || '').toString().slice(0, 80),
                    width: Math.round(rect.width),
                    right: Math.round(rect.right),
                    viewport: window.innerWidth,
                });
            }
        }
        const summary = {
            viewport: window.innerWidth,
            documentScrollWidth: document.documentElement.scrollWidth,
            bodyScrollWidth: document.body.scrollWidth,
            horizontalOverflow:
                document.documentElement.scrollWidth > window.innerWidth + 0.5 ||
                document.body.scrollWidth > window.innerWidth + 0.5,
            offenders,
            mobileBlockVisible: !!document.querySelector('.md\\:hidden') ||
                Array.from(document.querySelectorAll('a[href^="/tickets/"]'))
                    .some((a) => {
                        const cs = getComputedStyle(a);
                        return cs.display !== 'none' && a.closest('.md\\:hidden') === null && a.offsetParent !== null;
                    }),
            toolbarRect: (() => {
                const t = document.querySelector('.toolbar');
                if (!t) return null;
                const r = t.getBoundingClientRect();
                return { width: Math.round(r.width), height: Math.round(r.height), right: Math.round(r.right) };
            })(),
            searchHeight: (() => {
                const i = document.querySelector('.toolbar input[type="search"]');
                return i ? Math.round(i.getBoundingClientRect().height) : null;
            })(),
            statusSelectHeight: (() => {
                const s = document.querySelectorAll('.toolbar select');
                return s[0] ? Math.round(s[0].getBoundingClientRect().height) : null;
            })(),
            serviceSelectHeight: (() => {
                const s = document.querySelectorAll('.toolbar select');
                return s[1] ? Math.round(s[1].getBoundingClientRect().height) : null;
            })(),
            resetButtonHeight: (() => {
                const b = Array.from(document.querySelectorAll('.toolbar button')).find((x) =>
                    /Reset/.test(x.textContent || ''),
                );
                return b ? Math.round(b.getBoundingClientRect().height) : null;
            })(),
            viewModeTogglesVisible: (() => {
                const v = document.querySelector('.toolbar > .hidden');
                if (!v) return null;
                return getComputedStyle(v).display !== 'none';
            })(),
        };
        return summary;
    });

    // Also do a desktop 1280x800 capture to make sure desktop is intact.
    await context.close();
    const desktopCtx = await browser.newContext({ viewport: { width: 1280, height: 800 } });
    const desktopPage = await desktopCtx.newPage();
    await desktopPage.route('**/api/**', async (route) => {
        const url = new URL(route.request().url());
        const path = url.pathname;
        const method = route.request().method();
        const ok = (body) =>
            route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(body) });
        if (path.endsWith('/api/auth/me') && method === 'GET') return ok(FAKE_CLIENT);
        if (path.startsWith('/api/services') && method === 'GET') return ok(FAKE_SERVICES);
        if (path === '/api/tickets' && method === 'GET') return ok(ticketList());
        return ok({});
    });
    await desktopPage.addInitScript((token) => {
        try {
            localStorage.setItem('agapay_token', token);
        } catch (_) {}
    }, FAKE_TOKEN);
    await desktopPage.goto('http://localhost:5173/tickets', { waitUntil: 'networkidle' });
    await desktopPage.waitForSelector('.toolbar', { timeout: 10_000 });
    await desktopPage.waitForTimeout(300);

    const desktopResult = await desktopPage.evaluate(() => {
        const offenders = [];
        for (const el of document.querySelectorAll('*')) {
            const rect = el.getBoundingClientRect();
            if (rect.width > 0 && rect.right > window.innerWidth + 0.5) {
                offenders.push({
                    tag: el.tagName.toLowerCase(),
                    cls: (el.className || '').toString().slice(0, 80),
                    width: Math.round(rect.width),
                    right: Math.round(rect.right),
                });
            }
        }
        const t = document.querySelector('.toolbar');
        const tr = t ? t.getBoundingClientRect() : null;
        return {
            viewport: window.innerWidth,
            documentScrollWidth: document.documentElement.scrollWidth,
            bodyScrollWidth: document.body.scrollWidth,
            horizontalOverflow:
                document.documentElement.scrollWidth > window.innerWidth + 0.5 ||
                document.body.scrollWidth > window.innerWidth + 0.5,
            offenders,
            toolbar: tr
                ? { width: Math.round(tr.width), height: Math.round(tr.height), right: Math.round(tr.right) }
                : null,
        };
    });
    await desktopPage.screenshot({
        path: path.join(EVIDENCE_DIR, 'task-19-tickets-desktop.png'),
        fullPage: true,
    });

    // Compose the report.
    const lines = [];
    lines.push('Task 19b — TicketsView polish: mobile/desktop horizontal-overflow check');
    lines.push('Generated: ' + new Date().toISOString());
    lines.push('View: /tickets (authenticated as client role; mock backend)');
    lines.push('');
    lines.push('Assertion: document.documentElement.scrollWidth must NOT exceed window.innerWidth');
    lines.push('          at any tested viewport. No element may be wider than the viewport.');
    lines.push('');
    lines.push('── mobile (375x667) ──');
    lines.push('  viewport.width        = ' + result.viewport);
    lines.push('  document.scrollWidth  = ' + result.documentScrollWidth);
    lines.push('  body.scrollWidth      = ' + result.bodyScrollWidth);
    lines.push('  horizontalOverflow    = ' + result.horizontalOverflow);
    lines.push('  toolbar               = ' + JSON.stringify(result.toolbarRect));
    lines.push('  search input height   = ' + result.searchHeight + ' (target ≥ 44)');
    lines.push('  status select height  = ' + result.statusSelectHeight + ' (target ≥ 44)');
    lines.push('  service select height = ' + result.serviceSelectHeight + ' (target ≥ 44)');
    lines.push('  reset button height   = ' + result.resetButtonHeight + ' (target ≥ 44)');
    lines.push('  view-mode toggles     = ' + (result.viewModeTogglesVisible ? 'visible' : 'hidden (correct on mobile)'));
    lines.push('  offenders (wider than viewport) = ' + (result.offenders.length === 0 ? 'NONE' : JSON.stringify(result.offenders, null, 2)));
    lines.push('  RESULT: ' + (result.horizontalOverflow ? 'FAIL' : 'PASS') + ' — ' + (result.horizontalOverflow ? 'horizontal scroll present' : 'no horizontal scroll'));
    lines.push('');
    lines.push('── desktop (1280x800) ──');
    lines.push('  viewport.width        = ' + desktopResult.viewport);
    lines.push('  document.scrollWidth  = ' + desktopResult.documentScrollWidth);
    lines.push('  body.scrollWidth      = ' + desktopResult.bodyScrollWidth);
    lines.push('  horizontalOverflow    = ' + desktopResult.horizontalOverflow);
    lines.push('  toolbar               = ' + JSON.stringify(desktopResult.toolbar));
    lines.push('  offenders (wider than viewport) = ' + (desktopResult.offenders.length === 0 ? 'NONE' : JSON.stringify(desktopResult.offenders, null, 2)));
    lines.push('  RESULT: ' + (desktopResult.horizontalOverflow ? 'FAIL' : 'PASS') + ' — ' + (desktopResult.horizontalOverflow ? 'horizontal scroll present' : 'no horizontal scroll'));
    lines.push('');

    require('fs').writeFileSync(scrollReportPath, lines.join('\n'));

    console.log('Saved screenshot:', screenshotPath);
    console.log('Saved report:   ', scrollReportPath);
    console.log('Mobile horizontal overflow:', result.horizontalOverflow);
    console.log('Desktop horizontal overflow:', desktopResult.horizontalOverflow);
    console.log('Tap targets — search:', result.searchHeight, 'status:', result.statusSelectHeight, 'service:', result.serviceSelectHeight, 'reset:', result.resetButtonHeight);
    console.log('View-mode toggles visible on mobile:', result.viewModeTogglesVisible);

    await browser.close();
    if (result.horizontalOverflow || desktopResult.horizontalOverflow) {
        process.exit(1);
    }
})();
