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
            class="btn btn-ghost text-sm px-3 h-9 transition-transform duration-150 hover:scale-105 active:scale-95"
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

    <SkeletonStatsGrid v-if="loading && !staffData" :count="4" />

    <!-- Cancellation Flag Banner -->
    <div v-if="staffData && cancellationFlag" class="mb-6">
      <div
        :class="[
          'flex items-center gap-3 px-4 py-3 rounded-lg border',
          cancellationFlag.is_flagged
            ? 'bg-red-50 dark:bg-red-950/30 border-red-200 dark:border-red-800'
            : 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800',
        ]"
      >
        <Flag
          :size="18"
          :class="cancellationFlag.is_flagged ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'"
        />
        <div class="text-sm">
          <span class="font-medium text-foreground">Your Cancellation Rate: {{ cancellationFlag.cancellation_rate }}%</span>
          <span class="text-muted-foreground ml-2">({{ cancellationFlag.window_days }}-day window)</span>
          <span v-if="cancellationFlag.is_flagged" class="ml-2 font-medium text-red-600 dark:text-red-400">— Flagged</span>
        </div>
      </div>
    </div>

    <!-- Analytics Charts -->
    <div v-if="staffData" class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-5 mb-6">
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.staff.charts.monthly') }}</p>
          <select
            v-model="selectedTrendYear"
            aria-label="Filter monthly trend by year"
            class="h-7 rounded-full bg-muted/40 border border-border/50 px-2.5 text-[11px] font-medium focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary/50"
          >
            <option v-for="yr in [...trendYears].reverse()" :key="yr" :value="yr">{{ yr }}</option>
            <option value="">All Years</option>
          </select>
        </div>
        <div class="panel-body">
          <ScatterLineChart
            :labels="monthlyLabels"
            :datasets="monthlyDataset"
            :loading="loading"
            :height="220"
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
            :height="280"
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
            <StatusBadge :status="row.status" />
          </template>
        </DataTable>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import {
  AlertCircle, RefreshCcw, Flag,
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import SkeletonStatsGrid from '@/components/reports/SkeletonStatsGrid.vue';
import ReportFilters from '@/components/reports/ReportFilters.vue';
import ReportExportDropdown from '@/components/reports/ReportExportDropdown.vue';
import LineChart from '@/components/charts/LineChart.vue';
import ScatterLineChart from '@/components/charts/ScatterLineChart.vue';
import BarChart from '@/components/charts/BarChart.vue';
import DoughnutChart from '@/components/charts/DoughnutChart.vue';
import DataTable from '@/components/DataTable.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { usePerformanceReportsStore } from '@/stores/performanceReports';
import { useServicesStore } from '@/stores/services';
import { useI18n } from '@/composables/useI18n';
import { statusLabel } from '@/utils/format';


const reports = usePerformanceReportsStore();
const servicesStore = useServicesStore();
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
const categoryOptions = computed(() =>
  servicesStore.items.map((s) => ({ value: s.name, label: s.name }))
);

onMounted(async () => {
  await servicesStore.fetchServices({ per_page: 250 });
  await loadData();
});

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

const cancellationFlag = computed(() => d.value.cancellation_flag || null);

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

const trendRows = computed(() => d.value.monthly_tickets || []);
const trendYears = computed(() => {
  const years = new Set(trendRows.value.map((r) => String(r.month).slice(0, 4)));
  return [...years].sort();
});
const selectedTrendYear = ref('');
watch(
  trendYears,
  (years) => {
    if (!years.includes(selectedTrendYear.value)) {
      selectedTrendYear.value = years[years.length - 1] || '';
    }
  },
  { immediate: true }
);
const filteredTrendRows = computed(() =>
  selectedTrendYear.value
    ? trendRows.value.filter((r) => String(r.month).startsWith(selectedTrendYear.value))
    : trendRows.value
);

const monthlyLabels = computed(() => filteredTrendRows.value.map(r => r.month));
const monthlyDataset = computed(() => [{
  label: t('performance.staff.charts.monthly'),
  data: filteredTrendRows.value.map(r => r.total ?? 0),
  borderColor: '#1B5E20',
  backgroundColor: 'rgba(27, 94, 32, 0.1)',
}]);

const statusLabels = computed(() => {
  const dist = d.value.status_distribution || [];
  return dist.map(r => statusLabel(r.status));
});
const statusDataset = computed(() => [{
  data: (d.value.status_distribution || []).map(r => r.count ?? 0),
  backgroundColor: ['#1B5E20', '#FFC72C', '#2563eb', '#059669', '#d97706', '#dc2626', '#8b5cf6'],
}]);

const resolutionTrendLabels = computed(() => (d.value.resolution_trend || []).map(r => r.month));
const resolutionTrendDataset = computed(() => [{
  label: t('performance.staff.charts.resolutionTrend'),
  data: (d.value.resolution_trend || []).map(r => r.count ?? 0),
  borderColor: '#059669',
  backgroundColor: 'rgba(5, 150, 105, 0.1)',
}]);

const categoryLabels = computed(() => (d.value.category_distribution || []).map(r => r.category));
const categoryDataset = computed(() => [{
  data: (d.value.category_distribution || []).map(r => r.count ?? 0),
  backgroundColor: '#1B5E20',
}]);

const dailyLabels = computed(() => (d.value.daily_productivity || []).slice(-14).map(r => r.date));
const dailyDataset = computed(() => [{
  label: t('performance.staff.charts.dailyProductivity'),
  data: (d.value.daily_productivity || []).slice(-14).map(r => r.count ?? 0),
  backgroundColor: '#1B5E20',
}]);

const weeklyLabels = computed(() => (d.value.weekly_trend || []).map(r => r.week));
const weeklyDataset = computed(() => [{
  label: t('performance.staff.charts.weeklyTrend'),
  data: (d.value.weekly_trend || []).map(r => r.count ?? 0),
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
