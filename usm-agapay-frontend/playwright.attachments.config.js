import { defineConfig } from '@playwright/test';

// These tests build and serve the actual preview components, without Vite's dev server.
export default defineConfig({
  testDir: './tests',
  testMatch: 'attachment-preview.spec.js',
  workers: 1,
  timeout: 60000,
  expect: { timeout: 15000 },
  use: { browserName: 'chromium', headless: true, trace: 'retain-on-failure' },
});
