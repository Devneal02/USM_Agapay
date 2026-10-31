<template>
  <div class="app-page">
    <AppPageHeader
      class="!mb-0 sm:!mb-0"
      :title="t('nav.items.tickets')"
      :subtitle="t('ticket.list.subtitle')"
    >
      <template #actions>
        <!-- View toggle — hidden for clients -->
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
    <div class="toolbar tickets-toolbar">
      <div class="tickets-toolbar-row">
        <div class="relative flex-1 min-w-0">
          <Search
            class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground pointer-events-none"
            aria-hidden="true"
          />
          <input
            v-model.trim="filters.search"
            type="search"
            class="input pl-9 w-full text-xs sm:text-sm h-8.5 sm:h-9"
            :placeholder="auth.isClient ? t('ticket.list.searchPlaceholderClient') : t('ticket.list.searchPlaceholder')"
            :aria-label="t('ticket.list.searchAria')"
          >
        </div>

        <select
          v-show="viewMode !== 'kanban'"
          v-model="filters.status"
          class="select status-select text-xs sm:text-sm h-8.5 sm:h-9"
          :aria-label="t('ticket.list.filterStatus')"
        >
          <option value="">{{ t('ticket.list.allStatuses') }}</option>
          <option v-for="status in statuses" :key="status.value" :value="status.value">
            {{ status.label }}
          </option>
        </select>
      </div>

      <div v-show="viewMode !== 'kanban'" class="tickets-toolbar-filters hidden md:flex">
        <select
          v-if="userOffices.length > 1"
          v-model="filters.office_id"
          class="select office-select"
          aria-label="Filter by office"
        >
          <option value="">All offices</option>
          <option v-for="office in userOffices" :key="office.id" :value="office.id">
            {{ office.name }}
          </option>
        </select>

        <SearchableSelect
          v-if="auth.hasPermission('tickets.open')"
          v-model="filters.service_id"
          :options="serviceFilterOptions"
          option-value="id"
          option-label="label"
          :placeholder="t('ticket.list.allServices')"
          clearable
          searchable
          :search-threshold="8"
          :search-placeholder="t('ticket.list.searchServicePlaceholder', 'Search services...')"
          :aria-label="t('ticket.list.columns.service')"
          class="service-select"
        />
      </div>

      <button v-if="auth.hasPermission('tickets.open')" type="button" class="btn btn-ghost reset-btn hidden md:inline-flex" @click="resetFilters">
        <RotateCcw class="h-4 w-4" aria-hidden="true" />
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
          <div class="flex justify-between items-center mb-4">
            <div class="flex items-center gap-1.5 flex-wrap">
              <StatusBadge :status="ticket.status" size="sm" />
              <StatusBadge type="arta" :status="ticket.service?.arta_classification" size="sm" />
              <StatusBadge type="priority" :status="ticket.service?.priority_level" size="sm" />
            </div>
          </div>
          
          <div class="flex justify-between items-start gap-4 mb-2">
            <h3 class="font-semibold text-base text-foreground line-clamp-2 leading-tight group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
              {{ ticket.title }}
            </h3>
            <span class="text-xs text-muted-foreground whitespace-nowrap shrink-0 mt-0.5">
              {{ formatDate(ticket.created_at) }}
            </span>
          </div>
          
            <p class="text-sm text-muted-foreground flex items-center gap-1.5 mb-4">
            <User :size="14" class="opacity-70" />
            <span class="truncate">{{ ticket.client?.name ?? t('common.currentUser') }}</span>
          </p>
          
          <div class="mt-auto pt-4 border-t border-border/40 space-y-1">
            <p class="font-medium text-sm text-foreground flex items-center gap-1.5 min-w-0">
              <Layers :size="14" class="text-muted-foreground shrink-0" /> 
              <span class="truncate">{{ ticket.service?.name ?? '—' }}</span>
            </p>
            <p class="font-medium text-sm text-foreground flex items-center gap-1.5 min-w-0">
              <Building2 :size="14" class="text-muted-foreground shrink-0" />
              <span class="truncate">{{ ticket.current_office?.name ?? ticket.office?.name ?? '—' }}</span>
            </p>
          </div>
         </div>

        <div class="px-5 py-3 bg-muted/20 border-t border-border flex justify-between items-center gap-2">
           <div class="flex items-center text-xs text-muted-foreground shrink-0">
               <span class="font-mono text-xs bg-background px-1.5 py-0.5 rounded border border-border/50" :title="ticket.id">#{{ ticket.id.slice(-8) }}</span>
           </div>
           <div v-if="!auth.isClient" class="flex items-center justify-end min-w-0 grow">
              <p v-if="ticket.arta_metric?.due_date && ['open', 'in_progress', 'submitted'].includes(ticket.status)" :class="artaDueClass(ticket)" class="text-xs font-semibold flex items-center gap-1 truncate min-w-0">
                <Clock :size="12" class="shrink-0" />
                <span>{{ formatDate(ticket.arta_metric.due_date) }}</span>
                <template v-if="ticket.arta_metric?.remaining_time != null">
                  <span class="mx-0.5 text-muted-foreground">·</span>
                  <span>{{ formatHours(ticket.arta_metric.remaining_time) }}</span>
                </template>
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
        :action-label="(auth.isClient || auth.hasPermission('tickets.create')) ? t('dashboard.client.newRequest', 'New Request') : ''"
        @action="$router.push('/tickets/new')"
        class="col-span-full"
      >
        <template #icon><Inbox :size="22" /></template>
      </EmptyState>
    </div>

    <div class="space-y-3 sm:space-y-4 md:hidden">
      <div v-if="tickets.loading && !tickets.items.length" class="space-y-3 sm:space-y-4" aria-busy="true" aria-live="polite">
        <SkeletonLoader
          v-for="n in 4"
          :key="'mobile-skel-' + n"
          type="card"
        />
      </div>

      <TransitionGroup
        v-else
        tag="div"
        class="space-y-4"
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
        class="block rounded-xl border border-border bg-card transition-all duration-200 hover:border-emerald-500/50 hover:shadow-md motion-reduce:transition-none flex flex-col overflow-hidden group relative"
      >
        <div class="p-3.5 sm:p-5 flex-1 flex flex-col">
          <div class="flex justify-between items-center mb-2.5 sm:mb-4">
            <div class="flex items-center gap-1.5 flex-wrap">
              <StatusBadge :status="ticket.status" size="sm" />
              <StatusBadge type="arta" :status="ticket.service?.arta_classification" size="sm" />
              <StatusBadge type="priority" :status="ticket.service?.priority_level" size="sm" />
            </div>
          </div>
          
          <div class="flex justify-between items-start gap-3 sm:gap-4 mb-2">
            <h3 class="font-semibold text-sm sm:text-base text-foreground line-clamp-2 leading-tight group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
              {{ ticket.title }}
            </h3>
            <span class="text-[11px] sm:text-xs text-muted-foreground whitespace-nowrap shrink-0 mt-0.5">
              {{ formatDate(ticket.created_at) }}
            </span>
          </div>
          
          <p class="text-xs sm:text-sm text-muted-foreground flex items-center gap-1.5 mb-3 sm:mb-4">
            <User :size="14" class="opacity-70 shrink-0" />
            <span class="truncate">{{ ticket.client?.name ?? t('common.currentUser') }}</span>
          </p>
          
          <div class="mt-auto pt-3 sm:pt-4 border-t border-border/40 space-y-1">
            <p class="font-medium text-xs sm:text-sm text-foreground flex items-center gap-1.5 min-w-0">
              <Layers :size="14" class="text-muted-foreground shrink-0" /> 
              <span class="truncate">{{ ticket.service?.name ?? '—' }}</span>
            </p>
            <p class="font-medium text-xs sm:text-sm text-foreground flex items-center gap-1.5 min-w-0">
              <Building2 :size="14" class="text-muted-foreground shrink-0" />
              <span class="truncate">{{ ticket.current_office?.name ?? ticket.office?.name ?? '—' }}</span>
            </p>
          </div>
        </div>

        <div class="px-3.5 sm:px-5 py-2.5 sm:py-3 bg-muted/20 border-t border-border flex justify-between items-center gap-2">
           <div class="flex items-center text-xs text-muted-foreground shrink-0">
               <span class="font-mono text-xs bg-background px-1.5 py-0.5 rounded border border-border/50" :title="ticket.id">#{{ ticket.id.slice(-8) }}</span>
           </div>
           <div class="flex items-center justify-end min-w-0 grow">
              <p v-if="ticket.arta_metric?.due_date && ['open', 'in_progress', 'submitted'].includes(ticket.status)" :class="artaDueClass(ticket)" class="text-xs font-semibold flex items-center gap-1 truncate min-w-0">
                <Clock :size="12" class="shrink-0" />
                <span>{{ formatDate(ticket.arta_metric.due_date) }}</span>
                <template v-if="ticket.arta_metric?.remaining_time != null">
                  <span class="mx-0.5 text-muted-foreground">·</span>
                  <span>{{ formatHours(ticket.arta_metric.remaining_time) }}</span>
                </template>
              </p>
              <p v-else class="text-xs text-muted-foreground font-medium">
                {{ t('ticket.list.noDueDate') }}
              </p>
           </div>
        </div>
      </RouterLink>
      </TransitionGroup>

      <div
        v-if="!tickets.loading && !tickets.items.length && !tickets.error"
        class="flex flex-col items-center justify-center rounded-lg border border-dashed border-border bg-muted/20 py-16 text-center mt-4"
      >
        <Inbox size="32" class="mb-3 text-muted-foreground" />
        <h3 class="text-lg font-semibold text-foreground">{{ t('ticket.list.noResults') }}</h3>
        <p class="mt-1 max-w-sm text-sm text-muted-foreground mb-4">
          {{ t('ticket.list.noResultsDesc') }}
        </p>
        <RouterLink
          v-if="auth.isClient || auth.hasPermission('tickets.create')"
          to="/tickets/new"
          class="btn btn-primary"
        >
          <Plus :size="16" aria-hidden="true" />
          {{ t('dashboard.client.newRequest', 'New Request') }}
        </RouterLink>
      </div>
    </div>

    <!-- Pagination -->
    <AppPagination
      v-if="tickets.pagination.total > 0"
      :current-page="tickets.pagination.current_page"
      :total-pages="tickets.pagination.last_page"
      :total-items="tickets.pagination.total"
      item-label="tickets"
      :disabled="tickets.loading"
      custom-class="mt-4"
      @change="goToPage"
    />
  </div>
</template>

<script setup>
import { onMounted, onUnmounted, reactive, ref, watch, computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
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
    Layers,
    Building2,
} from 'lucide-vue-next';
import EmptyState from '@/components/EmptyState.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import AppPagination from '@/components/AppPagination.vue';
import TicketKanbanBoard from '@/components/TicketKanbanBoard.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { useAuthStore } from '@/stores/auth';
import { useTicketsStore } from '@/stores/tickets';
import { useServicesStore } from '@/stores/services';
import { useOfficesStore } from '@/stores/offices';
import { useFormat } from '@/composables/useFormat';
import { formatDate, formatDateTime, statusLabel } from '@/utils/format';
import { useI18n } from '@/composables/useI18n';
import { formatHours, parseTime } from '@/composables/useARTACountdown';

const auth = useAuthStore();
const route = useRoute();
const tickets = useTicketsStore();
const services = useServicesStore();
const offices = useOfficesStore();

const serviceFilterOptions = computed(() =>
    services.items.map((service) => ({ id: service.id, label: service.name })),
);
const userOffices = computed(() => auth.user?.offices ?? []);
const { t, locale } = useI18n();
const { formatDateTime: formatDateTimeLocale } = useFormat();

const viewMode = ref(auth.isClient ? 'grid' : 'kanban');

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
    status: route.query.status || '',
    service_id: '',
    office_id: '',
    page: 1,
});

let timer = null;

watch([
    () => filters.search,
    () => filters.status,
    () => filters.service_id,
    () => filters.office_id,
], () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => {
        filters.page = 1;
        loadTickets();
    }, 250);
});

onMounted(async () => {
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

function params() {
    let statusParam = filters.status || undefined;
    if (statusParam === 'cancelled') {
        statusParam = 'cancelled_by_client,cancelled_by_office';
    }

    return {
        search: filters.search || undefined,
        status: statusParam,
        service_id: filters.service_id || undefined,
        office_id: filters.office_id || undefined,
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
    filters.office_id = '';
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
</script>

<style scoped>
/* Mobile styles (< 640px) */
@media (max-width: 639px) {
  .tickets-toolbar {
    margin-top: 0 !important;
    display: flex;
    flex-direction: column;
    gap: 0.5rem !important;
    padding: 0.5rem;
  }

  /* Override global 100% width rule for direct children */
  .tickets-toolbar > * {
    width: 100% !important;
    max-width: none !important;
  }

  .tickets-toolbar-row {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 0.5rem;
    width: 100%;
  }

  .tickets-toolbar-row .relative {
    flex: 1 1 auto !important;
    width: auto !important;
  }

  .tickets-toolbar-row .status-select {
    flex: 0 0 35%;
    width: 35% !important;
    min-width: 110px;
    max-width: 150px;
    padding-top: 0.3rem;
    padding-bottom: 0.3rem;
    font-size: 0.8125rem;
  }

  .tickets-toolbar-row .input {
    padding-top: 0.3rem;
    padding-bottom: 0.3rem;
    font-size: 0.8125rem;
  }
}

/* Desktop/Tablet styles (>= 640px) */
@media (min-width: 640px) {
  .tickets-toolbar {
    margin-top: 0 !important;
    display: flex;
    flex-direction: row;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.625rem;
  }

  .tickets-toolbar-row {
    display: flex;
    align-items: center;
    flex: 1;
    min-width: 0;
    gap: 0.625rem;
  }

  .tickets-toolbar-row .relative {
    flex: 1;
    min-width: 0;
  }

  .tickets-toolbar-row .status-select {
    width: 155px !important;
    flex-shrink: 0;
  }

  .tickets-toolbar-filters {
    display: flex;
    align-items: center;
    gap: 0.625rem;
  }

  .tickets-toolbar-filters .office-select {
    width: 180px !important;
    flex-shrink: 0;
  }

  .tickets-toolbar-filters .service-select {
    width: 155px !important;
    flex-shrink: 0;
  }
}
</style>
