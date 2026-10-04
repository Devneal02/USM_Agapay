import { test } from 'node:test';
import assert from 'node:assert/strict';
import { datePreset, percent, reportModel } from '../src/modules/reports/presentation.js';

test('personal completed total combines separate statuses; operational totals already include closed', () => {
  assert.equal(reportModel({ total: 8, resolved: 3, closed: 2 }, 'personal').completed, 5);
  assert.equal(reportModel({ total_tickets: 8, resolved_tickets: 5, closed_tickets: 2 }, 'office').completed, 5);
});
test('active totals include submitted and transferred work without counting cancellations', () => {
  const result = reportModel({ total: 10, by_status: { submitted: 2, transferred: 1, in_progress: 3, cancelled_by_client: 4 } }, 'personal');
  assert.equal(result.active, 6);
  assert.equal(percent(0, 0), '—');
});
test('trends align and sort received and completed months', () => {
  const result = reportModel({ monthly_tickets: [{ month: '2026-02', total: 3 }, { month: '2026-01', total: 2 }], resolution_trend: [{ month: '2026-03', count: 5 }] }, 'staff');
  assert.deepEqual(result.trend, [{ month: '2026-01', received: 2, resolved: 0 }, { month: '2026-02', received: 3, resolved: 0 }, { month: '2026-03', received: 0, resolved: 5 }]);
});
test('date presets use inclusive local calendar dates across month boundaries', () => {
  assert.deepEqual(datePreset(7, new Date(2026, 9, 3, 0, 30)), { date_from: '2026-09-27', date_to: '2026-10-03' });
  assert.deepEqual(datePreset(0), { date_from: '', date_to: '' });
});
