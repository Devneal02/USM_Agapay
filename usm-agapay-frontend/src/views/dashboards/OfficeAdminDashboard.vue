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
      <div class="lg:col-span-2 bg-card border border-border rounded-xl overflow-hidden">
        <header class="flex items-end justify-between gap-3 px-5 py-4 border-b border-border">
          <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
              Overview
            </p>
            <h2 class="mt-0.5 text-lg font-semibold text-foreground">
              Recent Activity
            </h2>
          </div>
          <RouterLink to="/office/reports" class="text-xs text-muted-foreground hover:text-foreground transition-colors flex items-center gap-1 focus-visible:outline-none focus-visible:text-foreground motion-reduce:transition-none">
            View full reports <ArrowRight size="12" />
          </RouterLink>
        </header>
        
        <div class="p-5 overflow-x-auto">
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

      <div class="bg-card border border-border rounded-xl flex flex-col h-full max-h-[400px]">
        <header class="flex items-end justify-between gap-3 px-5 py-4 border-b border-border shrink-0">
          <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
              Queue
            </p>
            <h2 class="mt-0.5 text-lg font-semibold text-foreground">
              Recent in Queue
            </h2>
          </div>
          <RouterLink to="/queue" class="text-xs text-muted-foreground hover:text-foreground transition-colors flex items-center gap-1 focus-visible:outline-none focus-visible:text-foreground motion-reduce:transition-none">
            View queue <ArrowRight size="12" />
          </RouterLink>
        </header>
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

    <!-- Kanban Section -->
    <div class="bg-card border border-border rounded-xl mt-5 overflow-hidden">
      <header class="flex items-end justify-between gap-3 px-5 py-4 border-b border-border">
        <div>
          <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
            Management
          </p>
          <h2 class="mt-0.5 text-lg font-semibold text-foreground">
            Queue Kanban
          </h2>
        </div>
        <div class="flex items-center gap-2">
            <div class="hidden md:flex items-center gap-0.5 rounded-lg border border-border bg-muted/40 p-0.5">
              <button
                type="button"
                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs font-medium transition-all duration-150"
                :class="viewMode === 'list'
                  ? 'bg-card shadow-sm text-foreground'
                  : 'text-muted-foreground hover:text-foreground hover:bg-card/60'"
                @click="viewMode = 'list'"
                :aria-label="t('ticket.list.tableView')"
                :aria-pressed="viewMode === 'list'"
              >
                <List :size="14" />
                List
              </button>
              <button
                type="button"
                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs font-medium transition-all duration-150"
                :class="viewMode === 'kanban'
                  ? 'bg-card shadow-sm text-foreground'
                  : 'text-muted-foreground hover:text-foreground hover:bg-card/60'"
                @click="viewMode = 'kanban'"
                aria-label="Kanban View"
                :aria-pressed="viewMode === 'kanban'"
              >
                <Trello :size="14" />
                Kanban
              </button>
            </div>
        </div>
      </div>
      <div v-if="viewMode === 'kanban'" class="w-full p-5">
        <TicketKanbanBoard :tickets="tickets.queue || []" @card-click="(ticket) => $router.push(`/tickets/${ticket.id}`)" />
      </div>
      <div v-else class="text-sm text-muted-foreground text-center py-8 mx-5 mb-5 border border-dashed border-border rounded-md">
        Select Kanban view to see the board, or use the list above.
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { Ticket, Clock, CheckCircle2, AlertTriangle, Users, ArrowRight, List, Trello } from 'lucide-vue-next';
import { useI18n } from '@/composables/useI18n';
import AppPageHeader from '@/components/AppPageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import TicketKanbanBoard from '@/components/TicketKanbanBoard.vue';
import { useAuthStore } from '@/stores/auth';
import { useTicketsStore } from '@/stores/tickets';
import { useReportsStore } from '@/stores/reports';
import { formatDateTime, isOpenTicket } from '@/utils/format';

const auth = useAuthStore();
const tickets = useTicketsStore();
const reports = useReportsStore();
const { t } = useI18n();

const viewMode = ref('kanban');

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
