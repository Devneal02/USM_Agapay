// playwright.config.js
//
// USM Agapay — Playwright config for visual / interaction / mobile smoke tests.
//
// - Boots the Vite dev server on port 5173 (auto-managed by Playwright).
// - Three projects: desktop Chromium, iPhone SE (375x667), Pixel 5 (393x851).
// - Mobile smoke tests live under `tests/mobile/`; visual tests under `tests/visual/`.

import { defineConfig, devices } from "@playwright/test";

const MOBILE_TIMEOUT = 45_000;

export default defineConfig({
  testDir: "./tests",
  testMatch: /.*\.spec\.js$/,
  fullyParallel: false,
  workers: 1,
  retries: 0,
  reporter: [["list"]],
  timeout: 30_000,
  expect: { timeout: 5_000 },
  use: {
    baseURL: "http://localhost:5173",
    headless: true,
    trace: "retain-on-failure",
  },
  projects: [
    {
      name: "chromium",
      use: { ...devices["Desktop Chrome"] },
    },
    {
      name: "Mobile iPhone SE",
      use: {
        ...devices["iPhone SE"],
        viewport: { width: 375, height: 667 },
        deviceScaleFactor: 2,
        isMobile: true,
        hasTouch: true,
      },
      timeout: MOBILE_TIMEOUT,
    },
    {
      name: "Mobile Pixel 5",
      use: {
        ...devices["Pixel 5"],
        viewport: { width: 393, height: 851 },
        deviceScaleFactor: 2.75,
        isMobile: true,
        hasTouch: true,
      },
      timeout: MOBILE_TIMEOUT,
    },
  ],
  webServer: {
    command: "npm run dev -- --port 5173 --strictPort",
    url: "http://localhost:5173",
    reuseExistingServer: !process.env.CI,
    timeout: 60_000,
    stdout: "ignore",
    stderr: "pipe",
  },
});
