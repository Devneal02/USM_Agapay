<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('queue.kicker')"
      :title="t('queue.title')"
      :subtitle="userOffices ? `${t('queue.subtitle')} • ${userOffices}` : t('queue.subtitle')"
    >
      <template #actions>
        <div class="flex items-center gap-2">
          <button
            @click="viewMode = 'grid'"
            :class="['btn btn-ghost p-2 transition-all duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary', viewMode === 'grid' ? 'bg-muted text-foreground' : 'text-muted-foreground']"
            :title="t('queue.viewGrid')"
          >
            <LayoutGrid :size="18" />
          </button>
          <button
            @click="viewMode = 'table'"
            :class="['btn btn-ghost p-2 transition-all duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary', viewMode === 'table' ? 'bg-muted text-foreground' : 'text-muted-foreground']"
            :title="t('queue.viewList')"
          >
            <List :size="18" />
          </button>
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
    </section>

    <div v-if="tickets.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ tickets.error }}</span>
    </div>



    <Transition mode="out-in" name="queue-fade">
      <div :key="viewMode">
        <!-- Grid View -->
        <div v-if="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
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
                   </span>
                 </div>
                 <div class="flex justify-end gap-2" v-if="['in_progress', 'open'].includes(ticket.status)">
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

        <!-- Table View -->
        <div v-else class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>{{ t('queue.table.ticket') }}</th>
                <th>{{ t('queue.table.client') }}</th>
                <th>{{ t('queue.table.service') }}</th>
                <th>{{ t('queue.table.status') }}</th>
                <th>{{ t('queue.table.claimant') }}</th>
                <th>{{ t('queue.table.arta') }}</th>
                <th class="text-right">{{ t('common.actions') }}</th>
              </tr>
            </thead>
            <TransitionGroup tag="tbody" name="queue-row">
              <tr v-if="tickets.loading" key="loading">
                <td colspan="7" class="text-muted-foreground">{{ t('queue.loading') }}</td>
              </tr>

              <tr
                v-for="ticket in tickets.queue"
                v-else
                :key="ticket.id"
                class="table-row-action"
                @click="$router.push(`/tickets/${ticket.id}`)"
              >
                <td>
                  <span class="font-mono-tabular text-xs text-muted-foreground">{{ ticket.id }}</span>
                  <p class="mt-1 max-w-[18rem] truncate font-semibold text-foreground">{{ ticket.title }}</p>
                </td>
                <td>
                  <p class="font-medium text-foreground">{{ ticket.client?.name ?? '—' }}</p>
                  <p class="text-xs text-muted-foreground">{{ ticket.client?.email ?? '' }}</p>
                </td>
                <td>
                  <p class="font-medium text-foreground">{{ ticket.service?.name ?? '—' }}</p>
                  <p class="text-xs text-muted-foreground">{{ ticket.current_office?.name ?? '—' }}</p>
                </td>
                <td><StatusPill :value="ticket.status" /></td>
                <td>
                  <span class="text-sm text-muted-foreground">{{ ticket.claim?.claimed_by?.name ?? t('queue.unclaimed') }}</span>
                </td>
                <td>
                  <span :class="artaClass(ticket)" class="font-mono-tabular text-xs font-medium">
                    {{ ticket.arta_metric?.due_date ? formatDate(ticket.arta_metric.due_date) : '—' }}
                  </span>
                </td>
                <td class="text-right">
                  <div class="flex justify-end gap-2">


                    <button
                      type="button"
                      class="btn btn-ghost"
                      @click.stop="$router.push(`/tickets/${ticket.id}`)"
                    >
                      {{ t('queue.actions.open') }}
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="!tickets.loading && !tickets.queue.length" key="empty">
                <td colspan="7">
                  <EmptyState
                    variant="editorial"
                    :title="t('queue.empty.title')"
                    :description="t('queue.empty.description')"
                  >
                    <template #icon><Inbox :size="22" /></template>
                  </EmptyState>
                </td>
              </tr>
            </TransitionGroup>
          </table>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import {
    AlertCircle,
    Clock,
    Inbox,
    Play,
    RefreshCcw,
    ShieldAlert,
    UserCheck,
    LayoutGrid,
    List,
    User,
    FileText
} from 'lucide-vue-next';
import EmptyState from '@/components/EmptyState.vue';
import StatusPill from '@/components/StatusPill.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import EditorialStatCard from '@/components/EditorialStatCard.vue';
import { useAuthStore } from '@/stores/auth';
import { useTicketsStore } from '@/stores/tickets';
import { formatDate } from '@/utils/format';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();
const auth = useAuthStore();
const tickets = useTicketsStore();
const viewMode = ref('grid');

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

onMounted(loadQueue);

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

/* Table view: row stagger */
.queue-row-enter-active {
    transition: opacity 300ms ease-out, transform 300ms ease-out;
}
.queue-row-enter-from {
    opacity: 0;
    transform: translateX(-8px);
}

/* View-mode fade */
.queue-fade-enter-active,
.queue-fade-leave-active {
    transition: opacity 200ms ease-out;
}
.queue-fade-enter-from,
.queue-fade-leave-to {
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .queue-card-enter-active,
    .queue-row-enter-active,
    .queue-fade-enter-active,
    .queue-fade-leave-active {
        animation: none !important;
        transition: none !important;
    }
}
</style>
