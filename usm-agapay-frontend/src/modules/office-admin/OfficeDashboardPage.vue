<template>
  <div class="space-y-6">
    <!-- Page Header -->
    <AppPageHeader
      :kicker="t('dashboard.office.kicker', 'Office Dashboard')"
      :title="t('dashboard.welcomeName', { name: auth.user?.first_name || auth.user?.name || 'there' })"
      :subtitle="t('dashboard.office.subtitle', 'Monitor your office performance, staff workload, and ticket activity.')"
    >
      <template #actions>
        <span v-if="officeName" class="hidden items-center gap-1.5 rounded-md border border-border bg-muted px-3 py-1.5 text-sm font-medium text-foreground sm:inline-flex">
          <Building2 :size="14" class="text-muted-foreground" />
          {{ officeName }}
        </span>
      </template>
    </AppPageHeader>

    <!-- KPI Row -->
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
      <MetricCard label="Total Tickets" :value="kpis.total" meta="All office requests" tone="blue">
        <template #icon><Ticket :size="18" /></template>
      </MetricCard>
      <MetricCard label="Open Tickets" :value="kpis.open" meta="Awaiting resolution" tone="amber">
        <template #icon><Clock :size="18" /></template>
      </MetricCard>
      <MetricCard label="Cancelled" :value="kpis.cancelled" meta="Client + office cancellations" tone="red">
        <template #icon><XCircle :size="18" /></template>
      </MetricCard>
      <MetricCard label="ARTA Compliance" :value="`${kpis.artaRate}%`" meta="Within deadline" tone="emerald">
        <template #icon><ShieldCheck :size="18" /></template>
      </MetricCard>
    </div>

    <!-- Error Banner -->
    <div v-if="errorMessage" class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400" role="alert">
      <AlertCircle :size="16" class="shrink-0" />
      <span>{{ errorMessage }}</span>
    </div>

    <!-- Two-column layout -->
    <div class="grid gap-4 lg:grid-cols-2">
      <!-- Staff Workload -->
      <section class="rounded-lg border border-border bg-card">
        <header class="flex items-center justify-between border-b border-border px-4 py-3">
          <h2 class="text-sm font-semibold text-foreground">Staff Workload</h2>
          <span class="text-xs text-muted-foreground">{{ staffMembers.length }} staff</span>
        </header>

        <div v-if="isLoading && staffMembers.length === 0" class="flex justify-center py-10">
          <Loader2 :size="24" class="animate-spin text-muted-foreground" />
        </div>

        <div v-else-if="staffMembers.length === 0" class="px-4 py-10 text-center text-sm text-muted-foreground">
          No staff members assigned to this office.
        </div>

        <div v-else class="divide-y divide-border">
          <div
            v-for="staff in staffMembers"
            :key="staff.id"
            class="flex items-center gap-3 px-4 py-3"
          >
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold text-muted-foreground">
              {{ initials(staff.name) }}
            </span>
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-medium text-foreground">{{ staff.name }}</p>
              <p class="truncate text-xs text-muted-foreground">{{ staff.email }}</p>
            </div>
            <div class="flex items-center gap-2">
              <span
                class="rounded-full border px-2 py-0.5 text-xs font-medium tabular-nums"
                :class="ticketCountClass(staff.active_ticket_count)"
              >
                {{ staff.active_ticket_count ?? 0 }} active
              </span>
              <span
                class="inline-flex h-2 w-2 rounded-full"
                :class="staff.status === 'active' ? 'bg-emerald-500' : 'bg-slate-300'"
                :title="staff.status"
              />
            </div>
          </div>
        </div>
      </section>

      <!-- Recent Activity -->
      <section class="rounded-lg border border-border bg-card">
        <header class="flex items-center justify-between border-b border-border px-4 py-3">
          <h2 class="text-sm font-semibold text-foreground">Recent Ticket Activity</h2>
          <router-link to="/office/queue" class="text-xs font-medium text-primary hover:underline">
            View Queue →
          </router-link>
        </header>

        <div v-if="isLoading && recentTickets.length === 0" class="flex justify-center py-10">
          <Loader2 :size="24" class="animate-spin text-muted-foreground" />
        </div>

        <div v-else-if="recentTickets.length === 0" class="px-4 py-10 text-center text-sm text-muted-foreground">
          No recent ticket activity.
        </div>

        <div v-else class="divide-y divide-border">
          <router-link
            v-for="ticket in recentTickets"
            :key="ticket.id"
            :to="`/tickets/${ticket.id}`"
            class="flex items-start gap-3 px-4 py-3 hover:bg-muted/50 transition-colors"
          >
            <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10">
              <FileText :size="14" class="text-primary" />
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2">
                <span class="text-sm font-semibold text-primary">
                  #{{ ticket.tracking_number || ticket.ticket_number || ticket.id }}
                </span>
                <StatusBadge :status="ticket.status" size="sm" />
              </div>
              <p class="mt-0.5 truncate text-xs text-muted-foreground">
                {{ ticket.service?.name || 'Unknown service' }} · {{ ticket.client?.name || 'Unknown client' }}
              </p>
            </div>
            <span class="shrink-0 text-xs text-muted-foreground">{{ timeAgo(ticket.updated_at || ticket.created_at) }}</span>
          </router-link>
        </div>
      </section>
    </div>

    <!-- Live Office Performance Strip -->
    <section v-if="liveScore" class="rounded-lg border border-primary/20 bg-primary/5">
      <header class="flex items-center justify-between border-b border-primary/10 px-4 py-3">
        <h2 class="text-sm font-semibold text-primary flex items-center gap-2">
          <span class="relative flex h-2 w-2">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2 w-2 bg-primary"></span>
          </span>
          Live Office Performance
        </h2>
      </header>
      <div class="grid grid-cols-2 divide-x divide-primary/10 sm:grid-cols-3">
        <div class="px-4 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-foreground">{{ liveScore.resolution_rate_percentage }}%</p>
          <p class="mt-0.5 text-xs text-muted-foreground">Resolution Rate</p>
        </div>
        <div class="px-4 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-foreground">{{ liveScore.average_resolution_time_hours }}h</p>
          <p class="mt-0.5 text-xs text-muted-foreground">Avg Resolution Time</p>
        </div>
        <div class="px-4 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-red-600">{{ liveScore.total_breaches }}</p>
          <p class="mt-0.5 text-xs text-muted-foreground">Total Breaches</p>
        </div>
      </div>
    </section>

    <!-- ARTA Summary Strip -->
    <section class="rounded-lg border border-border bg-card">
      <header class="flex items-center justify-between border-b border-border px-4 py-3">
        <h2 class="text-sm font-semibold text-foreground">ARTA Compliance Summary</h2>

      </header>
      <div class="grid grid-cols-2 divide-x divide-border sm:grid-cols-4">
        <div class="px-4 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-foreground">{{ artaSummary.total_tracked }}</p>
          <p class="mt-0.5 text-xs text-muted-foreground">Tracked</p>
        </div>
        <div class="px-4 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-emerald-600">{{ artaSummary.on_track }}</p>
          <p class="mt-0.5 text-xs text-muted-foreground">On Track</p>
        </div>
        <div class="px-4 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-amber-600">{{ artaSummary.warning }}</p>
          <p class="mt-0.5 text-xs text-muted-foreground">Warnings</p>
        </div>
        <div class="px-4 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-red-600">{{ artaSummary.breached }}</p>
          <p class="mt-0.5 text-xs text-muted-foreground">Breached</p>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, onBeforeUnmount, ref } from 'vue';
import {
  AlertCircle,
  Building2,
  Clock,
  FileText,
  Loader2,
  RefreshCcw,
  ShieldCheck,
  Ticket,
  XCircle,
} from 'lucide-vue-next';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import { useI18n } from '@/composables/useI18n';
import MetricCard from '@/components/MetricCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';

const auth = useAuthStore();
const { t } = useI18n();

const isLoading = ref(false);
const errorMessage = ref('');
const ticketSummary = ref(null);
const artaSummary = ref({ total_tracked: 0, on_track: 0, warning: 0, breached: 0, compliance_rate: 100 });
const staffMembers = ref([]);
const recentTickets = ref([]);
const liveScore = ref(null);

const officeId = computed(() => auth.user?.offices?.[0]?.id || null);
const officeName = computed(() => auth.user?.offices?.[0]?.name || null);

const kpis = computed(() => ({
  total: ticketSummary.value?.total ?? 0,
  open: ticketSummary.value?.open ?? 0,
  cancelled: ticketSummary.value?.cancelled ?? 0,
  artaRate: artaSummary.value?.compliance_rate ?? 100,
}));

function subscribeToLiveScore() {
  if (!officeId.value || !window.Echo) return;
  
  window.Echo.private(`office.${officeId.value}`)
    .listen('OfficeScoreUpdated', (e) => {
      if (e.stat) {
        liveScore.value = e.stat;
      }
    });
}

function unsubscribeFromLiveScore() {
  if (!officeId.value || !window.Echo) return;
  window.Echo.leave(`office.${officeId.value}`);
}

async function loadDashboard() {
  if (!officeId.value) {
    errorMessage.value = 'No office is attached to your account.';
    return;
  }

  isLoading.value = true;
  errorMessage.value = '';

  try {
    const [ticketRes, artaRes, staffRes, queueRes] = await Promise.allSettled([
      api.get('/reports/tickets'),
      api.get('/reports/arta'),
      api.get(`/offices/${officeId.value}/staff`),
      api.get('/office/tickets', { params: { per_page: 10 } }),
    ]);

    if (ticketRes.status === 'fulfilled') ticketSummary.value = ticketRes.value.data.data;
    if (artaRes.status === 'fulfilled') artaSummary.value = artaRes.value.data.data;

    if (staffRes.status === 'fulfilled') {
      const staffData = Array.isArray(staffRes.value.data.data) ? staffRes.value.data.data : [];
      // Enrich staff with active ticket counts from the queue data
      const queue = queueRes.status === 'fulfilled' && Array.isArray(queueRes.value.data.data) ? queueRes.value.data.data : [];
      const counts = {};
      queue.forEach((ticket) => {
        const sid = ticket.assignment?.staff?.id;
        if (sid && ['open', 'in_progress'].includes(ticket.status)) {
          counts[sid] = (counts[sid] || 0) + 1;
        }
      });
      staffMembers.value = staffData.map((s) => ({ ...s, active_ticket_count: counts[s.id] || 0 }));
      recentTickets.value = queue.slice(0, 8);
    }
  } catch {
    errorMessage.value = 'Failed to load dashboard data.';
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  loadDashboard();
  subscribeToLiveScore();
});

onBeforeUnmount(() => {
  unsubscribeFromLiveScore();
});

function initials(name = '') {
  return name.split(' ').filter(Boolean).slice(0, 2).map((p) => p[0]).join('').toUpperCase() || 'ST';
}

function ticketCountClass(count) {
  if (count === 0) return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-400';
  if (count >= 5) return 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-400';
  return 'border-border bg-muted text-muted-foreground';
}

function timeAgo(dateStr) {
  if (!dateStr) return '';
  const diff = Date.now() - new Date(dateStr).getTime();
  const minutes = Math.floor(diff / 60000);
  if (minutes < 1) return 'Just now';
  if (minutes < 60) return `${minutes}m ago`;
  const hours = Math.floor(minutes / 60);
  if (hours < 24) return `${hours}h ago`;
  const days = Math.floor(hours / 24);
  return `${days}d ago`;
}
</script>
