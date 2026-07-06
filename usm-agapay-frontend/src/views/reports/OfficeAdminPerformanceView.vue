<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('performance.office.kicker')"
      :title="t('performance.office.title')"
      :subtitle="t('performance.office.subtitle')"
    >
      <template #actions>
        <div class="flex items-center gap-2">
          <ReportExportDropdown scope="office" :params="activeFilters" />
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
      :show-staff="auth.isSystemAdmin"
      :show-office="false"
      :show-priority="false"
      @apply="handleFilter"
    />

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <SkeletonStatsGrid v-if="loading && !officeData" :count="12" />

    <!-- Dashboard KPI Cards -->
    <section v-if="officeData" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3 md:gap-4 mb-6 motion-reduce:[animation:none!important] animate-slide-up">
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

    <!-- Staff Performance Analytics -->
    <section v-if="officeData" class="panel mb-6">
      <div class="panel-header">
        <div>
          <p class="panel-kicker">{{ t('performance.office.staffAnalytics.kicker') }}</p>
          <h2 class="panel-title">{{ t('performance.office.staffAnalytics.title') }}</h2>
        </div>
      </div>
      <div class="panel-body">
        <div class="flex flex-wrap gap-2 mb-4">
          <button
            v-for="s in sortOptions"
            :key="s.key"
            @click="currentSort = s.key"
            :class="[
              'text-xs px-3 py-1.5 rounded-full border transition-colors',
              currentSort === s.key
                ? 'bg-primary text-primary-foreground border-primary'
                : 'bg-card text-muted-foreground border-border hover:border-primary/50'
            ]"
          >
            {{ s.label }}
          </button>
        </div>
        <StaffRankingTable
          :rows="sortedStaff"
          :loading="loading"
          :page-size="15"
          :show-office="false"
        />
      </div>
    </section>

    <!-- Analytics Charts -->
    <div v-if="officeData" class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-5 mb-6">
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.ticketsPerMonth') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="monthlyLabels" :datasets="monthlyDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.byCategory') }}</p>
        </div>
        <div class="panel-body">
          <DoughnutChart :labels="categoryLabels" :datasets="categoryDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.staffProductivity') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="staffProductivityLabels" :datasets="staffProductivityDataset" :loading="loading" :height="200" :horizontal="true" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.staffWorkload') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="staffWorkloadLabels" :datasets="staffWorkloadDataset" :loading="loading" :height="200" :horizontal="true" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.resolutionTrend') }}</p>
        </div>
        <div class="panel-body">
          <LineChart :labels="resolutionTrendLabels" :datasets="resolutionTrendDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.statusDistribution') }}</p>
        </div>
        <div class="panel-body">
          <DoughnutChart :labels="statusDistLabels" :datasets="statusDistDataset" :loading="loading" :height="200" />
        </div>
      </section>
    </div>

    <!-- Performance Ranking -->
    <section v-if="officeData && staffRankings" class="panel mb-6">
      <div class="panel-header">
        <div>
          <p class="panel-kicker">{{ t('performance.office.rankings.kicker') }}</p>
          <h2 class="panel-title">{{ t('performance.office.rankings.title') }}</h2>
        </div>
      </div>
      <div class="panel-body">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div v-for="(rankGroup, gIdx) in rankingGroups" :key="gIdx" class="border border-border rounded-lg p-4">
            <h3 class="text-sm font-semibold text-foreground mb-3">{{ rankGroup.label }}</h3>
            <ol class="space-y-1.5">
              <li v-for="(staff, sIdx) in rankGroup.list.slice(0, 5)" :key="sIdx" class="flex items-center justify-between text-sm py-1.5 px-2 rounded-md hover:bg-muted/40 transition-colors">
                <div class="flex items-center gap-2">
                  <span v-if="sIdx < 3" :class="['w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold text-white', sIdx === 0 ? 'bg-yellow-400' : sIdx === 1 ? 'bg-gray-400' : 'bg-amber-700']">{{ sIdx + 1 }}</span>
                  <span v-else class="w-5 h-5 rounded-full bg-muted flex items-center justify-center text-[10px] font-medium text-muted-foreground">{{ sIdx + 1 }}</span>
                  <span class="text-foreground">{{ staff.staff_name }}</span>
                </div>
                <span class="font-mono-tabular text-xs font-medium text-muted-foreground">{{ rankGroup.value(staff) }}</span>
              </li>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <!-- Staff Reports Table -->
    <section v-if="officeData" class="panel">
      <div class="panel-header">
        <div>
          <p class="panel-kicker">{{ t('performance.office.table.kicker') }}</p>
          <h2 class="panel-title">{{ t('performance.office.table.title') }}</h2>
        </div>
      </div>
      <div class="p-4 md:p-5">
        <DataTable
          :columns="tableColumns"
          :rows="staffAnalytics"
          :row-key="(r) => r.staff_id"
          :loading="loading"
          :empty-message="t('performance.empty.staffData')"
          :page-size="15"
          search
          use-mobile-cards
        >
          <template #completion_rate="{ value }">
            <div class="flex items-center gap-2">
              <div class="flex-1 h-1.5 rounded-full bg-muted overflow-hidden max-w-[4rem]">
                <div class="h-full rounded-full bg-primary" :style="{ width: `${Math.min(value ?? 0, 100)}%` }" />
              </div>
              <span class="font-mono-tabular text-xs">{{ value ?? 0 }}%</span>
            </div>
          </template>
        </DataTable>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import {
  AlertCircle, RefreshCcw, Ticket, Clock, CheckCircle2,
  XCircle, Timer, Star, TrendingUp, Users, UserCheck,
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import PerformanceStatCard from '@/components/reports/PerformanceStatCard.vue';
import SkeletonStatsGrid from '@/components/reports/SkeletonStatsGrid.vue';
import ReportFilters from '@/components/reports/ReportFilters.vue';
import ReportExportDropdown from '@/components/reports/ReportExportDropdown.vue';
import StaffRankingTable from '@/components/reports/StaffRankingTable.vue';
import BarChart from '@/components/charts/BarChart.vue';
import LineChart from '@/components/charts/LineChart.vue';
import DoughnutChart from '@/components/charts/DoughnutChart.vue';
import DataTable from '@/components/DataTable.vue';
import { usePerformanceReportsStore } from '@/stores/performanceReports';
import { useAuthStore } from '@/stores/auth';
import { useI18n } from '@/composables/useI18n';


const reports = usePerformanceReportsStore();
const auth = useAuthStore();
const { t } = useI18n();

const loading = ref(false);
const error = ref(null);
const officeData = ref(null);
const staffRankings = ref(null);
const activeFilters = ref({});
const currentSort = ref('productivity');

const statusOptions = [
  { value: 'open', label: t('status.open') },
  { value: 'in_progress', label: t('status.in_progress') },
  { value: 'resolved', label: t('status.resolved') },
  { value: 'closed', label: t('status.closed') },
];
const categoryOptions = [];

const sortOptions = computed(() => [
  { key: 'productivity', label: t('performance.office.sorting.highestProductivity') },
  { key: 'resolution_speed', label: t('performance.office.sorting.fastestResolution') },
  { key: 'completed', label: t('performance.office.sorting.mostCompleted') },
  { key: 'satisfaction', label: t('performance.office.sorting.highestSatisfaction') },
  { key: 'submitted', label: t('performance.office.sorting.lowestSubmitted') },
]);

let _unmounted = false;
onMounted(loadData);
onUnmounted(() => { _unmounted = true; });

async function loadData() {
  if (_unmounted) return;
  loading.value = true;
  error.value = null;
  try {
    const data = await reports.fetchOfficeMetrics(activeFilters.value);
    if (_unmounted) return;
    officeData.value = data;
    const rankings = await reports.fetchStaffRankings(activeFilters.value);
    if (_unmounted) return;
    staffRankings.value = rankings;
  } catch (err) {
    if (_unmounted) return;
    error.value = 'Failed to load office performance data. Please try again.';
  } finally {
    if (!_unmounted) loading.value = false;
  }
}

function handleFilter(filters) {
  activeFilters.value = filters;
  loadData();
}

const d = computed(() => officeData.value || {});

const statCards = computed(() => [
  { key: 'total', label: t('performance.office.cards.total'), value: d.value.total_tickets ?? 0, icon: Ticket, accent: 'var(--color-primary)' },
  { key: 'submitted', label: t('performance.office.cards.submitted'), value: d.value.submitted_tickets ?? 0, icon: Clock, accent: '#d97706' },
  { key: 'inProgress', label: t('performance.office.cards.inProgress'), value: d.value.in_progress_tickets ?? 0, icon: TrendingUp, accent: '#8b5cf6' },
  { key: 'resolved', label: t('performance.office.cards.resolved'), value: d.value.resolved_tickets ?? 0, icon: CheckCircle2, accent: '#059669' },
  { key: 'closed', label: t('performance.office.cards.closed'), value: d.value.closed_tickets ?? 0, icon: XCircle, accent: '#6b7280' },
  { key: 'avgRes', label: t('performance.office.cards.avgResolution'), value: d.value.average_resolution_time_hours ?? 0, icon: Timer, accent: '#14b8a6', format: 'hours' },
  { key: 'avgResp', label: t('performance.office.cards.avgResponse'), value: d.value.average_response_time_hours ?? 0, icon: Clock, accent: '#8b5cf6', format: 'hours' },
  { key: 'satisfaction', label: t('performance.office.cards.satisfaction'), value: d.value.satisfaction_rating ?? 0, icon: Star, accent: '#FFC72C', format: 'rating' },
  { key: 'totalStaff', label: t('performance.office.cards.totalStaff'), value: d.value.total_staff ?? 0, icon: Users, accent: '#2563eb' },
  { key: 'activeStaff', label: t('performance.office.cards.activeStaff'), value: d.value.active_staff ?? 0, icon: UserCheck, accent: '#059669' },
]);

const staffAnalytics = computed(() => d.value.staff_analytics || []);

const sortedStaff = computed(() => {
  const list = [...staffAnalytics.value];
  switch (currentSort.value) {
    case 'resolution_speed': return list.sort((a, b) => a.average_resolution_time_hours - b.average_resolution_time_hours);
    case 'completed': return list.sort((a, b) => b.tickets_completed - a.tickets_completed);
    case 'satisfaction': return list.sort((a, b) => b.satisfaction_rating - a.satisfaction_rating);
    case 'submitted': return list.sort((a, b) => a.submitted - b.submitted);
    default: return list.sort((a, b) => b.completion_rate - a.completion_rate);
  }
});

const rankingGroups = computed(() => {
  if (!staffRankings.value) return [];
  return [
    { label: t('performance.office.rankings.byProductivity'), list: staffRankings.value.by_productivity, value: (s) => `${s.completion_rate ?? 0}%` },
    { label: t('performance.office.rankings.byResolutionSpeed'), list: staffRankings.value.by_resolution_speed, value: (s) => `${s.average_resolution_time_hours ?? 0}h` },
    { label: t('performance.office.rankings.byCompleted'), list: staffRankings.value.by_tickets_completed, value: (s) => s.tickets_completed ?? 0 },
    { label: t('performance.office.rankings.bySatisfaction'), list: staffRankings.value.by_satisfaction, value: (s) => `${s.satisfaction_rating ?? 0}/5` },
  ];
});

const monthlyLabels = computed(() => (d.value.monthly_ticket_volume || []).map(r => r.month));
const monthlyDataset = computed(() => [{
  label: t('performance.office.charts.ticketsPerMonth'), data: (d.value.monthly_ticket_volume || []).map(r => r.total), backgroundColor: '#1B5E20',
}]);

const categoryLabels = computed(() => (d.value.ticket_categories || []).map(r => r.category));
const categoryDataset = computed(() => [{
  data: (d.value.ticket_categories || []).map(r => r.count),
  backgroundColor: ['#1B5E20', '#FFC72C', '#2563eb', '#059669', '#d97706', '#dc2626'],
}]);

const staffProductivityLabels = computed(() => staffAnalytics.value.slice(0, 10).map(s => s.staff_name));
const staffProductivityDataset = computed(() => [{
  label: t('performance.office.charts.staffProductivity'), data: staffAnalytics.value.slice(0, 10).map(s => s.completion_rate ?? 0), backgroundColor: '#1B5E20',
}]);

const staffWorkloadLabels = computed(() => (d.value.staff_workload_distribution || []).map(s => s.staff_name));
const staffWorkloadDataset = computed(() => [{
  label: t('performance.office.charts.staffWorkload'), data: (d.value.staff_workload_distribution || []).map(s => s.active_tickets), backgroundColor: '#2563eb',
}]);

const resolutionTrendLabels = computed(() => (d.value.resolution_trends || []).map(r => r.month));
const resolutionTrendDataset = computed(() => [{
  label: t('performance.office.charts.resolutionTrend'), data: (d.value.resolution_trends || []).map(r => r.count), borderColor: '#059669', backgroundColor: 'rgba(5, 150, 105, 0.1)',
}]);

const statusDistLabels = computed(() => {
  const w = d.value.office_workload || [];
  return w.map(r => t(`performance.office.workload.${r.type}`));
});
const statusDistDataset = computed(() => [{
  data: (d.value.office_workload || []).map(r => r.count),
  backgroundColor: ['#2563eb', '#059669', '#d97706'],
}]);

const tableColumns = computed(() => [
  { key: 'staff_name', header: 'Staff Name', sortable: true },
  { key: 'tickets_completed', header: 'Completed', sortable: true, align: 'right' },
  { key: 'submitted', header: 'Submitted', sortable: true, align: 'right' },
  { key: 'average_resolution_time_hours', header: 'Avg Res. (h)', sortable: true, align: 'right' },
  { key: 'average_response_time_hours', header: 'Avg Resp. (h)', sortable: true, align: 'right' },
  { key: 'completion_rate', header: 'Rate', sortable: true },
  { key: 'satisfaction_rating', header: 'Sat.', sortable: true, align: 'right' },
]);
</script>
