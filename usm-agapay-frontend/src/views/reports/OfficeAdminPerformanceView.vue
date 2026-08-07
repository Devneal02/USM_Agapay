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
            @click="loadData({ force: true })"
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
          <span v-if="cancellationFlag.is_flagged" class="ml-2 font-medium text-red-600 dark:text-red-400">- Flagged</span>
        </div>
      </div>
    </div>


    <!-- KPI Cards -->
    <div v-if="officeData" class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-5 mb-6">
      <div class="panel">
        <div class="panel-body text-center">
          <p class="text-2xl font-bold text-foreground">{{ d.total_tickets }}</p>
          <p class="text-xs text-muted-foreground mt-1">Tickets Received</p>
        </div>
      </div>
      <div class="panel">
        <div class="panel-body text-center">
          <p class="text-2xl font-bold text-foreground">{{ d.resolved_tickets }}</p>
          <p class="text-xs text-muted-foreground mt-1">Tickets Resolved</p>
        </div>
      </div>
      <div class="panel">
        <div class="panel-body text-center">
          <p class="text-2xl font-bold text-foreground">{{ d.cancelled_tickets }}</p>
          <p class="text-xs text-muted-foreground mt-1">Tickets Cancelled</p>
        </div>
      </div>
    </div>

    <!-- Analytics Charts -->
    <div v-if="officeData" class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-5 mb-6">
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.ticketsPerMonth') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="monthlyLabels" :datasets="monthlyDataset" :loading="loading && !officeData" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.byCategory') }}</p>
        </div>
        <div class="panel-body">
          <DoughnutChart :labels="categoryLabels" :datasets="categoryDataset" :loading="loading && !officeData" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.staffProductivity') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="staffProductivityLabels" :datasets="staffProductivityDataset" :loading="loading && !officeData" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.staffWorkload') }}</p>
        </div>
        <div class="panel-body">
          <BarChart :labels="staffWorkloadLabels" :datasets="staffWorkloadDataset" :loading="loading && !officeData" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.resolutionTrend') }}</p>
        </div>
        <div class="panel-body">
          <LineChart :labels="resolutionTrendLabels" :datasets="resolutionTrendDataset" :loading="loading && !officeData" :height="200" />
        </div>
      </section>
      <section class="panel">
        <div class="panel-header">
          <p class="panel-kicker">{{ t('performance.office.charts.statusDistribution') }}</p>
        </div>
        <div class="panel-body">
          <DoughnutChart :labels="statusDistLabels" :datasets="statusDistDataset" :loading="loading && !officeData" :height="200" />
        </div>
      </section>
    </div>


  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import {
  AlertCircle, RefreshCcw, Flag,
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import SkeletonStatsGrid from '@/components/reports/SkeletonStatsGrid.vue';
import ReportFilters from '@/components/reports/ReportFilters.vue';
import ReportExportDropdown from '@/components/reports/ReportExportDropdown.vue';
import BarChart from '@/components/charts/BarChart.vue';
import LineChart from '@/components/charts/LineChart.vue';
import DoughnutChart from '@/components/charts/DoughnutChart.vue';

import { usePerformanceReportsStore } from '@/stores/performanceReports';
import { useAuthStore } from '@/stores/auth';
import { useServicesStore } from '@/stores/services';
import { useI18n } from '@/composables/useI18n';


const reports = usePerformanceReportsStore();
const auth = useAuthStore();
const servicesStore = useServicesStore();
const { t } = useI18n();

const loading = ref(false);
const error = ref(null);
const officeData = ref(null);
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

async function loadData({ force = false } = {}) {
  if (_unmounted) return;
  loading.value = true;
  error.value = null;
  try {
    const data = await reports.fetchOfficeMetrics(activeFilters.value, { force });
    if (_unmounted) return;
    officeData.value = data;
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

const cancellationFlag = computed(() => d.value.cancellation_flag || null);

const monthlyLabels = computed(() => (d.value.monthly_ticket_volume || []).map(r => r.month));
const monthlyDataset = computed(() => [{
  label: t('performance.office.charts.ticketsPerMonth'), data: (d.value.monthly_ticket_volume || []).map(r => r.total), backgroundColor: '#1B5E20',
}]);

const categoryLabels = computed(() => (d.value.ticket_categories || []).map(r => r.category));
const categoryDataset = computed(() => [{
  data: (d.value.ticket_categories || []).map(r => r.count),
  backgroundColor: ['#1B5E20', '#FFC72C', '#2563eb', '#059669', '#d97706', '#dc2626'],
}]);

const staffProductivityLabels = computed(() => (d.value.staff_analytics || []).map(s => s.staff_name));
const staffProductivityDataset = computed(() => [{
  label: t('performance.office.charts.staffProductivity'), data: (d.value.staff_analytics || []).map(s => s.tickets_completed), backgroundColor: '#d97706',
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
  backgroundColor: ['#2563eb', '#059669', '#d97706', '#dc2626'],
}]);


</script>
