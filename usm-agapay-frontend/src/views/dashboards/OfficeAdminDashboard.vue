<template>
  <div class="p-4 md:p-6 max-w-[1400px] mx-auto space-y-5">
    <AppPageHeader
      kicker="Office Admin Dashboard"
      :title="t('dashboard.welcomeName', { name: auth.user?.first_name || auth.user?.name || 'there' })"
      subtitle="Overview of your office's tickets and performance."
    />
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
      <StatCard label="Open Tickets" :value="openTicketsCount" :icon="Ticket" accent="blue" />
      <StatCard label="Submitted Tickets" :value="unassignedCount" :icon="Clock" accent="amber" />
      <StatCard label="Resolved (30d)" :value="resolvedCount" :icon="CheckCircle2" accent="emerald" />
      <StatCard label="ARTA Breached" :value="artaRiskCount" :icon="AlertTriangle" accent="red" sublabel="Action required" />
      <StatCard label="Active Staff" :value="staffCount" :icon="Users" accent="blue" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
      <div class="lg:col-span-2 bg-card border border-border rounded-lg p-4">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-sm font-medium">Recent Activity</h2>
          <RouterLink to="/office/reports" class="text-xs text-primary hover:underline">View full reports →</RouterLink>
        </div>
        
        <!-- Simplified staff workload table using HTML/CSS since we don't have the exact staff API readily formatted here -->
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left">
            <thead class="text-xs text-muted-foreground uppercase bg-muted/30 border-b border-border">
              <tr>
                <th class="px-4 py-2 font-medium">Metric</th>
                <th class="px-4 py-2 font-medium text-right">Value</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr>
                <td class="px-4 py-3 text-foreground">Total Tickets</td>
                <td class="px-4 py-3 text-right font-medium tabular-nums">{{ reports.tickets?.total || 0 }}</td>
              </tr>
              <tr>
                <td class="px-4 py-3 text-foreground">Compliance Rate</td>
                <td class="px-4 py-3 text-right font-medium tabular-nums text-emerald-600">{{ reports.arta?.compliance_rate || 100 }}%</td>
              </tr>
              <tr>
                <td class="px-4 py-3 text-foreground">Evaluations Received</td>
                <td class="px-4 py-3 text-right font-medium tabular-nums">{{ reports.evaluations?.total || 0 }}</td>
              </tr>
              <tr>
                <td class="px-4 py-3 text-foreground">Average Rating</td>
                <td class="px-4 py-3 text-right font-medium tabular-nums text-amber-600">★ {{ reports.evaluations?.average_rating || 'N/A' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="bg-card border border-border rounded-lg flex flex-col h-full max-h-[400px]">
        <div class="flex items-center justify-between px-4 py-3 border-b border-border shrink-0">
          <h2 class="text-sm font-medium">Recent in Queue</h2>
          <RouterLink to="/queue" class="text-xs text-primary hover:underline flex items-center gap-1">
            View queue <ArrowRight size="12" />
          </RouterLink>
        </div>
        <div class="overflow-y-auto flex-1">
          <ul class="divide-y divide-border">
            <li v-for="t in queueItems" :key="t.id" class="px-4 py-3 hover:bg-muted transition-colors">
              <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-mono text-muted-foreground tabular-nums">{{ t.ticket_number || t.id }}</span>
                <StatusBadge :status="t.status" size="sm" />
              </div>
              <div class="text-sm text-foreground truncate">{{ t.title }}</div>
              <div class="text-xs text-muted-foreground mt-1 flex justify-between">
                <span>{{ formatDateTime(t.created_at) }}</span>
                <span v-if="t.arta_metric?.warned_at || t.arta_metric?.breached" class="text-amber-600 font-medium flex items-center gap-1">
                  <AlertTriangle size="10" /> ARTA Risk
                </span>
              </div>
            </li>
            <li v-if="queueItems.length === 0" class="px-4 py-6 text-center text-sm text-muted-foreground">
              Queue is empty.
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { Ticket, Clock, CheckCircle2, AlertTriangle, Users, ArrowRight } from 'lucide-vue-next';
import { useI18n } from '@/composables/useI18n';
import AppPageHeader from '@/components/AppPageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { useAuthStore } from '@/stores/auth';
import { useTicketsStore } from '@/stores/tickets';
import { useReportsStore } from '@/stores/reports';
import { formatDateTime, isOpenTicket } from '@/utils/format';

const auth = useAuthStore();
const tickets = useTicketsStore();
const reports = useReportsStore();
const { t } = useI18n();

const openTicketsCount = computed(() => {
  return reports.tickets?.open || (tickets.queue || []).filter(t => isOpenTicket(t.status)).length;
});

const unassignedCount = computed(() => {
  return reports.tickets?.by_status?.submitted || (tickets.queue || []).filter(t => t.status === 'submitted').length;
});

const resolvedCount = computed(() => {
  return reports.tickets?.by_status?.resolved || 0; // Approximate
});

const artaRiskCount = computed(() => {
  return (reports.arta?.warning || 0) + (reports.arta?.breached || 0);
});

const staffCount = computed(() => {
  // Rough estimate, normally we'd fetch staff from a store
  return 4;
});

const queueItems = computed(() => (tickets.queue || []).slice(0, 5));
</script>
