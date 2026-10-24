<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('admin.dashboard.kicker')"
      :title="t('admin.dashboard.title')"
      :subtitle="t('admin.dashboard.subtitle')"
    >
      <template #actions>
      </template>
    </AppPageHeader>

    <nav class="mb-4 sm:mb-6 flex flex-wrap items-center gap-1.5 sm:gap-2" :aria-label="t('admin.dashboard.quickLinksAria')">
      <RouterLink
        to="/admin/users"
        class="btn btn-ghost text-xs sm:text-sm px-2.5 sm:px-3 py-1.5 sm:py-2 transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
      >
        <Users :size="14" aria-hidden="true" />
        {{ t('admin.dashboard.manageUsers') }}
      </RouterLink>
      <RouterLink
        to="/admin/audit"
        class="btn btn-ghost text-xs sm:text-sm px-2.5 sm:px-3 py-1.5 sm:py-2 transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
      >
        <FileClock :size="14" aria-hidden="true" />
        {{ t('admin.dashboard.auditLog') }}
      </RouterLink>
      <RouterLink
        to="/admin/offices"
        class="btn btn-ghost text-xs sm:text-sm px-2.5 sm:px-3 py-1.5 sm:py-2 transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
      >
        <Building2 :size="14" aria-hidden="true" />
        {{ t('admin.dashboard.offices') }}
      </RouterLink>
      <RouterLink
        to="/admin/arta"
        class="btn btn-ghost text-xs sm:text-sm px-2.5 sm:px-3 py-1.5 sm:py-2 transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
      >
        <ShieldCheck :size="14" aria-hidden="true" />
        {{ t('admin.dashboard.artaCompliance') }}
      </RouterLink>
    </nav>

    <!-- ── Stat Cards ──────────────────────────────────────────── -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3 md:gap-4 mb-4 sm:mb-6">
      <template v-if="reports.loading">
        <div v-for="n in 4" :key="`sk-${n}`" class="stat-block">
          <SkeletonLoader type="text" :lines="1" size="sm" />
          <SkeletonLoader type="text" :lines="1" size="lg" />
        </div>
      </template>
      <template v-else>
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
      </template>
    </section>

    <div v-if="reports.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ reports.error }}</span>
    </div>

    <!-- ── Ticket Status Breakdown ─────────────────────────────── -->
    <section class="panel mb-6">
      <div class="panel-header">
        <div>
          <SectionLabel>Ticket Pipeline</SectionLabel>
          <CardHeading class="mt-0.5">Status Breakdown</CardHeading>
        </div>
      </div>
      <div class="panel-body">
        <template v-if="reports.loading">
          <SkeletonLoader type="text" :lines="3" />
        </template>
        <template v-else>
          <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 sm:gap-3">
            <div
              v-for="status in ticketStatuses"
              :key="status.label"
              class="rounded-lg border border-border bg-card/50 p-2 sm:p-3 text-center"
            >
              <component :is="status.icon" :size="16" class="mx-auto mb-1 text-muted-foreground" aria-hidden="true" />
              <p class="text-base sm:text-lg font-semibold font-mono-tabular text-foreground">{{ status.value }}</p>
              <p class="text-[10px] sm:text-[11px] text-muted-foreground uppercase tracking-wider mt-0.5">{{ status.label }}</p>
            </div>
          </div>
        </template>
      </div>
    </section>

    <!-- ── Two-column layout ───────────────────────────────────── -->
    <div class="split-grid">
      <!-- Office Performance Table -->
      <section class="editorial-card overflow-hidden">
        <header class="flex items-end justify-between gap-3 px-3.5 sm:px-5 py-3 sm:py-4 border-b border-border">
          <div>
            <SectionLabel>{{ t('admin.dashboard.performance.kicker') }}</SectionLabel>
            <CardHeading class="mt-0.5">{{ t('admin.dashboard.performance.title') }}</CardHeading>
          </div>
        </header>

        <!-- Mobile performance card list (under md) -->
        <div class="md:hidden px-3.5 sm:px-5 py-3 sm:py-4 space-y-3">
          <div v-if="reports.loading" class="space-y-3" aria-busy="true" aria-live="polite">
            <SkeletonLoader
              v-for="n in 4"
              :key="`dash-perf-skel-${n}`"
              type="card"
            />
          </div>

          <article
            v-for="office in reports.offices.slice(0, 8)"
            v-else
            :key="`dash-perf-${office.id}`"
            class="rounded-lg border border-border bg-card p-3"
          >
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0 flex-1">
                <p class="font-medium text-foreground truncate">{{ office.name }}</p>
                <p class="text-xs text-muted-foreground font-mono-tabular">{{ office.code }}</p>
              </div>
              <div class="text-right shrink-0">
                <p class="text-[10px] uppercase tracking-wider text-muted-foreground">{{ t('admin.dashboard.performance.columnScore') }}</p>
                <p class="font-mono-tabular text-lg font-semibold text-foreground">{{ office.performance_score }}</p>
              </div>
            </div>
            <dl class="mt-2 grid grid-cols-3 gap-2 text-xs">
              <div>
                <dt class="text-muted-foreground">{{ t('admin.dashboard.performance.columnServices') }}</dt>
                <dd class="mt-0.5 font-mono-tabular text-foreground">{{ office.services_count }}</dd>
              </div>
              <div>
                <dt class="text-muted-foreground">{{ t('admin.dashboard.performance.columnStaff') }}</dt>
                <dd class="mt-0.5 font-mono-tabular text-foreground">{{ office.staff_count }}</dd>
              </div>
              <div>
                <dt class="text-muted-foreground">{{ t('admin.dashboard.performance.columnOpen') }}</dt>
                <dd class="mt-0.5 font-mono-tabular text-foreground">{{ office.open_tickets_count }}</dd>
              </div>
            </dl>
          </article>

          <p v-if="!reports.loading && !reports.offices.length" class="text-sm text-muted-foreground">
            {{ t('admin.dashboard.performance.empty') }}
          </p>
        </div>

        <!-- Desktop performance table (md+) -->
        <div class="table-wrap hidden md:block">
          <table class="data-table">
            <thead>
              <tr>
                <th>{{ t('admin.dashboard.performance.columnOffice') }}</th>
                <th>{{ t('admin.dashboard.performance.columnServices') }}</th>
                <th>{{ t('admin.dashboard.performance.columnStaff') }}</th>
                <th>{{ t('admin.dashboard.performance.columnOpen') }}</th>
                <th>{{ t('admin.dashboard.performance.columnScore') }}</th>
              </tr>
            </thead>
            <tbody>
              <template v-if="reports.loading">
                <tr>
                  <td :colspan="5" class="p-0">
                    <SkeletonLoader type="table-row" :lines="5" />
                  </td>
                </tr>
              </template>
              <template v-else>
                <tr v-for="office in reports.offices.slice(0, 8)" :key="office.id" class="row-hover">
                  <td>
                    <p class="font-medium text-foreground">{{ office.name }}</p>
                    <p class="font-mono-tabular text-xs text-muted-foreground">{{ office.code }}</p>
                  </td>
                  <td class="font-mono-tabular">{{ office.services_count }}</td>
                  <td class="font-mono-tabular">{{ office.staff_count }}</td>
                  <td class="font-mono-tabular">{{ office.open_tickets_count }}</td>
                  <td class="font-mono-tabular">{{ office.performance_score }}</td>
                </tr>
                <tr v-if="!reports.offices.length">
                  <td colspan="5" class="text-muted-foreground">{{ t('admin.dashboard.performance.empty') }}</td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Right column: Compliance + System Info -->
      <div class="space-y-4">
        <!-- ARTA Compliance Snapshot -->
        <section class="editorial-card overflow-hidden">
          <header class="px-3.5 sm:px-5 py-3 sm:py-4 border-b border-border">
            <SectionLabel>{{ t('admin.dashboard.compliance.kicker') }}</SectionLabel>
            <CardHeading class="mt-0.5">{{ t('admin.dashboard.compliance.title') }}</CardHeading>
          </header>
          <div class="px-3.5 sm:px-5 py-3 sm:py-4 space-y-3">
            <template v-if="reports.loading">
              <SkeletonLoader type="text" :lines="4" />
            </template>
            <template v-else>
              <div
                v-for="row in complianceRows"
                :key="row.label"
                class="flex items-center justify-between text-sm"
              >
                <span class="text-muted-foreground">{{ row.label }}</span>
                <strong :class="['font-mono-tabular', row.color]">{{ row.value }}</strong>
              </div>
            </template>
          </div>
        </section>

        <!-- Evaluation Summary -->
        <section class="editorial-card overflow-hidden">
          <header class="px-3.5 sm:px-5 py-3 sm:py-4 border-b border-border">
            <SectionLabel>Feedback</SectionLabel>
            <CardHeading class="mt-0.5">Evaluation Summary</CardHeading>
          </header>
          <div class="px-3.5 sm:px-5 py-3 sm:py-4 space-y-3">
            <template v-if="reports.loading">
              <SkeletonLoader type="text" :lines="3" />
            </template>
            <template v-else>
              <div
                v-for="row in evaluationRows"
                :key="row.label"
                class="flex items-center justify-between text-sm"
              >
                <span class="text-muted-foreground">{{ row.label }}</span>
                <strong :class="['font-mono-tabular', row.color]">{{ row.value }}</strong>
              </div>
            </template>
          </div>
        </section>

        <!-- System at a Glance -->
        <section class="editorial-card">
          <header class="px-5 py-4 border-b border-border">
            <SectionLabel>System</SectionLabel>
            <CardHeading class="mt-0.5">At a Glance</CardHeading>
          </header>
          <div class="px-5 py-4 space-y-3">
            <template v-if="reports.loading">
              <SkeletonLoader type="text" :lines="4" />
            </template>
            <template v-else>
              <div
                v-for="row in systemRows"
                :key="row.label"
                class="flex items-center justify-between text-sm"
              >
                <div class="flex items-center gap-2 text-muted-foreground">
                  <component :is="row.icon" :size="14" aria-hidden="true" />
                  <span>{{ row.label }}</span>
                </div>
                <strong class="font-mono-tabular text-foreground">{{ row.value }}</strong>
              </div>
            </template>
          </div>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import {
    AlertCircle,
    Building2,
    CheckCircle2,
    CircleDot,
    Clock,
    FileClock,
    FolderOpen,
    Loader2,
    Send,
    ShieldCheck,
    Star,
    Ticket,
    UserCheck,
    Users,
    XCircle,
} from 'lucide-vue-next';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import SectionLabel from '@/components/SectionLabel.vue';
import CardHeading from '@/components/CardHeading.vue';
import { useReportsStore } from '@/stores/reports';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();
const reports = useReportsStore();

// ── Primary stat cards ────────────────────────────────────────
const stats = computed(() => [
  {
    key: 'totalTickets',
    label: 'Total Tickets',
    value: reports.tickets?.total ?? 0,
    icon: Ticket,
    accent: 'blue',
    caption: 'All-time ticket volume',
  },
  {
    key: 'closedTickets',
    label: 'Closed Tickets',
    value: reports.tickets?.closed ?? 0,
    icon: CheckCircle2,
    accent: 'emerald',
    caption: 'Successfully resolved',
  },
  {
    key: 'totalUsers',
    label: 'Total Users',
    value: reports.summary?.total_users ?? 0,
    icon: Users,
    accent: 'purple',
    caption: 'Registered accounts',
  },
  {
    key: 'activeUsers',
    label: 'Active Users',
    value: reports.summary?.active_users ?? 0,
    icon: UserCheck,
    accent: 'amber',
    caption: 'Online in the last 15 minutes',
  },
]);

// ── Ticket status breakdown ───────────────────────────────────
const ticketStatuses = computed(() => [
  { label: 'Submitted', value: reports.tickets?.submitted ?? 0, icon: Send },
  { label: 'Claimed', value: reports.tickets?.claimed ?? 0, icon: CircleDot },
  { label: 'In Progress', value: reports.tickets?.in_progress ?? 0, icon: Loader2 },
  { label: 'Open', value: reports.tickets?.open ?? 0, icon: FolderOpen },
  { label: 'Resolved', value: reports.tickets?.resolved ?? 0, icon: CheckCircle2 },
  { label: 'Rejected', value: reports.tickets?.rejected ?? 0, icon: XCircle },
]);

// ── ARTA Compliance rows ──────────────────────────────────────
const complianceRows = computed(() => [
  { label: t('admin.dashboard.compliance.tracked'), value: reports.arta?.total_tracked ?? 0, color: 'text-foreground' },
  { label: t('admin.dashboard.compliance.onTrack'), value: reports.arta?.on_track        ?? 0, color: 'text-primary' },
  { label: t('admin.dashboard.compliance.warning'), value: reports.arta?.warning         ?? 0, color: 'text-amber-700' },
  { label: t('admin.dashboard.compliance.breached'), value: reports.arta?.breached       ?? 0, color: 'text-red-700' },
]);

// ── Evaluation summary rows ──────────────────────────────────
const evaluationRows = computed(() => [
  { label: 'Completion Rate', value: `${reports.evaluations?.completion_rate ?? 0}%`, color: 'text-primary' },
  { label: 'Total Evaluations', value: reports.evaluations?.total ?? 0, color: 'text-foreground' },
  { label: 'Average Rating', value: reports.evaluations?.average_rating ? `${reports.evaluations.average_rating} / 5` : '—', color: 'text-amber-600' },
]);

// ── System at a glance rows ──────────────────────────────────
const systemRows = computed(() => [
  { label: 'Total Offices', value: reports.summary?.total_offices ?? reports.offices?.length ?? 0, icon: Building2 },
  { label: 'Total Services', value: reports.summary?.total_services ?? 0, icon: Star },
  { label: 'ARTA Compliance', value: `${reports.arta?.compliance_rate ?? 100}%`, icon: ShieldCheck },
  { label: 'Avg Resolution Time', value: reports.summary?.avg_resolution_time ?? '—', icon: Clock },
]);

onMounted(load);

function load() {
    return reports.fetchReports();
}
</script>
