export const statusNames = {
  submitted: 'Submitted',
  waiting_for_assignment: 'Waiting for assignment',
  assigned: 'Assigned',
  open: 'Open',
  in_progress: 'In progress',
  pending_client_response: 'Pending client response',
  resolved: 'Resolved',
  closed: 'Closed',
  transferred: 'Transferred',
  reassigned: 'Reassigned',
  under_review: 'Under review',
  cancelled_by_client: 'Cancelled by client',
  cancelled_by_office: 'Cancelled by office',
  active: 'Active',
  cancelled: 'Cancelled',
};

export function humanize(val) {
  if (!val || val === '—' || val === 'Unknown') return 'Uncategorized';
  if (statusNames[val]) return statusNames[val];
  return String(val)
    .replaceAll('.', ' ')
    .replaceAll('_', ' ')
    .replace(/\b\w/g, char => char.toUpperCase());
}

export function formatStatus(status) {
  if (!status) return 'None';
  return statusNames[status] || humanize(status);
}

export const number = value => Number.isFinite(Number(value)) && value !== null && value !== '' ? Number(value) : 0;
export const count = value => number(value).toLocaleString();
export const percent = (part, total) => total > 0 ? `${Math.round(part / total * 100)}%` : '—';
export function datePreset(days, now = new Date()) {
  const local = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
  if (!days) return { date_from: '', date_to: '' };
  const start = new Date(now);
  start.setDate(start.getDate() - days + 1);
  return { date_from: local(start), date_to: local(now) };
}

export function reportModel(data = {}, scope) {
  const personal = scope === 'personal';
  const staff = scope === 'staff';
  const total = number(personal ? data.total : staff ? data.total_assigned : data.total_tickets);
  const completed = personal ? number(data.resolved) + number(data.closed) : number(staff ? data.total_resolved : data.resolved_tickets);
  const statuses = personal
    ? Object.entries(data.by_status || {}).map(([status, count]) => ({ status, count }))
    : data.status_distribution || (data.office_workload || []).map(row => ({ status: row.type, count: row.count }));
  const active = statuses.length
    ? statuses.filter(row => ['submitted', 'waiting_for_assignment', 'assigned', 'open', 'in_progress', 'pending_client_response', 'transferred', 'active', 'under_review', 'reassigned'].includes(row.status)).reduce((sum, row) => sum + number(row.count), 0)
    : personal ? number(data.open) : staff ? number(data.total_open) + number(data.total_in_progress) : number(data.active_tickets ?? data.assigned_tickets) + number(data.submitted_tickets);
  const cancelled = personal ? number(data.cancelled) : staff
    ? statuses.filter(row => row.status.startsWith('cancelled')).reduce((sum, row) => sum + number(row.count), 0)
    : number(data.cancelled_tickets);
  const received = data.monthly_tickets || data.monthly_ticket_volume || data.monthly_trends || [];
  const resolved = data.resolution_trend || data.resolution_trends || [];
  const months = [...new Set([...received, ...resolved].map(row => row.month))].sort();
  const trend = months.map(month => ({
    month,
    received: number(received.find(row => row.month === month)?.total ?? received.find(row => row.month === month)?.count),
    resolved: number(resolved.find(row => row.month === month)?.count),
  }));
  return {
    total, completed, active, cancelled, trend, hasResolutionTrend: resolved.length > 0,
    statuses: statuses.map(row => ({ label: formatStatus(row.status), count: number(row.count) })),
    services: (data.category_distribution || data.ticket_categories || []).map(row => ({ label: humanize(row.category || row.name || row.label), count: number(row.count) })).sort((a, b) => b.count - a.count),
    cards: [
      { label: personal ? 'Your visible requests' : staff ? 'Assigned tickets' : 'Tickets received', value: count(total), note: personal ? 'All time' : 'Created in the selected period' },
      { label: 'Still active', value: count(active), note: 'Awaiting action or being processed' },
      { label: 'Completed', value: count(completed), note: 'Resolved and closed combined' },
      { label: 'Completion rate', value: percent(completed, total), note: 'Completed ÷ tickets received' },
    ],
  };
}
