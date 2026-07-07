<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('queue.kicker')"
      :title="t('queue.title')"
      :subtitle="userOffices ? `${t('queue.subtitle')} • ${userOffices}` : t('queue.subtitle')"
    >
      <template #actions>
        <div class="flex items-center gap-2">

          <div class="hidden md:flex items-center gap-0.5 rounded-lg border border-border bg-muted/40 p-0.5">
            <button
              type="button"
              class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs font-medium transition-all duration-150"
              :class="viewMode === 'grid'
                ? 'bg-card shadow-sm text-foreground'
                : 'text-muted-foreground hover:text-foreground hover:bg-card/60'"
              @click="viewMode = 'grid'"
              :aria-label="t('queue.viewGrid')"
              :aria-pressed="viewMode === 'grid'"
            >
              <LayoutGrid :size="14" />
              Grid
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
          <button
            type="button"
            class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
            :disabled="tickets.loading"
            @click="loadQueue"
          >
            <RefreshCcw :size="16" aria-hidden="true" />
            {{ t('queue.refresh') }}
          </button>
        </div>
      </template>
    </AppPageHeader>

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4 mb-6">
      <StatCard
        v-for="(stat, i) in stats"
        :key="stat.key"
        :label="stat.label"
        :value="stat.value"
        :sublabel="stat.caption"
        :icon="stat.icon"
        :accent="stat.accent"
        :animation-delay="`${i * 80}ms`"
      />
    </section>

    <div v-if="tickets.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ tickets.error }}</span>
    </div>



    <!-- Kanban View (Desktop) -->
    <div v-if="viewMode === 'kanban'" class="hidden md:block w-full mt-4">
      <TicketKanbanBoard :tickets="tickets.queue || []" @card-click="(ticket) => $router.push(`/tickets/${ticket.id}`)" />
    </div>

    <!-- Grid View (Desktop) -->
    <div v-if="viewMode === 'grid'" class="hidden md:grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      <div v-if="tickets.loading" class="col-span-full py-10 text-center text-muted-foreground">
        {{ t('queue.loading') }}
      </div>
      <TransitionGroup
        v-else
        name="queue-card"
        tag="div"
        class="contents"
        :style="{ '--queue-card-base-delay': '0ms' }"
      >
        <div
          v-for="(ticket, index) in tickets.queue"
          :key="'grid-' + ticket.id"
          :class="[
            'bg-card border border-border rounded-xl shadow-sm hover:border-emerald-500/50 hover:shadow-md cursor-pointer flex flex-col overflow-hidden group relative',
            'transition-all duration-200 ease-out motion-reduce:transition-none',
            'opacity-100 scale-100'
          ]"
          :style="{ animationDelay: `${Math.min(index, 11) * 40}ms` }"
          @click="$router.push(`/tickets/${ticket.id}`)"
        >
          <div class="p-5 flex-1 flex flex-col">
            <div class="flex justify-between items-center mb-4">
              <StatusPill :value="ticket.status" />
              <span class="text-[10px] uppercase tracking-wider font-semibold text-muted-foreground/80">{{ formatDate(ticket.created_at) }}</span>
            </div>

            <h3 class="font-semibold text-base text-foreground line-clamp-2 leading-tight group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors duration-150 mb-2">
              {{ ticket.title }}
            </h3>

            <p class="text-sm text-muted-foreground flex items-center gap-1.5 mb-4">
              <User :size="14" class="opacity-70" />
              <span class="truncate">{{ ticket.client?.name ?? '—' }}</span>
            </p>

            <div class="mt-auto pt-4 border-t border-border/40">
              <p class="font-medium text-sm text-foreground flex items-center gap-1.5 mb-1">
                <FileText :size="14" class="text-muted-foreground" />
                <span class="truncate">{{ ticket.service?.name ?? '—' }}</span>
              </p>
              <p class="text-xs text-muted-foreground pl-5 truncate">
                {{ t('queue.table.claimant') }}: {{ ticket.claim?.claimed_by?.name ?? t('queue.unclaimed') }}
              </p>
            </div>
          </div>

          <div class="px-5 py-3 bg-muted/20 border-t border-border flex flex-col gap-2">
             <div class="flex items-center justify-between">
               <span class="font-mono-tabular text-xs truncate bg-background px-1.5 py-0.5 rounded border border-border/50" :title="ticket.id">#{{ ticket.id.slice(-8) }}</span>
               <span :class="artaClass(ticket)" class="font-mono-tabular text-xs font-medium">
                  {{ ticket.arta_metric?.due_date ? formatDate(ticket.arta_metric.due_date) : '—' }}
                  <template v-if="ticket.arta_metric?.remaining_time != null">
                    <span class="mx-0.5 text-muted-foreground">·</span>
                    {{ formatHours(ticket.arta_metric.remaining_time) }}
                  </template>
                </span>
             </div>
          </div>
        </div>
      </TransitionGroup>

      <div v-if="!tickets.loading && !tickets.queue.length" class="col-span-full">
        <EmptyState
          variant="editorial"
          :title="t('queue.empty.title')"
          :description="t('queue.empty.description')"
        >
          <template #icon><Inbox :size="22" /></template>
        </EmptyState>
      </div>
    </div>

    <!-- Grid View (Mobile) -->
    <div class="block md:hidden grid grid-cols-1 gap-4">
      <div v-if="tickets.loading" class="col-span-full py-10 text-center text-muted-foreground">
        {{ t('queue.loading') }}
      </div>
      <div
        v-for="ticket in tickets.queue"
        v-else
        :key="ticket.id"
        class="bg-card border border-border rounded-xl shadow-sm hover:border-emerald-500/50 hover:shadow-md cursor-pointer flex flex-col overflow-hidden group relative transition-all duration-200 ease-out motion-reduce:transition-none"
        @click="$router.push(`/tickets/${ticket.id}`)"
      >
        <div class="p-5 flex-1 flex flex-col">
          <div class="flex justify-between items-center mb-4">
            <StatusPill :value="ticket.status" />
            <span class="text-[10px] uppercase tracking-wider font-semibold text-muted-foreground/80">{{ formatDate(ticket.created_at) }}</span>
          </div>

          <h3 class="font-semibold text-base text-foreground line-clamp-2 leading-tight group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors duration-150 mb-2">
            {{ ticket.title }}
          </h3>

          <p class="text-sm text-muted-foreground flex items-center gap-1.5 mb-4">
            <User :size="14" class="opacity-70" />
            <span class="truncate">{{ ticket.client?.name ?? '—' }}</span>
          </p>

          <div class="mt-auto pt-4 border-t border-border/40">
            <p class="font-medium text-sm text-foreground flex items-center gap-1.5 mb-1">
              <FileText :size="14" class="text-muted-foreground" />
              <span class="truncate">{{ ticket.service?.name ?? '—' }}</span>
            </p>
            <p class="text-xs text-muted-foreground pl-5 truncate">
              {{ t('queue.table.claimant') }}: {{ ticket.claim?.claimed_by?.name ?? t('queue.unclaimed') }}
            </p>
          </div>
        </div>

        <div class="px-5 py-3 bg-muted/20 border-t border-border flex flex-col gap-2">
           <div class="flex items-center justify-between">
             <span class="font-mono-tabular text-xs truncate bg-background px-1.5 py-0.5 rounded border border-border/50" :title="ticket.id">#{{ ticket.id.slice(-8) }}</span>
             <span :class="artaClass(ticket)" class="font-mono-tabular text-xs font-medium">
               {{ ticket.arta_metric?.due_date ? formatDate(ticket.arta_metric.due_date) : '—' }}
             </span>
           </div>
        </div>
      </div>

      <div v-if="!tickets.loading && !tickets.queue.length" class="col-span-full">
        <EmptyState
          variant="editorial"
          :title="t('queue.empty.title')"
          :description="t('queue.empty.description')"
        >
          <template #icon><Inbox :size="22" /></template>
        </EmptyState>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import {
    AlertCircle,
    LayoutGrid,
    Trello,
    Clock,
    Inbox,
    Play,
    RefreshCcw,
    ShieldAlert,
    UserCheck,
    User,
    FileText
} from 'lucide-vue-next';
import EmptyState from '@/components/EmptyState.vue';
import StatusPill from '@/components/StatusPill.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import TicketKanbanBoard from '@/components/TicketKanbanBoard.vue';
import { useAuthStore } from '@/stores/auth';
import { useTicketsStore } from '@/stores/tickets';
import { useOfficesStore } from '@/stores/offices';
import { formatDate } from '@/utils/format';
import { useI18n } from '@/composables/useI18n';
import { formatHours, parseTime } from '@/composables/useARTACountdown';

const { t } = useI18n();
const auth = useAuthStore();
const tickets = useTicketsStore();
const offices = useOfficesStore();
const viewMode = ref('kanban');

const waitingCount = computed(() => tickets.queue.filter((ticket) => ticket.status === 'submitted').length);
const openCount = computed(() => tickets.queue.filter((ticket) => ticket.status === 'open').length);
const progressCount = computed(() => tickets.queue.filter((ticket) => ticket.status === 'in_progress').length);
const riskCount = computed(() => tickets.queue.filter((ticket) => ticket.arta_metric?.warned_at || ticket.arta_metric?.breached).length);

const userOffices = computed(() => {
    return auth.user?.offices?.map(o => o.name).join(', ') || '';
});

const stats = computed(() => [
  { key: 'waiting',  label: t('queue.stats.waiting.label', 'Waiting'),  value: waitingCount.value,  icon: Clock,       accent: '#d97706', caption: t('queue.stats.waiting.caption', 'Submitted tickets') },
  { key: 'open',  label: t('queue.stats.open.label', 'Open'),  value: openCount.value,  icon: UserCheck,    accent: 'var(--color-primary)', caption: t('queue.stats.open.caption', 'Assigned tickets') },
  { key: 'progress', label: t('queue.stats.progress.label', 'In Progress'), value: progressCount.value, icon: Play,         accent: '#059669', caption: t('queue.stats.progress.caption', 'Currently active') },
  { key: 'risk',     label: t('queue.stats.risk.label', 'At Risk'),     value: riskCount.value,     icon: ShieldAlert,  accent: '#dc2626', caption: t('queue.stats.risk.caption', 'ARTA deadline near') },
]);

onMounted(async () => {
    loadQueue()
    const officeIds = [...new Set(auth.user?.offices?.map(o => o.id).filter(Boolean) ?? [])]
    for (const id of officeIds) {
        if (!offices.items.find(o => o.id === id)) {
            try { await offices.fetchOffice(id) } catch {}
        }
    }
    artaTick = setInterval(() => {
        const now = new Date()
        const ph = new Date(now.toLocaleString('en-US', { timeZone: 'Asia/Manila' }))
        const day = ph.getDay()
        const minutes = ph.getHours() * 60 + ph.getMinutes()
        for (const t of tickets.queue) {
            if (t.arta_metric?.remaining_time == null || t.arta_metric.remaining_time <= 0) continue
            const offId = t.current_office_id ?? t.office_id
            if (!offId) { t.arta_metric.remaining_time = Math.max(0, t.arta_metric.remaining_time - 1 / 3600); continue }
            const office = offices.items.find(o => o.id === offId)
            const schedule = (office?.schedules && Array.isArray(office.schedules) && office.schedules.length > 0) ? office.schedules : null
            if (!schedule) { t.arta_metric.remaining_time = Math.max(0, t.arta_metric.remaining_time - 1 / 3600); continue }
            const daySch = schedule.find(s => s.day_of_week === day)
            if (!daySch || daySch.is_closed) continue
            const open = parseTime(daySch.open_time)
            const close = parseTime(daySch.close_time)
            if (minutes >= open && minutes < close) {
                t.arta_metric.remaining_time = Math.max(0, t.arta_metric.remaining_time - 1 / 3600)
            }
        }
    }, 1000)
})

let artaTick = null

onUnmounted(() => clearInterval(artaTick))

function loadQueue() {
    return tickets.fetchQueue();
}

function artaClass(ticket) {
    if (ticket.arta_metric?.breached) return 'text-red-600 dark:text-red-400';
    if (ticket.arta_metric?.warned_at) return 'text-amber-600';
    return 'text-emerald-600';
}

</script>

<style scoped>
/* Grid view: staggered entrance (caps at 12 cards to avoid huge delays) */
.queue-card-enter-active {
    animation: queue-card-enter 350ms cubic-bezier(0.16, 1, 0.3, 1) both;
}
.queue-card-leave-active {
    transition: opacity 200ms ease-in, transform 200ms ease-in;
}
.queue-card-leave-to {
    opacity: 0;
    transform: scale(0.95);
}
.queue-card-move {
    transition: transform 300ms cubic-bezier(0.4, 0, 0.2, 1);
}
@keyframes queue-card-enter {
    from { opacity: 0; transform: translateY(12px) scale(0.96); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

@media (prefers-reduced-motion: reduce) {
    .queue-card-enter-active {
        animation: none !important;
        transition: none !important;
    }
}
</style>
