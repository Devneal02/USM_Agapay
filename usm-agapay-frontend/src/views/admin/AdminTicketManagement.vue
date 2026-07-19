<template>
  <div class="space-y-5">
    <AppPageHeader
      title="Ticket Management"
      subtitle="Monitor and manage all tickets across every office."
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95"
          :disabled="ticketsStore.loading"
          @click="loadTickets"
        >
          <RefreshCcw :size="16" :class="ticketsStore.loading ? 'animate-spin motion-reduce:animate-none' : ''" />
          Refresh
        </button>
      </template>
    </AppPageHeader>

    <!-- Filters -->
    <div class="toolbar">
      <div class="relative min-w-[220px] flex-1">
        <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
        <input
          v-model="search"
          type="search"
          placeholder="Search tickets..."
          class="input pl-9"
          @input="debouncedSearch"
        />
      </div>
      <div class="flex gap-1.5 sm:gap-2.5 w-full sm:w-auto">
        <select
          v-model="statusFilter"
          class="select flex-1 sm:max-w-[155px]"
          @change="loadTickets"
        >
          <option :value="null">All statuses</option>
          <option v-for="s in statusOptions" :key="s.value" :value="s.value">{{ s.label }}</option>
        </select>
        <select
          v-model="officeFilter"
          class="select flex-1 sm:max-w-[155px]"
          @change="loadTickets"
        >
          <option :value="null">All offices</option>
          <option v-for="o in offices" :key="o.id" :value="o.id">{{ o.name }}</option>
        </select>
        <button
          v-if="search || statusFilter || officeFilter"
          type="button"
          class="text-xs text-muted-foreground hover:text-foreground self-center px-2"
          @click="resetAndLoad"
        >
          Reset
        </button>
      </div>
    </div>

    <!-- Stats -->
    <div v-if="stats" class="grid grid-cols-2 gap-3 md:grid-cols-4">
      <div class="panel"><div class="panel-body text-center"><p class="text-2xl font-bold text-foreground">{{ stats.total }}</p><p class="text-xs text-muted-foreground mt-1">Total</p></div></div>
      <div class="panel"><div class="panel-body text-center"><p class="text-2xl font-bold text-blue-600">{{ stats.open }}</p><p class="text-xs text-muted-foreground mt-1">Open</p></div></div>
      <div class="panel"><div class="panel-body text-center"><p class="text-2xl font-bold text-emerald-600">{{ stats.resolved }}</p><p class="text-xs text-muted-foreground mt-1">Resolved</p></div></div>
      <div class="panel"><div class="panel-body text-center"><p class="text-2xl font-bold text-red-600">{{ stats.breached }}</p><p class="text-xs text-muted-foreground mt-1">ARTA Breached</p></div></div>
    </div>

    <!-- Loading -->
    <div v-if="ticketsStore.loading && !ticketsStore.items.length" class="flex justify-center py-12">
      <Loader2 :size="28" class="animate-spin text-muted-foreground" />
    </div>

    <!-- Tickets Table -->
    <div v-else-if="ticketsStore.items.length" class="overflow-hidden rounded-lg border border-border bg-card">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-border bg-muted/30">
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">Ticket</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground md:table-cell">Office</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell">Service</th>
            <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">Status</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">ARTA Due</th>
            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-muted-foreground">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <tr v-for="ticket in ticketsStore.items" :key="ticket.id" class="transition-colors hover:bg-muted/20">
            <td class="px-4 py-3">
              <p class="font-medium text-foreground">{{ ticket.title }}</p>
              <p class="mt-0.5 text-xs text-muted-foreground">#{{ ticket.id }} · {{ ticket.client?.name || 'Unknown' }}</p>
            </td>
            <td class="hidden px-4 py-3 md:table-cell">
              <span class="text-sm text-muted-foreground">{{ ticket.current_office?.name || '—' }}</span>
            </td>
            <td class="hidden px-4 py-3 sm:table-cell">
              <span class="text-sm text-muted-foreground">{{ ticket.service?.name || '—' }}</span>
            </td>
            <td class="px-4 py-3 text-center">
              <span :class="statusPillClass(ticket.status)">{{ formatStatus(ticket.status) }}</span>
            </td>
            <td class="hidden px-4 py-3 lg:table-cell">
              <span class="text-xs text-muted-foreground">{{ ticket.arta_due ? formatDate(ticket.arta_due) : '—' }}</span>
            </td>
            <td class="px-4 py-3 text-right">
              <router-link
                :to="`/tickets/${ticket.id}`"
                class="inline-flex items-center gap-1 rounded-md border border-input px-2.5 py-1.5 text-xs font-medium text-muted-foreground hover:bg-accent hover:text-foreground"
              >
                View
              </router-link>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Empty -->
    <div v-else class="flex flex-col items-center justify-center rounded-lg border border-dashed border-border bg-muted/20 py-16 text-center">
      <FileText :size="28" class="text-muted-foreground" />
      <h2 class="mt-3 text-base font-semibold text-foreground">No tickets found</h2>
      <p class="mt-1 max-w-md text-sm text-muted-foreground">Adjust your filters or check back later.</p>
    </div>

    <!-- Pagination -->
    <div v-if="ticketsStore.pagination.total > 0" class="flex items-center justify-between text-sm text-muted-foreground">
      <span>Showing {{ (ticketsStore.pagination.current_page - 1) * ticketsStore.pagination.per_page + 1 }}–{{ Math.min(ticketsStore.pagination.current_page * ticketsStore.pagination.per_page, ticketsStore.pagination.total) }} of {{ ticketsStore.pagination.total }}</span>
      <div class="flex gap-2">
        <button
          type="button"
          class="rounded-md border border-input px-3 py-1.5 text-xs font-medium hover:bg-accent disabled:opacity-50"
          :disabled="ticketsStore.pagination.current_page <= 1"
          @click="goPage(ticketsStore.pagination.current_page - 1)"
        >Previous</button>
        <button
          type="button"
          class="rounded-md border border-input px-3 py-1.5 text-xs font-medium hover:bg-accent disabled:opacity-50"
          :disabled="ticketsStore.pagination.current_page >= ticketsStore.pagination.last_page"
          @click="goPage(ticketsStore.pagination.current_page + 1)"
        >Next</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { FileText, Loader2, RefreshCcw, Search } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { useTicketsStore } from '@/stores/tickets';
import { useOfficesStore } from '@/stores/offices';

const ticketsStore = useTicketsStore();
const officesStore = useOfficesStore();
const offices = computed(() => officesStore.items);

const search = ref('');
const statusFilter = ref(null);
const officeFilter = ref(null);

const statusOptions = [
  { value: 'submitted', label: 'Submitted' },
  { value: 'open', label: 'Open' },
  { value: 'in_progress', label: 'In Progress' },
  { value: 'resolved', label: 'Resolved' },
  { value: 'closed', label: 'Closed' },
  { value: 'cancelled_by_client', label: 'Cancelled (Client)' },
  { value: 'cancelled_by_office', label: 'Cancelled (Staff)' },
];

let searchTimer = null;
function debouncedSearch() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadTickets(), 300);
}

async function loadTickets() {
  await ticketsStore.fetchTickets({
    search: search.value || undefined,
    status: statusFilter.value || undefined,
    office_id: officeFilter.value || undefined,
    per_page: 25,
  });
}

function resetAndLoad() {
  search.value = '';
  statusFilter.value = null;
  officeFilter.value = null;
  loadTickets();
}

function goPage(page) {
  ticketsStore.setFilter('page', page);
  loadTickets();
}

function formatStatus(status) {
  return (status || '').replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
}

function statusPillClass(status) {
  const map = {
    submitted: 'bg-blue-50 text-blue-700 dark:bg-blue-900/20 dark:text-blue-400',
    open: 'bg-blue-50 text-blue-700 dark:bg-blue-900/20 dark:text-blue-400',
    in_progress: 'bg-amber-50 text-amber-700 dark:bg-amber-900/20 dark:text-amber-400',
    resolved: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-400',
    closed: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
  };
  return `inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${map[status] || 'bg-slate-100 text-slate-600'}`;
}

function formatDate(dateStr) {
  return new Date(dateStr).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

const stats = computed(() => {
  const items = ticketsStore.items;
  if (!items.length) return null;
  const total = ticketsStore.pagination.total;
  const open = items.filter(t => ['submitted', 'open', 'in_progress'].includes(t.status)).length;
  const resolved = items.filter(t => ['resolved', 'closed'].includes(t.status)).length;
  return { total, open, resolved, breached: 0 };
});

onMounted(async () => {
  await officesStore.fetchOffices();
  await loadTickets();
});
</script>
