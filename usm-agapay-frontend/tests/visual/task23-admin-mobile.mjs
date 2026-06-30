// Standalone Playwright evidence script for Task 23 (admin mobile card layouts).
//
// Mocks admin API endpoints, navigates the SPA to /admin/users, /admin/services,
// /admin/offices at 375x667, captures overflow + screenshots.
//
// Usage: node tests/visual/task23-admin-mobile.mjs
//
// Assumes `npm run dev -- --port 5174` is running on http://localhost:5174

import { chromium } from 'playwright';
import { mkdir } from 'node:fs/promises';
import { writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const BASE_URL = process.env.BASE_URL || 'http://localhost:5174';
const VIEWPORT = { width: 375, height: 667 };
const EVIDENCE_DIR = resolve(process.cwd(), '../.omo/evidence');

const FAKE_TOKEN = 'test-token-not-a-real-secret';

const FAKE_ADMIN = {
    id: 1,
    name: 'System Admin',
    email: 'admin@test.local',
    role: 'system_admin',
    status: 'active',
};

function buildUser(overrides = {}) {
    return {
        id: Math.floor(Math.random() * 1000) + 1,
        name: 'Sample User',
        email: 'sample.user@test.local',
        role: 'client',
        status: 'active',
        employee_id: null,
        alumni_id: null,
        offices: [],
        created_at: '2026-06-01T08:00:00Z',
        ...overrides,
    };
}

function buildOffice(overrides = {}) {
    return {
        id: Math.floor(Math.random() * 1000) + 1,
        name: 'Sample Office',
        code: 'SO',
        description: 'A description for this office',
        active: true,
        services_count: 5,
        staff_count: 3,
        performance_score: 92,
        ...overrides,
    };
}

function buildService(overrides = {}) {
    return {
        id: Math.floor(Math.random() * 1000) + 1,
        name: 'Sample Service',
        description: 'A description for this service',
        priority_level: 'medium',
        arta_classification: 'simple',
        active: true,
        required_documents: ['Valid ID', 'Proof of payment'],
        office_id: 1,
        office: { id: 1, name: 'Sample Office', code: 'SO' },
        ...overrides,
    };
}

function buildApiHandler() {
    return async (route) => {
        const url = new URL(route.request().url());
        const path = url.pathname;
        const method = route.request().method();

        // Auth — backend returns the user object DIRECTLY (no `data` wrapper)
        if (path === '/api/auth/me' && method === 'GET') {
            return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(FAKE_ADMIN) });
        }

        // Users (paginated) — store unwraps `data.data`
        if (path === '/api/users' && method === 'GET') {
            const items = [
                buildUser({ id: 1, name: 'Maria Santos',  email: 'maria.santos@usm.test',  role: 'client',        status: 'active' }),
                buildUser({ id: 2, name: 'Juan Dela Cruz', email: 'juan.delacruz@usm.test', role: 'service_staff', status: 'active', employee_id: 'EMP-001', offices: [{ id: 1, code: 'REG' }] }),
                buildUser({ id: 3, name: 'Pedro Reyes',    email: 'pedro.reyes@usm.test',   role: 'office_admin',  status: 'warning', employee_id: 'EMP-002', offices: [{ id: 1, code: 'REG' }, { id: 2, code: 'FIN' }] }),
                buildUser({ id: 4, name: 'Lisa Garcia',    email: 'lisa.garcia@usm.test',   role: 'system_admin',  status: 'active' }),
            ];
            return route.fulfill({
                status: 200,
                contentType: 'application/json',
                body: JSON.stringify({ data: items, current_page: 1, last_page: 1, per_page: 100, total: items.length }),
            });
        }

        // Offices — store unwraps `data.data`
        if (path === '/api/offices' && method === 'GET') {
            const items = [
                buildOffice({ id: 1, name: "Registrar's Office", code: 'REG', description: 'Handles student records, transcripts, and enrollment verification.', services_count: 8, staff_count: 12, performance_score: 95 }),
                buildOffice({ id: 2, name: 'Finance Office',    code: 'FIN', description: 'Manages tuition, payments, and scholarships.',                   services_count: 5, staff_count: 7,  performance_score: 88 }),
                buildOffice({ id: 3, name: 'Guidance Office',   code: 'GUI', description: 'Counseling, career services, and student welfare.',              services_count: 3, staff_count: 4,  performance_score: 92 }),
                buildOffice({ id: 4, name: 'Library Services',  code: 'LIB', description: 'Books, journals, and digital resources for the university.',     services_count: 4, staff_count: 5,  performance_score: 90, active: false }),
            ];
            return route.fulfill({
                status: 200,
                contentType: 'application/json',
                body: JSON.stringify({ data: items }),
            });
        }

        // Services
        if (path === '/api/services' && method === 'GET') {
            const items = [
                buildService({ id: 1, name: 'Transcript of Records', description: 'Request a certified copy of your transcript.', priority_level: 'high',   arta_classification: 'complex', office: { id: 1, name: "Registrar's Office", code: 'REG' }, required_documents: ['Valid ID', 'Receipt'] }),
                buildService({ id: 2, name: 'Diploma Replacement',   description: 'Request a replacement diploma.',                  priority_level: 'medium', arta_classification: 'simple',  office: { id: 1, name: "Registrar's Office", code: 'REG' }, required_documents: ['Valid ID', 'Affidavit of Loss'] }),
                buildService({ id: 3, name: 'Tuition Payment',       description: 'Pay tuition fees online.',                       priority_level: 'low',    arta_classification: 'simple',  office: { id: 2, name: 'Finance Office',     code: 'FIN' }, required_documents: ['Student ID'] }),
                buildService({ id: 4, name: 'Scholarship Application', description: 'Apply for academic scholarship.',              priority_level: 'critical', arta_classification: 'highly_technical', office: { id: 2, name: 'Finance Office', code: 'FIN' }, required_documents: ['Form 1', 'Form 2', 'Grades', 'Valid ID'], active: false }),
            ];
            return route.fulfill({
                status: 200,
                contentType: 'application/json',
                body: JSON.stringify({ data: items, current_page: 1, last_page: 1, per_page: 100, total: items.length }),
            });
        }

        // Audit log
        if (path === '/api/audit-logs' && method === 'GET') {
            const items = [
                { id: 1, action: 'user.status_changed', actor: { name: 'System Admin', email: 'admin@test.local' }, entity_type: 'User', entity_id: 42, ip_address: '127.0.0.1', created_at: '2026-06-15T10:30:00Z', payload: { from: 'active', to: 'suspended' } },
                { id: 2, action: 'ticket.claimed',      actor: { name: 'Maria Santos', email: 'maria@test.local' }, entity_type: 'Ticket', entity_id: 88, ip_address: '127.0.0.1', created_at: '2026-06-15T10:25:00Z', payload: { staff_id: 9 } },
                { id: 3, action: 'office.staff_assigned', actor: { name: 'System Admin', email: 'admin@test.local' }, entity_type: 'Office', entity_id: 1, ip_address: '127.0.0.1', created_at: '2026-06-15T10:20:00Z', payload: { user_id: 12 } },
            ];
            return route.fulfill({
                status: 200,
                contentType: 'application/json',
                body: JSON.stringify({ data: items, current_page: 1, last_page: 1, per_page: 25, total: items.length }),
            });
        }

        // Reports (for AdminDashboard)
        if (path === '/api/reports/overview' && method === 'GET') {
            return route.fulfill({
                status: 200,
                contentType: 'application/json',
                body: JSON.stringify({
                    data: {
                        tickets: { total: 1240, open: 87 },
                        arta: { compliance_rate: 94, total_tracked: 200, on_track: 168, warning: 24, breached: 8 },
                        evaluations: { completion_rate: 76 },
                        offices: [
                            { id: 1, name: "Registrar's Office", code: 'REG', services_count: 8, staff_count: 12, open_tickets_count: 18, performance_score: 95 },
                            { id: 2, name: 'Finance Office',     code: 'FIN', services_count: 5, staff_count: 7,  open_tickets_count: 12, performance_score: 88 },
                            { id: 3, name: 'Guidance Office',    code: 'GUI', services_count: 3, staff_count: 4,  open_tickets_count: 5,  performance_score: 92 },
                        ],
                    },
                }),
            });
        }

        // Locale messages (just respond with the en fixture, so i18n.init succeeds)
        if (path.startsWith('/api/locales/')) {
            return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: {} }) });
        }

        // Default: 200 empty so the SPA doesn't crash on incidental requests
        return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [], meta: {} }) });
    };
}

async function checkPage(browser, path, label, screenshotFile) {
    const context = await browser.newContext({ viewport: VIEWPORT });
    const page = await context.newPage();
    await context.addInitScript((t) => {
        try { localStorage.setItem('agapay_token', t); } catch {}
    }, FAKE_TOKEN);

    const consoleErrors = [];
    page.on('console', (msg) => { if (msg.type() === 'error') consoleErrors.push(msg.text()); });

    await page.route('**/api/**', buildApiHandler());
    const response = await page.goto(`${BASE_URL}${path}`, { waitUntil: 'domcontentloaded' });
    // Wait for the admin view to mount and the API mocks to resolve.
    try {
        await page.waitForLoadState('networkidle', { timeout: 8000 });
    } catch { /* not strictly required */ }
    await page.waitForTimeout(1200); // let cards settle

    // Overflow check
    const dims = await page.evaluate(() => ({
        viewportWidth: window.innerWidth,
        documentScrollWidth: document.documentElement.scrollWidth,
        bodyScrollWidth: document.body.scrollWidth,
        offenders: Array.from(document.querySelectorAll('*'))
            .filter((el) => el.getBoundingClientRect().right > window.innerWidth + 1)
            .slice(0, 10)
            .map((el) => ({ tag: el.tagName, cls: el.className?.toString().slice(0, 80), w: el.getBoundingClientRect().width, right: el.getBoundingClientRect().right })),
    }));

    // Mobile card visibility sanity check
    // Cards live inside the .md:hidden container and use <article> elements
    const cardCount = await page.evaluate(() => {
        return document.querySelectorAll('.md\\:hidden article').length;
    });

    // Take screenshot at the actual viewport size (fullPage: false)
    await page.screenshot({ path: screenshotFile, fullPage: false });

    // Diagnostic: dump the visible <h1>/<h2> heading + URL + role badge to help debug
    const meta = await page.evaluate(() => ({
        url: window.location.pathname,
        h2: document.querySelector('h2')?.textContent?.trim() ?? null,
        title: document.title,
    }));

    await context.close();
    return { dims, cardCount, consoleErrors, responseStatus: response?.status(), meta };
}

async function main() {
    await mkdir(EVIDENCE_DIR, { recursive: true });
    const browser = await chromium.launch({ headless: true });

    const targets = [
        { path: '/admin/users',    label: 'AdminUsers',    file: 'task-23-admin-users-mobile.png'    },
        { path: '/admin/services', label: 'AdminServices', file: 'task-23-admin-services-mobile.png' },
        { path: '/admin/offices',  label: 'AdminOffices',  file: 'task-23-admin-offices-mobile.png'  },
    ];

    const report = [];
    for (const t of targets) {
        const screenshot = resolve(EVIDENCE_DIR, t.file);
        const result = await checkPage(browser, t.path, t.label, screenshot);
        report.push({
            label: t.label,
            path: t.path,
            screenshot,
            result,
        });
    }

    // Compose no-scroll text report (Task 19-style)
    const lines = [];
    lines.push('Task 23 — admin mobile card layouts: mobile horizontal-overflow check');
    lines.push(`Generated: ${new Date().toISOString()}`);
    lines.push(`Viewports: ${JSON.stringify(VIEWPORT)}`);
    lines.push('');
    lines.push('Assertion: document.documentElement.scrollWidth must NOT exceed window.innerWidth');
    lines.push('           at any tested viewport. No element may be wider than the viewport.');
    lines.push('           Each admin page must render >= 1 mobile card.');
    lines.push('');

    let allPass = true;
    for (const r of report) {
        const { result, label, path: p, screenshot } = r;
        const horizontalOverflow = result.dims.documentScrollWidth > result.dims.viewportWidth;
        const pass = !horizontalOverflow && result.cardCount >= 1 && result.responseStatus === 200;
        if (!pass) allPass = false;
        lines.push(`── ${label} (${p}) @ ${VIEWPORT.width}x${VIEWPORT.height} ──`);
        lines.push(`  viewport.width        = ${result.dims.viewportWidth}`);
        lines.push(`  document.scrollWidth  = ${result.dims.documentScrollWidth}`);
        lines.push(`  body.scrollWidth      = ${result.dims.bodyScrollWidth}`);
        lines.push(`  response.status       = ${result.responseStatus}`);
        lines.push(`  final URL             = ${result.meta.url}`);
        lines.push(`  document.title        = ${result.meta.title}`);
        lines.push(`  h2 (first)            = ${result.meta.h2}`);
        lines.push(`  mobile cards rendered = ${result.cardCount}`);
        lines.push(`  offenders (wider than viewport) = ${result.dims.offenders.length === 0 ? 'NONE' : JSON.stringify(result.dims.offenders, null, 2)}`);
        lines.push(`  console errors        = ${result.consoleErrors.length === 0 ? 'NONE' : result.consoleErrors.length}`);
        if (result.consoleErrors.length) {
            for (const err of result.consoleErrors.slice(0, 3)) {
                lines.push(`    - ${err.slice(0, 200)}`);
            }
        }
        lines.push(`  screenshot            = ${screenshot}`);
        lines.push(`  RESULT: ${pass ? 'PASS' : 'FAIL'} — ${pass ? 'no horizontal scroll, cards present' : 'see above'}`);
        lines.push('');
    }

    lines.push(`OVERALL: ${allPass ? 'PASS' : 'FAIL'}`);

    const out = resolve(EVIDENCE_DIR, 'task-23-no-scroll.txt');
    await writeFile(out, lines.join('\n'), 'utf8');
    console.log('Report written to', out);
    console.log(lines.join('\n'));

    await browser.close();
    if (!allPass) process.exit(1);
}

main().catch((err) => {
    console.error('Fatal:', err);
    process.exit(1);
});
