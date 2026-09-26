import test from 'node:test';
import assert from 'node:assert/strict';
import { renderLegalMarkdown } from '../src/utils/legalMarkdown.js';

test('escapes raw HTML and rejects executable and protocol-relative links', () => {
  const html = renderLegalMarkdown('<img src=x onerror=alert(1)>\n[bad](javascript:alert) [bad](data:text/html,test) [bad](//evil.test) [bad](java&#x73;cript:alert)');
  assert.ok(!html.includes('<img'));
  assert.ok(!html.includes('<a'));
});
test('escapes link attributes and renders approved links', () => {
  const html = renderLegalMarkdown('[safe](https://example.com/"onclick="alert) [local](/privacy)');
  assert.ok(html.includes('&quot;onclick=&quot;'));
  assert.ok(!html.includes('"onclick="'));
  assert.ok(html.includes('href="/privacy"'));
});
test('renders headings, paragraphs and separate ordered/unordered lists', () => {
  const html = renderLegalMarkdown('# Policy\n\n**Notice**\n\n- First\n- Second\n\n1. One\n2. Two');
  assert.ok(html.includes('<h2>Policy</h2>'));
  assert.ok(html.includes('<p><strong>Notice</strong></p>'));
  assert.ok(html.includes('<ul><li>First</li><li>Second</li></ul>'));
  assert.ok(html.includes('<ol><li>One</li><li>Two</li></ol>'));
});
