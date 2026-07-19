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
      :statuses="statusOptions"
      :categories="categoryOptions"
      :show-staff="false"
      :show-office="true"
      :show-priority="false"
      @apply="handleFilter"
    />

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <SkeletonStatsGrid v-if="loading && !data" :count="5" />

    <!-- KPI Cards -->
    <div v-if="data" class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-5 mb-6">
      <div v-for="card in kpiCards" :key="card.key" class="panel">
        <div class="panel-body text-center">
          <p class="text-2xl font-bold text-foreground">{{ card.value }}</p>
          <p class="text-xs text-muted-foreground mt-1">{{ card.label }}</p>
        </div>
      </div>
    </div>

    <!-- Office Performance Rankings -->
    <section v-if="data" class="panel mb-6">
      <div class="panel-header">
        <div>
          <p class="panel-kicker">{{ t('performance.university.rankings.kicker') }}</p>
          <h2 class="panel-title">{{ t('performance.university.rankings.title') }}</h2>
        </div>
      </div>
      <div class="panel-body">
        <div v-if="officeRankings.length" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div v-for="(rankGroup, gIdx) in rankingGroups" :key="gIdx" class="border border-border rounded-lg p-4">
            <h3 class="text-sm font-semibold text-foreground mb-3">{{ rankGroup.label }}</h3>
            <ol class="space-y-1.5">
              <li v-for="(office, sIdx) in rankGroup.list.slice(0, 5)" :key="sIdx" class="flex items-center justify-between text-sm py-1.5 px-2 rounded-md hover:bg-muted/40 transition-colors">
                <div class="flex items-center gap-2">
                  <span v-if="sIdx < 3" :class="['w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold text-white', sIdx === 0 ? 'bg-yellow-400' : sIdx === 1 ? 'bg-gray-400' : 'bg-amber-700']">{{ sIdx + 1 }}</span>
                  <span v-else class="w-5 h-5 rounded-full bg-muted flex items-center justify-center text-[10px] font-medium text-muted-foreground">{{ sIdx + 1 }}</span>
                  <span class="text-foreground">{{ office.office_name }}</span>
                </div>
                <span class="font-mono-tabular text-xs font-medium text-muted-foreground">{{ rankGroup.value(office) }}</span>
              </li>
            </ol>
          </div>
        </div>
        <p v-else class="text-sm text-muted-foreground">{{ t('performance.empty.officeRankings') }}</p>
      </div>
    </section>

    <!-- Charts Row 1 -->
    <div v-if="data" class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-5 mb-6">
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.monthlyTrends') }}</p>
        </div>
        <div class="panel-body">
          <LineChart :labels="monthlyLabels" :datasets="monthlyDatasets" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.statusDistribution') }}</p>
        </div>
        <div class="panel-body">
          <DoughnutChart :labels="statusLabels" :datasets="statusDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.volumeByOffice') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="volumeByOfficeLabels" :datasets="volumeByOfficeDataset" :loading="loading" :height="200" />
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
          <p class="panel-kicker">{{ t('performance.university.analytics.priorityDistribution') }}</p>
        </div>
        <div class="panel-body">
          <DoughnutChart :labels="priorityLabels" :datasets="priorityDataset" :loading="loading" :height="200" />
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
    </div>

    <!-- Staff Rankings -->
    <section v-if="data && staffRankingsList.length" class="panel mb-6">
      <div class="panel-header">
        <div>
          <p class="panel-kicker">{{ t('performance.university.staffRankings.kicker') }}</p>
          <h2 class="panel-title">{{ t('performance.university.staffRankings.title') }}</h2>
        </div>
      </div>
      <div class="panel-body">
        <DataTable
          :columns="staffColumns"
          :rows="staffRankingsList"
          :row-key="(r) => r.staff_id"
          :loading="loading"
          :empty-message="t('performance.empty.staffRankings')"
          :page-size="15"
          search
          use-mobile-cards
        />
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { AlertCircle, RefreshCcw } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import SkeletonStatsGrid from '@/components/reports/SkeletonStatsGrid.vue';
import ReportFilters from '@/components/reports/ReportFilters.vue';
import ReportExportDropdown from '@/components/reports/ReportExportDropdown.vue';
import BarChart from '@/components/charts/BarChart.vue';
import LineChart from '@/components/charts/LineChart.vue';
import DoughnutChart from '@/components/charts/DoughnutChart.vue';
import DataTable from '@/components/DataTable.vue';
import { usePerformanceReportsStore } from '@/stores/performanceReports';
import { useServicesStore } from '@/stores/services';
import { useI18n } from '@/composables/useI18n';

const reports = usePerformanceReportsStore();
const servicesStore = useServicesStore();
const { t } = useI18n();

const loading = ref(false);
const error = ref(null);
const data = ref(null);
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

let _unmounted = false;
onMounted(async () => {
  if (!servicesStore.items.length) await servicesStore.fetchServices();
  await loadData();
});
onUnmounted(() => { _unmounted = true; });

async function loadData() {
  if (_unmounted) return;
  loading.value = true;
  error.value = null;
  try {
    const result = await reports.fetchUniversityMetrics(activeFilters.value);
    if (_unmounted) return;
    data.value = result;
  } catch {
    if (_unmounted) return;
    error.value = t('performance.university.errors.load');
  } finally {
    if (!_unmounted) loading.value = false;
  }
}

function handleFilter(filters) {
  activeFilters.value = filters;
  loadData();
}

const d = computed(() => data.value || {});

const kpiCards = computed(() => [
  { key: 'total', value: d.value.total_tickets ?? 0, label: t('performance.university.cards.total') },
  { key: 'active', value: d.value.active_tickets ?? 0, label: t('performance.university.cards.active') },
  { key: 'resolved', value: d.value.resolved_tickets ?? 0, label: t('performance.university.cards.resolved') },
  { key: 'offices', value: d.value.total_offices ?? 0, label: t('performance.university.cards.offices') },
  { key: 'satisfaction', value: d.value.overall_satisfaction_rating != null ? `${d.value.overall_satisfaction_rating.toFixed(1)}/5` : 'N/A', label: t('performance.university.cards.satisfaction') },
]);

const officeRankings = computed(() => d.value.office_rankings || []);

const rankingGroups = computed(() => {
  const r = officeRankings.value;
  if (!r.length) return [];
  return [
    { label: t('performance.university.rankings.title'), list: r, value: (o) => o.score != null ? `${o.score.toFixed(1)}` : 'N/A' },
  ];
});

const staffRankingsList = computed(() => d.value.staff_rankings || []);

const staffColumns = computed(() => [
  { key: 'staff_name', header: 'Staff', sortable: true },
  { key: 'office_name', header: 'Office', sortable: true },
  { key: 'tickets_completed', header: 'Completed', sortable: true, align: 'right' },
  { key: 'completion_rate', header: 'Rate', sortable: true },
  { key: 'average_resolution_time_hours', header: 'Avg Res (h)', sortable: true, align: 'right' },
  { key: 'satisfaction_rating', header: 'Sat', sortable: true, align: 'right' },
]);

const monthlyLabels = computed(() => (d.value.monthly_trends || []).map(r => r.month));
const monthlyDatasets = computed(() => [
  { label: 'Created', data: (d.value.monthly_trends || []).map(r => r.created ?? 0), borderColor: '#1B5E20', backgroundColor: 'rgba(27, 94, 32, 0.1)' },
  { label: 'Resolved', data: (d.value.monthly_trends || []).map(r => r.resolved ?? 0), borderColor: '#2563eb', backgroundColor: 'rgba(37, 99, 235, 0.1)' },
]);

const statusLabels = computed(() => (d.value.status_distribution || []).map(r => t(`status.${r.status}`)));
const statusDataset = computed(() => [{
  data: (d.value.status_distribution || []).map(r => r.count),
  backgroundColor: ['#2563eb', '#059669', '#d97706', '#dc2626', '#7c3aed', '#64748b'],
}]);

const volumeByOfficeLabels = computed(() => (d.value.ticket_volume_by_office || []).map(r => r.office_name));
const volumeByOfficeDataset = computed(() => [{
  label: 'Tickets', data: (d.value.ticket_volume_by_office || []).map(r => r.total), backgroundColor: '#1B5E20',
}]);

const categoryLabels = computed(() => (d.value.ticket_categories || []).map(r => r.category));
const categoryDataset = computed(() => [{
  data: (d.value.ticket_categories || []).map(r => r.count),
  backgroundColor: ['#1B5E20', '#FFC72C', '#2563eb', '#059669', '#d97706', '#dc2626'],
}]);

const priorityLabels = computed(() => (d.value.priority_distribution || []).map(r => r.priority));
const priorityDataset = computed(() => [{
  data: (d.value.priority_distribution || []).map(r => r.count),
  backgroundColor: ['#2563eb', '#059669', '#d97706', '#dc2626'],
}]);

const peakHourLabels = computed(() => (d.value.peak_hours || []).map(r => `${r.hour}:00`));
const peakHourDataset = computed(() => [{
  label: 'Tickets', data: (d.value.peak_hours || []).map(r => r.count), backgroundColor: '#1B5E20',
}]);
</script>
