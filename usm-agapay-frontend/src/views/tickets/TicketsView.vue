<template>
  <div class="app-page">
    <AppPageHeader
      :title="t('nav.items.tickets')"
      :subtitle="t('ticket.list.subtitle')"
    >
      <template #actions>
        <!-- View toggle - hidden for clients -->
        <div v-if="!auth.isClient" class="hidden md:flex items-center gap-0.5 rounded-lg border border-border bg-muted/40 p-0.5">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs font-medium transition-all duration-150"
            :class="viewMode === 'grid'
              ? 'bg-card shadow-sm text-foreground'
              : 'text-muted-foreground hover:text-foreground hover:bg-card/60'"
            @click="viewMode = 'grid'"
            :aria-label="t('ticket.list.gridView')"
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
      </template>
    </AppPageHeader>

    <!-- Filter toolbar -->
    <div class="toolbar">
      <div class="relative min-w-0 flex-1 w-full sm:w-auto">
        <Search
          class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground pointer-events-none"
          aria-hidden="true"
        />
        <input
          v-model.trim="filters.search"
          type="search"
          class="input pl-9"
          :placeholder="auth.isClient ? t('ticket.list.searchPlaceholderClient') : t('ticket.list.searchPlaceholder')"
          :aria-label="t('ticket.list.searchAria')"
        >
      </div>

      <div v-show="viewMode !== 'kanban' || isMobile" class="flex gap-1.5 sm:gap-2.5 w-full sm:w-auto">
        <select
          v-model="filters.status"
          class="select flex-1 sm:max-w-[155px]"
          :aria-label="t('ticket.list.filterStatus')"
        >
          <option value="">{{ t('ticket.list.allStatuses') }}</option>
          <option v-for="status in statuses" :key="status.value" :value="status.value">
            {{ status.label }}
          </option>
        </select>

        <select
          v-if="auth.hasPermission('tickets.open')"
          v-model="filters.service_id"
          class="select flex-1 sm:max-w-[155px]"
          :aria-label="t('ticket.list.columns.service')"
        >
          <option value="">{{ t('ticket.list.allServices') }}</option>
          <option v-for="service in services.items" :key="service.id" :value="service.id">
            {{ service.name }}
          </option>
        </select>
      </div>

      <button v-if="auth.hasPermission('tickets.open')" type="button" class="inline-flex h-9 items-center justify-center rounded-md border border-input bg-background px-4 text-sm font-medium transition-colors hover:bg-muted hover:text-foreground" @click="resetFilters">
        <RotateCcw class="mr-2 h-4 w-4" aria-hidden="true" />
        {{ t('ticket.list.reset') }}
      </button>
    </div>

    <div v-if="tickets.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ tickets.error }}</span>
    </div>

    <!-- Kanban View (Desktop) -->
    <div v-if="viewMode === 'kanban' && !auth.isClient" class="hidden md:block w-full mt-4">
      <TicketKanbanBoard v-if="!tickets.loading || tickets.items.length" :tickets="tickets.items" @card-click="(ticket) => $router.push(`/tickets/${ticket.id}`)" />
      <div v-else class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4">
        <SkeletonLoader v-for="n in 5" :key="n" type="card" />
      </div>
    </div>


    <!-- Grid View (Desktop) -->
    <div v-if="viewMode === 'grid' || auth.isClient" class="hidden md:grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      <div v-if="tickets.loading && !tickets.items.length" class="col-span-full grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        <SkeletonLoader
          v-for="n in 6"
          :key="n"
          type="card"
        />
      </div>
      <TransitionGroup
        v-else
        tag="div"
        class="contents"
        enter-active-class="transition-all duration-300 ease-out motion-reduce:transition-none motion-reduce:duration-0"
        enter-from-class="opacity-0 translate-y-2"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition-all duration-200 ease-in motion-reduce:transition-none motion-reduce:duration-0"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
        move-class="transition-transform duration-300 ease-out motion-reduce:transition-none motion-reduce:duration-0"
      >
      <div
        v-for="ticket in tickets.items"
        :key="'grid-' + ticket.id"
        class="bg-card border border-border rounded-xl shadow-sm hover:border-emerald-500/50 hover:shadow-md cursor-pointer transition-all flex flex-col overflow-hidden group relative"
        @click="$router.push(`/tickets/${ticket.id}`)"
      >
        <div class="p-5 flex-1 flex flex-col">
          <div class="flex justify-between items-center gap-2 mb-4 min-w-0">
            <StatusBadge :status="ticket.status" class="shrink-0" />
            <span class="text-[10px] uppercase tracking-wider font-semibold text-muted-foreground/80 truncate min-w-0 text-right">{{ formatDateTimeShort(ticket.updated_at) }}</span>
          </div>
          
          <h3 class="font-semibold text-base text-foreground line-clamp-2 leading-tight group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors mb-2">
            {{ ticket.title }}
          </h3>
          
            <p class="text-sm text-muted-foreground flex items-center gap-1.5 mb-4 min-w-0">
            <User :size="14" class="opacity-70 shrink-0" />
            <span class="truncate min-w-0" :title="ticket.client?.name">{{ ticket.client?.name ?? t('common.currentUser') }}</span>
          </p>
          
          <div class="mt-auto pt-4 border-t border-border/40 min-w-0">
            <p class="font-medium text-sm text-foreground flex items-center gap-1.5 mb-1 min-w-0">
              <FileText :size="14" class="text-muted-foreground shrink-0" /> 
              <span class="truncate min-w-0" :title="ticket.service?.name">{{ ticket.service?.name ?? '-' }}</span>
            </p>
            <p class="text-xs text-muted-foreground pl-5 truncate" :title="ticket.current_office?.name ?? ticket.office?.name ?? ''">
              {{ ticket.current_office?.name ?? ticket.office?.name ?? '-' }}
            </p>
          </div>
         </div>

        <div class="px-5 py-3 bg-muted/20 border-t border-border flex justify-between items-center">
           <div :class="['flex items-center text-xs text-muted-foreground truncate pr-2', auth.isClient ? 'w-full' : 'w-1/2']">
               <span class="font-mono text-xs truncate bg-background px-1.5 py-0.5 rounded border border-border/50" :title="ticket.id">#{{ ticket.id.slice(-8) }}</span>
           </div>
           <div v-if="!auth.isClient" class="flex items-center justify-end w-1/2 text-right">
              <p v-if="ticket.arta_metric?.due_date && ['open', 'in_progress', 'submitted'].includes(ticket.status)" :class="artaDueClass(ticket)" class="text-xs font-semibold flex items-center gap-1">
                <Clock :size="12" />
                {{ t('ticket.list.due') }}
                {{ formatDate(ticket.arta_metric.due_date) }}
                <span class="mx-0.5 text-muted-foreground">·</span>
                {{ formatHours(ticket.arta_metric.remaining_time) }}
                {{ t('ticket.list.remaining') }}
              </p>
              <p v-else class="text-xs text-muted-foreground font-medium">
                {{ t('ticket.list.noDueDate') }}
              </p>
           </div>
        </div>
      </div>
      </TransitionGroup>

      <EmptyState
        v-if="!tickets.loading && !tickets.items.length && !tickets.error"
        :title="t('ticket.list.noResults')"
        :description="t('ticket.list.noResultsDesc')"
        class="col-span-full"
      >
        <template #icon><Inbox :size="22" /></template>
      </EmptyState>
    </div>

    <div class="space-y-3 md:hidden">
      <div v-if="tickets.loading && !tickets.items.length" class="space-y-3" aria-busy="true" aria-live="polite">
        <SkeletonLoader
          v-for="n in 4"
          :key="'mobile-skel-' + n"
          type="card"
        />
      </div>

      <TransitionGroup
        v-else
        tag="div"
        class="space-y-3"
        enter-active-class="transition-all duration-300 ease-out motion-reduce:transition-none motion-reduce:duration-0"
        enter-from-class="opacity-0 translate-y-2"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition-all duration-200 ease-in motion-reduce:transition-none motion-reduce:duration-0"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
        move-class="transition-transform duration-300 ease-out motion-reduce:transition-none motion-reduce:duration-0"
      >
      <RouterLink
        v-for="ticket in tickets.items"
        :key="ticket.id"
        :to="`/tickets/${ticket.id}`"
        class="block rounded-lg border border-border bg-card p-4 transition-colors duration-200 hover:border-emerald-500/50 motion-reduce:transition-none"
      >
        <div class="flex items-center justify-between gap-2 min-w-0">
          <span class="font-mono text-xs text-muted-foreground tabular-nums truncate min-w-0">{{ ticket.id }}</span>
          <StatusBadge :status="ticket.status" class="shrink-0" />
        </div>
        <p class="mt-2 font-semibold text-foreground">{{ ticket.title }}</p>
        <p class="mt-1 text-sm text-muted-foreground">{{ ticket.service?.name ?? '-' }}</p>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-x-2 gap-y-1 text-xs text-muted-foreground">
          <span class="min-w-0 truncate">{{ formatDate(ticket.created_at) }}</span>
          <span class="shrink-0 font-semibold" :class="mobileStatusClass(ticket.status)">{{ statusLabel(ticket.status) }}</span>
        </div>
      </RouterLink>
      </TransitionGroup>

      <div
        v-if="!tickets.loading && !tickets.items.length && !tickets.error"
        class="flex flex-col items-center justify-center rounded-lg border border-dashed border-border bg-muted/20 py-16 text-center mt-4"
      >
        <Inbox size="32" class="mb-3 text-muted-foreground" />
        <h3 class="text-lg font-semibold text-foreground">{{ t('ticket.list.noResults') }}</h3>
        <p class="mt-1 max-w-sm text-sm text-muted-foreground">
          {{ t('ticket.list.noResultsDesc') }}
        </p>
      </div>
    </div>

    <!-- Pagination - hidden in kanban mode -->
    <div v-show="viewMode !== 'kanban' || isMobile" class="mt-4 flex flex-wrap items-center justify-between gap-3">
      <p class="text-sm text-muted-foreground tabular-nums">
        {{ t('ticket.list.showingOf', { count: tickets.items.length, total: tickets.pagination.total }) }}
      </p>
      <div class="flex gap-2">
        <button
          type="button"
          class="btn btn-ghost"
          :disabled="tickets.pagination.current_page <= 1 || tickets.loading"
          @click="goToPage(tickets.pagination.current_page - 1)"
        >
          {{ t('ticket.list.previous') }}
        </button>
        <button
          type="button"
          class="btn btn-ghost"
          :disabled="tickets.pagination.current_page >= tickets.pagination.last_page || tickets.loading"
          @click="goToPage(tickets.pagination.current_page + 1)"
        >
          {{ t('ticket.list.next') }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, onUnmounted, reactive, ref, watch, computed } from 'vue';
import { RouterLink } from 'vue-router';
import {
    AlertCircle,
    Inbox,
    Plus,
    RotateCcw,
    LayoutGrid,
    Trello,
    Search,
    User,
    FileText,
    Clock,
} from 'lucide-vue-next';
import EmptyState from '@/components/EmptyState.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import TicketKanbanBoard from '@/components/TicketKanbanBoard.vue';
import { useAuthStore } from '@/stores/auth';
import { useTicketsStore } from '@/stores/tickets';
import { useServicesStore } from '@/stores/services';
import { useOfficesStore } from '@/stores/offices';
import { useFormat } from '@/composables/useFormat';
import { formatDate, formatDateTime, statusLabel } from '@/utils/format';
import { useI18n } from '@/composables/useI18n';
import { formatHours, parseTime } from '@/composables/useARTACountdown';

const auth = useAuthStore();
const tickets = useTicketsStore();
const services = useServicesStore();
const offices = useOfficesStore();
const { t, locale } = useI18n();
const { formatDateTime: formatDateTimeLocale } = useFormat();

const viewMode = ref(auth.isClient ? 'grid' : 'kanban');

const isMobile = ref(false);
let mobileMql = null;
let onMobileChange = null;

function initIsMobile() {
    if (typeof window === 'undefined') return;
    mobileMql = window.matchMedia('(max-width: 767px)');
    onMobileChange = (e) => { isMobile.value = e.matches; };
    isMobile.value = mobileMql.matches;
    mobileMql.addEventListener('change', onMobileChange);
}

const statuses = computed(() => {
    const list = [
        'submitted',
        'open',
        'in_progress',
        'resolved',
        'waiting_for_evaluation',
        'closed',
        'transferred',
    ];
    
    if (auth.isClient) {
        list.push('cancelled');
    } else {
        list.push('cancelled_by_client', 'cancelled_by_office');
    }
    
    return list.map((value) => ({ value, label: value === 'open' ? t('ticket.list.openStatus') : statusLabel(value) }));
});

const filters = reactive({
    search: '',
    status: '',
    service_id: '',
    page: 1,
});

let timer = null;

watch([
    () => filters.search,
    () => filters.status,
    () => filters.service_id,
], () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => {
        filters.page = 1;
        loadTickets();
    }, 250);
});

onMounted(async () => {
    initIsMobile();
    const tasks = [loadTickets()];
    if (!auth.isClient) {
        tasks.push(services.fetchServices({ per_page: 100, manage: 1 }));
    }
    await Promise.allSettled(tasks);
    if (!auth.isClient) {
        void tickets.markTicketsViewed();
    }
});

let artaTick = null
onMounted(async () => {
    if (!auth.isClient) {
        try { await offices.fetchOffices() } catch {}
    }
    artaTick = setInterval(() => {
        const now = new Date()
        const ph = new Date(now.toLocaleString('en-US', { timeZone: 'Asia/Manila' }))
        const day = ph.getDay()
        const minutes = ph.getHours() * 60 + ph.getMinutes()
        for (const t of tickets.items) {
            if (t.arta_metric?.remaining_time == null || t.arta_metric.remaining_time <= 0) continue
            if (!['open', 'in_progress', 'submitted'].includes(t.status)) continue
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

onUnmounted(() => clearInterval(artaTick))
onUnmounted(() => {
    if (mobileMql && onMobileChange) mobileMql.removeEventListener('change', onMobileChange);
})

function params() {
    let statusParam = filters.status || undefined;
    if (statusParam === 'cancelled') {
        statusParam = 'cancelled_by_client,cancelled_by_office';
    }

    return {
        search: filters.search || undefined,
        status: statusParam,
        service_id: filters.service_id || undefined,
        page: filters.page,
        per_page: 15,
    };
}

async function loadTickets() {
    await tickets.fetchTickets(params());
}

function goToPage(page) {
    filters.page = page;
    loadTickets();
}

function resetFilters() {
    filters.search = '';
    filters.status = '';
    filters.service_id = '';
    filters.page = 1;
    loadTickets();
}

// Thin wrapper preserves the previous empty-string fallback for
// falsy values; the locale-aware formatting itself comes from the
// shared `useFormat` composable so the active language drives the
// month/year name and time style.
function formatDateTimeShort(dateString) {
    if (!dateString) return '';
    return formatDateTimeLocale(dateString, {
        month: 'short',
        day: 'numeric',
        year: '2-digit',
        hour: 'numeric',
        minute: '2-digit',
    });
}

function artaDueClass(ticket) {
    if (ticket.arta_metric?.breached) return 'text-red-600 dark:text-red-400';
    if (ticket.arta_metric?.warned_at) return 'text-amber-600';
    return 'text-emerald-600';
}

function mobileStatusClass(status) {
    const map = {
        submitted: 'text-sky-600 dark:text-sky-400',
        open: 'text-blue-600 dark:text-blue-400',
        in_progress: 'text-amber-600 dark:text-amber-400',
        pending: 'text-yellow-600 dark:text-yellow-400',
        resolved: 'text-emerald-600 dark:text-emerald-400',
        waiting_for_evaluation: 'text-violet-600 dark:text-violet-400',
        closed: 'text-slate-500 dark:text-slate-400',
        transferred: 'text-blue-600 dark:text-blue-400',
        cancelled_by_client: 'text-red-600 dark:text-red-400',
        cancelled_by_office: 'text-red-600 dark:text-red-400',
        cancelled: 'text-red-600 dark:text-red-400',
    };
    return map[status] ?? 'text-muted-foreground';
}
</script>

<style scoped>
@media (max-width: 639px) {
  .toolbar {
    padding: 0.5rem;
    gap: 0.375rem;
  }

  .toolbar .select {
    padding-top: 0.3rem;
    padding-bottom: 0.3rem;
    font-size: 0.8125rem;
  }

  .toolbar .input {
    padding-top: 0.3rem;
    padding-bottom: 0.3rem;
    font-size: 0.8125rem;
  }
}
</style>
