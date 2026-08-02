<template>
  <div class="space-y-6">
    <!-- Page Header -->
    <AppPageHeader
      :is-dashboard="true"
      :kicker="t('dashboard.office.kicker', 'Office Dashboard')"
      :title="
        t('dashboard.welcomeName', {
          name: auth.user?.first_name || auth.user?.name || 'there',
        })
      "
      :subtitle="
        t(
          'dashboard.office.subtitle',
          'Monitor your office performance, staff workload, and ticket activity.'
        )
      "
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
          :disabled="isLoading"
          @click="loadDashboard({ force: true })"
        >
          <RefreshCcw
            :size="16"
            aria-hidden="true"
            :class="isLoading ? 'animate-spin' : ''"
          />
          Refresh
        </button>
      </template>
    </AppPageHeader>

    <!-- ── Stat Cards ─────────────────────────────────────────── -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
      <template v-if="isLoading && !ticketSummary">
        <div v-for="n in 4" :key="`oa-sk-${n}`" class="stat-block">
          <SkeletonLoader type="text" :lines="1" size="sm" />
          <SkeletonLoader type="text" :lines="1" size="lg" />
        </div>
      </template>
      <StatCard
        v-for="(stat, i) in kpiCards"
        :key="stat.key"
        :label="stat.label"
        :value="stat.value"
        :sublabel="stat.caption"
        :icon="stat.icon"
        :accent="stat.accent"
        class="motion-reduce:[animation:none!important] animate-slide-up"
        :style="{ animationDelay: `${i * 80}ms` }"
      />
    </section>

    <!-- Error Banner -->
    <div v-if="errorMessage" class="error-strip" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ errorMessage }}</span>
    </div>

    <!-- ── Two-column: Staff Workload + Recent Activity ────────── -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-5">
      <!-- Staff Workload -->
      <section
        class="editorial-card overflow-hidden motion-reduce:[animation:none!important] animate-slide-up"
        style="animation-delay: 280ms"
      >
        <header
          class="flex items-center justify-between px-5 py-4 border-b border-border"
        >
          <div>
            <p
              class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium"
            >
              Team
            </p>
            <h2 class="mt-0.5 text-lg font-semibold text-foreground">
              Staff Workload
            </h2>
          </div>
          <span class="text-xs text-muted-foreground font-mono-tabular">
            {{ staffMembers.length }} staff
          </span>
        </header>

        <div v-if="isLoading && staffMembers.length === 0" class="px-5 py-8">
          <SkeletonLoader type="text" :lines="4" />
        </div>

        <div
          v-else-if="staffMembers.length === 0"
          class="px-5 py-10 text-center text-sm text-muted-foreground"
        >
          No staff members assigned to this office.
        </div>

        <div v-else class="divide-y divide-border">
          <div
            v-for="staff in staffMembers"
            :key="staff.id"
            class="flex items-center gap-3 px-5 py-3"
          >
            <span
              class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold text-muted-foreground"
            >
              {{ initials(staff.name) }}
            </span>
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-medium text-foreground">
                {{ staff.name }}
              </p>
              <p class="truncate text-xs text-muted-foreground">
                {{ staff.email }}
              </p>
            </div>
            
            <div class="shrink-0">
              <span
                v-if="staff.active_ticket_count === 0"
                class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] uppercase tracking-wider font-semibold border"
                :class="ticketCountClass(staff.active_ticket_count)"
              >
                Available
              </span>
              <span
                v-else
                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium border"
                :class="ticketCountClass(staff.active_ticket_count)"
              >
                {{ staff.active_ticket_count }} active {{ staff.active_ticket_count === 1 ? 'ticket' : 'tickets' }}
              </span>
            </div>

          </div>
        </div>
      </section>

      <!-- Recent Activity -->
      <section
        class="editorial-card overflow-hidden motion-reduce:[animation:none!important] animate-slide-up"
        style="animation-delay: 320ms"
      >
        <header
          class="flex items-center justify-between px-5 py-4 border-b border-border"
        >
          <div>
            <p
              class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium"
            >
              Activity
            </p>
            <h2 class="mt-0.5 text-lg font-semibold text-foreground">
              Recent Tickets
            </h2>
          </div>
          <router-link
            to="/tickets"
            class="text-xs font-medium text-primary hover:underline"
          >
            View Queue →
          </router-link>
        </header>

        <div v-if="isLoading && recentTickets.length === 0" class="px-5 py-8">
          <SkeletonLoader type="text" :lines="4" />
        </div>

        <div
          v-else-if="recentTickets.length === 0"
          class="px-5 py-10 text-center text-sm text-muted-foreground"
        >
          No recent ticket activity.
        </div>

        <div v-else class="divide-y divide-border">
          <router-link
            v-for="ticket in recentTickets"
            :key="ticket.id"
            :to="`/tickets/${ticket.id}`"
            class="flex items-start gap-3 px-5 py-3 hover:bg-muted/50 transition-colors"
          >
            <div
              class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10"
            >
              <FileText :size="14" class="text-primary" />
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2">
                <span class="text-sm font-semibold text-primary">
                  #{{
                    ticket.tracking_number ||
                    ticket.ticket_number ||
                    ticket.id
                  }}
                </span>
                <StatusBadge :status="ticket.status" size="sm" />
              </div>
              <p class="mt-0.5 truncate text-xs text-muted-foreground">
                {{ ticket.service?.name || "Unknown service" }} ·
                {{ ticket.client?.name || "Unknown client" }}
              </p>
            </div>
            <span class="shrink-0 text-xs text-muted-foreground">{{
              timeAgo(ticket.updated_at || ticket.created_at)
            }}</span>
          </router-link>
        </div>
      </section>
    </div>

    <!-- ── Live Office Performance Strip ───────────────────────── -->
    <section
      v-if="liveScore"
      class="editorial-card overflow-hidden border-primary/20 bg-primary/5 motion-reduce:[animation:none!important] animate-slide-up"
      style="animation-delay: 360ms"
    >
      <header
        class="flex items-center justify-between px-5 py-4 border-b border-primary/10"
      >
        <div>
          <p
            class="text-[11px] uppercase tracking-[0.14em] text-primary font-medium flex items-center gap-2"
          >
            <span class="relative flex h-2 w-2">
              <span
                class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"
              ></span>
              <span
                class="relative inline-flex rounded-full h-2 w-2 bg-primary"
              ></span>
            </span>
            Live
          </p>
          <h2 class="mt-0.5 text-lg font-semibold text-foreground">
            Office Performance
          </h2>
        </div>
      </header>
      <div
        class="grid grid-cols-2 divide-x divide-primary/10 sm:grid-cols-3"
      >
        <div class="px-5 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-foreground">
            {{ liveScore.resolution_rate_percentage }}%
          </p>
          <p class="mt-0.5 text-xs text-muted-foreground">Resolution Rate</p>
        </div>
        <div class="px-5 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-foreground">
            {{ liveScore.average_resolution_time_hours }}h
          </p>
          <p class="mt-0.5 text-xs text-muted-foreground">
            Avg Resolution Time
          </p>
        </div>
        <div class="px-5 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-red-600">
            {{ liveScore.total_breaches }}
          </p>
          <p class="mt-0.5 text-xs text-muted-foreground">Total Breaches</p>
        </div>
      </div>
    </section>

    <!-- ── ARTA Compliance Summary ─────────────────────────────── -->
    <section
      class="editorial-card overflow-hidden motion-reduce:[animation:none!important] animate-slide-up"
      style="animation-delay: 400ms"
    >
      <header class="px-5 py-4 border-b border-border">
        <p
          class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium"
        >
          Compliance
        </p>
        <h2 class="mt-0.5 text-lg font-semibold text-foreground">
          ARTA Summary
        </h2>
      </header>
      <div class="grid grid-cols-2 divide-x divide-border sm:grid-cols-4">
        <div class="px-5 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-foreground">
            {{ artaSummary.total_tracked }}
          </p>
          <p class="mt-0.5 text-xs text-muted-foreground">Tracked</p>
        </div>
        <div class="px-5 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-emerald-600">
            {{ artaSummary.on_track }}
          </p>
          <p class="mt-0.5 text-xs text-muted-foreground">On Track</p>
        </div>
        <div class="px-5 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-amber-600">
            {{ artaSummary.warning }}
          </p>
          <p class="mt-0.5 text-xs text-muted-foreground">Warnings</p>
        </div>
        <div class="px-5 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-red-600">
            {{ artaSummary.breached }}
          </p>
          <p class="mt-0.5 text-xs text-muted-foreground">Breached</p>
        </div>
      </div>
    </section>
  </div>
</template>

<script>
// Module-level cache shared across page re-mounts (survives navigation,
// cleared on a full page reload). Keyed by office id.
const dashCache = new Map();
const REVALIDATE_MS = 60_000;
</script>

<script setup>
import { computed, onMounted, onBeforeUnmount, ref } from "vue";
import {
  AlertCircle,
  Building2,
  Clock,
  FileText,
  Loader2,
  RefreshCcw,
  ShieldCheck,
  Ticket,
  XCircle,
} from "lucide-vue-next";
import api from "@/services/api";
import { useAuthStore } from "@/stores/auth";
import { useI18n } from "@/composables/useI18n";
import StatCard from "@/components/StatCard.vue";
import StatusBadge from "@/components/StatusBadge.vue";
import AppPageHeader from "@/components/AppPageHeader.vue";
import SkeletonLoader from "@/components/animations/SkeletonLoader.vue";

const auth = useAuthStore();
const { t } = useI18n();

const isLoading = ref(false);
const errorMessage = ref("");
const ticketSummary = ref(null);
const artaSummary = ref({
  total_tracked: 0,
  on_track: 0,
  warning: 0,
  breached: 0,
  compliance_rate: 100,
});
const staffMembers = ref([]);
const recentTickets = ref([]);
const liveScore = ref(null);

const officeId = computed(() => auth.user?.offices?.[0]?.id || null);

// ── Stat cards (same data as before) ──────────────────────────
const kpiCards = computed(() => [
  {
    key: "total",
    label: "Total Tickets",
    value: ticketSummary.value?.total ?? 0,
    icon: Ticket,
    accent: "blue",
    caption: "All office requests",
  },
  {
    key: "open",
    label: "Open Tickets",
    value: ticketSummary.value?.open ?? 0,
    icon: Clock,
    accent: "amber",
    caption: "Awaiting resolution",
  },
  {
    key: "cancelled",
    label: "Cancelled",
    value: ticketSummary.value?.cancelled ?? 0,
    icon: XCircle,
    accent: "red",
    caption: "Client + office cancellations",
  },
  {
    key: "arta",
    label: "ARTA Compliance",
    value: `${artaSummary.value?.compliance_rate ?? 100}%`,
    icon: ShieldCheck,
    accent: "emerald",
    caption: "Within deadline",
  },
]);

function subscribeToLiveScore() {
  if (!officeId.value || !window.Echo) return;

  window.Echo.private(`office.${officeId.value}`).listen(
    "OfficeScoreUpdated",
    (e) => {
      if (e.stat) {
        liveScore.value = e.stat;
      }
    }
  );
}

function unsubscribeFromLiveScore() {
  if (!officeId.value || !window.Echo) return;
  window.Echo.leave(`office.${officeId.value}`);
}

async function _fetchAll() {
  const [ticketRes, artaRes, staffRes, queueRes] = await Promise.allSettled([
    api.get("/reports/tickets"),
    api.get("/reports/arta"),
    api.get(`/offices/${officeId.value}/staff`),
    api.get("/office/tickets", { params: { per_page: 10 } }),
  ]);

  let ticketSummary = null;
  let artaSummary = null;
  let staffMembers = [];
  let recentTickets = [];

  if (ticketRes.status === "fulfilled")
    ticketSummary = ticketRes.value.data.data;
  if (artaRes.status === "fulfilled")
    artaSummary = artaRes.value.data.data;

  if (staffRes.status === "fulfilled") {
    const staffData = Array.isArray(staffRes.value.data.data)
      ? staffRes.value.data.data
      : [];
    const queue =
      queueRes.status === "fulfilled" &&
      Array.isArray(queueRes.value.data.data)
        ? queueRes.value.data.data
        : [];
    const counts = {};
    queue.forEach((ticket) => {
      const sid = ticket.assignment?.staff?.id;
      if (sid && ["open", "in_progress"].includes(ticket.status)) {
        counts[sid] = (counts[sid] || 0) + 1;
      }
    });
    staffMembers = staffData.map((s) => ({
      ...s,
      active_ticket_count: counts[s.id] || 0,
    }));
    recentTickets = queue.slice(0, 8);
  }

  return { ticketSummary, artaSummary, staffMembers, recentTickets };
}

function _apply(data) {
  ticketSummary.value = data.ticketSummary;
  artaSummary.value = data.artaSummary ?? artaSummary.value;
  staffMembers.value = data.staffMembers ?? [];
  recentTickets.value = data.recentTickets ?? [];
}

async function loadDashboard({ force = false } = {}) {
  if (!officeId.value) {
    errorMessage.value = "No office is attached to your account.";
    return;
  }

  const cached = dashCache.get(officeId.value);

  // Fresh cache: serve instantly, zero requests.
  if (!force && cached && Date.now() - cached.loadedAt < REVALIDATE_MS) {
    _apply(cached);
    return;
  }

  // Expired or no cache: full refetch. Old values stay visible while
  // fetching (skeleton only shows on the very first load).
  isLoading.value = true;
  errorMessage.value = "";

  try {
    const data = await _fetchAll();
    _apply(data);
    dashCache.set(officeId.value, { ...data, loadedAt: Date.now() });
  } catch {
    errorMessage.value = "Failed to load dashboard data.";
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  loadDashboard();
  subscribeToLiveScore();
});

onBeforeUnmount(() => {
  unsubscribeFromLiveScore();
});

function initials(name = "") {
  return (
    name
      .split(" ")
      .filter(Boolean)
      .slice(0, 2)
      .map((p) => p[0])
      .join("")
      .toUpperCase() || "ST"
  );
}

function ticketCountClass(count) {
  if (count === 0)
    return "border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-400";
  if (count >= 5)
    return "border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-400";
  return "border-border bg-muted text-muted-foreground";
}

function timeAgo(dateStr) {
  if (!dateStr) return "";
  const diff = Date.now() - new Date(dateStr).getTime();
  const minutes = Math.floor(diff / 60000);
  if (minutes < 1) return "Just now";
  if (minutes < 60) return `${minutes}m ago`;
  const hours = Math.floor(minutes / 60);
  if (hours < 24) return `${hours}h ago`;
  const days = Math.floor(hours / 24);
  return `${days}d ago`;
}
</script>
