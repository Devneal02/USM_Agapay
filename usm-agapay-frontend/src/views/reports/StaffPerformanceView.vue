<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('performance.staff.kicker')"
      :title="t('performance.staff.title')"
      :subtitle="t('performance.staff.subtitle')"
    >
      <template #actions>
        <div class="flex items-center gap-2">
          <ReportExportDropdown scope="staff" :params="activeFilters" />
          <button
            type="button"
            class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95"
            :disabled="loading"
            @click="loadData"
          >
            <RefreshCcw :size="16" aria-hidden="true" :class="loading ? 'animate-spin motion-reduce:animate-none' : ''" />
            {{ t('reports.refresh') }}
          </button>
        </div>
      </template>
    </AppPageHeader>

    <ReportFilters
      :statuses="statusOptions"
      :categories="categoryOptions"
      :show-priority="false"
      :show-staff="false"
      :show-office="false"
      @apply="handleFilter"
    />

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <SkeletonStatsGrid v-if="loading && !staffData" :count="9" />

    <!-- Dashboard KPI Cards -->
    <section v-if="staffData" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 md:gap-4 mb-6 motion-reduce:[animation:none!important] animate-slide-up">
      <PerformanceStatCard
        v-for="(stat, i) in statCards"
        :key="stat.key"
        :label="stat.label"
        :value="stat.value"
        :sublabel="stat.sublabel"
        :icon="stat.icon"
        :accent="stat.accent"
        :format="stat.format"
      />
    </section>

    <!-- Analytics Charts -->
    <div v-if="staffData" class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-5 mb-6">
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.staff.charts.monthly') }}</p>
        </div>
        <div class="panel-body">
          <LineChart
            :labels="monthlyLabels"
            :datasets="monthlyDataset"
            :loading="loading"
            :height="200"
          />
        </div>
      </section>

      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.staff.charts.statusDistribution') }}</p>
        </div>
        <div class="panel-body">
          <DoughnutChart
            :labels="statusLabels"
            :datasets="statusDataset"
            :loading="loading"
            :height="200"
          />
        </div>
      </section>

      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.staff.charts.resolutionTrend') }}</p>
        </div>
        <div class="panel-body">
          <LineChart
            :labels="resolutionTrendLabels"
            :datasets="resolutionTrendDataset"
            :loading="loading"
            :height="200"
          />
        </div>
      </section>

      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.staff.charts.categories') }}</p>
        </div>
        <div class="panel-body">
          <BarChart
            :labels="categoryLabels"
            :datasets="categoryDataset"
            :loading="loading"
            :height="200"
            :horizontal="true"
          />
        </div>
      </section>

      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.staff.charts.dailyProductivity') }}</p>
        </div>
        <div class="panel-body">
          <BarChart
            :labels="dailyLabels"
            :datasets="dailyDataset"
            :loading="loading"
            :height="200"
          />
        </div>
      </section>

      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.staff.charts.weeklyTrend') }}</p>
        </div>
        <div class="panel-body">
          <LineChart
            :labels="weeklyLabels"
            :datasets="weeklyDataset"
            :loading="loading"
            :height="200"
          />
        </div>
      </section>
    </div>

    <!-- Performance Metrics -->
    <section v-if="staffData" class="panel mb-6">
      <div class="panel-header">
        <div>
          <p class="panel-kicker">{{ t('performance.staff.metrics.kicker') }}</p>
          <h2 class="panel-title">{{ t('performance.staff.metrics.title') }}</h2>
        </div>
      </div>
      <div class="panel-body">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
          <div v-for="m in metrics" :key="m.label" class="flex flex-col gap-0.5 p-3 rounded-lg bg-muted/20 border border-border/50">
            <span class="text-xs text-muted-foreground font-medium">{{ m.label }}</span>
            <span class="text-lg font-bold text-foreground font-mono-tabular">{{ m.value }}</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Recent Tickets Table -->
    <section v-if="staffData" class="panel">
      <div class="panel-header">
        <div>
          <p class="panel-kicker">{{ t('performance.staff.table.kicker') }}</p>
          <h2 class="panel-title">{{ t('performance.staff.table.title') }}</h2>
        </div>
      </div>
      <div class="p-4 md:p-5">
        <DataTable
          :columns="tableColumns"
          :rows="recentTickets"
          :row-key="(r) => r.id"
          :loading="loading"
          :empty-message="t('reports.empty.staff')"
          :page-size="15"
          search
          use-mobile-cards
        >
          <template #id="{ row }">
            <RouterLink :to="`/tickets/${row.id}`" class="font-mono-tabular text-xs text-foreground hover:text-primary">
              #{{ row.id?.slice(0, 8) }}
            </RouterLink>
          </template>
          <template #status="{ row }">
            <StatusPill :value="row.status" />
          </template>
        </DataTable>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import {
  AlertCircle, RefreshCcw, Ticket, Clock, CheckCircle2,
  XCircle, Timer, Star, TrendingUp,
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import PerformanceStatCard from '@/components/reports/PerformanceStatCard.vue';
import SkeletonStatsGrid from '@/components/reports/SkeletonStatsGrid.vue';
import ReportFilters from '@/components/reports/ReportFilters.vue';
import ReportExportDropdown from '@/components/reports/ReportExportDropdown.vue';
import LineChart from '@/components/charts/LineChart.vue';
import BarChart from '@/components/charts/BarChart.vue';
import DoughnutChart from '@/components/charts/DoughnutChart.vue';
import DataTable from '@/components/DataTable.vue';
import StatusPill from '@/components/StatusPill.vue';
import { usePerformanceReportsStore } from '@/stores/performanceReports';
import { useAuthStore } from '@/stores/auth';
import { useI18n } from '@/composables/useI18n';


const reports = usePerformanceReportsStore();
const auth = useAuthStore();
const { t } = useI18n();

const loading = ref(false);
const error = ref(null);
const staffData = ref(null);
const activeFilters = ref({});

const statusOptions = [
  { value: 'open', label: t('status.open') },
  { value: 'in_progress', label: t('status.in_progress') },
  { value: 'resolved', label: t('status.resolved') },
  { value: 'closed', label: t('status.closed') },
];
const categoryOptions = [];

onMounted(loadData);

async function loadData() {
  loading.value = true;
  error.value = null;
  try {
    const data = await reports.fetchStaffMetrics(activeFilters.value);
    staffData.value = data;
  } catch (err) {
    error.value = 'Failed to load staff performance data. Please try again.';
  } finally {
    loading.value = false;
  }
}

function handleFilter(filters) {
  activeFilters.value = filters;
  loadData();
}

const d = computed(() => staffData.value || {});

const statCards = computed(() => [
  { key: 'assigned', label: t('performance.staff.cards.assigned'), value: d.value.total_assigned ?? 0, icon: Ticket, accent: 'var(--color-primary)', sublabel: t('performance.staff.cards.assignedSub') },
  { key: 'open', label: t('performance.staff.cards.open'), value: d.value.total_open ?? 0, icon: Clock, accent: '#d97706', sublabel: t('performance.staff.cards.openSub') },
  { key: 'inProgress', label: t('performance.staff.cards.inProgress'), value: d.value.total_in_progress ?? 0, icon: TrendingUp, accent: '#2563eb', sublabel: t('performance.staff.cards.inProgressSub') },
  { key: 'resolved', label: t('performance.staff.cards.resolved'), value: d.value.total_resolved ?? 0, icon: CheckCircle2, accent: '#059669', sublabel: t('performance.staff.cards.resolvedSub') },
  { key: 'closed', label: t('performance.staff.cards.closed'), value: d.value.total_closed ?? 0, icon: XCircle, accent: '#6b7280', sublabel: t('performance.staff.cards.closedSub') },
  { key: 'overdue', label: t('performance.staff.cards.overdue'), value: d.value.total_overdue ?? 0, icon: Timer, accent: '#dc2626', sublabel: t('performance.staff.cards.overdueSub') },
  { key: 'avgResponse', label: t('performance.staff.cards.avgResponse'), value: d.value.average_response_time_hours ?? 0, icon: Clock, accent: '#8b5cf6', format: 'hours', sublabel: t('performance.staff.cards.avgResponseSub') },
  { key: 'avgResolution', label: t('performance.staff.cards.avgResolution'), value: d.value.average_resolution_time_hours ?? 0, icon: Timer, accent: '#14b8a6', format: 'hours', sublabel: t('performance.staff.cards.avgResolutionSub') },
  { key: 'satisfaction', label: t('performance.staff.cards.satisfaction'), value: d.value.satisfaction_rating ?? 0, icon: Star, accent: '#FFC72C', format: 'rating', sublabel: t('performance.staff.cards.satisfactionSub') },
]);

const metrics = computed(() => [
  { label: t('performance.staff.metrics.totalAssigned'), value: d.value.total_assigned ?? 0 },
  { label: t('performance.staff.metrics.totalCompleted'), value: d.value.total_resolved ?? 0 },
  { label: t('performance.staff.metrics.completionRate'), value: `${d.value.completion_rate ?? 0}%` },
  { label: t('performance.staff.metrics.avgResolution'), value: `${d.value.average_resolution_time_hours ?? 0}h` },
  { label: t('performance.staff.metrics.avgResponse'), value: `${d.value.average_response_time_hours ?? 0}h` },
  { label: t('performance.staff.metrics.avgPerDay'), value: d.value.average_tickets_per_day ?? 0 },
  { label: t('performance.staff.metrics.mostCommon'), value: d.value.most_common_category || '—' },
  { label: t('performance.staff.metrics.satisfaction'), value: `${d.value.satisfaction_rating ?? 0} / 5` },
]);

const monthlyLabels = computed(() => (d.value.monthly_tickets || []).map(r => r.month));
const monthlyDataset = computed(() => [{
  label: t('performance.staff.charts.monthly'),
  data: (d.value.monthly_tickets || []).map(r => r.total),
  borderColor: '#1B5E20',
  backgroundColor: 'rgba(27, 94, 32, 0.1)',
}]);

const statusLabels = computed(() => {
  const dist = d.value.status_distribution || [];
  return dist.map(r => t(`status.${r.status}`));
});
const statusDataset = computed(() => [{
  data: (d.value.status_distribution || []).map(r => r.count),
  backgroundColor: ['#1B5E20', '#FFC72C', '#2563eb', '#059669', '#d97706', '#dc2626', '#8b5cf6'],
}]);

const resolutionTrendLabels = computed(() => (d.value.resolution_trend || []).map(r => r.month));
const resolutionTrendDataset = computed(() => [{
  label: t('performance.staff.charts.resolutionTrend'),
  data: (d.value.resolution_trend || []).map(r => r.count),
  borderColor: '#059669',
  backgroundColor: 'rgba(5, 150, 105, 0.1)',
}]);

const categoryLabels = computed(() => (d.value.category_distribution || []).map(r => r.category));
const categoryDataset = computed(() => [{
  data: (d.value.category_distribution || []).map(r => r.count),
  backgroundColor: '#1B5E20',
}]);

const dailyLabels = computed(() => (d.value.daily_productivity || []).slice(-14).map(r => r.date));
const dailyDataset = computed(() => [{
  label: t('performance.staff.charts.dailyProductivity'),
  data: (d.value.daily_productivity || []).slice(-14).map(r => r.count),
  backgroundColor: '#1B5E20',
}]);

const weeklyLabels = computed(() => (d.value.weekly_trend || []).map(r => r.week));
const weeklyDataset = computed(() => [{
  label: t('performance.staff.charts.weeklyTrend'),
  data: (d.value.weekly_trend || []).map(r => r.count),
  borderColor: '#2563eb',
  backgroundColor: 'rgba(37, 99, 235, 0.1)',
}]);

const recentTickets = computed(() => d.value.recent_tickets || []);

const tableColumns = computed(() => [
  { key: 'id', header: t('reports.columns.ticket'), sortable: true },
  { key: 'category', header: t('performance.staff.table.category'), sortable: true },
  { key: 'student', header: t('performance.staff.table.student'), sortable: true },
  { key: 'date_assigned', header: t('performance.staff.table.dateAssigned'), sortable: true },
  { key: 'date_resolved', header: t('performance.staff.table.dateResolved'), sortable: true },
  { key: 'processing_time', header: t('performance.staff.table.processingTime'), sortable: true, align: 'right' },
  { key: 'status', header: t('reports.columns.status'), sortable: true },
]);
</script>
