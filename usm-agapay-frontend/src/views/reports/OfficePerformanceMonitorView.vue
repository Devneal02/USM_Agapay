<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('performance.officeMonitor.kicker')"
      :title="t('performance.officeMonitor.title')"
      :subtitle="t('performance.officeMonitor.subtitle')"
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95"
          :disabled="loading"
          @click="loadData"
        >
          <RefreshCcw :size="16" aria-hidden="true" :class="loading ? 'animate-spin motion-reduce:animate-none' : ''" />
          {{ t('reports.refresh') }}
        </button>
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

    <SkeletonStatsGrid v-if="loading && !officeData.length" :count="6" />

    <!-- Office Summary Cards -->
    <section v-if="officeData.length && !auth.isOfficeAdmin" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
      <div
        v-for="office in officeData"
        :key="office.office_id"
        class="panel cursor-pointer transition-all duration-150 hover:shadow-md hover:border-primary/30 active:scale-[0.98]"
        :class="{ 'ring-2 ring-primary/40': selectedOffice?.office_id === office.office_id }"
        @click="selectOffice(office)"
      >
        <div class="panel-body">
          <div class="flex items-center justify-between mb-3">
            <div>
              <p class="text-xs uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ office.office_name }}</p>
              <p class="text-[11px] text-muted-foreground font-mono">{{ office.office_code }}</p>
            </div>
            <Building2 :size="24" class="text-primary/40" />
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <p class="text-[10px] uppercase tracking-wider text-muted-foreground">{{ t('performance.officeMonitor.metrics.totalTickets') }}</p>
              <p class="text-lg font-semibold text-foreground">{{ office.total_tickets }}</p>
            </div>
            <div>
              <p class="text-[10px] uppercase tracking-wider text-muted-foreground">{{ t('performance.officeMonitor.metrics.completionRate') }}</p>
              <p class="text-lg font-semibold text-foreground">{{ office.completion_rate }}%</p>
            </div>
            <div>
              <p class="text-[10px] uppercase tracking-wider text-muted-foreground">{{ t('performance.officeMonitor.metrics.avgResolution') }}</p>
              <p class="text-sm font-semibold text-foreground">{{ office.average_resolution_time_hours }}h</p>
            </div>
            <div>
              <p class="text-[10px] uppercase tracking-wider text-muted-foreground">{{ t('performance.officeMonitor.metrics.avgResponse') }}</p>
              <p class="text-sm font-semibold text-foreground">{{ office.average_response_time_hours }}h</p>
            </div>
            <div>
              <p class="text-[10px] uppercase tracking-wider text-muted-foreground">{{ t('performance.officeMonitor.metrics.pending') }}</p>
              <p class="text-lg font-semibold text-amber-600">{{ office.pending_tickets }}</p>
            </div>
            <div>
              <p class="text-[10px] uppercase tracking-wider text-muted-foreground">{{ t('performance.officeMonitor.metrics.productivity') }}</p>
              <p class="text-lg font-semibold text-emerald-600">{{ office.productivity_score }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Selected Office Detail -->
    <Transition
      enter-active-class="transition-all duration-300 ease-out"
      enter-from-class="opacity-0 translate-y-4"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition-all duration-200 ease-in"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 translate-y-4"
    >
      <section v-if="selectedOfficeDetail || auth.isOfficeAdmin" class="panel mb-6">
        <div class="panel-header flex items-center justify-between">
          <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('performance.officeMonitor.detail.kicker') }}</p>
            <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ selectedOfficeDetail?.office_name || selectedOffice?.office_name }}</h2>
          </div>
          <button v-if="!auth.isOfficeAdmin" @click="selectedOffice = null; selectedOfficeDetail = null" class="btn btn-ghost text-sm px-2 py-1">
            <X :size="16" />
          </button>
        </div>
        <div class="panel-body">
          <div v-if="loadingDetail" class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
            <div v-for="i in 8" :key="i" class="h-20 bg-muted rounded-lg animate-pulse" />
          </div>
          <template v-else-if="selectedOfficeDetail">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
              <PerformanceStatCard
                v-for="(stat, i) in officeDetailCards"
                :key="stat.key"
                :label="stat.label"
                :value="stat.value"
                :sublabel="stat.sublabel"
                :icon="stat.icon"
                :accent="stat.accent"
                :format="stat.format"
              />
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
              <section class="panel">
                <div class="panel-body">
                  <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium mb-3">{{ t('performance.officeMonitor.detail.monthlyChart') }}</p>
                  <BarChart
                    v-if="selectedOfficeDetail.monthly_ticket_volume?.length"
                    :labels="selectedOfficeDetail.monthly_ticket_volume.map(r => r.month)"
                    :datasets="[{ label: t('performance.officeMonitor.detail.monthlyChart'), data: selectedOfficeDetail.monthly_ticket_volume.map(r => r.total), backgroundColor: '#1B5E20' }]"
                    :loading="false"
                    :height="200"
                  />
                  <SkeletonChart v-else :loading="false" :height="200" />
                </div>
              </section>
              <section class="panel">
                <div class="panel-body">
                  <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium mb-3">{{ t('performance.officeMonitor.detail.categoryChart') }}</p>
                  <DoughnutChart
                    v-if="selectedOfficeDetail.category_breakdown?.length"
                    :labels="selectedOfficeDetail.category_breakdown.map(r => r.category)"
                    :data="selectedOfficeDetail.category_breakdown.map(r => r.count)"
                    :loading="false"
                    :height="200"
                  />
                  <SkeletonChart v-else :loading="false" :height="200" />
                </div>
              </section>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
              <section class="panel">
                <div class="panel-body">
                  <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium mb-3">{{ t('performance.officeMonitor.detail.staffProductivity') }}</p>
                  <BarChart
                    v-if="selectedOfficeDetail.staff_analytics?.length"
                    :labels="selectedOfficeDetail.staff_analytics.slice(0, 10).map(s => s.staff_name)"
                    :datasets="[{ label: t('performance.officeMonitor.detail.productivity'), data: selectedOfficeDetail.staff_analytics.slice(0, 10).map(s => s.completion_rate ?? 0), backgroundColor: '#2563eb' }]"
                    :loading="false"
                    :height="200"
                    horizontal
                  />
                  <SkeletonChart v-else :loading="false" :height="200" />
                </div>
              </section>
              <section class="panel">
                <div class="panel-body">
                  <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium mb-3">{{ t('performance.officeMonitor.detail.statusDist') }}</p>
                  <DoughnutChart
                    v-if="selectedOfficeDetail.status_distribution?.length"
                    :labels="selectedOfficeDetail.status_distribution.map(r => r.status)"
                    :data="selectedOfficeDetail.status_distribution.map(r => r.count)"
                    :loading="false"
                    :height="200"
                  />
                  <SkeletonChart v-else :loading="false" :height="200" />
                </div>
              </section>
            </div>
          </template>
        </div>
      </section>
    </Transition>

    <!-- Office Rankings Table -->
    <section v-if="officeData.length && !auth.isOfficeAdmin" class="panel">
      <div class="panel-header">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('performance.officeMonitor.rankingTable.kicker') }}</p>
        <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('performance.officeMonitor.rankingTable.title') }}</h2>
      </div>
      <div class="panel-body">
        <OfficeRankingTable
          :rows="officeData"
          :loading="loading"
          :page-size="20"
        />
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, reactive } from 'vue';
import {
  AlertCircle, RefreshCcw, Building2, X,
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import ReportFilters from '@/components/reports/ReportFilters.vue';
import PerformanceStatCard from '@/components/reports/PerformanceStatCard.vue';
import OfficeRankingTable from '@/components/reports/OfficeRankingTable.vue';
import BarChart from '@/components/charts/BarChart.vue';
import DoughnutChart from '@/components/charts/DoughnutChart.vue';
import SkeletonChart from '@/components/charts/SkeletonChart.vue';
import SkeletonStatsGrid from '@/components/reports/SkeletonStatsGrid.vue';

import { useAuthStore } from '@/stores/auth';
import { usePerformanceReportsStore } from '@/stores/performanceReports';
import { useI18n } from '@/composables/useI18n';

const reports = usePerformanceReportsStore();
const auth = useAuthStore();
const { t } = useI18n();

const loading = ref(false);
const loadingDetail = ref(false);
const error = ref(null);
const officeData = ref([]);
const selectedOffice = ref(null);
const selectedOfficeDetail = ref(null);
const activeFilters = reactive({});

const statusOptions = [
  { value: 'open', label: 'Open' },
  { value: 'in_progress', label: 'In Progress' },
  { value: 'resolved', label: 'Resolved' },
  { value: 'closed', label: 'Closed' },
];

const categoryOptions = [];

onMounted(loadData);

async function loadData() {
  loading.value = true;
  error.value = null;
  try {
    if (auth.isOfficeAdmin) {
      const userOffice = auth.user?.offices?.[0];
      const userOfficeId = userOffice?.id;
      if (userOfficeId) {
        selectedOffice.value = { office_name: userOffice.name || 'My Office', office_id: userOfficeId };
        await selectOffice({ office_id: userOfficeId });
      }
    } else {
      const result = await reports.fetchOfficeRankings(activeFilters);
      officeData.value = result?.office_comparisons || [];
    }
  } catch (err) {
    error.value = 'Failed to load office rankings. Please try again.';
  } finally {
    loading.value = false;
  }
}

function handleFilter(filters) {
  Object.assign(activeFilters, filters);
  selectedOffice.value = null;
  selectedOfficeDetail.value = null;
  loadData();
}

async function selectOffice(office) {
  selectedOffice.value = office;
  selectedOfficeDetail.value = null;
  loadingDetail.value = true;
  try {
    const result = await reports.fetchOfficeDetail(office.office_id, activeFilters);
    selectedOfficeDetail.value = result;
  } catch (err) {
    console.warn('OfficePerformanceMonitorView: office detail API failed', err);
  } finally {
    loadingDetail.value = false;
  }
}

const officeDetailCards = computed(() => {
  if (!selectedOfficeDetail.value) return [];
  const d = selectedOfficeDetail.value;
  return [
    { key: 'total', label: t('performance.officeMonitor.detail.cards.total'), value: d.total_tickets ?? 0, icon: Building2, accent: 'var(--color-primary)' },
    { key: 'open', label: t('performance.officeMonitor.detail.cards.open'), value: d.open_tickets ?? 0, icon: AlertCircle, accent: '#d97706' },
    { key: 'resolved', label: t('performance.officeMonitor.detail.cards.resolved'), value: d.resolved_tickets ?? 0, icon: AlertCircle, accent: '#059669' },
    { key: 'closed', label: t('performance.officeMonitor.detail.cards.closed'), value: d.closed_tickets ?? 0, icon: AlertCircle, accent: '#6b7280' },
    { key: 'overdue', label: t('performance.officeMonitor.detail.cards.overdue'), value: d.overdue_tickets ?? 0, icon: AlertCircle, accent: '#dc2626' },
    { key: 'avgRes', label: t('performance.officeMonitor.detail.cards.avgResolution'), value: d.average_resolution_time_hours ?? 0, icon: AlertCircle, accent: '#14b8a6', format: 'hours' },
    { key: 'avgResp', label: t('performance.officeMonitor.detail.cards.avgResponse'), value: d.average_response_time_hours ?? 0, icon: AlertCircle, accent: '#8b5cf6', format: 'hours' },
    { key: 'satisfaction', label: t('performance.officeMonitor.detail.cards.satisfaction'), value: d.satisfaction_rating ?? 0, icon: AlertCircle, accent: '#FFC72C', format: 'rating' },
  ];
});
</script>
