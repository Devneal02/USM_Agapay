<template>
  <div class="p-4 md:p-8 max-w-[1400px] mx-auto space-y-6">
    <AppPageHeader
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
        <div
          v-for="(stat, i) in stats"
          :key="stat.key"
          :style="{ animationDelay: `${i * 80}ms`, '--accent-color': stat.accent }"
          class="stat-block motion-reduce:[animation:none!important] animate-slide-up"
        >
          <div class="flex items-start justify-between gap-2">
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
              {{ stat.label }}
            </p>
            <component
              :is="stat.icon"
              :size="14"
              :style="{ color: stat.accent }"
              aria-hidden="true"
            />
          </div>
          <p class="mt-3 font-mono-tabular text-4xl font-medium text-foreground leading-none">
            {{ stat.value }}
          </p>
          <p class="mt-2 text-xs text-muted-foreground">
            {{ stat.caption }}
          </p>
        </div>
      </template>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 md:gap-5">
      <section class="lg:col-span-2 editorial-card overflow-hidden">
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
            <!-- Toggles removed for client (list view only) -->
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
        <TransitionGroup name="ticket-list" tag="ul" class="divide-y divide-border">
          <li v-for="ticket in recentTickets" :key="ticket.id">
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
        <section class="editorial-card flex flex-col h-full max-h-[480px]">
          <header class="flex items-end justify-between gap-3 px-5 py-4 border-b border-border shrink-0">
            <div class="flex items-center gap-2">
              <div>
                <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
                  {{ t('dashboard.client.inbox') }}
                </p>
                <h2 class="mt-0.5 text-lg font-semibold text-foreground">
                  {{ t('dashboard.client.notificationsTitle') }}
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
import { ref, computed } from 'vue';
import { RouterLink } from 'vue-router';
import { Ticket, CheckCircle2, Bell, Plus, Star, ArrowRight, ShieldAlert, Activity, Archive, XCircle, List, Trello } from 'lucide-vue-next';
import StatusBadge from '@/components/StatusBadge.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import TicketKanbanBoard from '@/components/TicketKanbanBoard.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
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

const viewMode = ref('list');

const greeting = computed(() => {
  const h = new Date().getHours();
  if (h < 12) return t('dashboard.client.greetingMorning');
  if (h < 18) return t('dashboard.client.greetingAfternoon');
  return t('dashboard.client.greetingEvening');
});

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
    icon: Ticket,
    accent: 'var(--color-primary)',
    caption: t('dashboard.client.stats.total.caption'),
  },
  {
    key: 'cancelled',
    label: t('dashboard.client.stats.cancelled.label', 'Cancelled'),
    value: cancelledCount.value,
    icon: XCircle,
    accent: '#ef4444',
    caption: t('dashboard.client.stats.cancelled.caption', 'Tickets cancelled'),
  },
  {
    key: 'resolved',
    label: t('dashboard.client.stats.resolved.label'),
    value: resolvedCount.value,
    icon: CheckCircle2,
    accent: '#059669',
    caption: t('dashboard.client.stats.resolved.caption'),
  },
  {
    key: 'closed',
    label: t('dashboard.client.stats.closed.label'),
    value: closedCount.value,
    icon: Archive,
    accent: '#6b7280',
    caption: t('dashboard.client.stats.closed.caption'),
  },
]);
</script>

<style scoped>
/* TransitionGroup animations for dynamic lists.
 * The `prefers-reduced-motion` media query in app.css zeroes all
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
