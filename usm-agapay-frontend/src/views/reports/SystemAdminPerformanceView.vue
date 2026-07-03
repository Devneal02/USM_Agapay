<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('performance.university.kicker')"
      :title="t('performance.university.title')"
      :subtitle="t('performance.university.subtitle')"
    >
      <template #actions>
        <div class="flex items-center gap-2">
          <ReportExportDropdown scope="university" :params="activeFilters" />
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
      :statuses="allStatusOptions"
      :categories="categoryOptions"
      :show-office="true"
      :show-staff="false"
      :show-priority="true"
      :priorities="priorityOptions"
      @apply="handleFilter"
    />

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <SkeletonStatsGrid v-if="loading && !univData" :count="12" />

    <!-- Dashboard KPI Cards -->
    <section v-if="univData" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3 md:gap-4 mb-6 motion-reduce:[animation:none!important] animate-slide-up">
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

    <!-- Office Comparison Dashboard -->
    <section v-if="univData" class="panel mb-6">
      <div class="panel-header">
        <div>
          <p class="panel-kicker">{{ t('performance.university.officeComparison.kicker') }}</p>
          <h2 class="panel-title">{{ t('performance.university.officeComparison.title') }}</h2>
        </div>
      </div>
      <div class="panel-body">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div v-for="office in officeComparisons" :key="office.office_id" class="border border-border rounded-xl p-4 hover:border-primary/50 hover:shadow-sm transition-all">
            <div class="flex items-center justify-between mb-2">
              <h3 class="font-semibold text-foreground text-sm">{{ office.office_name }}</h3>
              <span class="text-[10px] font-mono-tabular text-muted-foreground bg-muted/60 px-1.5 py-0.5 rounded">{{ office.office_code }}</span>
            </div>
            <div class="space-y-2">
              <div class="flex justify-between text-xs">
                <span class="text-muted-foreground">{{ t('performance.university.officeComparison.totalTickets') }}</span>
                <span class="font-mono-tabular font-medium text-foreground">{{ office.total_tickets }}</span>
              </div>
              <div class="flex justify-between text-xs">
                <span class="text-muted-foreground">{{ t('performance.university.officeComparison.completionRate') }}</span>
                <span class="font-mono-tabular font-medium text-foreground">{{ office.completion_rate }}%</span>
              </div>
              <div class="flex justify-between text-xs">
                <span class="text-muted-foreground">{{ t('performance.university.officeComparison.avgResolution') }}</span>
                <span class="font-mono-tabular font-medium text-foreground">{{ office.average_resolution_time_hours }}h</span>
              </div>
              <div class="flex justify-between text-xs">
                <span class="text-muted-foreground">{{ t('performance.university.officeComparison.avgResponse') }}</span>
                <span class="font-mono-tabular font-medium text-foreground">{{ office.average_response_time_hours }}h</span>
              </div>
              <div class="flex justify-between text-xs">
                <span class="text-muted-foreground">{{ t('performance.university.officeComparison.pending') }}</span>
                <span class="font-mono-tabular font-medium text-foreground">{{ office.pending_tickets }}</span>
              </div>
              <div class="h-1.5 rounded-full bg-muted overflow-hidden mt-2">
                <div class="h-full rounded-full bg-primary transition-all" :style="{ width: `${Math.min(office.productivity_score ?? 0, 100)}%` }" />
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Analytics Charts -->
    <div v-if="univData" class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-5 mb-6">
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.monthlyTrends') }}</p>
        </div>
        <div class="panel-body">
          <LineChart :labels="monthlyLabels" :datasets="monthlyDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.statusDistribution') }}</p>
        </div>
        <div class="panel-body">
          <DoughnutChart :labels="statusDistLabels" :datasets="statusDistDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.volumeByOffice') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="volumeByOfficeLabels" :datasets="volumeByOfficeDataset" :loading="loading" :height="200" :horizontal="true" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.priorityDistribution') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="priorityLabels" :datasets="priorityDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.categories') }}</p>
        </div>
        <div class="panel-body">
          <DoughnutChart :labels="categoryLabels" :datasets="categoryDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.peakHours') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="peakHourLabels" :datasets="peakHourDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.userActivity') }}</p>
        </div>
        <div class="panel-body">
          <LineChart :labels="userActivityLabels" :datasets="userActivityDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.systemUsage') }}</p>
        </div>
        <div class="panel-body">
          <LineChart :labels="systemUsageLabels" :datasets="systemUsageDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.forecasting') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="forecastLabels" :datasets="forecastDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.historicalTrends') }}</p>
        </div>
        <div class="panel-body">
          <LineChart :labels="historicalLabels" :datasets="historicalDataset" :loading="loading" :height="200" />
        </div>
      </section>
    </div>

    <!-- Office Rankings -->
    <section v-if="univData && officeRankings" class="panel mb-6">
      <div class="panel-header">
        <div>
          <p class="panel-kicker">{{ t('performance.university.rankings.kicker') }}</p>
          <h2 class="panel-title">{{ t('performance.university.rankings.title') }}</h2>
        </div>
      </div>
      <div class="panel-body">
        <OfficeRankingTable :rows="officeRankingRows" :loading="loading" :page-size="15" />
      </div>
    </section>

    <!-- Staff Rankings -->
    <section v-if="univData && staffRankingsList" class="panel mb-6">
      <div class="panel-header">
        <div>
          <p class="panel-kicker">{{ t('performance.university.staffRankings.kicker') }}</p>
          <h2 class="panel-title">{{ t('performance.university.staffRankings.title') }}</h2>
        </div>
      </div>
      <div class="panel-body">
        <StaffRankingTable :rows="universityStaffRankings" :loading="loading" :page-size="15" :show-office="true" />
      </div>
    </section>

    <!-- Admin Reports -->
    <section v-if="univData" class="panel">
      <div class="panel-header">
        <div>
          <p class="panel-kicker">{{ t('performance.university.adminReports.kicker') }}</p>
          <h2 class="panel-title">{{ t('performance.university.adminReports.title') }}</h2>
        </div>
      </div>
      <div class="panel-body">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
          <button
            v-for="report in adminReports"
            :key="report.key"
            @click="generateReport(report.key)"
            class="flex flex-col items-center gap-2 p-4 border border-border rounded-lg hover:border-primary/50 hover:bg-muted/30 hover:shadow-sm transition-all"
          >
            <component :is="report.icon" :size="22" class="text-primary" />
            <span class="text-sm font-medium text-foreground">{{ report.label }}</span>
          </button>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import {
  AlertCircle, RefreshCcw, Ticket, Clock, CheckCircle2,
  XCircle, Timer, Star, Building2, Users, UserCog,
  FileText, BarChart3, Activity, Shield,
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import PerformanceStatCard from '@/components/reports/PerformanceStatCard.vue';
import SkeletonStatsGrid from '@/components/reports/SkeletonStatsGrid.vue';
import ReportFilters from '@/components/reports/ReportFilters.vue';
import ReportExportDropdown from '@/components/reports/ReportExportDropdown.vue';
import OfficeRankingTable from '@/components/reports/OfficeRankingTable.vue';
import StaffRankingTable from '@/components/reports/StaffRankingTable.vue';
import BarChart from '@/components/charts/BarChart.vue';
import LineChart from '@/components/charts/LineChart.vue';
import DoughnutChart from '@/components/charts/DoughnutChart.vue';
import { usePerformanceReportsStore } from '@/stores/performanceReports';
import { useOfficesStore } from '@/stores/offices';
import { useExport } from '@/composables/useExport';
import { useI18n } from '@/composables/useI18n';


const reports = usePerformanceReportsStore();
const officesStore = useOfficesStore();
const { exportReport } = useExport();
const { t } = useI18n();

const loading = ref(false);
const error = ref(null);
const univData = ref(null);
const officeRankings = ref(null);
const staffRankingsList = ref(null);
const activeFilters = ref({});

const allStatusOptions = [
  { value: 'open', label: t('status.open') },
  { value: 'in_progress', label: t('status.in_progress') },
  { value: 'resolved', label: t('status.resolved') },
  { value: 'closed', label: t('status.closed') },
  { value: 'cancelled_by_client', label: t('status.cancelled_by_client') },
  { value: 'cancelled_by_office', label: t('status.cancelled_by_office') },
];
const categoryOptions = [];
const statusOptions = allStatusOptions;
const priorityOptions = [
  { value: 'low', label: t('priority.low') },
  { value: 'medium', label: t('priority.medium') },
  { value: 'high', label: t('priority.high') },
  { value: 'critical', label: t('priority.critical') },
];

const adminReports = computed(() => [
  { key: 'office_performance', label: t('performance.university.adminReports.officePerformance'), icon: Building2 },
  { key: 'staff_performance', label: t('performance.university.adminReports.staffPerformance'), icon: Users },
  { key: 'ticket_analytics', label: t('performance.university.adminReports.ticketAnalytics'), icon: BarChart3 },
  { key: 'user_activity', label: t('performance.university.adminReports.userActivity'), icon: Activity },
  { key: 'satisfaction', label: t('performance.university.adminReports.satisfaction'), icon: Star },
  { key: 'arta_compliance', label: t('performance.university.adminReports.artaCompliance'), icon: Shield },
  { key: 'annual_report', label: t('performance.university.adminReports.annual'), icon: FileText },
  { key: 'monthly_report', label: t('performance.university.adminReports.monthly'), icon: FileText },
]);

onMounted(async () => {
  if (!officesStore.items.length) await officesStore.fetchOffices();
  await loadData();
});

async function loadData() {
  loading.value = true;
  error.value = null;
  try {
    const data = await reports.fetchUniversityMetrics(activeFilters.value);
    univData.value = data;
    const ranks = await reports.fetchOfficeRankings(activeFilters.value);
    officeRankings.value = ranks;
    staffRankingsList.value = data.staff_rankings || [];
  } catch (err) {
    error.value = 'Failed to load university performance data. Please try again.';
  } finally {
    loading.value = false;
  }
}

function handleFilter(filters) {
  activeFilters.value = filters;
  loadData();
}

async function generateReport(key) {
  await exportReport('csv', { scope: 'university', report_type: key, ...activeFilters.value });
}

const d = computed(() => univData.value || {});

const statCards = computed(() => [
  { key: 'total', label: t('performance.university.cards.total'), value: d.value.total_tickets ?? 0, icon: Ticket, accent: 'var(--color-primary)' },
  { key: 'active', label: t('performance.university.cards.active'), value: d.value.active_tickets ?? 0, icon: Clock, accent: '#d97706' },
  { key: 'resolved', label: t('performance.university.cards.resolved'), value: d.value.resolved_tickets ?? 0, icon: CheckCircle2, accent: '#059669' },
  { key: 'closed', label: t('performance.university.cards.closed'), value: d.value.closed_tickets ?? 0, icon: XCircle, accent: '#6b7280' },
  { key: 'offices', label: t('performance.university.cards.offices'), value: d.value.total_offices ?? 0, icon: Building2, accent: '#2563eb' },
  { key: 'staff', label: t('performance.university.cards.staff'), value: d.value.total_staff ?? 0, icon: Users, accent: '#8b5cf6' },
  { key: 'admins', label: t('performance.university.cards.admins'), value: d.value.total_office_admins ?? 0, icon: UserCog, accent: '#14b8a6' },
  { key: 'avgRes', label: t('performance.university.cards.avgResolution'), value: d.value.average_resolution_time_hours ?? 0, icon: Timer, accent: '#059669', format: 'hours' },
  { key: 'avgResp', label: t('performance.university.cards.avgResponse'), value: d.value.average_response_time_hours ?? 0, icon: Clock, accent: '#8b5cf6', format: 'hours' },
  { key: 'satisfaction', label: t('performance.university.cards.satisfaction'), value: d.value.overall_satisfaction_rating ?? 0, icon: Star, accent: '#FFC72C', format: 'rating' },
]);

const officeComparisons = computed(() => d.value.office_comparisons || []);

const officeRankingRows = computed(() => {
  const ranks = officeRankings.value?.office_rankings?.by_productivity || [];
  return ranks.map((r, i) => ({ ...r, rank: i + 1 }));
});

const universityStaffRankings = computed(() => {
  return (staffRankingsList.value || []).map((s, i) => ({ ...s, rank: i + 1 }));
});

const monthlyLabels = computed(() => (d.value.monthly_trends || []).map(r => r.month));
const monthlyDataset = computed(() => [{
  label: t('performance.university.analytics.monthlyTrends'), data: (d.value.monthly_trends || []).map(r => r.count), borderColor: '#1B5E20', backgroundColor: 'rgba(27, 94, 32, 0.1)',
}]);

const statusDistLabels = computed(() => {
  const dist = d.value.status_distribution || [];
  return dist.map(r => t(`status.${r.status}`));
});
const statusDistDataset = computed(() => [{
  data: (d.value.status_distribution || []).map(r => r.count),
  backgroundColor: ['#1B5E20', '#FFC72C', '#2563eb', '#059669', '#d97706', '#dc2626', '#8b5cf6', '#14b8a6'],
}]);

const volumeByOfficeLabels = computed(() => (d.value.ticket_volume_by_office || []).map(r => r.office_name));
const volumeByOfficeDataset = computed(() => [{
  data: (d.value.ticket_volume_by_office || []).map(r => r.count), backgroundColor: '#1B5E20',
}]);

const priorityLabels = computed(() => {
  const dist = d.value.priority_distribution || [];
  return dist.map(r => t(`priority.${r.priority}`));
});
const priorityDataset = computed(() => [{
  data: (d.value.priority_distribution || []).map(r => r.count), backgroundColor: '#1B5E20',
}]);

const categoryLabels = computed(() => (d.value.ticket_categories || []).map(r => r.category));
const categoryDataset = computed(() => [{
  data: (d.value.ticket_categories || []).map(r => r.count),
  backgroundColor: ['#1B5E20', '#FFC72C', '#2563eb', '#059669', '#d97706', '#dc2626'],
}]);

const peakHourLabels = computed(() => (d.value.peak_hours || []).map(r => r.hour));
const peakHourDataset = computed(() => [{
  data: (d.value.peak_hours || []).map(r => r.count), backgroundColor: '#1B5E20',
}]);

const userActivityLabels = computed(() => (d.value.user_activity || []).slice(-30).map(r => r.date));
const userActivityDataset = computed(() => [{
  label: t('performance.university.analytics.userActivity'), data: (d.value.user_activity || []).slice(-30).map(r => r.registrations), borderColor: '#2563eb', backgroundColor: 'rgba(37, 99, 235, 0.1)',
}]);

const systemUsageLabels = computed(() => (d.value.system_usage || []).map(r => r.month));
const systemUsageDataset = computed(() => [{
  label: t('performance.university.analytics.systemUsage'), data: (d.value.system_usage || []).map(r => r.actions), borderColor: '#8b5cf6', backgroundColor: 'rgba(139, 92, 246, 0.1)',
}]);

const forecastLabels = computed(() => (d.value.ticket_forecasting || []).map(r => r.month));
const forecastDataset = computed(() => [{
  label: t('performance.university.analytics.forecasting'), data: (d.value.ticket_forecasting || []).map(r => r.predicted), backgroundColor: '#d97706',
}]);

const historicalLabels = computed(() => (d.value.historical_trends || []).map(r => r.month));
const historicalDataset = computed(() => [
  {
    label: t('performance.university.analytics.created'),
    data: (d.value.historical_trends || []).map(r => r.created),
    borderColor: '#1B5E20', backgroundColor: 'rgba(27, 94, 32, 0.1)',
  },
  {
    label: t('performance.university.analytics.resolved'),
    data: (d.value.historical_trends || []).map(r => r.resolved),
    borderColor: '#059669', backgroundColor: 'rgba(5, 150, 105, 0.1)',
  },
]);
</script>
