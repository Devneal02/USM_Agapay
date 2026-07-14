<template>
  <div class="space-y-6">
    <AppPageHeader
      :is-dashboard="true"
      :kicker="greeting + ','"
      :title="t('dashboard.welcomeName', { name: auth.user?.first_name || auth.user?.name || t('dashboard.client.fallbackName') })"
      :subtitle="t('dashboard.client.subtitle')"
    >
      <template #actions>
        <RouterLink
          to="/tickets/new"
          class="group inline-flex items-center gap-2 px-4 py-2.5 bg-foreground text-background rounded-full text-sm font-medium hover:opacity-90 transition-opacity focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-foreground focus-visible:ring-offset-2 motion-reduce:transition-none"
        >
          <Plus :size="16" class="transition-transform group-hover:rotate-90 motion-reduce:transition-none" />
          {{ t('dashboard.client.newRequest') }}
        </RouterLink>
      </template>
    </AppPageHeader>

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
      <template v-if="tickets.loading && tickets.items.length === 0">
        <div v-for="n in 4" :key="`sk-${n}`" class="stat-block">
          <SkeletonLoader type="text" :lines="1" size="sm" />
          <SkeletonLoader type="text" :lines="1" size="lg" />
        </div>
      </template>
      <template v-else>
        <StatCard
          v-for="(stat, i) in stats"
          :key="stat.key"
          :label="stat.label"
          :value="stat.value"
          :sublabel="stat.caption"
          :icon="stat.icon"
          :accent="stat.accent"
          class="motion-reduce:[animation:none!important] animate-slide-up"
          :style="{ animationDelay: `${i * 80}ms` }"
        />
      </template>
    </section>

    <div class="flex flex-col gap-4 md:gap-5">
      <section class="editorial-card overflow-hidden">
        <header class="flex items-end justify-between gap-3 px-5 py-4 border-b border-border">
          <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
              {{ t('dashboard.client.activity') }}
            </p>
            <h2 class="mt-0.5 text-lg font-semibold text-foreground">
              {{ t('dashboard.client.recentTickets') }}
            </h2>
          </div>
          <div class="flex items-center gap-2">
            <div class="hidden md:flex items-center gap-0.5 rounded-lg border border-border bg-muted/40 p-0.5">
              <button
                type="button"
                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs font-medium transition-all duration-150"
                :class="viewMode === 'list' ? 'bg-card shadow-sm text-foreground' : 'text-muted-foreground hover:text-foreground hover:bg-card/60'"
                @click="viewMode = 'list'"
                :aria-label="t('ticket.list.tableView', 'List View')"
                :aria-pressed="viewMode === 'list'"
              >
                <List :size="14" />
                {{ t('ticket.list.list', 'List') }}
              </button>
              <button
                type="button"
                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs font-medium transition-all duration-150"
                :class="viewMode === 'kanban' ? 'bg-card shadow-sm text-foreground' : 'text-muted-foreground hover:text-foreground hover:bg-card/60'"
                @click="viewMode = 'kanban'"
                :aria-label="t('ticket.list.kanbanView', 'Kanban View')"
                :aria-pressed="viewMode === 'kanban'"
              >
                <Trello :size="14" />
                {{ t('ticket.list.kanban', 'Kanban') }}
              </button>
            </div>
          </div>
          <RouterLink
            to="/tickets"
            class="text-xs text-muted-foreground hover:text-foreground transition-colors flex items-center gap-1 focus-visible:outline-none focus-visible:text-foreground motion-reduce:transition-none"
          >
            {{ t('dashboard.client.viewAll') }} <ArrowRight :size="12" />
          </RouterLink>
        </header>

        <div v-if="tickets.loading && recentTickets.length === 0" class="p-5 space-y-3">
          <SkeletonLoader v-for="n in 4" :key="`rs-${n}`" type="text" :lines="1" />
        </div>
        <div v-else-if="recentTickets.length === 0" class="p-8 text-center">
          <p class="text-base text-foreground">{{ t('dashboard.client.noTickets') }}</p>
          <p class="mt-1 text-sm text-muted-foreground">
            {{ t('dashboard.client.noTicketsDesc') }}
          </p>
        </div>
        <div v-else-if="viewMode === 'kanban'" class="w-full">
          <TicketKanbanBoard :tickets="recentTickets" @card-click="(ticket) => $router.push(`/tickets/${ticket.id}`)" />
        </div>
        <TransitionGroup v-else name="ticket-list" tag="ul" class="divide-y divide-border">
          <li v-for="ticket in recentTickets" :key="ticket.id">
            <RouterLink
              :to="`/tickets/${ticket.id}`"
              class="group flex items-center gap-4 px-5 py-4 hover:bg-muted/30 transition-colors focus-visible:outline-none focus-visible:bg-muted/30 motion-reduce:transition-none"
            >
              <div class="font-mono-tabular text-xs text-muted-foreground shrink-0 w-24 truncate">
                {{ ticket.ticket_number || ticket.id }}
              </div>
              <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-4 mb-1.5">
                  <div class="flex items-center gap-2">
                    <StatusBadge :status="ticket.status" size="sm" />
                    <span class="text-xs text-muted-foreground font-medium truncate">
                      {{ ticket.service?.name || t('common.serviceFallback') }}
                    </span>
                  </div>
                  <span class="text-[11px] text-muted-foreground whitespace-nowrap">
                    {{ formatDateTime(ticket.created_at) }}
                  </span>
                </div>
                <p class="text-[15px] font-medium text-foreground truncate leading-snug">
                  {{ ticket.title }}
                </p>
                <p v-if="ticket.description" class="mt-1 text-[13px] text-muted-foreground line-clamp-2 leading-relaxed">
                  {{ ticket.description }}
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

    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { RouterLink } from 'vue-router';
import { Ticket, CheckCircle2, Bell, Plus, Star, ArrowRight, ShieldAlert, Activity, Archive, XCircle, List, Trello, Clock, MessageSquare } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import TicketKanbanBoard from '@/components/TicketKanbanBoard.vue';
import { useAuthStore } from '@/stores/auth';
import { useTicketsStore } from '@/stores/tickets';
import { useNotificationsStore } from '@/stores/notifications';
import { useI18n } from '@/composables/useI18n';
import { useFormat } from '@/composables/useFormat';
import { isOpenTicket } from '@/utils/format';

const auth = useAuthStore();
const tickets = useTicketsStore();
const notifications = useNotificationsStore();
const { t } = useI18n();
const { formatDateTime } = useFormat();

const greeting = computed(() => {
  const h = new Date().getHours();
  if (h < 12) return t('dashboard.client.greetingMorning');
  if (h < 18) return t('dashboard.client.greetingAfternoon');
  return t('dashboard.client.greetingEvening');
});

const viewMode = ref('list');

const recentTickets = computed(() => tickets.items.slice(0, 6));

const totalCount = computed(
  () => tickets.items.length
);
const cancelledCount = computed(
  () => tickets.items.filter((t) => t.status === 'cancelled_by_client' || t.status === 'cancelled_by_office').length
);
const resolvedCount = computed(
  () => tickets.items.filter((t) => t.status === 'resolved' || t.status === 'waiting_for_evaluation').length
);
const closedCount = computed(
  () => tickets.items.filter((t) => t.status === 'closed').length
);

const stats = computed(() => [
  {
    key: 'total',
    label: t('dashboard.client.stats.total.label'),
    value: totalCount.value,
    caption: t('dashboard.client.stats.total.caption'),
    icon: Ticket,
    accent: 'blue',
  },
  {
    key: 'cancelled',
    label: t('dashboard.client.stats.cancelled.label', 'Cancelled'),
    value: cancelledCount.value,
    caption: t('dashboard.client.stats.cancelled.caption', 'Tickets cancelled'),
    icon: XCircle,
    accent: 'red',
  },
  {
    key: 'resolved',
    label: t('dashboard.client.stats.resolved.label'),
    value: resolvedCount.value,
    caption: t('dashboard.client.stats.resolved.caption'),
    icon: CheckCircle2,
    accent: 'emerald',
  },
  {
    key: 'closed',
    label: t('dashboard.client.stats.closed.label'),
    value: closedCount.value,
    caption: t('dashboard.client.stats.closed.caption'),
    icon: Archive,
    accent: 'purple',
  },
]);
</script>

<style scoped>
/* The `prefers-reduced-motion` media query in app.css zeroes all
 * animation/transition durations, so these automatically become
 * no-ops for users who prefer reduced motion. */
.ticket-list-enter-active,
.ticket-list-leave-active {
  transition: opacity 200ms ease-out, transform 200ms ease-out;
}
.ticket-list-enter-from {
  opacity: 0;
  transform: translateY(-6px);
}
.ticket-list-leave-to {
  opacity: 0;
  transform: translateX(8px);
}
.ticket-list-move {
  transition: transform 200ms ease-out;
}
</style>
