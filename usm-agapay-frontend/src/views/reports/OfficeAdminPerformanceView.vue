<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('performance.office.kicker')"
      :title="t('performance.office.title')"
      :subtitle="t('performance.office.subtitle')"
      show-back
    >
      <template #actions>
        <div class="flex items-center gap-2">
          <ReportExportDropdown v-if="selectedOfficeId" scope="office" :params="activeFilters" />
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

    <label class="block text-sm mb-4">
      Office
      <select v-model="selectedOfficeId" class="select w-full mt-1" @change="loadData">
        <option value="" disabled>Select an assigned office</option>
        <option v-for="office in assignedOffices" :key="office.id" :value="office.id">{{ office.name }}</option>
      </select>
    </label>

    <ReportFilters
      :statuses="statusOptions"
      :categories="categoryOptions"
      :show-staff="false"
      :show-office="false"
      :show-priority="false"
      @apply="handleFilter"
    />

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <SkeletonStatsGrid v-if="loading && !officeData" :count="4" />

    <!-- Cancellation Flag Banner -->
    <div v-if="officeData && cancellationFlag" class="mb-6">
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
          <span class="font-medium text-foreground">Cancellation Rate: {{ cancellationFlag.cancellation_rate }}%</span>
          <span class="text-muted-foreground ml-2">({{ cancellationFlag.window_days }}-day window)</span>
          <span v-if="cancellationFlag.is_flagged" class="ml-2 font-medium text-red-600 dark:text-red-400">— Flagged</span>
        </div>
      </div>
    </div>


    <!-- KPI Cards -->
    <div v-if="officeData" class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-5 mb-6">
      <div class="panel">
        <div class="panel-body text-center">
          <p class="text-2xl font-bold text-foreground">{{ d.total_tickets ?? 0 }}</p>
          <p class="text-xs text-muted-foreground mt-1">Tickets Received</p>
        </div>
      </div>
      <div class="panel">
        <div class="panel-body text-center">
          <p class="text-2xl font-bold text-foreground">{{ d.resolved_tickets ?? 0 }}</p>
          <p class="text-xs text-muted-foreground mt-1">Tickets Resolved</p>
        </div>
      </div>
      <div class="panel">
        <div class="panel-body text-center">
          <p class="text-2xl font-bold text-foreground">{{ d.cancelled_tickets ?? 0 }}</p>
          <p class="text-xs text-muted-foreground mt-1">Tickets Cancelled</p>
        </div>
      </div>
    </div>
    <!-- Analytics Charts -->
    <div v-if="officeData" class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-5 mb-6">
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.ticketsPerMonth') }}</p>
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
          <ScatterLineChart :labels="monthlyLabels" :datasets="monthlyDataset" :loading="loading" :height="220" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.byCategory') }}</p>
        </div>
        <div class="panel-body">
          <DoughnutChart :labels="categoryLabels" :datasets="categoryDataset" :loading="loading" :height="280" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.staffProductivity') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="staffProductivityLabels" :datasets="staffProductivityDataset" :loading="loading" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.staffWorkload') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="staffWorkloadLabels" :datasets="staffWorkloadDataset" :loading="loading" :height="200" />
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
          <DoughnutChart :labels="statusDistLabels" :datasets="statusDistDataset" :loading="loading" :height="280" />
        </div>
      </section>
    </div>


  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import {
  AlertCircle, RefreshCcw, Flag,
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import SkeletonStatsGrid from '@/components/reports/SkeletonStatsGrid.vue';
import ReportFilters from '@/components/reports/ReportFilters.vue';
import ReportExportDropdown from '@/components/reports/ReportExportDropdown.vue';
import BarChart from '@/components/charts/BarChart.vue';
import LineChart from '@/components/charts/LineChart.vue';
import ScatterLineChart from '@/components/charts/ScatterLineChart.vue';
import DoughnutChart from '@/components/charts/DoughnutChart.vue';

import { usePerformanceReportsStore } from '@/stores/performanceReports';
import { useServicesStore } from '@/stores/services';
import { useI18n } from '@/composables/useI18n';

import { titleCase } from '@/utils/format';


import { useAuthStore } from '@/stores/auth';
const auth = useAuthStore();
const assignedOffices = computed(() => auth.user?.offices ?? []);
const selectedOfficeId = ref(assignedOffices.value.length === 1 ? assignedOffices.value[0].id : '');
const reports = usePerformanceReportsStore();
const servicesStore = useServicesStore();
const { t } = useI18n();


const loading = ref(true);
const error = ref(null);
const officeData = ref(null);
const filters = ref({});
const activeFilters = computed(() => ({ ...filters.value, office_id: selectedOfficeId.value || undefined }));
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
  await Promise.allSettled([
    servicesStore.fetchServices({ per_page: 250 }),
    loadData(),
  ]);
});
onUnmounted(() => {
  _unmounted = true;
});

async function loadData() {
  if (_unmounted) return;
  officeData.value = null;
  if (!selectedOfficeId.value) {
    loading.value = false;
    error.value = 'Select one of your assigned offices to view its performance.';
    return;
  }
  loading.value = true;
  error.value = null;

  try {
    const data = await reports.fetchOfficeMetrics(activeFilters.value);
    if (_unmounted) return;
    officeData.value = data;
  } catch (err) {
    if (_unmounted) return;
    error.value = 'Failed to load office performance data. Please try again.';
  } finally {
    loading.value = false;

  }
}

function handleFilter(nextFilters) {
  filters.value = nextFilters;
  loadData();
}

const d = computed(() => officeData.value || {});

const cancellationFlag = computed(() => d.value.cancellation_flag || null);

const trendRows = computed(() => d.value.monthly_ticket_volume || []);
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
  label: t('performance.office.charts.ticketsPerMonth'), data: filteredTrendRows.value.map(r => r.total ?? 0), borderColor: '#1B5E20', backgroundColor: 'rgba(27, 94, 32, 0.1)',
}]);

const categoryLabels = computed(() => (d.value.ticket_categories || []).map(r => r.category));
const categoryDataset = computed(() => [{
  data: (d.value.ticket_categories || []).map(r => r.count ?? 0),
  backgroundColor: ['#1B5E20', '#FFC72C', '#2563eb', '#059669', '#d97706', '#dc2626'],
}]);

const staffProductivityLabels = computed(() => (d.value.staff_analytics || []).map(s => s.staff_name));
const staffProductivityDataset = computed(() => [{
  label: t('performance.office.charts.staffProductivity'), data: (d.value.staff_analytics || []).map(s => s.completion_rate ?? 0), backgroundColor: '#059669',
}]);

const staffWorkloadLabels = computed(() => (d.value.staff_workload_distribution || []).map(s => s.staff_name));
const staffWorkloadDataset = computed(() => [{
  label: t('performance.office.charts.staffWorkload'), data: (d.value.staff_workload_distribution || []).map(s => s.active_tickets ?? 0), backgroundColor: '#2563eb',
}]);

const resolutionTrendLabels = computed(() => (d.value.resolution_trends || []).map(r => r.month));
const resolutionTrendDataset = computed(() => [{
  label: t('performance.office.charts.resolutionTrend'), data: (d.value.resolution_trends || []).map(r => r.count ?? 0), borderColor: '#059669', backgroundColor: 'rgba(5, 150, 105, 0.1)',
}]);

const statusDistLabels = computed(() => {
  const w = d.value.office_workload || [];
  return w.map(r => t(`performance.office.workload.${r.type}`, titleCase(r.type)));
});
const statusDistDataset = computed(() => [{
  data: (d.value.office_workload || []).map(r => r.count ?? 0),
  backgroundColor: ['#2563eb', '#059669', '#d97706', '#dc2626'],
}]);


</script>
