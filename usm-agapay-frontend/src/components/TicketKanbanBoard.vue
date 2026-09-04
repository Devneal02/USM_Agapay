<template>
  <div class="kanban-root" role="region" aria-label="Ticket Kanban Board">
    <div class="kanban-board">
      <!-- Column -->
      <div
        v-for="col in kanbanColumns"
        :key="col.id"
        class="kanban-column"
        :aria-label="`${col.title} column`"
      >
        <!-- Column Header -->
        <div class="kanban-col-header" :style="{ '--col-accent': col.color }">
          <div class="kanban-col-accent-bar" />
          <div class="kanban-col-header-content">
            <div class="flex items-center gap-2 min-w-0">
              <component :is="col.icon" :size="15" class="shrink-0" :style="{ color: col.color }" />
              <span class="kanban-col-title">{{ col.title }}</span>
            </div>
            <span class="kanban-col-count" :style="{ backgroundColor: col.color + '1a', color: col.color }">
              {{ columnCards(col.id).length }}
            </span>
          </div>
        </div>

        <!-- Cards -->
        <div class="kanban-cards-container">
          <template v-if="columnCards(col.id).length > 0">
            <div
              v-for="ticket in paginatedCards(col.id)"
              :key="ticket.id"
              class="kanban-card group"
              role="button"
              tabindex="0"
              :aria-label="`Ticket: ${ticket.title}`"
              @click="emit('card-click', ticket)"
              @keydown.enter="emit('card-click', ticket)"
              @keydown.space.prevent="emit('card-click', ticket)"
            >
              <!-- Card top: Badges & Ref -->
              <div class="flex flex-col gap-1.5">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <StatusBadge type="arta" :status="ticket.service?.arta_classification" size="sm" />
                  <StatusBadge type="priority" :status="ticket.service?.priority_level" size="sm" />
                </div>
                <span class="kanban-card-ref">
                  {{ ticket.reference_number || `#${ticket.id}` }}
                </span>
              </div>

              <!-- Title -->
              <h4 class="kanban-card-title line-clamp-2 group-hover:text-primary transition-colors">
                {{ ticket.title }}
              </h4>

              <!-- Metadata footer -->
              <div class="kanban-card-footer">
                <div v-if="ticket.client?.name" class="kanban-card-meta-item" title="Client">
                  <User :size="12" class="shrink-0 text-muted-foreground/70" />
                  <span class="truncate">{{ ticket.client.name }}</span>
                </div>

                <div v-if="ticket.service?.name" class="kanban-card-meta-item" title="Service">
                  <Layers :size="12" class="shrink-0 text-muted-foreground/70" />
                  <span class="truncate">{{ ticket.service.name }}</span>
                </div>

                <div v-if="ticket.current_office?.name || ticket.office?.name" class="kanban-card-meta-item" title="Office">
                  <Building2 :size="12" class="shrink-0 text-muted-foreground/70" />
                  <span class="truncate">{{ ticket.current_office?.name || ticket.office?.name }}</span>
                </div>

                <div
                  v-if="ticket.arta_metric?.due_date && ['open', 'in_progress', 'submitted'].includes(ticket.status)"
                  class="kanban-card-meta-item"
                  :class="artaTextClass(ticket)"
                  title="ARTA Due Date"
                >
                  <Clock :size="12" class="shrink-0" />
                  <span class="tabular-nums font-medium">{{ formatDate(ticket.arta_metric.due_date) }}</span>
                  <template v-if="ticket.arta_metric?.remaining_time != null">
                    <span class="mx-0.5 text-muted-foreground">·</span>
                    <span class="tabular-nums">{{ formatHours(ticket.arta_metric.remaining_time) }}</span>
                  </template>
                </div>
              </div>

              <!-- Hover arrow indicator -->
              <div class="kanban-card-arrow">
                <ArrowRight :size="14" />
              </div>
            </div>
          </template>

          <!-- Empty state -->
          <div v-else class="kanban-empty-col">
            <div class="kanban-empty-dot" :style="{ borderColor: col.color + '40' }" />
            <span class="text-xs text-muted-foreground/40 mt-2 font-medium">No tickets</span>
          </div>
        </div>

        <!-- Column Pagination Footer -->
        <div v-if="totalPages(col.id) > 1" class="kanban-col-pagination">
          <button
            type="button"
            class="btn-pager"
            :disabled="currentPageMap[col.id] === 1"
            @click="currentPageMap[col.id]--"
            aria-label="Previous page"
          >
            <ChevronLeft :size="14" />
          </button>
          <span class="pager-info">
            {{ currentPageMap[col.id] }} / {{ totalPages(col.id) }}
          </span>
          <button
            type="button"
            class="btn-pager"
            :disabled="currentPageMap[col.id] === totalPages(col.id)"
            @click="currentPageMap[col.id]++"
            aria-label="Next page"
          >
            <ChevronRight :size="14" />
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Layers, Clock, ArrowRight, Calendar, Building2, User, CircleDot, CirclePlay, Star, CheckCircle2, XCircle, Archive, ChevronLeft, ChevronRight } from 'lucide-vue-next';
import StatusBadge from '@/components/StatusBadge.vue';
import { useI18n } from '@/composables/useI18n';
import { formatDate } from '@/utils/format';
import { formatHours } from '@/composables/useARTACountdown';

const props = defineProps({
  tickets: {
    type: Array,
    required: true,
    default: () => [],
  },
});

const emit = defineEmits(['card-click']);

const { t } = useI18n();

// Column definitions with colors and icons
const kanbanColumns = computed(() => [
  {
    id: 'submitted',
    title: t('ticket.status.submitted', 'Submitted'),
    color: '#0ea5e9', // sky-500
    icon: CircleDot,
    order: 1,
  },
  {
    id: 'open',
    title: t('ticket.status.open', 'Open'),
    color: '#3b82f6', // blue-500
    icon: CirclePlay,
    order: 2,
  },
  {
    id: 'in_progress',
    title: t('ticket.status.in_progress', 'In Progress'),
    color: '#f59e0b',
    icon: CirclePlay,
    order: 3,
  },
  {
    id: 'resolved',
    title: t('ticket.status.resolved', 'Resolved'),
    color: '#10b981',
    icon: CheckCircle2,
    order: 3,
  },
  {
    id: 'waiting_for_evaluation',
    title: t('ticket.status.waiting_for_evaluation', 'Evaluate'),
    color: '#8b5cf6',
    icon: Star,
    order: 4,
  },
  {
    id: 'closed',
    title: t('ticket.status.closed', 'Closed'),
    color: '#6b7280',
    icon: Archive,
    order: 5,
  },
  {
    id: 'cancelled',
    title: 'Cancelled',
    color: '#ef4444',
    icon: XCircle,
    order: 6,
  },
]);

// Map ticket status → column id
function resolveColumnId(status) {
  if (!status) return 'submitted';
  if (status === 'transferred') return 'open';
  if (status === 'cancelled_by_client' || status === 'cancelled_by_office') return 'cancelled';
  return status;
}

// Get cards for a specific column
function columnCards(columnId) {
  if (!props.tickets || !Array.isArray(props.tickets)) return [];
  return props.tickets.filter(t => resolveColumnId(t?.status) === columnId);
}

// Pagination logic per column
const ITEMS_PER_PAGE = 5;
const currentPageMap = ref({
  submitted: 1,
  open: 1,
  in_progress: 1,
  resolved: 1,
  waiting_for_evaluation: 1,
  closed: 1,
  cancelled: 1,
});

function paginatedCards(columnId) {
  const cards = columnCards(columnId);
  const page = currentPageMap.value[columnId] || 1;
  const start = (page - 1) * ITEMS_PER_PAGE;
  return cards.slice(start, start + ITEMS_PER_PAGE);
}

function totalPages(columnId) {
  const total = columnCards(columnId).length;
  return Math.ceil(total / ITEMS_PER_PAGE);
}

// Reset page to 1 when tickets change (e.g. searching/filtering)
watch(
  () => props.tickets,
  () => {
    for (const key in currentPageMap.value) {
      currentPageMap.value[key] = 1;
    }
  },
  { deep: true }
);

function artaTextClass(ticket) {
  if (ticket.arta_metric?.breached) return 'text-red-500 dark:text-red-400';
  if (ticket.arta_metric?.warned_at) return 'text-amber-500 dark:text-amber-400';
  return 'text-muted-foreground';
}
</script>

<style scoped>
/* ── Kanban Root ─────────────────────────────────────────────── */
.kanban-root {
  width: 100%;
  overflow-x: auto;
  overflow-y: hidden;
  padding-bottom: 1rem;
  /* Custom scrollbar */
  scrollbar-width: thin;
  scrollbar-color: var(--color-border) transparent;
}
.kanban-root::-webkit-scrollbar {
  height: 6px;
}
.kanban-root::-webkit-scrollbar-track {
  background: transparent;
}
.kanban-root::-webkit-scrollbar-thumb {
  background: var(--color-border);
  border-radius: 9999px;
}

/* ── Board layout ────────────────────────────────────────────── */
.kanban-board {
  display: flex;
  flex-direction: row;
  gap: 0.875rem;
  align-items: flex-start;
  width: 100%;
  padding: 0.125rem 0.125rem 0.5rem;
}

/* ── Column ──────────────────────────────────────────────────── */
.kanban-column {
  /* Exactly 4 columns per view: 25% minus the gap space (3 gaps of 0.875rem / 4) */
  width: calc((100% - (3 * 0.875rem)) / 4);
  min-width: 260px;
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  border-radius: 12px;
  background-color: var(--color-secondary-background, #f1f5f9);
  border: 1px solid var(--color-border);
  overflow: hidden;
}

/* ── Column Header ───────────────────────────────────────────── */
.kanban-col-header {
  position: relative;
  overflow: hidden;
  padding: 0.625rem 0.75rem;
  border-bottom: 1px solid var(--color-border);
  background-color: var(--color-card);
}

.kanban-col-accent-bar {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background-color: var(--col-accent);
}

.kanban-col-header-content {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding-top: 0.125rem;
}

.kanban-col-title {
  font-size: 0.8125rem;
  font-weight: 600;
  color: var(--color-foreground);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.kanban-col-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 9999px;
  font-size: 0.6875rem;
  font-weight: 700;
  line-height: 1;
  font-variant-numeric: tabular-nums;
  flex-shrink: 0;
}

/* ── Cards Container ─────────────────────────────────────────── */
.kanban-cards-container {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  padding: 0.625rem;
  min-height: 120px;
  max-height: calc(100dvh - 20rem);
  overflow-y: scroll;
  overflow-x: hidden;
  scrollbar-width: thin;
  scrollbar-color: var(--color-border) transparent;
}
.kanban-cards-container::-webkit-scrollbar {
  width: 6px;
}
.kanban-cards-container::-webkit-scrollbar-track {
  background: transparent;
}
.kanban-cards-container::-webkit-scrollbar-thumb {
  background: var(--color-border);
  border-radius: 9999px;
}

/* ── Kanban Card ─────────────────────────────────────────────── */
.kanban-card {
  position: relative;
  background-color: var(--color-card);
  border: 1px solid var(--color-border);
  border-radius: 10px;
  padding: 0.75rem;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  transition: all 0.15s ease;
  outline: none;
  overflow: hidden;
  flex-shrink: 0;
}

.kanban-card:hover {
  border-color: color-mix(in srgb, var(--color-primary) 40%, transparent);
  box-shadow: 0 4px 12px -2px rgba(0, 0, 0, 0.08), 0 1px 4px -1px rgba(0, 0, 0, 0.04);
  transform: translateY(-1px);
}

.kanban-card:focus-visible {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 2px var(--color-ring);
}

/* ── Card internals ──────────────────────────────────────────── */
.kanban-card-toprow {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}

.kanban-card-ref {
  font-size: 0.6875rem;
  font-weight: 600;
  color: var(--color-muted-foreground);
  text-transform: uppercase;
  letter-spacing: 0.04em;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 140px;
}

.kanban-card-title {
  font-size: 0.8125rem;
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-foreground);
}

.kanban-card-footer {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  padding-top: 0.375rem;
  border-top: 1px solid var(--color-border);
  margin-top: 0.125rem;
}

.kanban-card-meta-item {
  display: flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.6875rem;
  color: var(--color-muted-foreground);
  overflow: hidden;
}

/* ── Arrow indicator ─────────────────────────────────────────── */
.kanban-card-arrow {
  position: absolute;
  right: 0.625rem;
  bottom: 0.625rem;
  color: var(--color-primary);
  opacity: 0;
  transform: translateX(-4px);
  transition: all 0.15s ease;
}
.kanban-card:hover .kanban-card-arrow,
.kanban-card:focus-visible .kanban-card-arrow {
  opacity: 1;
  transform: translateX(0);
}

/* ── Priority badges ─────────────────────────────────────────── */
.kanban-card-priority {
  font-size: 0.625rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  padding: 0.125rem 0.375rem;
  border-radius: 9999px;
  flex-shrink: 0;
}
.kanban-priority-high {
  background-color: #fef2f2;
  color: #dc2626;
}
.kanban-priority-normal {
  background-color: #f0fdf4;
  color: #16a34a;
}
.kanban-priority-low {
  background-color: #f8fafc;
  color: #94a3b8;
}

/* ── Empty state ─────────────────────────────────────────────── */
.kanban-empty-col {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.5rem 1rem;
  min-height: 80px;
}

.kanban-empty-dot {
  width: 28px;
  height: 28px;
  border-radius: 9999px;
  border: 2px dashed;
  opacity: 0.5;
}

/* ── Dark mode overrides ─────────────────────────────────────── */
@media (prefers-color-scheme: dark) {
  .kanban-priority-high {
    background-color: rgba(239, 68, 68, 0.15);
    color: #f87171;
  }
  .kanban-priority-normal {
    background-color: rgba(34, 197, 94, 0.12);
    color: #4ade80;
  }
  .kanban-priority-low {
    background-color: rgba(148, 163, 184, 0.1);
    color: #94a3b8;
  }
}

/* ── Kanban Column Pagination ────────────────────────────────── */
.kanban-col-pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  padding: 0.5rem 0.625rem;
  border-top: 1px solid var(--color-border);
  background-color: var(--color-card);
  flex-shrink: 0;
}
.btn-pager {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 1.5rem;
  height: 1.5rem;
  border-radius: 9999px;
  border: 1px solid var(--color-border);
  background-color: transparent;
  color: var(--color-foreground);
  cursor: pointer;
  transition: all 150ms;
}
.btn-pager:hover:not(:disabled) {
  background-color: var(--color-muted);
  border-color: var(--color-primary);
  color: var(--color-primary);
}
.btn-pager:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}
.pager-info {
  font-size: 0.6875rem;
  font-weight: 600;
  color: var(--color-muted-foreground);
  min-width: 2.25rem;
  text-align: center;
  font-variant-numeric: tabular-nums;
}
</style>
