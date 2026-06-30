import { test, expect } from '@playwright/test';

test('check console errors', async ({ page }) => {
  const errors = [];
  page.on('console', msg => {
    if (msg.type() === 'error') {
      errors.push(msg.text());
    }
  });
  page.on('pageerror', exception => {
    errors.push(exception.message);
  });

  await page.goto('http://localhost:5173/login');
  await page.waitForTimeout(2000);
  console.log('--- CONSOLE ERRORS ---');
  console.log(errors.join('\n'));
});
