<template>
  <div class="p-4 md:p-8 max-w-[1400px] mx-auto space-y-6">
    <AppPageHeader
      :kicker="t('dashboard.staff.kicker')"
      :title="t('dashboard.welcomeName', { name: auth.user?.first_name || auth.user?.name || t('dashboard.staff.fallbackName') })"
      :subtitle="userOffices ? `${t('dashboard.staff.subtitle')} • ${userOffices}` : t('dashboard.staff.subtitle')"
    >
      <template #actions>
        <span v-if="userOffices" class="hidden items-center gap-1.5 rounded-md border border-border bg-muted px-3 py-1.5 text-sm font-medium text-foreground sm:inline-flex">
          <Building2 :size="14" class="text-muted-foreground" />
          {{ userOffices }}
        </span>
      </template>
    </AppPageHeader>

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
      <template v-if="tickets.loading && tickets.items.length === 0 && (tickets.queue || []).length === 0">
        <div v-for="n in 4" :key="`kpi-sk-${n}`" class="stat-block">
          <SkeletonLoader type="text" :lines="1" size="sm" />
          <SkeletonLoader type="text" :lines="1" size="lg" />
        </div>
      </template>
      <template v-else>
        <EditorialStatCard
          v-for="(stat, i) in stats"
          :key="stat.key"
          :label="stat.label"
          :value="stat.value"
          :caption="stat.caption"
          :icon="stat.icon"
          :accent="stat.accent"
          :animation-delay="`${i * 80}ms`"
        />
      </template>
    </section>

    <section
      v-if="breachingTickets.length > 0"
      class="relative overflow-hidden rounded-xl border border-red-200 dark:border-red-500/20 bg-red-50 dark:bg-red-500/10 px-4 py-3 flex items-start sm:items-center gap-3 flex-col sm:flex-row motion-reduce:[animation:none!important] animate-slide-down"
    >
      <AlertTriangle size="16" class="text-red-500 shrink-0 hidden sm:block" />
      <div class="flex-1">
        <span class="text-[11px] uppercase tracking-[0.14em] text-red-700 dark:text-red-300 font-medium">{{ t('dashboard.staff.artaAlert.kicker') }}</span>
        <p class="text-sm text-red-700 dark:text-red-300 mt-0.5">
          {{ t('dashboard.staff.artaAlert.message', { count: breachingTickets.length }) }}
        </p>
      </div>
      <RouterLink
        to="/queue"
        class="text-xs text-red-600 dark:text-red-400 border border-red-300 px-3 py-1.5 rounded-md hover:bg-red-100 transition-colors shrink-0 text-center w-full sm:w-auto motion-reduce:transition-none"
      >
        {{ t('dashboard.staff.artaAlert.viewQueue') }}
      </RouterLink>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 md:gap-5">
      <section class="lg:col-span-2 editorial-card overflow-hidden motion-reduce:[animation:none!important] animate-slide-up" style="animation-delay: 300ms">
        <header class="flex items-end justify-between gap-3 px-5 py-4 border-b border-border">
          <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
              {{ t('dashboard.staff.assigned.kicker') }}
            </p>
            <h2 class="mt-0.5 text-lg font-semibold text-foreground">
              {{ t('dashboard.staff.assigned.title') }}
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
          <RouterLink
            to="/staff/assigned"
            class="text-xs text-muted-foreground hover:text-foreground transition-colors flex items-center gap-1 focus-visible:outline-none focus-visible:text-foreground motion-reduce:transition-none"
          >
            {{ t('dashboard.staff.assigned.viewAll') }} <ArrowRight :size="12" />
          </RouterLink>
        </header>

        <div v-if="tickets.loading && myAssignedTickets.length === 0" class="p-5 space-y-3">
          <SkeletonLoader v-for="n in 4" :key="`rs-${n}`" type="text" :lines="1" />
        </div>
        <div v-else-if="myAssignedTickets.length === 0" class="p-8 text-center">
          <p class="text-base text-foreground">{{ t('dashboard.staff.assigned.empty') }}</p>
        </div>
        <div v-else-if="viewMode === 'kanban'" class="w-full">
          <TicketKanbanBoard :tickets="myAssignedTickets" @card-click="(ticket) => $router.push(`/tickets/${ticket.id}`)" />
        </div>
        <TransitionGroup v-else name="ticket-list" tag="ul" class="divide-y divide-border">
          <li v-for="ticket in myAssignedTickets" :key="ticket.id">
            <RouterLink
              :to="`/tickets/${ticket.id}`"
              class="group flex items-center gap-4 px-5 py-4 hover:bg-muted/30 transition-colors focus-visible:outline-none focus-visible:bg-muted/30 motion-reduce:transition-none"
            >
              <div class="font-mono-tabular text-xs text-muted-foreground shrink-0 w-24 truncate">
                {{ ticket.ticket_number || ticket.id }}
              </div>
              <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-1">
                  <StatusBadge :status="ticket.status" size="sm" />
                </div>
                <p class="text-[15px] text-foreground truncate leading-snug">
                  {{ ticket.title }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                  {{ ticket.service?.name || t('common.serviceFallback') }}
                  <span class="mx-1.5 opacity-50">·</span>
                  {{ formatDateTime(ticket.created_at) }}
                </p>
              </div>
              <ArrowRight
                :size="16"
                class="text-muted-foreground shrink-0 transition-transform group-hover:translate-x-1 motion-reduce:transition-none"
              />
            </RouterLink>
          </li>
        </TransitionGroup>
      </section>

      <aside class="space-y-4">
        <section class="editorial-card flex flex-col h-full max-h-[480px] motion-reduce:[animation:none!important] animate-slide-up" style="animation-delay: 360ms">
          <header class="flex items-end justify-between gap-3 px-5 py-4 border-b border-border shrink-0">
            <div class="flex items-center gap-2">
              <div>
                <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
                  {{ t('dashboard.staff.notifications.kicker') }}
                </p>
                <h2 class="mt-0.5 text-lg font-semibold text-foreground">
                  {{ t('dashboard.staff.notifications.title') }}
                </h2>
              </div>
              <span
                v-if="notifications.unreadCount > 0"
                class="bg-foreground text-background text-[10px] font-mono rounded-full px-2 py-0.5 min-w-[20px] text-center tabular-nums"
                :aria-label="t('notifications.page.unreadCount', { count: notifications.unreadCount })"
              >
                {{ notifications.unreadCount }}
              </span>
            </div>
            <RouterLink
              to="/notifications"
              class="text-xs text-muted-foreground hover:text-foreground transition-colors focus-visible:outline-none focus-visible:text-foreground motion-reduce:transition-none"
            >
              {{ t('common.all') }}
            </RouterLink>
          </header>
          <div class="overflow-y-auto flex-1">
            <div v-if="notifications.loading && notifications.items.length === 0" class="p-5 space-y-3">
              <SkeletonLoader v-for="n in 3" :key="`ns-${n}`" type="text" :lines="2" />
            </div>
            <div
              v-else-if="notifications.items.length === 0"
              class="p-8 text-center text-sm text-muted-foreground"
            >
              {{ t('dashboard.client.nothingNew') }}
            </div>
            <TransitionGroup v-else name="ticket-list" tag="ul" class="divide-y divide-border">
              <li
                v-for="notif in notifications.items.slice(0, 5)"
                :key="notif.id"
                :class="['px-5 py-3.5 flex items-start gap-3', !notif.read_at ? 'bg-foreground/[0.02]' : '']"
              >
                <div
                  :class="['w-1 h-7 rounded-full shrink-0 mt-0.5', notif.read_at ? 'bg-border' : 'bg-foreground']"
                  aria-hidden="true"
                />
                <div class="flex-1 min-w-0">
                  <p class="text-sm text-foreground leading-snug">
                    {{ notif.data?.title || notif.type }}
                  </p>
                  <p class="mt-0.5 text-xs font-mono-tabular text-muted-foreground">
                    {{ formatDateTime(notif.created_at) }}
                  </p>
                </div>
              </li>
            </TransitionGroup>
          </div>
        </section>
      </aside>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { AlertTriangle, ArrowRight, Building2, CheckCircle2, Clock, List, Trello, Ticket } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import EditorialStatCard from '@/components/EditorialStatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import PriorityBadge from '@/components/PriorityBadge.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import TicketKanbanBoard from '@/components/TicketKanbanBoard.vue';
import { useAuthStore } from '@/stores/auth';
import { useTicketsStore } from '@/stores/tickets';
import { useReportsStore } from '@/stores/reports';
import { useNotificationsStore } from '@/stores/notifications';
import { isOpenTicket } from '@/utils/format';
import { useI18n } from '@/composables/useI18n';
import { useFormat } from '@/composables/useFormat';

const auth = useAuthStore();
const tickets = useTicketsStore();
const reports = useReportsStore();
const notifications = useNotificationsStore();
const { t } = useI18n();
const { formatDate, formatDateTime } = useFormat();

const viewMode = ref('list');

const openTicketsCount = computed(() => reports.tickets?.open || 0);
const resolvedTicketsCount = computed(() => reports.tickets?.resolved || 0);
const cancelledTicketsCount = computed(() => reports.tickets?.cancelled || 0);

const artaRiskCount = computed(() => {
  return (tickets.queue || []).filter(t => t.arta_metric?.warned_at || t.arta_metric?.breached).length;
});

const breachingTickets = computed(() => {
  return (tickets.queue || []).filter(t => t.arta_metric?.breached);
});

const urgentTickets = computed(() => {
  return [
    ...breachingTickets.value,
    ...tickets.items.filter(t => t.priority === 'high' && t.status === 'open' && !breachingTickets.value.find(b => b.id === t.id))
  ].slice(0, 3);
});

const userOffices = computed(() => {
  return auth.user?.offices?.map(o => o.name).join(', ') || '';
});

const myAssignedTickets = computed(() => {
  return (tickets.items || []).filter(t => isOpenTicket(t.status) && t.assignment?.staff?.id === auth.user?.id).slice(0, 4);
});

onMounted(() => {
  tickets.fetchAssignedTickets();
  tickets.fetchQueue();
  reports.fetchReports();
});

const stats = computed(() => [
  { key: 'open',      label: t('dashboard.staff.stats.open.label', 'Open Tickets'),           value: openTicketsCount.value,      icon: Ticket,        accent: 'var(--color-primary)', caption: t('dashboard.staff.stats.open.caption', 'Currently active') },
  { key: 'arta',      label: t('dashboard.staff.stats.arta.label', 'ARTA Risk'),              value: artaRiskCount.value,         icon: AlertTriangle, accent: '#dc2626',              caption: t('dashboard.staff.stats.arta.caption', 'Deadline near') },
  { key: 'resolved',  label: t('dashboard.staff.stats.resolved.label', 'Resolved'),           value: resolvedTicketsCount.value,  icon: CheckCircle2,  accent: '#059669',              caption: t('dashboard.staff.stats.resolved.caption', 'Total resolved') },
  { key: 'cancelled', label: t('dashboard.staff.stats.cancelled.label', 'Cancelled'),         value: cancelledTicketsCount.value, icon: AlertTriangle, accent: '#64748b',              caption: t('dashboard.staff.stats.cancelled.caption', 'Total cancelled') },
]);
</script>

<style scoped>
.ticket-list-enter-active,
.ticket-list-leave-active {
  transition: opacity 200ms ease-out, transform 200ms ease-out;
}
.ticket-list-enter-from { opacity: 0; transform: translateY(-6px); }
.ticket-list-leave-to   { opacity: 0; transform: translateX(8px); }
.ticket-list-move       { transition: transform 200ms ease-out; }
</style>
