<template>
  <div class="space-y-5">
    <AppPageHeader
      title="Office Tickets"
      subtitle="Assign, reassign, and transfer tickets routed to your office."
    >
      <template #actions>

        <!-- View toggle -->
        <div class="hidden md:flex items-center gap-0.5 rounded-lg border border-border bg-muted/40 p-0.5">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs font-medium transition-all duration-150"
            :class="viewMode === 'grid'
              ? 'bg-card shadow-sm text-foreground'
              : 'text-muted-foreground hover:text-foreground hover:bg-card/60'"
            @click="viewMode = 'grid'"
            title="Grid view"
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
            title="Kanban view"
            :aria-pressed="viewMode === 'kanban'"
          >
            <Trello :size="14" />
            Kanban
          </button>
        </div>
        <button
          type="button"
          class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-input text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
          title="Refresh queue"
          @click="fetchTickets"
        >
          <RefreshCcw size="16" :class="{ 'animate-spin': isLoading }" />
        </button>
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

    <div class="flex flex-col sm:flex-row gap-3 max-w-2xl">
      <div class="relative flex-1">
        <Search
          class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"
        />
        <input
          v-model="searchQuery"
          type="search"
          placeholder="Search ticket number, client, service, or status"
          class="h-10 w-full rounded-md border border-input bg-background px-3 pl-9 text-sm outline-none transition-colors focus-visible:ring-1 focus-visible:ring-ring"
        />
      </div>
      <div v-show="viewMode !== 'kanban'" class="w-full sm:w-48 shrink-0">
        <select
          v-model="statusFilter"
          class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none transition-colors focus-visible:ring-1 focus-visible:ring-ring"
        >
          <option value="">All Statuses</option>
          <option value="submitted">Submitted</option>
          <option value="open">Open</option>
          <option value="in_progress">In Progress</option>
          <option value="resolved">Resolved</option>
          <option value="waiting_for_evaluation">Waiting for Evaluation</option>
          <option value="closed">Closed</option>
          <option value="transferred">Transferred</option>
          <option value="cancelled">Cancelled</option>
          <option value="cancelled_by_client">Cancelled by Client</option>
          <option value="cancelled_by_office">Cancelled by Staff</option>
        </select>
      </div>
    </div>

    <div
      v-if="isLoading && tickets.length === 0"
      class="flex justify-center rounded-lg border border-dashed border-border py-16"
    >
      <Loader2 size="28" class="animate-spin text-muted-foreground" />
    </div>

    <div
      v-else-if="filteredTickets.length === 0 && viewMode !== 'kanban'"
      class="flex flex-col items-center justify-center rounded-lg border border-dashed border-border bg-muted/20 py-16 text-center"
    >
      <Inbox size="28" class="text-muted-foreground" />
      <h2 class="mt-3 text-base font-semibold text-foreground">
        No tickets found
      </h2>
      <p class="mt-1 max-w-md text-sm text-muted-foreground">
        No office tickets match the current queue filters.
      </p>
    </div>

    <!-- Kanban View (Desktop) -->
    <div v-if="viewMode === 'kanban'" class="hidden md:block w-full mt-4">
      <TicketKanbanBoard :tickets="filteredTickets" @card-click="goToTicket" />
    </div>

    <!-- Grid View (Desktop) -->
    <div v-if="viewMode === 'grid'" class="hidden md:grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 pb-4">
      <div
        v-for="ticket in filteredTickets"
        :key="ticket.id"
        class="bg-card border border-border rounded-xl shadow-sm hover:border-emerald-500/50 hover:shadow-md cursor-pointer transition-all flex flex-col overflow-hidden group relative"
        @click="goToTicket(ticket)"
      >
        <div class="p-5 flex-1 flex flex-col">
          <div class="flex justify-between items-center mb-4">
            <StatusPill :value="ticket.status" />
            <span class="text-[10px] uppercase tracking-wider font-semibold text-muted-foreground/80">
              {{ formatDateTimeShort(ticket.created_at) }}
            </span>
          </div>

          <h3 class="font-semibold text-base text-foreground line-clamp-2 leading-tight group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors mb-2">
            {{ ticket.title || ticket.service?.name || "Untitled Ticket" }}
          </h3>

          <p class="text-sm text-muted-foreground flex items-center gap-1.5 mb-4">
            <User :size="14" class="opacity-70" />
            <span class="truncate">{{ ticket.client?.name || "Unknown client" }}</span>
          </p>

          <div class="mt-auto pt-4 border-t border-border/40 space-y-1.5">
            <p class="font-medium text-sm text-foreground flex items-center gap-1.5 mb-1">
              <FileText :size="14" class="text-primary/70" />
              <span class="truncate">{{ ticket.service?.name }}</span>
            </p>
            <p v-if="ticket.service?.office?.name" class="text-xs text-muted-foreground ml-5 truncate">
              {{ ticket.service.office.name }}
            </p>
            <div v-if="ticket.assignment?.staff?.name" class="flex items-center gap-1.5 text-xs text-muted-foreground ml-5 truncate">
              <UserCheck2 :size="12" class="text-primary/70" />
              <span>Assigned to: {{ ticket.assignment.staff.name }}</span>
            </div>
          </div>
        </div>

        <div class="px-5 py-3 bg-muted/30 border-t border-border/50 flex items-center justify-between mt-auto">
          <span class="font-mono text-xs font-medium bg-card border border-border px-1.5 py-0.5 rounded shadow-sm">
            #{{ ticketNumber(ticket) }}
          </span>
          <span v-if="artaLabel(ticket) !== 'No ARTA target'" class="text-xs font-medium flex items-center gap-1" :class="[
            artaClass(ticket) === 'status-pill-red' ? 'text-red-600 dark:text-red-400' :
            artaClass(ticket) === 'status-pill-amber' ? 'text-amber-600 dark:text-amber-500' :
            'text-emerald-600 dark:text-emerald-400'
          ]">
            <Clock :size="12" />
            {{ artaLabel(ticket) }}
          </span>
        </div>
      </div>
    </div>

    <!-- Grid View (Mobile) -->
    <div class="block md:hidden grid grid-cols-1 gap-4 pb-4">
      <div
        v-for="ticket in filteredTickets"
        :key="ticket.id"
        class="bg-card border border-border rounded-xl shadow-sm hover:border-emerald-500/50 hover:shadow-md cursor-pointer transition-all flex flex-col overflow-hidden group relative"
        @click="goToTicket(ticket)"
      >
        <div class="p-5 flex-1 flex flex-col">
          <div class="flex justify-between items-center mb-4">
            <StatusPill :value="ticket.status" />
            <span class="text-[10px] uppercase tracking-wider font-semibold text-muted-foreground/80">
              {{ formatDateTimeShort(ticket.created_at) }}
            </span>
          </div>

          <h3 class="font-semibold text-base text-foreground line-clamp-2 leading-tight group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors mb-2">
            {{ ticket.title || ticket.service?.name || "Untitled Ticket" }}
          </h3>

          <p class="text-sm text-muted-foreground flex items-center gap-1.5 mb-4">
            <User :size="14" class="opacity-70" />
            <span class="truncate">{{ ticket.client?.name || "Unknown client" }}</span>
          </p>

          <div class="mt-auto pt-4 border-t border-border/40 space-y-1.5">
            <p class="font-medium text-sm text-foreground flex items-center gap-1.5 mb-1">
              <FileText :size="14" class="text-primary/70" />
              <span class="truncate">{{ ticket.service?.name }}</span>
            </p>
            <p v-if="ticket.service?.office?.name" class="text-xs text-muted-foreground ml-5 truncate">
              {{ ticket.service.office.name }}
            </p>
            <div v-if="ticket.assignment?.staff?.name" class="flex items-center gap-1.5 text-xs text-muted-foreground ml-5 truncate">
              <UserCheck2 :size="12" class="text-primary/70" />
              <span>Assigned to: {{ ticket.assignment.staff.name }}</span>
            </div>
          </div>
        </div>

        <div class="px-5 py-3 bg-muted/30 border-t border-border/50 flex items-center justify-between mt-auto">
          <span class="font-mono text-xs font-medium bg-card border border-border px-1.5 py-0.5 rounded shadow-sm">
            #{{ ticketNumber(ticket) }}
          </span>
          <span v-if="artaLabel(ticket) !== 'No ARTA target'" class="text-xs font-medium flex items-center gap-1" :class="[
            artaClass(ticket) === 'status-pill-red' ? 'text-red-600 dark:text-red-400' :
            artaClass(ticket) === 'status-pill-amber' ? 'text-amber-600 dark:text-amber-500' :
            'text-emerald-600 dark:text-emerald-400'
          ]">
            <Clock :size="12" />
            {{ artaLabel(ticket) }}
          </span>
        </div>
      </div>
    </div>

    <AssignModal
      :is-open="isAssignModalOpen"
      :ticket-id="selectedTicket?.id"
      :mode="assignMode"
      :staff-ticket-counts="staffTicketCounts"
      @close="isAssignModalOpen = false"
      @success="handleModalSuccess"
    />

    <TransferModal
      :is-open="isTransferModalOpen"
      :ticket-id="selectedTicket?.id"
      :current-service-id="
        selectedTicket?.service?.id || selectedTicket?.service_id
      "
      @close="isTransferModalOpen = false"
      @success="handleModalSuccess"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import {
  ArrowRightLeft,
  CheckCircle2,
  Clock,
  FileText,
  Inbox,
  LayoutGrid,
  Trello,
  Loader2,
  MessageCircleQuestion,
  Play,
  RefreshCcw,
  Search,
  ShieldAlert,
  User,
  UserCheck,
  UserCheck2,
  UserPlus,
  UsersRound,
} from "lucide-vue-next";
import api from "@/services/api";
import { useFormat } from "@/composables/useFormat";

import StatusBadge from "@/components/StatusBadge.vue";
import StatusPill from "@/components/StatusPill.vue";
import AppPageHeader from "@/components/AppPageHeader.vue";
import StatCard from "@/components/StatCard.vue";
import TicketKanbanBoard from "@/components/TicketKanbanBoard.vue";
import AssignModal from "./components/AssignModal.vue";
import TransferModal from "./components/TransferModal.vue";

const router = useRouter();

const tickets = ref([]);
const isLoading = ref(false);
const searchQuery = ref("");
const statusFilter = ref("");
const viewMode = ref("kanban");
const selectedTicket = ref(null);
const assignMode = ref("assign");
const isAssignModalOpen = ref(false);
const isTransferModalOpen = ref(false);

const waitingCount = computed(() => tickets.value.filter((t) => t.status === 'submitted').length);
const openCount = computed(() => tickets.value.filter((t) => t.status === 'open').length);
const progressCount = computed(() => tickets.value.filter((t) => t.status === 'in_progress').length);
const riskCount = computed(() => tickets.value.filter((t) => t.arta_metric?.warned_at || t.arta_metric?.breached).length);

const stats = computed(() => [
  { key: 'waiting', label: 'Waiting', value: waitingCount.value, icon: Clock, accent: 'amber', caption: 'Submitted tickets' },
  { key: 'open', label: 'Open', value: openCount.value, icon: UserCheck, accent: 'blue', caption: 'Assigned tickets' },
  { key: 'progress', label: 'In Progress', value: progressCount.value, icon: Play, accent: 'emerald', caption: 'Currently active' },
  { key: 'risk', label: 'At Risk', value: riskCount.value, icon: ShieldAlert, accent: 'red', caption: 'ARTA deadline near' },
]);

const { formatDateTime } = useFormat();
function formatDateTimeShort(dateString) {
  if (!dateString) return '';
  return formatDateTime(dateString, {
    month: 'short',
    day: 'numeric',
    year: '2-digit',
    hour: 'numeric',
    minute: '2-digit',
  }).toUpperCase();
}


async function fetchTickets() {
  isLoading.value = true;

  try {
    const { data } = await api.get("/office/tickets", {
      params: {
        per_page: 100,
      },
    });
    // Support responses where tickets are directly in data or within data.data
    if (Array.isArray(data)) {
      tickets.value = data;
    } else {
      tickets.value = Array.isArray(data?.data) ? data?.data : [];
    }
  } catch (e) {
    console.error('Failed to fetch office tickets:', e);
    tickets.value = [];
  } finally {
    isLoading.value = false;
  }
}

onMounted(fetchTickets);

const filteredTickets = computed(() => {
  let result = tickets.value;

  if (statusFilter.value) {
    result = result.filter((ticket) => ticket.status === statusFilter.value);
  }

  const query = searchQuery.value.trim().toLowerCase();
  if (query) {
    result = result.filter((ticket) =>
      [
        ticketNumber(ticket),
        ticket.client?.name,
        ticket.service?.name,
        ticket.service?.priority_level,
        ticket.status,
      ].some((value) =>
        String(value || "")
          .toLowerCase()
          .includes(query),
      ),
    );
  }

  return result;
});

const staffTicketCounts = computed(() => {
  return tickets.value.reduce((counts, ticket) => {
    if (
      ![
        "open",
        "in_progress",
      ].includes(ticket.status)
    )
      return counts;

    const staffId = ticket.assignment?.staff?.id;
    if (!staffId) return counts;

    counts[staffId] = (counts[staffId] || 0) + 1;
    return counts;
  }, {});
});

function isWaiting(ticket) {
  return ["submitted", "open"].includes(ticket.status) && !ticket.assignment?.staff?.id;
}

function canReassign(ticket) {
  return ["open", "in_progress"].includes(ticket.status) && ticket.assignment?.staff?.id;
}

function canTransfer(ticket) {
  return ticket.status === 'submitted';
}

function ticketNumber(ticket) {
  return ticket.tracking_number || ticket.ticket_number || ticket.id;
}

function goToTicket(row) {
  router.push(`/tickets/${row.id}`);
}

function artaInfo(ticket) {
  const metric = ticket.arta_metric || {};
  const dueValue = metric.due_date || ticket.due_date;
  if (!dueValue) return null;

  const due = new Date(dueValue);
  if (Number.isNaN(due.getTime())) return null;

  const now = new Date();
  const remainingMs = due.getTime() - now.getTime();
  const startValue = metric.start_date || ticket.created_at;
  const start = startValue ? new Date(startValue) : null;
  const totalMs =
    start && !Number.isNaN(start.getTime())
      ? Math.max(due.getTime() - start.getTime(), 1)
      : null;
  const percentRemaining = totalMs ? remainingMs / totalMs : null;

  return {
    remainingMs,
    percentRemaining,
    due,
  };
}

function artaLabel(ticket) {
  if (["resolved", "closed"].includes(ticket.status)) return "Completed";

  const info = artaInfo(ticket);
  if (!info) return "No ARTA target";
  if (info.remainingMs <= 0) return "Overdue";

  const totalHours = Math.ceil(info.remainingMs / 36e5);
  const days = Math.floor(totalHours / 24);
  const hours = totalHours % 24;

  if (days > 0) return `${days}d ${hours}h left`;
  return `${hours}h left`;
}

function artaClass(ticket) {
  if (["resolved", "closed"].includes(ticket.status)) {
    return "status-pill-emerald";
  }

  const info = artaInfo(ticket);
  if (!info) return "status-pill-gray";
  if (info.remainingMs <= 0) return "status-pill-red";
  if (info.percentRemaining !== null && info.percentRemaining < 0.2)
    return "status-pill-red";

  return "status-pill-emerald";
}

function openAssignModal(ticket, mode) {
  selectedTicket.value = ticket;
  assignMode.value = mode;
  isAssignModalOpen.value = true;
}

function openTransferModal(ticket) {
  selectedTicket.value = ticket;
  isTransferModalOpen.value = true;
}

async function handleModalSuccess() {
  isAssignModalOpen.value = false;
  isTransferModalOpen.value = false;
  await fetchTickets();
}
</script>
