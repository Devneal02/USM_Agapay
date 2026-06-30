// scripts/_debug-preview.mjs
import { chromium } from 'playwright';

const browser = await chromium.launch();
const ctx = await browser.newContext();
const page = await ctx.newPage();

const consoleMsgs = [];
page.on('console', (msg) => consoleMsgs.push(`[${msg.type()}] ${msg.text()}`));
page.on('pageerror', (err) => consoleMsgs.push(`[pageerror] ${err.message}\n${err.stack}`));

await page.setViewportSize({ width: 375, height: 720 });
await page.goto('http://localhost:5173/data-table-preview.html');
await page.waitForLoadState('networkidle');
await page.waitForTimeout(2000);

console.log('--- HTML body ---');
console.log(await page.content());
console.log('--- console ---');
consoleMsgs.forEach((m) => console.log(m));
await browser.close();
