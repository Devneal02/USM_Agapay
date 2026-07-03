<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('performance.audit.kicker')"
      :title="t('performance.audit.title')"
      :subtitle="t('performance.audit.subtitle')"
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

    <div class="flex flex-wrap items-end gap-3 mb-6">
      <div class="flex flex-col gap-1">
        <label class="text-xs font-medium text-muted-foreground">{{ t('performance.filters.dateFrom') }}</label>
        <input type="date" v-model="filters.date_from" class="form-input text-sm" />
      </div>
      <div class="flex flex-col gap-1">
        <label class="text-xs font-medium text-muted-foreground">{{ t('performance.filters.dateTo') }}</label>
        <input type="date" v-model="filters.date_to" class="form-input text-sm" />
      </div>
      <div class="flex flex-col gap-1">
        <label class="text-xs font-medium text-muted-foreground">{{ t('performance.filters.action') }}</label>
        <select v-model="filters.action" class="form-input text-sm min-w-[140px]">
          <option value="">{{ t('performance.filters.all') }}</option>
          <option v-for="a in actionOptions" :key="a.value" :value="a.value">{{ a.label }}</option>
        </select>
      </div>
      <div class="flex flex-col gap-1">
        <label class="text-xs font-medium text-muted-foreground">{{ t('performance.filters.entityType') }}</label>
        <select v-model="filters.entity_type" class="form-input text-sm min-w-[140px]">
          <option value="">{{ t('performance.filters.all') }}</option>
          <option v-for="e in entityOptions" :key="e.value" :value="e.value">{{ e.label }}</option>
        </select>
      </div>
      <button @click="loadData" class="btn btn-primary text-sm px-4 py-2">
        <Filter :size="14" class="mr-1" /> {{ t('performance.filters.apply') }}
      </button>
      <button @click="resetFilters" class="btn btn-ghost text-sm px-4 py-2">
        <RotateCcw :size="14" class="mr-1" /> {{ t('performance.filters.reset') }}
      </button>
    </div>

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4 mb-6">
      <div class="stat-block">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('performance.audit.stats.totalEvents') }}</p>
        <p class="mt-2 font-mono-tabular text-2xl font-semibold text-foreground">{{ totalEvents }}</p>
      </div>
      <div class="stat-block">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('performance.audit.stats.uniqueUsers') }}</p>
        <p class="mt-2 font-mono-tabular text-2xl font-semibold text-foreground">{{ uniqueUsers }}</p>
      </div>
      <div class="stat-block">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('performance.audit.stats.loginEvents') }}</p>
        <p class="mt-2 font-mono-tabular text-2xl font-semibold text-foreground">{{ loginEvents }}</p>
      </div>
      <div class="stat-block">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('performance.audit.stats.ticketActions') }}</p>
        <p class="mt-2 font-mono-tabular text-2xl font-semibold text-foreground">{{ ticketActions }}</p>
      </div>
    </div>

    <section class="panel">
      <div class="panel-body">
        <AuditLogTable
          :rows="logRows"
          :loading="loading"
          :page-size="20"
        />
        <div v-if="hasMore" class="flex justify-center mt-4">
          <button @click="loadMore" class="btn btn-ghost text-sm" :disabled="loadingMore">
            {{ loadingMore ? t('common.loading') : t('performance.filters.loadMore') }}
          </button>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, reactive } from 'vue';
import {
  AlertCircle, RefreshCcw, Filter, RotateCcw,
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import AuditLogTable from '@/components/reports/AuditLogTable.vue';
import { usePerformanceReportsStore } from '@/stores/performanceReports';
import { useI18n } from '@/composables/useI18n';


const reports = usePerformanceReportsStore();
const { t } = useI18n();

const loading = ref(false);
const loadingMore = ref(false);
const error = ref(null);
const logs = ref({ data: [] });
const currentPage = ref(1);

const filters = reactive({
  date_from: '',
  date_to: '',
  action: '',
  entity_type: '',
});

const actionOptions = [
  { value: 'created', label: t('performance.audit.actions.created') },
  { value: 'updated', label: t('performance.audit.actions.updated') },
  { value: 'deleted', label: t('performance.audit.actions.deleted') },
  { value: 'login', label: t('performance.audit.actions.login') },
  { value: 'logout', label: t('performance.audit.actions.logout') },
];

const entityOptions = [
  { value: 'ticket', label: t('performance.audit.entities.ticket') },
  { value: 'user', label: t('performance.audit.entities.user') },
  { value: 'office', label: t('performance.audit.entities.office') },
  { value: 'service', label: t('performance.audit.entities.service') },
  { value: 'evaluation', label: t('performance.audit.entities.evaluation') },
];

onMounted(loadData);

async function loadData() {
  loading.value = true;
  error.value = null;
  currentPage.value = 1;
  try {
    const result = await reports.fetchAuditLogs({ ...filters, page: 1 });
    logs.value = result;
  } catch (err) {
    error.value = 'Failed to load audit logs. Please try again.';
  } finally {
    loading.value = false;
  }
}

async function loadMore() {
  loadingMore.value = true;
  currentPage.value++;
  try {
    const result = await reports.fetchAuditLogs({ ...filters, page: currentPage.value });
    logs.value = {
      ...result,
      data: [...(logs.value.data || []), ...(result.data || [])],
    };
  } catch (err) {
    console.warn('AuditLogsView: loadMore failed', err);
  } finally {
    loadingMore.value = false;
  }
}

function resetFilters() {
  Object.keys(filters).forEach(k => { filters[k] = ''; });
  loadData();
}

const logRows = computed(() => logs.value?.data || []);
const totalEvents = computed(() => logs.value?.total || 0);
const hasMore = computed(() => logs.value?.next_page_url || (logs.value?.data?.length || 0) < (logs.value?.total || 0));

const uniqueUsers = computed(() => {
  const users = new Set((logs.value?.data || []).map(l => l.actor_id).filter(Boolean));
  return users.size;
});

const loginEvents = computed(() => (logs.value?.data || []).filter(l => l.action === 'login').length);
const ticketActions = computed(() => (logs.value?.data || []).filter(l => l.entity_type === 'ticket').length);
</script>
