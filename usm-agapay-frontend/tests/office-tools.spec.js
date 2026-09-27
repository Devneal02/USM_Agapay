import { test, expect } from '@playwright/test';

for (const role of ['client', 'system_admin']) {
  for (const assigned of [true, false]) {
    test(`${role}: office tools are visible and usable ${assigned ? 'with' : 'without'} assignment`, async ({ page }) => {
      const offices = [{ id: 1, name: 'Registrar', active: true }, { id: 2, name: 'Finance', active: true }];
      const calls = [];
      const errors = [];
      page.on("pageerror", error => { if (!error.message.startsWith("WebSocket closed")) errors.push(error.message); });
      await page.addInitScript(() => localStorage.setItem('agapay_token', 'office-tools-test'));
      await page.route('**/api/**', async route => {
        const url = new URL(route.request().url());
        calls.push(url.pathname + url.search);
        if (url.pathname === '/api/auth/me') return route.fulfill({ json: {
          id: 1, name: 'Office tester', role, status: 'active', presentation_profile: role === 'client' ? 'CLIENT' : 'SYSTEM',
          offices: assigned ? [offices[0]] : [],
          permissions: ['offices.schedule.view', 'offices.schedule.edit', 'office.staff.view', 'office.staff.add', 'office.services.view', 'office.services.create'],
        } });
        if (url.pathname === '/api/office-context') return route.fulfill({ json: { data: offices } });
        if (url.pathname === '/api/services') return route.fulfill({ json: { data: [{ id: 4, name: 'Inactive service', active: false, arta_classification: 'simple', priority_level: 'low' }] } });
        return route.fulfill({ json: { data: [] } });
      });
      for (const section of ['schedules', 'staff', 'services']) {
        await page.goto(`/office/${section}`);
        await expect(page.getByRole('region', { name: 'Office assignment' })).toBeVisible();
        await expect(page.getByText('You are not assigned to any office.', { exact: false })).toHaveCount(assigned ? 0 : 1);
        for (const linkSection of ['schedules', 'staff', 'services']) {
          await expect(page.getByRole("navigation").getByRole("button", { name: linkSection[0].toUpperCase() + linkSection.slice(1), exact: true })).toBeVisible();
        }
        await expect(page.getByRole('combobox', { name: 'Office', exact: true })).toHaveCount(0);
        await expect(page.getByText('Unable to load offices.', { exact: false })).toHaveCount(0);
        const action = page.getByRole('button', { name: section === 'schedules' ? 'Save Schedule' : section === 'staff' ? 'Add Staff' : 'Add Service', exact: true });
        if (assigned) {
          await expect(page.getByRole('region', { name: 'Office assignment' })).toContainText('Registrar');
          await expect.poll(() => calls.some(path => section === 'services'
            ? path.startsWith('/api/services?') && path.includes('office_id=1') && path.includes('manage=true')
            : path === `/api/offices/1/${section}`)).toBeTruthy();
          await expect(action).toBeEnabled();
        } else await expect(action).toBeDisabled();
      }
      // An old bookmark must not switch the user's assigned office.
      await page.goto('/office/2/services');
      await expect(page.getByRole('region', { name: 'Office assignment' })).toBeVisible();
      expect(calls.some(path => path.includes('office_id=2') || path.startsWith('/api/offices/2/'))).toBeFalsy();
      expect(calls.some(path => path === '/api/offices' || path === '/api/office-context')).toBeFalsy();
      if (!assigned) expect(calls.some(path => path.startsWith('/api/services?') || path.startsWith('/api/offices/'))).toBeFalsy();
      expect(errors).toEqual([]);
    });
  }
}
