import { test, expect } from '@playwright/test';

async function setup(page, { rejectTarget = false, stale = false } = {}) {
  const admin = { id: 1, name: 'Administrator', role: 'system_admin', presentation_profile: 'SYSTEM', permissions: ['dashboard.view', 'users.view', 'users.impersonate'], offices: [], impersonator: null };
  const target = { id: 2, name: 'Target user', role: 'client', presentation_profile: 'CLIENT', permissions: [], offices: [], impersonator: { id: 1, name: 'Administrator' } };
  await page.addInitScript(({ stale }) => {
    if (sessionStorage.getItem('impersonation-test-initialized')) return;
    sessionStorage.setItem('impersonation-test-initialized', '1');
    localStorage.setItem('agapay_token', 'admin-token');
    if (stale) {
      localStorage.setItem('agapay_admin_token', 'old-admin-token');
      localStorage.setItem('agapay_impersonator', JSON.stringify({ id: 99, name: 'Old session' }));
    }
  }, { stale });
  await page.route('**/api/**', async route => {
    const path = new URL(route.request().url()).pathname;
    const token = route.request().headers().authorization;
    if (path === '/api/auth/me') {
      if (token === 'Bearer target-token' && rejectTarget) return route.fulfill({ status: 401, json: { message: 'Session rejected' } });
      return route.fulfill({ json: token === 'Bearer target-token' ? target : admin });
    }
    if (path.endsWith('/impersonate')) return route.fulfill({ json: { token: 'target-token', user: target, impersonator: target.impersonator } });
    if (path === '/api/auth/token') return route.fulfill({ json: { token: 'new-admin-token', user: admin } });
    if (path === '/api/test-expired') return route.fulfill({ status: 401, json: {} });
    if (path === '/api/auth/impersonation/stop') return route.fulfill({ json: {} });
    return route.fulfill({ json: { data: [] } });
  });
  await page.goto('/admin/users');
  await expect(page.getByRole('heading', { name: 'Users', exact: true })).toBeVisible();
}

test('verified impersonation without page permissions stays signed in and can stop after reload', async ({ page }) => {
  await setup(page);
  await page.evaluate(async () => {
    const auth = (await import('/src/stores/auth.js')).useAuthStore();
    await auth.startImpersonation(2);
    await document.querySelector('#app').__vue_app__.config.globalProperties.$router.push(auth.safeHome());
  });
  await expect(page).toHaveURL(/\/no-access$/);
  await expect(page.getByRole('heading', { name: 'No pages available' })).toBeVisible();
  await page.reload();
  await expect(page.getByRole('button', { name: 'Stop Impersonating', exact: true })).toBeVisible();
  await page.getByRole('button', { name: 'Stop Impersonating', exact: true }).click();
  await expect(page).toHaveURL(/\/admin\/users$/);
  await expect(page.getByRole('button', { name: 'Stop Impersonating', exact: true })).toHaveCount(0);
});

test('a rejected target token does not replace the administrator session', async ({ page }) => {
  await setup(page, { rejectTarget: true });
  const state = await page.evaluate(async () => {
    const auth = (await import('/src/stores/auth.js')).useAuthStore();
    try { await auth.startImpersonation(2); } catch {}
    return { token: auth.token, user: auth.user.id, impersonating: auth.isImpersonating };
  });
  expect(state).toEqual({ token: 'admin-token', user: 1, impersonating: false });
  await expect(page).toHaveURL(/\/admin\/users$/);
});

test('normal login and profile hydration clear stale impersonation metadata', async ({ page }) => {
  await setup(page, { stale: true });
  expect(await page.evaluate(() => localStorage.getItem('agapay_impersonator'))).toBeNull();
  const state = await page.evaluate(async () => {
    const auth = (await import('/src/stores/auth.js')).useAuthStore();
    await auth.startImpersonation(2);
    await auth.loginWithGoogle('test-code');
    return { impersonating: auth.isImpersonating, saved: localStorage.getItem('agapay_admin_token'), metadata: localStorage.getItem('agapay_impersonator') };
  });
  expect(state).toEqual({ impersonating: false, saved: null, metadata: null });
});

test('current impersonation 401 clears all session state; stale-token 401 does not', async ({ page }) => {
  await setup(page);
  const state = await page.evaluate(async () => {
    const auth = (await import('/src/stores/auth.js')).useAuthStore();
    const api = (await import('/src/services/api.js')).default;
    await auth.startImpersonation(2);
    try { await api.get('/test-expired', { authToken: 'admin-token' }); } catch {}
    return { token: auth.token, impersonating: auth.isImpersonating };
  });
  expect(state).toEqual({ token: 'target-token', impersonating: true });
  await page.evaluate(async () => {
    const api = (await import('/src/services/api.js')).default;
    await api.get('/test-expired').catch(() => {});
  });
  await expect(page).toHaveURL(/\/login$/);
  expect(await page.evaluate(() => ['agapay_token', 'agapay_admin_token', 'agapay_impersonator'].map(key => localStorage.getItem(key)))).toEqual([null, null, null]);
});
