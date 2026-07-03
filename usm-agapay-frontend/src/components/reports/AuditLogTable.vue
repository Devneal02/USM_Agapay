<template>
  <DataTable
    :columns="columns"
    :rows="rows"
    :row-key="(r) => r.id"
    :loading="loading"
    :empty-message="t('performance.empty.auditLogs')"
    :page-size="pageSize"
    search
    :search-placeholder="t('performance.filters.searchLogs')"
    use-mobile-cards
  >
    <template #actor_name="{ row }">
      <span class="font-medium">{{ row.actor?.name || row.actor_name || '—' }}</span>
    </template>
    <template #action="{ value }">
      <span class="status-pill" :class="actionPillClass(value)">{{ translateAction(value) }}</span>
    </template>
    <template #created_at="{ value }">
      <span class="font-mono-tabular text-xs">{{ formatDateTime(value) }}</span>
    </template>
  </DataTable>
</template>

<script setup>
import { computed } from 'vue';
import DataTable from '@/components/DataTable.vue';
import { useI18n } from '@/composables/useI18n';
import { formatDateTime } from '@/utils/format';

const props = defineProps({
  rows: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  pageSize: { type: Number, default: 20 },
});

const { t } = useI18n();

const columns = computed(() => [
  { key: 'actor_name', header: 'User', sortable: true },
  { key: 'action', header: 'Action', sortable: true },
  { key: 'entity_type', header: 'Entity', sortable: true },
  { key: 'entity_id', header: 'Entity ID', sortable: true },
  { key: 'ip_address', header: 'IP Address', sortable: true },
  { key: 'created_at', header: 'Timestamp', sortable: true, align: 'right' },
]);

function stripEntity(raw) {
  return String(raw).split(/[.,:]/).pop().trim();
}

function actionPillClass(action) {
  const verb = stripEntity(action);
  const map = {
    created: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400',
    updated: 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400',
    deleted: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400',
    cancelled: 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400',
    opened: 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-400',
    accepted: 'bg-teal-100 text-teal-700 dark:bg-teal-500/15 dark:text-teal-400',
    assigned: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-400',
    reassigned: 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-400',
    resolved: 'bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-400',
    login: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400',
    logout: 'bg-slate-100 text-slate-700 dark:bg-slate-500/15 dark:text-slate-400',
    evaluation_submitted: 'bg-cyan-100 text-cyan-700 dark:bg-cyan-500/15 dark:text-cyan-400',
    status_changed: 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-400',
    staff_added: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-400',
    staff_removed: 'bg-orange-100 text-orange-700 dark:bg-orange-500/15 dark:text-orange-400',
    ticket_flagged: 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-400',
  };
  return map[verb] || 'bg-gray-100 text-gray-700 dark:bg-gray-500/15 dark:text-gray-400';
}

function translateAction(action) {
  const verb = stripEntity(action);
  const map = {
    created: 'Created',
    updated: 'Updated',
    deleted: 'Deleted',
    cancelled: 'Cancelled',
    opened: 'Opened',
    accepted: 'Accepted',
    assigned: 'Assigned',
    reassigned: 'Reassigned',
    resolved: 'Resolved',
    login: 'Login',
    logout: 'Logout',
    evaluation_submitted: 'Evaluation Submitted',
    status_changed: 'Status Changed',
    staff_added: 'Staff Added',
    staff_removed: 'Staff Removed',
    ticket_flagged: 'Ticket Flagged',
  };
  return map[verb] || verb.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
}
</script>
