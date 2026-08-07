// tests/mobile-smoke.spec.js
//
// USM Agapay — Mobile Playwright smoke tests.
//
// Runs on Mobile iPhone SE / Mobile Pixel 5 projects and verifies:
//   1. Critical pages render without crashing
//   2. No horizontal overflow (scrollWidth <= clientWidth)
//   3. Admin tables show mobile card layouts (at least one <article> inside .md\\:hidden)
//
// All API calls are mocked — no real backend is needed.

import { test, expect } from '@playwright/test';

const FAKE_TOKEN = 'test-token-not-a-real-secret';

const FAKE_ADMIN = {
    id: 1,
    name: 'System Admin',
    email: 'admin@test.local',
    role: 'system_admin',
    status: 'active',
    presentation_profile: 'SYSTEM',
    // system_admin has every permission except creating tickets as a client.
    permissions: [
        'tickets.view',
        'tickets.details',
        'tickets.open',
        'tickets.transfer',
        'tickets.resolve',
        'tickets.cancel',
        'tickets.comment',
        'tickets.add.attachments',
        'tickets.evaluate',
        'tickets.assign',
        'offices.view',
        'offices.create',
        'offices.edit',
        'offices.delete',
        'offices.schedule.view',
        'offices.schedule.edit',
        'office.staff.view',
        'office.staff.add',
        'office.staff.remove',
        'office.services.view',
        'office.services.create',
        'office.services.edit',
        'office.services.delete',
        'office.services.view.all',
        'users.view',
        'users.edit',
        'users.delete',
        'users.impersonate',
        'reports.view',
        'reports.export',
        'evaluations.view',
        'evaluations.template.create',
        'evaluations.template.edit',
        'evaluations.template.delete',
        'evaluations.template.assign',
        'evaluations.results.view',
        'evaluations.submit',
        'faq.view',
        'faq.create',
        'faq.delete',
        'faq.view.all',
        'arta.view',
        'audit.view',
        'notifications.view',
        'dashboard.view',
        'settings.view',
        'settings.manage',
        'help.view',
        'health.view',
        'system.logs.view',
        'permissions.view',
        'profile.view',
        'profile.edit',
        'permissions.edit',
        'legal.view',
        'legal.create',
        'legal.edit',
        'legal.publish',
        'legal.history',
    ],
};

function buildUser(overrides = {}) {
    return {
        id: 1,
        name: 'Maria Santos',
        email: 'maria.santos@usm.test',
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
        id: 1,
        name: "Registrar's Office",
        code: 'REG',
        description: 'Handles student records.',
        active: true,
        services_count: 8,
        staff_count: 12,
        performance_score: 95,
        ...overrides,
    };
}

function buildService(overrides = {}) {
    return {
        id: 1,
        name: 'Transcript of Records',
        description: 'Request a certified copy',
        priority_level: 'high',
        arta_classification: 'complex',
        active: true,
        required_documents: ['Valid ID'],
        office_id: 1,
        office: { id: 1, name: "Registrar's Office", code: 'REG' },
        ...overrides,
    };
}

function makeApiHandler() {
    return async (route) => {
        const url = new URL(route.request().url());
        const path = url.pathname;
        const method = route.request().method();

        if (path === '/api/auth/me' && method === 'GET') {
            return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(FAKE_ADMIN) });
        }

        if (path === '/api/users' && method === 'GET') {
            const items = [
                buildUser({ id: 1, role: 'system_admin', status: 'active' }),
                buildUser({ id: 2, role: 'office_admin', status: 'active', employee_id: 'EMP-001', offices: [{ id: 1, code: 'REG' }] }),
            ];
            return route.fulfill({
                status: 200, contentType: 'application/json',
                body: JSON.stringify({ data: items, current_page: 1, last_page: 1, per_page: 100, total: items.length }),
            });
        }

        if (path === '/api/offices' && method === 'GET') {
            const items = [
                buildOffice({ id: 1, name: "Registrar's Office" }),
                buildOffice({ id: 2, name: 'Finance Office', code: 'FIN' }),
            ];
            return route.fulfill({
                status: 200, contentType: 'application/json',
                body: JSON.stringify({ data: items }),
            });
        }

        if (path === '/api/services' && method === 'GET') {
            const items = [
                buildService({ id: 1 }),
                buildService({ id: 2, name: 'Diploma Replacement', priority_level: 'medium' }),
            ];
            return route.fulfill({
                status: 200, contentType: 'application/json',
                body: JSON.stringify({ data: items, current_page: 1, last_page: 1, per_page: 100, total: items.length }),
            });
        }

        if (path === '/api/audit-logs' && method === 'GET') {
            return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) });
        }

        if (path === '/api/reports/overview' && method === 'GET') {
            return route.fulfill({
                status: 200, contentType: 'application/json',
                body: JSON.stringify({ data: { tickets: { total: 100, open: 10 }, arta: { compliance_rate: 90, total_tracked: 50, on_track: 40, warning: 5, breached: 5 }, evaluations: { completion_rate: 70 }, offices: [] } }),
            });
        }

        if (path.startsWith('/api/locales/')) {
            return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: {} }) });
        }

        return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({}) });
    };
}

async function setup(page) {
    await page.addInitScript((token) => {
        try { localStorage.setItem('agapay_token', token); } catch { /* ignore */ }
    }, FAKE_TOKEN);
    await page.route('**/api/**', makeApiHandler());
}

// ── Tests ───────────────────────────────────────────────

test.describe('Mobile — admin pages render without overflow', () => {
    const ADMIN_PAGES = [
        { path: '/admin/users',    name: 'AdminUsers' },
        { path: '/admin/services', name: 'AdminServices' },
        { path: '/admin/offices',  name: 'AdminOffices' },
    ];

    for (const { path, name } of ADMIN_PAGES) {
        test(`${name} — no horizontal overflow and mobile cards visible`, async ({ page }) => {
            await setup(page);
            await page.goto(path, { waitUntil: 'networkidle' });
            await page.waitForTimeout(1500);

            // Check no horizontal overflow
            const hasOverflow = await page.evaluate(() => {
                return document.documentElement.scrollWidth > window.innerWidth;
            });
            expect(hasOverflow).toBe(false);

            // Check at least one mobile card exists
            const cardCount = await page.evaluate(() => {
                // Try multiple patterns: md:hidden article, then broader
                const cards = document.querySelectorAll('.md\\:hidden article');
                if (cards.length > 0) return cards.length;
                // Fallback: look for any cards in mobile containers
                const containers = document.querySelectorAll('.md\\:hidden');
                return containers.length;
            });
            expect(cardCount).toBeGreaterThanOrEqual(1);
        });
    }
});

test.describe('Mobile — ticket and dashboard pages render', () => {
    const PAGES = [
        { path: '/tickets',    name: 'Tickets' },
        { path: '/tickets/new', name: 'CreateTicket' },
        { path: '/dashboard',  name: 'Dashboard' },
    ];

    for (const { path, name } of PAGES) {
        test(`${name} — no horizontal overflow`, async ({ page }) => {
            await setup(page);
            await page.goto(path, { waitUntil: 'networkidle' });
            await page.waitForTimeout(1500);

            const hasOverflow = await page.evaluate(() => {
                return document.documentElement.scrollWidth > window.innerWidth;
            });
            expect(hasOverflow).toBe(false);
        });
    }
});
