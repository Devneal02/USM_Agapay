<script>
const TREND_TTL = 60_000;
let trendFetchedAt = 0;
</script>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from "vue";
import SkeletonLoader from "@/components/animations/SkeletonLoader.vue";
import AppPageHeader from "@/components/AppPageHeader.vue";
import SectionLabel from "@/components/SectionLabel.vue";
import CardHeading from "@/components/CardHeading.vue";
import StatusBadge from "@/components/StatusBadge.vue";
import AppPagination from "@/components/AppPagination.vue";
import {
  AlertTriangle,
  CheckCircle2,
  XCircle,
  TrendingUp,
  ChevronLeft,
  ChevronRight,
  AlertCircle
} from "lucide-vue-next";
import EmptyState from "@/components/EmptyState.vue";
import api from "@/services/api";
import { useReportsStore } from "@/stores/reports";
import { useAuthStore } from "@/stores/auth";
import { formatDate } from "@/utils/format";
import echo from "@/services/echo";

const reportsStore = useReportsStore();
const authStore = useAuthStore();

const loading = ref(true);
const error = ref(null);

const metrics = ref([]);
const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
  per_page: 15,
});
const page = ref(1);
const statusFilter = ref("");

const TICKET_STATUSES = [
  "submitted",
  "waiting_for_assignment",
  "assigned",
  "open",
  "in_progress",
  "pending_client_response",
];

const summary = computed(() => {
  const s = reportsStore.arta || {
    total_tracked: 0,
    on_track: 0,
    warning: 0,
    breached: 0,
    compliance_rate: 100,
  };
  return s;
});

const trendData = ref([]);

const monthlyTrend = computed(() => {
  const monthNames = [
    "Jan",
    "Feb",
    "Mar",
    "Apr",
    "May",
    "Jun",
    "Jul",
    "Aug",
    "Sep",
    "Oct",
    "Nov",
    "Dec",
  ];
  return trendData.value.map((item) => {
    const total = item.total || 1;
    const compliant = Math.round(((total - item.breached) / total) * 100);
    const breachPct = Math.round((item.breached / total) * 100);
    const warningPct = Math.max(0, 100 - compliant - breachPct);
    const [, m] = item.month.split("-");
    return {
      month: monthNames[parseInt(m) - 1] || item.month,
      compliant: Math.max(0, compliant),
      warning: Math.max(0, warningPct),
      breach: Math.max(0, breachPct),
    };
  });
});

const STATUS_CONFIG = {
  compliant: {
    label: "Compliant",
    bar: "bg-emerald-500",
    barVar: "#059669",
    text: "text-emerald-700",
    bg: "bg-emerald-50 dark:bg-emerald-500/10",
    border: "border-emerald-200",
  },
  warning: {
    label: "Warning",
    bar: "bg-amber-500",
    barVar: "#d97706",
    text: "text-amber-700",
    bg: "bg-amber-50 dark:bg-amber-500/10",
    border: "border-amber-200 dark:border-amber-500/20",
  },
  breach: {
    label: "Breach",
    bar: "bg-red-500",
    barVar: "#dc2626",
    text: "text-red-700",
    bg: "bg-red-50 dark:bg-red-500/10",
    border: "border-red-200 dark:border-red-500/20",
  },
};

const TABLE_COLUMNS = [
  "Ticket ID",
  "Service",
  "Office",
  "Client",
  "Date Created",
  "ARTA Class",
  "Hours Used / Target",
];
const statusKeys = ["compliant", "warning", "breach"];

const counts = computed(() => ({
  compliant: summary.value.on_track || 0,
  warning: summary.value.warning || 0,
  breach: summary.value.breached || 0,
}));

function statusPct(status) {
  const total = summary.value.total_tracked || 1;
  return Math.round(((counts.value[status] || 0) / total) * 100);
}

function ticketStatus(metric) {
  if (metric.breached) return "breach";
  if (metric.warned_at) return "warning";
  if (metric.remaining_time != null && metric.remaining_time <= 24)
    return "warning";
  return "compliant";
}

const TARGET_MAP = { simple: 72, complex: 168, highly_technical: 480 };

function targetHours(metric) {
  return (
    TARGET_MAP[metric.ticket?.service?.arta_classification?.toLowerCase()] || 72
  );
}

function hoursUsed(metric) {
  const target = targetHours(metric);
  if (metric.remaining_time == null) return 0;
  return Math.max(
    0,
    Math.min(target, Math.round((target - metric.remaining_time) * 10) / 10),
  );
}

function ticketPct(metric) {
  const target = targetHours(metric);
  if (target <= 0) return 0;
  return Math.min(100, Math.round((hoursUsed(metric) / target) * 100));
}

function rowBgClass(status) {
  if (status === "breach") return "bg-red-50 dark:bg-red-500/10/30";
  if (status === "warning") return "bg-amber-50 dark:bg-amber-500/10/20";
  return "";
}

async function fetchMetrics() {
  try {
    const params = { page: page.value, per_page: pagination.value.per_page };
    if (statusFilter.value) params.arta_status = statusFilter.value;
    const { data } = await api.get("/arta", { params });
    metrics.value = data.data || [];
    pagination.value = {
      current_page: data.current_page,
      last_page: data.last_page,
      total: data.total,
      per_page: data.per_page,
    };
  } catch (err) {
    error.value = err.response?.data?.message || "Failed to load ARTA metrics.";
  }
}

async function fetchTrend({ force = false } = {}) {
  if (
    !force &&
    trendData.value.length &&
    Date.now() - trendFetchedAt < TREND_TTL
  ) {
    return;
  }
  try {
    const { data } = await api.get("/arta/trend", { params: { months: 12 } });
    trendData.value = data.data || [];
    trendFetchedAt = Date.now();
  } catch {
    // non-critical
  }
}

async function loadAll() {
  loading.value = true;
  error.value = null;
  try {
    await Promise.all([
      reportsStore.fetchArta(),
      fetchMetrics(),
      fetchTrend(),
    ]);
  } catch {
    // individual handlers set error
  } finally {
    loading.value = false;
  }
}

function goToPage(p) {
  if (p < 1 || p > pagination.value.last_page) return;
  page.value = p;
  fetchMetrics();
}

function applyFilters() {
  page.value = 1;
  fetchMetrics();
}

function clearFilters() {
  statusFilter.value = "";
  page.value = 1;
  fetchMetrics();
}

function viewTicket(ticketId) {
  window.location.href = `/tickets/${ticketId}`;
}

let echoChannel = null;

function subscribeToRealtime() {
  const offices = authStore.user?.offices;
  if (!offices?.length || !window.Echo) return;

  for (const office of offices) {
    const channel = window.Echo.private(`office.${office.id}`);
    channel.listen(".OfficeScoreUpdated", () => {
      reportsStore.fetchArta({ force: true });
      fetchMetrics();
    });
    echoChannel = channel;
  }
}

function unsubscribeFromRealtime() {
  const offices = authStore.user?.offices;
  if (echoChannel && offices?.length) {
    for (const office of offices) {
      window.Echo?.leave(`office.${office.id}`);
    }
    echoChannel = null;
  }
}

onMounted(async () => {
  await loadAll();
  subscribeToRealtime();
});

onBeforeUnmount(() => {
  unsubscribeFromRealtime();
});
</script>

<template>
  <div class="app-page space-y-6">
    <AppPageHeader
      kicker="Compliance"
      title="ARTA Metrics"
      subtitle="Monitor Anti-Red Tape Act processing time compliance across all offices."
    />

    <!-- Error Banner -->
    <div
      v-if="error"
      class="px-4 py-3 rounded-lg border border-red-200 bg-red-50 dark:bg-red-500/10 text-red-700 text-sm"
    >
      {{ error }}
    </div>

    <!-- Summary Cards -->
    <section class="panel p-3.5 sm:p-5 md:p-6 rounded-xl sm:rounded-2xl bg-card border-border shadow-sm flex flex-col md:flex-row divide-y md:divide-y-0 md:divide-x divide-border">
      <div
        v-for="(status, idx) in statusKeys"
        :key="status"
        class="flex-1 flex flex-col justify-between py-4 md:py-0 md:px-6 first:pt-0 first:md:pl-0 last:pb-0 last:md:pr-0 group"
      >
        <div class="flex items-center gap-2 mb-4">
          <div :class="['w-8 h-8 rounded-full flex items-center justify-center', STATUS_CONFIG[status].bg, STATUS_CONFIG[status].text]">
            <CheckCircle2 v-if="status === 'compliant'" :size="16" />
            <AlertTriangle v-else-if="status === 'warning'" :size="16" />
            <XCircle v-else :size="16" />
          </div>
          <p class="text-sm font-semibold text-muted-foreground uppercase tracking-wider">
            {{ STATUS_CONFIG[status].label }}
          </p>
        </div>
        
        <div class="flex items-baseline gap-3 mb-4">
          <div v-if="loading && !reportsStore.arta" class="w-16 h-10 rounded bg-muted/50 animate-pulse" />
          <span v-else :class="['text-2xl sm:text-3xl md:text-4xl font-bold tracking-tight', STATUS_CONFIG[status].text]">
            {{ counts[status] }}
          </span>
          <span class="text-sm text-muted-foreground font-medium">
            <template v-if="!loading || reportsStore.arta">{{ statusPct(status) }}%</template>
          </span>
        </div>

        <div class="w-full h-2 bg-muted rounded-full overflow-hidden">
          <div
            v-if="!loading || reportsStore.arta"
            :class="['h-full rounded-full transition-all duration-1000 ease-out', STATUS_CONFIG[status].bar]"
            :style="{ width: statusPct(status) + '%' }"
          />
        </div>
      </div>
    </section>

    <!-- Monthly Trend Chart -->
    <section class="editorial-card p-3.5 sm:p-5 md:p-6 rounded-xl sm:rounded-2xl shadow-sm border border-border bg-card">
      <header class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <SectionLabel>Trend</SectionLabel>
          <CardHeading tag="h3" size="lg" class="mt-1 flex items-center gap-2">
            <TrendingUp :size="18" class="text-primary" /> Monthly Compliance Trend
          </CardHeading>
        </div>
        <div v-if="monthlyTrend.length > 0" class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs font-medium bg-muted/30 px-3 py-1.5 rounded-full border border-border w-fit">
          <div class="flex items-center gap-1.5 text-muted-foreground">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-sm" /> Compliant
          </div>
          <div class="flex items-center gap-1.5 text-muted-foreground">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shadow-sm" /> Warning
          </div>
          <div class="flex items-center gap-1.5 text-muted-foreground">
            <span class="w-2.5 h-2.5 rounded-full bg-red-500 shadow-sm" /> Breach
          </div>
        </div>
      </header>

      <div v-if="loading && trendData.length === 0" class="h-[280px] flex items-center justify-center">
        <p class="text-sm text-muted-foreground animate-pulse">Loading chart data...</p>
      </div>
      <div v-else-if="monthlyTrend.length === 0" class="h-[280px] flex items-center justify-center border-2 border-dashed border-border rounded-xl">
        <p class="text-sm text-muted-foreground">No data available yet.</p>
      </div>

      <!-- Chart with Y-axis -->
      <div v-else class="flex gap-0">
        <!-- Y-axis labels -->
        <div class="flex flex-col justify-between h-[240px] pr-2 sm:pr-3 shrink-0 pb-[28px]">
          <span class="text-[10px] sm:text-xs text-muted-foreground/70 font-medium text-right tabular-nums leading-none">100%</span>
          <span class="text-[10px] sm:text-xs text-muted-foreground/70 font-medium text-right tabular-nums leading-none">75%</span>
          <span class="text-[10px] sm:text-xs text-muted-foreground/70 font-medium text-right tabular-nums leading-none">50%</span>
          <span class="text-[10px] sm:text-xs text-muted-foreground/70 font-medium text-right tabular-nums leading-none">25%</span>
          <span class="text-[10px] sm:text-xs text-muted-foreground/70 font-medium text-right tabular-nums leading-none">0%</span>
        </div>

        <!-- Chart area -->
        <div class="flex-1 min-w-0 relative">
          <!-- Horizontal grid lines -->
          <div class="absolute inset-x-0 top-0 h-[240px] pointer-events-none">
            <div class="absolute inset-x-0 top-0 border-t border-border/40" />
            <div class="absolute inset-x-0 top-1/4 border-t border-dashed border-border/30" />
            <div class="absolute inset-x-0 top-1/2 border-t border-dashed border-border/30" />
            <div class="absolute inset-x-0 top-3/4 border-t border-dashed border-border/30" />
            <div class="absolute inset-x-0 bottom-0 border-t border-border/40" />
          </div>

          <!-- Bars -->
          <div class="relative flex items-end gap-1 sm:gap-1.5 md:gap-3 h-[240px]">
            <div
              v-for="item in monthlyTrend"
              :key="item.month"
              class="flex-1 min-w-0 flex flex-col items-center justify-end h-full group relative"
            >
              <!-- Hover Tooltip -->
              <div class="absolute bottom-full mb-3 left-1/2 -translate-x-1/2 bg-popover text-popover-foreground text-xs rounded-lg py-2 px-3 opacity-0 group-hover:opacity-100 transition-all duration-200 whitespace-nowrap shadow-lg border border-border pointer-events-none z-20 scale-95 group-hover:scale-100">
                <p class="font-semibold mb-1.5 text-[13px] text-foreground">{{ item.month }}</p>
                <div class="space-y-1">
                  <div class="flex items-center justify-between gap-4">
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500" />Compliant</span>
                    <span class="font-semibold tabular-nums">{{ item.compliant }}%</span>
                  </div>
                  <div class="flex items-center justify-between gap-4">
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500" />Warning</span>
                    <span class="font-semibold tabular-nums">{{ item.warning }}%</span>
                  </div>
                  <div class="flex items-center justify-between gap-4">
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-red-500" />Breach</span>
                    <span class="font-semibold tabular-nums">{{ item.breach }}%</span>
                  </div>
                </div>
                <!-- Tooltip arrow -->
                <div class="absolute top-full left-1/2 -translate-x-1/2 w-2 h-2 bg-popover border-r border-b border-border rotate-45 -mt-1" />
              </div>

              <!-- Stacked bar -->
              <div class="w-full max-w-[48px] flex flex-col justify-end h-full rounded-t-lg overflow-hidden transition-all duration-200 group-hover:shadow-md group-hover:shadow-primary/10">
                <div
                  v-if="item.breach > 0"
                  class="w-full bg-gradient-to-t from-red-600 to-red-400 transition-all duration-700 ease-out group-hover:brightness-110"
                  :style="{ height: item.breach + '%' }"
                />
                <div
                  v-if="item.warning > 0"
                  class="w-full bg-gradient-to-t from-amber-500 to-amber-400 transition-all duration-700 ease-out group-hover:brightness-110"
                  :style="{ height: item.warning + '%' }"
                />
                <div
                  v-if="item.compliant > 0"
                  class="w-full bg-gradient-to-t from-emerald-600 to-emerald-400 transition-all duration-700 ease-out group-hover:brightness-110"
                  :style="{ height: item.compliant + '%' }"
                />
              </div>
            </div>
          </div>

          <!-- X-axis labels -->
          <div class="flex gap-1 sm:gap-1.5 md:gap-3 mt-2">
            <div
              v-for="item in monthlyTrend"
              :key="'label-' + item.month"
              class="flex-1 min-w-0 text-center"
            >
              <span class="text-[10px] sm:text-xs font-medium text-muted-foreground truncate block">{{ item.month }}</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Filters & Active Tickets Table -->
    <section class="editorial-card overflow-hidden">
      <div
        class="px-3.5 sm:px-5 py-3 sm:py-4 border-b border-border flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4"
      >
        <div>
          <CardHeading tag="h3" size="lg">Active Tickets &mdash; Compliance Status</CardHeading>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
          <div class="flex p-1 bg-muted/50 border border-border rounded-lg">
            <button
              v-for="opt in [
                { value: '', label: 'All Statuses' },
                { value: 'on_track', label: 'Compliant' },
                { value: 'warning', label: 'Warning' },
                { value: 'breach', label: 'Breach' }
              ]"
              :key="opt.value"
              @click="statusFilter = opt.value; applyFilters()"
              class="px-3 py-1.5 text-xs font-medium rounded-md transition-all duration-200"
              :class="statusFilter === opt.value ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
            >
              {{ opt.label }}
            </button>
          </div>
        </div>
      </div>

      <!-- Mobile ticket cards -->
      <div class="md:hidden px-3.5 sm:px-5 py-3 sm:py-4 space-y-3">
        <div
          v-if="loading && metrics.length === 0"
          class="space-y-3"
          aria-busy="true"
          aria-live="polite"
        >
          <SkeletonLoader
            v-for="n in 4"
            :key="`arta-mob-skel-${n}`"
            type="card"
          />
        </div>

        <template v-else-if="metrics.length === 0">
          <p class="text-sm text-muted-foreground text-center py-8">
            No ARTA-tracked tickets found.
          </p>
        </template>

        <article
          v-for="metric in metrics"
          v-else
          :key="`arta-mob-${metric.id}`"
          :class="[
            'rounded-lg border p-3 space-y-2.5',
            STATUS_CONFIG[ticketStatus(metric)].border,
            rowBgClass(ticketStatus(metric)),
          ]"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0 flex-1">
              <p class="text-sm font-semibold text-foreground truncate">
                {{ metric.ticket?.service?.name || "No Service" }}
              </p>
              <p class="font-mono-tabular text-xs text-muted-foreground">
                {{ metric.ticket_id }}
              </p>
            </div>
            <span
              :class="[
                'inline-flex items-center gap-1 text-[11px] border rounded-full px-2 py-0.5 font-medium shrink-0',
                STATUS_CONFIG[ticketStatus(metric)].bg,
                STATUS_CONFIG[ticketStatus(metric)].border,
                STATUS_CONFIG[ticketStatus(metric)].text,
              ]"
            >
              <CheckCircle2
                v-if="ticketStatus(metric) === 'compliant'"
                :size="12"
              />
              <AlertTriangle
                v-else-if="ticketStatus(metric) === 'warning'"
                :size="12"
              />
              <XCircle v-else :size="12" />
              {{ STATUS_CONFIG[ticketStatus(metric)].label }}
            </span>
          </div>

          <dl class="text-xs space-y-1">
            <div class="flex items-center justify-between gap-2">
              <dt class="text-muted-foreground">Office</dt>
              <dd class="text-right text-foreground truncate max-w-[60%]">
                {{
                  metric.ticket?.current_office?.name ||
                  metric.ticket?.office?.name ||
                  "—"
                }}
              </dd>
            </div>
            <div class="flex items-center justify-between gap-2">
              <dt class="text-muted-foreground">Client</dt>
              <dd class="text-right text-foreground truncate max-w-[60%]">
                {{ metric.ticket?.client?.name || "—" }}
              </dd>
            </div>
            <div class="flex items-center justify-between gap-2">
              <dt class="text-muted-foreground">Date Created</dt>
              <dd class="text-right text-foreground truncate max-w-[60%]">
                {{ formatDate(metric.ticket?.created_at || metric.created_at) }}
              </dd>
            </div>
            <div class="flex items-center justify-between gap-2">
              <dt class="text-muted-foreground">ARTA Class</dt>
              <dd>
                <StatusBadge type="arta" :status="metric.ticket?.service?.arta_classification" />
              </dd>
            </div>
          </dl>

          <div class="flex items-center gap-2 pt-1 border-t border-border/60">
            <div class="flex-1 min-w-0">
              <div class="flex items-center gap-2">
                <div class="flex-1 h-1.5 bg-muted rounded-full">
                  <div
                    :class="[
                      'h-full rounded-full',
                      STATUS_CONFIG[ticketStatus(metric)].bar,
                    ]"
                    :style="{ width: ticketPct(metric) + '%' }"
                  />
                </div>
                <span class="text-xs text-muted-foreground whitespace-nowrap"
                  >{{ hoursUsed(metric) }} / {{ targetHours(metric) }}h</span
                >
              </div>
            </div>
          </div>
        </article>
      </div>

      <!-- Desktop table -->
      <div class="table-wrap hidden md:block">
        <table class="data-table">
          <thead>
            <tr>
              <th v-for="col in TABLE_COLUMNS" :key="col">
                {{ col }}
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td :colspan="7" class="p-0">
                <SkeletonLoader type="table-row" :lines="4" />
              </td>
            </tr>
            <tr v-else-if="metrics.length === 0">
              <td :colspan="7">
                <EmptyState
                  variant="editorial"
                  title="No ARTA-tracked tickets found"
                  description="There are currently no tickets matching your filters."
                >
                  <template #icon><AlertCircle :size="22" /></template>
                </EmptyState>
              </td>
            </tr>
            <tr
              v-for="metric in metrics"
              v-else
              :key="metric.id"
              :class="['row-hover', rowBgClass(ticketStatus(metric))]"
            >
              <td>
                <span class="font-mono-tabular text-xs text-muted-foreground">{{
                  metric.ticket_id
                }}</span>
              </td>
              <td>
                <span class="text-sm text-foreground truncate max-w-[200px] md:max-w-[250px] inline-block align-bottom" :title="metric.ticket?.service?.name">{{
                  metric.ticket?.service?.name || "No Service"
                }}</span>
              </td>
              <td>
                <span class="text-sm text-muted-foreground">{{
                  metric.ticket?.current_office?.name ||
                  metric.ticket?.office?.name ||
                  "—"
                }}</span>
              </td>
              <td>
                <span class="text-sm text-muted-foreground">{{
                  metric.ticket?.client?.name || "—"
                }}</span>
              </td>
              <td>
                <span class="text-sm text-muted-foreground">{{
                  formatDate(metric.ticket?.created_at || metric.created_at)
                }}</span>
              </td>
              <td>
                <StatusBadge type="arta" :status="metric.ticket?.service?.arta_classification" />
              </td>
              <td>
                <div class="flex items-center gap-2">
                  <div class="w-24 h-1.5 bg-muted rounded-full">
                    <div
                      :class="[
                        'h-full rounded-full',
                        STATUS_CONFIG[ticketStatus(metric)].bar,
                      ]"
                      :style="{ width: ticketPct(metric) + '%' }"
                    />
                  </div>
                  <span class="text-xs text-muted-foreground whitespace-nowrap"
                    >{{ hoursUsed(metric) }} / {{ targetHours(metric) }}h</span
                  >
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <AppPagination
        v-if="pagination.total > 0"
        :current-page="pagination.current_page"
        :total-pages="pagination.last_page"
        :total-items="pagination.total"
        item-label="tickets"
        :disabled="loading"
        @change="goToPage"
      />
    </section>
  </div>
</template>
