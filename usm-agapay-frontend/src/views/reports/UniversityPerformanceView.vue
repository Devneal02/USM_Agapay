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
      :show-staff="false"
      :show-office="true"
      :show-priority="false"
      @apply="handleFilter"
      @office-change="handleOfficeChange"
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


    <!-- Charts Row 1 -->
    <div v-if="data" class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-5 mb-6">
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.monthlyTrends') }}</p>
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
          <ScatterLineChart :labels="monthlyLabels" :datasets="monthlyDatasets" :loading="loading" :height="220" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.volumeByOffice') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="volumeByOfficeLabels" :datasets="volumeByOfficeDataset" :loading="loading" :height="220" column-width="28%" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.statusDistribution') }}</p>
        </div>
        <div class="panel-body">
          <DoughnutChart :labels="statusLabels" :datasets="statusDataset" :loading="loading" :height="280" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.university.analytics.categories') }}</p>
        </div>
        <div class="panel-body">
          <DoughnutChart :labels="categoryLabels" :datasets="categoryDataset" :loading="loading" :height="280" />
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


  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { AlertCircle, RefreshCcw } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import SkeletonStatsGrid from '@/components/reports/SkeletonStatsGrid.vue';
import ReportFilters from '@/components/reports/ReportFilters.vue';
import ReportExportDropdown from '@/components/reports/ReportExportDropdown.vue';
import BarChart from '@/components/charts/BarChart.vue';
import ScatterLineChart from '@/components/charts/ScatterLineChart.vue';
import DoughnutChart from '@/components/charts/DoughnutChart.vue';

import { usePerformanceReportsStore } from '@/stores/performanceReports';
import { useServicesStore } from '@/stores/services';
import { useOfficesStore } from '@/stores/offices';
import { useI18n } from '@/composables/useI18n';
import { useRouteProgress } from '@/composables/useRouteProgress';
import { priorityLabel, statusLabel } from '@/utils/format';

const reports = usePerformanceReportsStore();
const servicesStore = useServicesStore();
const officesStore = useOfficesStore();
const { t } = useI18n();
const routeProgress = useRouteProgress();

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
const categoryServices = ref([]);
const categoryOptions = computed(() =>
  categoryServices.value.map((s) => ({ value: s.name, label: s.name }))
);

async function fetchServicesForOffice(officeId) {
  const params = { per_page: 250 };
  if (officeId) params.office_id = officeId;
  const result = await servicesStore.fetchServices(params);
  categoryServices.value = result ?? [];
}

function handleOfficeChange(officeId) {
  fetchServicesForOffice(officeId);
}

let _unmounted = false;
onMounted(async () => {
  await officesStore.fetchOffices();
  await fetchServicesForOffice(null);
  await loadData();
});
onUnmounted(() => { _unmounted = true; });

async function loadData() {
  if (_unmounted) return;
  loading.value = true;
  error.value = null;
  routeProgress.start();
  try {
    const result = await reports.fetchUniversityMetrics(activeFilters.value);
    if (_unmounted) return;
    data.value = result;
  } catch {
    if (_unmounted) return;
    error.value = t('performance.university.errors.load');
  } finally {
    if (!_unmounted) {
      loading.value = false;
      routeProgress.done();
    }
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
  { key: 'cancelled', value: d.value.cancelled_tickets ?? 0, label: t('performance.university.cards.cancelled') },
  { key: 'offices', value: d.value.total_offices ?? 0, label: t('performance.university.cards.offices') },
]);



const trendRows = computed(() => d.value.monthly_trends || []);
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
const monthlyDatasets = computed(() => [
  { label: t('performance.university.analytics.monthlyTrends'), data: filteredTrendRows.value.map(r => r.count ?? 0), borderColor: '#1B5E20', backgroundColor: 'rgba(27, 94, 32, 0.1)' },
]);

const statusLabels = computed(() => (d.value.status_distribution || []).map(r => statusLabel(r.status)));
const statusDataset = computed(() => [{
  data: (d.value.status_distribution || []).map(r => r.count ?? 0),
  backgroundColor: ['#2563eb', '#059669', '#d97706', '#dc2626', '#7c3aed', '#64748b'],
}]);

const volumeByOfficeLabels = computed(() => (d.value.ticket_volume_by_office || []).map(r => r.office_code || r.office_name));
const volumeByOfficeDataset = computed(() => [{
  label: 'Tickets', data: (d.value.ticket_volume_by_office || []).map(r => r.count ?? 0), backgroundColor: '#1B5E20',
}]);

const categoryLabels = computed(() => (d.value.ticket_categories || []).map(r => r.category));
const categoryDataset = computed(() => [{
  data: (d.value.ticket_categories || []).map(r => r.count ?? 0),
  backgroundColor: ['#1B5E20', '#FFC72C', '#2563eb', '#059669', '#d97706', '#dc2626'],
}]);

const priorityLabels = computed(() => (d.value.priority_distribution || []).map(r => priorityLabel(r.priority)));
const priorityDataset = computed(() => [{
  data: (d.value.priority_distribution || []).map(r => r.count ?? 0),
  backgroundColor: ['#2563eb', '#059669', '#d97706', '#dc2626'],
}]);

const peakHourLabels = computed(() => (d.value.peak_hours || []).map(r => r.hour));
const peakHourDataset = computed(() => [{
  label: 'Tickets', data: (d.value.peak_hours || []).map(r => r.count ?? 0), backgroundColor: '#1B5E20',
}]);
</script>
