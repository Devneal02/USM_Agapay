<template>
  <div class="space-y-6">
    <AppPageHeader
      :is-dashboard="true"
      :kicker="t('dashboard.executive.kicker', 'Executive Dashboard')"
      :title="
        t('dashboard.welcomeName', {
          name: auth.user?.first_name || auth.user?.name || 'there',
        })
      "
      :subtitle="t('dashboard.executive.subtitle')"
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
          :disabled="reports.loading"
          @click="reports.fetchReports()"
        >
          <RefreshCcw
            :size="16"
            aria-hidden="true"
            :class="reports.loading ? 'animate-spin' : ''"
          />
          Refresh
        </button>
      </template>
    </AppPageHeader>

    <!-- ── Stat Cards ─────────────────────────────────────────── -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
      <template v-if="reports.loading && !reports.tickets">
        <div v-for="n in 4" :key="`exec-sk-${n}`" class="stat-block">
          <SkeletonLoader type="text" :lines="1" size="sm" />
          <SkeletonLoader type="text" :lines="1" size="lg" />
        </div>
      </template>
      <StatCard
        v-for="(stat, i) in execCards"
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

    <!-- ── Two-column: Performance + Right panels ─────────────── -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 md:gap-5">
      <!-- Office Performance (wide) -->
      <section
        class="lg:col-span-2 editorial-card p-5 motion-reduce:[animation:none!important] animate-slide-up"
        style="animation-delay: 280ms"
      >
        <header class="mb-4">
          <p
            class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium"
          >
            {{ t("dashboard.executive.performance.kicker") }}
          </p>
          <h2 class="mt-0.5 text-lg font-semibold text-foreground">
            {{ t("dashboard.executive.performance.title") }}
          </h2>
        </header>
        <div v-if="reports.loading" class="space-y-3">
          <SkeletonLoader
            v-for="n in 5"
            :key="`opsk-${n}`"
            type="text"
            :lines="1"
          />
        </div>
        <div v-else class="space-y-4">
          <TransitionGroup name="office-row" tag="div" class="space-y-4">
            <div
              v-for="office in (reports.offices || []).slice(0, 8)"
              :key="office.id"
              class="flex items-center gap-3"
            >
              <span class="text-sm text-foreground w-32 shrink-0 truncate">{{
                office.name
              }}</span>
              <div class="flex-1 h-3 bg-muted rounded-full overflow-hidden">
                <div
                  :class="[
                    'h-full rounded-full',
                    (office.metrics?.arta_compliance_rate || 100) >= 95
                      ? 'bg-emerald-500'
                      : (office.metrics?.arta_compliance_rate || 100) >= 88
                        ? 'bg-amber-500'
                        : 'bg-red-500',
                  ]"
                  :style="{
                    width: `${office.metrics?.arta_compliance_rate || 100}%`,
                  }"
                />
              </div>
              <span
                class="font-mono-tabular text-xs font-medium w-24 text-right"
              >
                {{
                  t("dashboard.executive.performance.resolved", {
                    count: office.metrics?.resolved_tickets || 0,
                  })
                }}
              </span>
            </div>
          </TransitionGroup>
          <div
            v-if="!reports.offices || reports.offices.length === 0"
            class="text-sm text-muted-foreground text-center py-4"
          >
            {{ t("dashboard.executive.performance.empty") }}
          </div>
        </div>
      </section>

      <!-- Right column stack -->
      <div class="space-y-4">
        <!-- ARTA Compliance Snapshot -->
        <section
          class="editorial-card p-5 motion-reduce:[animation:none!important] animate-slide-up"
          style="animation-delay: 320ms"
        >
          <header class="mb-3">
            <p
              class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium"
            >
              Compliance
            </p>
            <h2 class="mt-0.5 text-lg font-semibold text-foreground">
              ARTA Snapshot
            </h2>
          </header>
          <div v-if="reports.loading && !reports.arta" class="space-y-3">
            <SkeletonLoader type="text" :lines="4" />
          </div>
          <div v-else class="space-y-2.5">
            <div
              v-for="row in complianceRows"
              :key="row.label"
              class="flex items-center justify-between text-sm"
            >
              <span class="text-muted-foreground">{{ row.label }}</span>
              <strong :class="['font-mono-tabular', row.color]">{{
                row.value
              }}</strong>
            </div>
          </div>
        </section>

        <!-- Evaluation Summary -->
        <section
          class="editorial-card p-5 motion-reduce:[animation:none!important] animate-slide-up"
          style="animation-delay: 360ms"
        >
          <header class="mb-3">
            <p
              class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium"
            >
              Feedback
            </p>
            <h2 class="mt-0.5 text-lg font-semibold text-foreground">
              Evaluation Summary
            </h2>
          </header>
          <div v-if="reports.loading && !reports.evaluations" class="space-y-3">
            <SkeletonLoader type="text" :lines="3" />
          </div>
          <div v-else class="space-y-2.5">
            <div
              v-for="row in evaluationRows"
              :key="row.label"
              class="flex items-center justify-between text-sm"
            >
              <span class="text-muted-foreground">{{ row.label }}</span>
              <strong :class="['font-mono-tabular', row.color]">{{
                row.value
              }}</strong>
            </div>
          </div>
        </section>

        <!-- System at a Glance -->
        <section
          class="editorial-card p-5 motion-reduce:[animation:none!important] animate-slide-up"
          style="animation-delay: 400ms"
        >
          <header class="mb-3">
            <p
              class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium"
            >
              System
            </p>
            <h2 class="mt-0.5 text-lg font-semibold text-foreground">
              At a Glance
            </h2>
          </header>
          <div v-if="reports.loading" class="space-y-3">
            <SkeletonLoader type="text" :lines="4" />
          </div>
          <div v-else class="space-y-2.5">
            <div
              v-for="row in systemRows"
              :key="row.label"
              class="flex items-center justify-between text-sm"
            >
              <div class="flex items-center gap-2 text-muted-foreground">
                <component :is="row.icon" :size="14" aria-hidden="true" />
                <span>{{ row.label }}</span>
              </div>
              <strong class="font-mono-tabular text-foreground">{{
                row.value
              }}</strong>
            </div>
          </div>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from "vue";
import { RouterLink } from "vue-router";
import {
  Building2,
  CheckCircle2,
  CircleDot,
  Clock,
  FileClock,
  FolderOpen,
  Loader2,
  RefreshCcw,
  Send,
  ShieldCheck,
  Star,
  Ticket,
  UserCheck,
  Users,
  XCircle,
} from "lucide-vue-next";
import { useAuthStore } from "@/stores/auth";
import AppPageHeader from "@/components/AppPageHeader.vue";
import StatCard from "@/components/StatCard.vue";
import SkeletonLoader from "@/components/animations/SkeletonLoader.vue";
import { useReportsStore } from "@/stores/reports";
import { useI18n } from "@/composables/useI18n";
import { useFormat } from "@/composables/useFormat";

const reports = useReportsStore();
const { t } = useI18n();
const auth = useAuthStore();
const { formatNumber } = useFormat();

// ── Primary stat cards ────────────────────────────────────────
const execCards = computed(() => [
  {
    key: "totalTickets",
    label: "Total Tickets",
    value: reports.tickets?.total || 0,
    icon: Ticket,
    accent: "blue",
    caption: "All-time ticket volume",
  },
  {
    key: "closedTickets",
    label: "Closed Tickets",
    value: reports.tickets?.closed || 0,
    icon: CheckCircle2,
    accent: "emerald",
    caption: "Successfully resolved",
  },
  {
    key: "totalUsers",
    label: "Total Users",
    value: reports.summary?.total_users || 0,
    icon: Users,
    accent: "purple",
    caption: "Registered accounts",
  },
  {
    key: "activeUsers",
    label: "Active Users",
    value: reports.summary?.active_users || 0,
    icon: UserCheck,
    accent: "amber",
    caption: "Accounts with active status",
  },
]);

// ── Ticket status breakdown ───────────────────────────────────
const ticketStatuses = computed(() => [
  { label: "Submitted", value: reports.tickets?.submitted ?? 0, icon: Send },
  { label: "Claimed", value: reports.tickets?.claimed ?? 0, icon: CircleDot },
  {
    label: "In Progress",
    value: reports.tickets?.in_progress ?? 0,
    icon: Loader2,
  },
  { label: "Open", value: reports.tickets?.open ?? 0, icon: FolderOpen },
  {
    label: "Resolved",
    value: reports.tickets?.resolved ?? 0,
    icon: CheckCircle2,
  },
  { label: "Rejected", value: reports.tickets?.rejected ?? 0, icon: XCircle },
]);

// ── ARTA Compliance rows ──────────────────────────────────────
const complianceRows = computed(() => [
  {
    label: "Tracked tickets",
    value: reports.arta?.total_tracked ?? 0,
    color: "text-foreground",
  },
  {
    label: "On track",
    value: reports.arta?.on_track ?? 0,
    color: "text-primary",
  },
  {
    label: "Warning",
    value: reports.arta?.warning ?? 0,
    color: "text-amber-700",
  },
  {
    label: "Breached",
    value: reports.arta?.breached ?? 0,
    color: "text-red-700",
  },
]);

// ── Evaluation summary rows ──────────────────────────────────
const evaluationRows = computed(() => [
  {
    label: "Completion Rate",
    value: `${reports.evaluations?.completion_rate ?? 0}%`,
    color: "text-primary",
  },
  {
    label: "Total Evaluations",
    value: reports.evaluations?.total ?? 0,
    color: "text-foreground",
  },
  {
    label: "Average Rating",
    value: reports.evaluations?.average_rating
      ? `${formatNumber(reports.evaluations.average_rating)} / 5`
      : "—",
    color: "text-amber-600",
  },
]);

// ── System at a glance rows ──────────────────────────────────
const systemRows = computed(() => [
  {
    label: "Total Offices",
    value: reports.summary?.total_offices ?? reports.offices?.length ?? 0,
    icon: Building2,
  },
  {
    label: "Total Services",
    value: reports.summary?.total_services ?? 0,
    icon: Star,
  },
  {
    label: "ARTA Compliance",
    value: `${formatNumber(reports.arta?.compliance_rate ?? 100)}%`,
    icon: ShieldCheck,
  },
  {
    label: "Avg Resolution Time",
    value: reports.summary?.avg_resolution_time ?? "—",
    icon: Clock,
  },
]);
</script>

<style scoped>
.office-row-enter-active,
.office-row-leave-active {
  transition:
    opacity 200ms ease-out,
    transform 200ms ease-out;
}
.office-row-enter-from {
  opacity: 0;
  transform: translateY(-4px);
}
.office-row-leave-to {
  opacity: 0;
  transform: translateX(8px);
}
.office-row-move {
  transition: transform 200ms ease-out;
}
</style>
