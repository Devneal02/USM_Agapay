<template>
  <div class="space-y-5">
    <AppPageHeader
      title="Office Tickets"
      subtitle="Assign, reassign, and transfer tickets routed to your office."
    >
      <template #actions>
        <div class="inline-flex rounded-md border border-border bg-muted p-1">
          <button
            type="button"
            class="inline-flex h-8 w-8 items-center justify-center rounded text-muted-foreground transition-colors hover:text-foreground"
            :class="
              viewMode === 'grid'
                ? 'bg-background text-foreground shadow-sm'
                : ''
            "
            title="Grid view"
            @click="setViewMode('grid')"
          >
            <LayoutGrid size="16" />
          </button>
          <button
            type="button"
            class="inline-flex h-8 w-8 items-center justify-center rounded text-muted-foreground transition-colors hover:text-foreground"
            :class="
              viewMode === 'table'
                ? 'bg-background text-foreground shadow-sm'
                : ''
            "
            title="Table view"
            @click="setViewMode('table')"
          >
            <List size="16" />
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
      <div class="w-full sm:w-48 shrink-0">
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
          <option value="cancelled_by_office">Cancelled by Office</option>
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
      v-else-if="filteredTickets.length === 0"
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

    <div
      v-else-if="viewMode === 'grid'"
      class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 pb-4"
    >
      <article
        v-for="ticket in filteredTickets"
        :key="ticket.id"
        class="flex flex-col rounded-xl border border-border bg-background p-4 shadow-sm transition-colors hover:border-primary/40 cursor-pointer"
        @click="goToTicket(ticket)"
      >
        <div class="flex items-center justify-between mb-3">
          <StatusBadge :status="ticket.status" size="sm" class="[&>svg]:hidden !px-2 !py-0.5 font-semibold border-none" />
          <span class="text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
             {{ formatDateTimeShort(ticket.created_at) }}
          </span>
        </div>

        <h3 class="mb-2 line-clamp-2 text-[15px] font-bold leading-tight text-foreground">
          {{ ticket.title || ticket.service?.name || "Untitled Ticket" }}
        </h3>

        <div class="space-y-1.5">
          <div class="flex items-center gap-2 text-sm text-muted-foreground">
            <User :size="14" class="shrink-0" />
            <span class="truncate">{{ ticket.client?.name || "Unknown client" }}</span>
          </div>
          <div class="flex items-start gap-2 text-sm text-muted-foreground">
            <FileText :size="14" class="shrink-0 mt-0.5" />
            <span class="line-clamp-2 leading-snug">{{ ticket.service?.name }} &middot; {{ ticket.service?.office?.name }}</span>
          </div>
          <div v-if="ticket.assignment?.staff?.name" class="flex items-center gap-2 text-sm text-muted-foreground">
            <UserCheck2 :size="14" class="shrink-0" />
            <span class="truncate">Assigned to: {{ ticket.assignment.staff.name }}</span>
          </div>
        </div>

        <div class="mt-4 pt-3 border-t border-border/60">
          <span class="font-mono text-[11px] font-semibold text-muted-foreground">
            #{{ ticketNumber(ticket) }}
          </span>
        </div>
      </article>
    </div>

    <DataTable
      v-else
      :columns="tableColumns"
      :rows="filteredTickets"
      :row-key="(row) => row.id"
      :on-row-click="goToTicket"
      :page-size="15"
      empty-message="No office tickets found"
    >
      <template #number="{ row }">
        <span class="font-mono text-xs font-semibold text-primary">
          #{{ ticketNumber(row) }}
        </span>
      </template>
      <template #status="{ row }">
        <StatusBadge :status="row.status" size="sm" />
      </template>
      <template #priority="{ row }">
        <PriorityBadge
          :priority="row.service?.priority_level || 'medium'"
          size="sm"
        />
      </template>
      <template #arta="{ row }">
        <span
          class="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-xs font-medium"
          :class="artaClass(row)"
        >
          <Clock size="13" />
          {{ artaLabel(row) }}
        </span>
      </template>
      <template #actions="{ row }">
        <div class="flex items-center justify-end gap-2">
          <button
            v-if="isWaiting(row)"
            type="button"
            class="rounded-md bg-primary px-2 py-1 text-xs font-medium text-primary-foreground"
            @click.stop="openAssignModal(row, 'assign')"
          >
            Assign
          </button>
          <button
            v-if="canReassign(row)"
            type="button"
            class="rounded-md border border-input px-2 py-1 text-xs font-medium hover:bg-accent"
            @click.stop="openAssignModal(row, 'reassign')"
          >
            Reassign
          </button>
          <button
            v-if="canTransfer(row)"
            type="button"
            class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-input hover:bg-accent"
            title="Transfer ticket"
            @click.stop="openTransferModal(row)"
          >
            <ArrowRightLeft size="14" />
          </button>
        </div>
      </template>
    </DataTable>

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
  List,
  Loader2,
  MessageCircleQuestion,
  RefreshCcw,
  Search,
  User,
  UserCheck2,
  UserPlus,
  UsersRound,
} from "lucide-vue-next";
import api from "@/services/api";
import { useFormat } from "@/composables/useFormat";
import DataTable from "@/components/DataTable.vue";
import PriorityBadge from "@/components/PriorityBadge.vue";
import StatusBadge from "@/components/StatusBadge.vue";
import AppPageHeader from "@/components/AppPageHeader.vue";
import AssignModal from "./components/AssignModal.vue";
import TransferModal from "./components/TransferModal.vue";

const router = useRouter();

const tickets = ref([]);
const isLoading = ref(false);
const searchQuery = ref("");
const statusFilter = ref("");
const savedView = localStorage.getItem("usm_office_queue_view");
const viewMode = ref(["grid", "table"].includes(savedView) ? savedView : "grid");
const selectedTicket = ref(null);
const assignMode = ref("assign");
const isAssignModalOpen = ref(false);
const isTransferModalOpen = ref(false);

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

const tableColumns = [
  {
    key: "number",
    header: "Ticket",
    accessor: (row) => row.tracking_number || row.ticket_number || row.id,
  },
  {
    key: "client",
    header: "Client",
    sortable: true,
    accessor: (row) => row.client?.name || "Unknown client",
  },
  {
    key: "service",
    header: "Service",
    sortable: true,
    accessor: (row) => row.service?.name || "Unassigned service",
  },
  { key: "status", header: "Status", sortable: true },
  {
    key: "priority",
    header: "Priority",
    sortable: true,
    accessor: (row) => row.service?.priority_level || "medium",
  },
  { key: "arta", header: "ARTA", sortable: false },
  { key: "actions", header: "", align: "right" },
];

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

function setViewMode(mode) {
  viewMode.value = mode;
  localStorage.setItem("usm_office_queue_view", mode);
}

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
