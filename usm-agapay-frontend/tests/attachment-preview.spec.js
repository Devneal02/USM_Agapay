import { test, expect } from '@playwright/test';
import { build } from 'vite';
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { resolve, extname, sep } from 'node:path';
import JSZip from 'jszip';

let server, baseURL, fixtures, policy;

function pdfFixture() {
  const stream = 'BT /F1 20 Tf 20 150 Td (Attachment preview regression) Tj ET';
  const objects = [
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 400 200] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    `<< /Length ${stream.length} >>\nstream\n${stream}\nendstream`,
  ];
  let pdf = '%PDF-1.4\n';
  const offsets = [0];
  objects.forEach((object, i) => { offsets.push(pdf.length); pdf += `${i + 1} 0 obj\n${object}\nendobj\n`; });
  const xref = pdf.length;
  pdf += `xref\n0 6\n0000000000 65535 f \n${offsets.slice(1).map(n => `${String(n).padStart(10, '0')} 00000 n \n`).join('')}trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF`;
  return Buffer.from(pdf);
}

test.beforeAll(async () => {
  const proxy = await readFile('../usm-agapay-deploy/proxy/nginx.conf', 'utf8');
  policy = proxy.match(/add_header Content-Security-Policy "([^"]+)" always/)[1];
  const nginx = await readFile('nginx.conf', 'utf8');
  // Model the MIME response of the explicit nginx .mjs location. A missing
  // mapping reproduces the production module-worker rejection in the browser.
  const moduleMime = nginx.match(/types\s*\{\s*([^;\s]+)\s+mjs;/)?.[1] || 'application/octet-stream';
  const output = resolve('test-results/attachment-preview-build');
  await build({ logLevel: 'error', define: { 'import.meta.env.VITE_API_URL': JSON.stringify('/api') }, build: {
    outDir: output, emptyOutDir: true,
    rollupOptions: { input: resolve('tests/helpers/attachment-preview.html') },
  } });
  const zip = new JSZip();
  zip.file('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
  zip.file('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
  zip.file('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Attachment preview regression</w:t></w:r></w:p><w:sectPr><w:pgSz w:w="12240" w:h="15840"/></w:sectPr></w:body></w:document>');
  fixtures = {
    pdf: { body: pdfFixture(), mime: 'application/pdf' },
    docx: { body: await zip.generateAsync({ type: 'nodebuffer' }), mime: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' },
    png: { body: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', 'base64'), mime: 'image/png' },
  };
  server = createServer(async (req, res) => {
    const url = new URL(req.url, 'http://localhost');
    const path = resolve(output, `.${url.pathname}`);
    if (!path.startsWith(output + sep)) { res.writeHead(403).end(); return; }
    try {
      const body = await readFile(path);
      const mime = { '.html': 'text/html', '.js': 'text/javascript', '.mjs': moduleMime, '.css': 'text/css' }[extname(path)] || 'application/octet-stream';
      res.writeHead(200, { 'Content-Type': mime, 'X-Content-Type-Options': 'nosniff', 'Content-Security-Policy': policy }).end(body);
    } catch { res.writeHead(404).end(); }
  });
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  baseURL = `http://127.0.0.1:${server.address().port}/tests/helpers/attachment-preview.html`;
});

test.afterAll(async () => { if (server) await new Promise(resolve => server.close(resolve)); });

for (const kind of ['pdf', 'docx', 'png']) {
  for (const discussion of [false, true]) {
    test(`${kind} preview in ${discussion ? 'ticket discussion' : 'ticket creation'} under production CSP`, async ({ page }, testInfo) => {
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
      await page.addInitScript(() => {
        localStorage.setItem('agapay_token', 'preview-test');
        window.previewViolations = [];
        document.addEventListener('securitypolicyviolation', e => window.previewViolations.push(`${e.effectiveDirective}: ${e.blockedURI}`));
      });
      let downloads = 0;
      await page.route('**/api/**', route => {
        if (route.request().url().endsWith('/tickets/preview-ticket/attachments/1/download')) {
          expect(route.request().headers().authorization).toBe('Bearer preview-test');
          downloads++;
          return route.fulfill({ body: fixtures[kind].body, contentType: fixtures[kind].mime });
        }
        return route.fulfill({ json: { data: [] } });
      });
      await page.goto(`${baseURL}?kind=${kind}${discussion ? '&discussion' : ''}`);
      if (!discussion) await page.locator('input[type=file]').setInputFiles({ name: `preview.${kind}`, mimeType: fixtures[kind].mime, buffer: fixtures[kind].body });
      const thumbnail = page.locator('main img').last();
      await expect(thumbnail).toBeVisible();
      await expect.poll(() => thumbnail.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
      if (discussion) {
        expect(downloads).toBe(1);
        // SecureImage deliberately lets its wrapper handle pointer events.
        await thumbnail.locator('..').click();
        if (kind === 'pdf') await expect(page.locator('object[type="application/pdf"]')).toHaveAttribute('data', /^blob:/);
        if (kind === 'docx') await expect(page.locator('section.docx')).toContainText('Attachment preview regression');
        await expect(page.getByRole('button', { name: 'Close', exact: true })).toBeVisible();
      }
      await page.screenshot({ path: testInfo.outputPath(`${discussion ? 'discussion' : 'creation'}-${kind}.png`) });
      expect(await page.evaluate(() => window.previewViolations)).toEqual([]);
      expect(errors).toEqual([]);
    });
  }
}

test('the previous connect-src policy reproduces the discussion fetch failure', async ({ page }) => {
  await page.addInitScript(() => {
    window.blockedPreview = [];
    document.addEventListener('securitypolicyviolation', e => {
      if (e.blockedURI.startsWith('blob')) window.blockedPreview.push(e.effectiveDirective);
    });
  });
  const previous = policy.replace(/connect-src ([^;]*)/, (_, sources) => `connect-src ${sources.replace('blob: ', '')}`);
  await page.route('**/attachment-preview.html*', async route => {
    const response = await route.fetch();
    await route.fulfill({ response, headers: { ...response.headers(), 'content-security-policy': previous } });
  });
  await page.route('**/api/**', route => route.fulfill({ body: fixtures.pdf.body, contentType: fixtures.pdf.mime }));
  await page.goto(`${baseURL}?kind=pdf&discussion`);
  await expect.poll(() => page.evaluate(() => window.blockedPreview)).toContain('connect-src');
  await expect(page.getByText(/Unexpected server response \(0\)/)).toBeVisible();
});

test('the previous worker MIME type reproduces the creation preview failure', async ({ page }) => {
  await page.route('**/*.mjs*', async route => {
    const response = await route.fetch();
    await route.fulfill({ response, headers: { ...response.headers(), 'content-type': 'application/octet-stream' } });
  });
  await page.goto(`${baseURL}?kind=pdf`);
  await page.locator('input[type=file]').setInputFiles({ name: 'preview.pdf', mimeType: fixtures.pdf.mime, buffer: fixtures.pdf.body });
  await expect(page.getByText(/Setting up fake worker failed/)).toBeVisible();
});
