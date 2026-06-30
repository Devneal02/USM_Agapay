<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('reports.kicker')"
      :title="t('page.universityDashboard')"
      :subtitle="t('university.subtitle')"
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          :disabled="loading"
          @click="load"
        >
          <RefreshCcw :size="16" aria-hidden="true" :class="loading ? 'animate-spin motion-reduce:animate-none' : ''" />
          {{ t('reports.refresh') }}
        </button>
      </template>
    </AppPageHeader>

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4 mb-6">
      <EditorialStatCard
        v-for="(stat, i) in stats"
        :key="stat.key"
        :label="stat.label"
        :value="stat.value"
        :caption="stat.caption"
        :icon="stat.icon"
        :accent="stat.accent"
        :animation-delay="`${i * 80}ms`"
      />
    </section>

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <div class="two-col-grid">
      <section class="panel">
        <div class="panel-header">
          <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('university.status.kicker') }}</p>
          <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('university.status.title') }}</h2>
        </div>
        <div class="panel-body space-y-3">
          <div
            v-for="row in statusRows"
            :key="row.label"
            class="space-y-1.5"
          >
            <div class="flex items-center justify-between text-sm">
              <span class="font-medium text-muted-foreground">{{ row.label }}</span>
              <strong class="font-mono-tabular text-foreground">{{ row.value }}</strong>
            </div>
            <div class="h-2 rounded-full bg-muted overflow-hidden">
              <div
                class="h-full rounded-full bg-primary transition-[width] duration-500"
                :style="{ width: `${row.percentage}%` }"
              />
            </div>
          </div>
          <p v-if="!statusRows.length" class="text-sm text-muted-foreground">{{ t('reports.empty.status') }}</p>
        </div>
      </section>

      <section class="panel">
        <div class="panel-header">
          <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('reports.complianceKicker') }}</p>
          <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('university.compliance.title') }}</h2>
        </div>
        <div class="panel-body space-y-4">
          <div class="success-strip">
            <ShieldCheck :size="18" aria-hidden="true" />
            <span>{{ t('reports.complianceRate', { value: reports.arta?.compliance_rate ?? 100 }) }}</span>
          </div>
          <div class="space-y-3">
            <div
              v-for="row in artaRows"
              :key="row.label"
              class="space-y-1.5"
            >
              <div class="flex items-center justify-between text-sm">
                <span class="text-muted-foreground">{{ row.label }}</span>
                <strong :class="row.color" class="font-mono-tabular">{{ row.value }}</strong>
              </div>
              <div class="h-2 rounded-full bg-muted overflow-hidden">
                <div
                  :class="['h-full rounded-full transition-[width] duration-500', row.bar]"
                  :style="{ width: `${row.percentage}%` }"
                />
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <section class="panel mt-4">
      <div class="panel-header">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('university.ranking.kicker') }}</p>
        <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('university.ranking.title') }}</h2>
      </div>
      <div class="table-wrap border-0 rounded-none">
        <table class="data-table">
          <thead>
            <tr>
              <th>{{ t('reports.columns.office') }}</th>
              <th>{{ t('reports.columns.services') }}</th>
              <th>{{ t('reports.columns.staff') }}</th>
              <th>{{ t('reports.columns.open') }}</th>
              <th>{{ t('reports.columns.flags') }}</th>
              <th>{{ t('reports.columns.performance') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="office in officeRows" :key="office.id" class="row-hover">
              <td>
                <p class="font-semibold text-foreground">{{ office.name }}</p>
                <p class="text-xs text-muted-foreground font-mono-tabular">{{ office.code }}</p>
              </td>
              <td class="font-mono-tabular">{{ office.services_count }}</td>
              <td class="font-mono-tabular">{{ office.staff_count }}</td>
              <td class="font-mono-tabular">{{ office.open_tickets_count }}</td>
              <td class="font-mono-tabular">{{ office.flag_count }}</td>
              <td>
                <div class="flex items-center gap-2">
                  <div class="flex-1 h-1.5 rounded-full bg-muted overflow-hidden max-w-[6rem]">
                    <div
                      class="h-full rounded-full bg-emerald-500 transition-[width] duration-500"
                      :style="{ width: `${Math.min(office.performance_score ?? 0, 100)}%` }"
                    />
                  </div>
                  <span class="font-mono-tabular text-xs text-foreground">{{ office.performance_score }}</span>
                </div>
              </td>
            </tr>
            <tr v-if="!loading && !officeRows.length">
              <td colspan="6" class="text-muted-foreground">{{ t('reports.empty.offices') }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import {
    AlertCircle,
    CheckCircle2,
    Clock,
    RefreshCcw,
    ShieldCheck,
    Star,
    Ticket,
    XCircle,
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import EditorialStatCard from '@/components/EditorialStatCard.vue';
import { useReportsStore } from '@/stores/reports';
import { useI18n } from '@/composables/useI18n';
import { statusLabel } from '@/utils/format';

const reports = useReportsStore();
const { t } = useI18n();
const loading = computed(() => reports.loading);
const error = computed(() => reports.error);

const stats = computed(() => [
  { key: 'total',  label: t('reports.stats.total.label'),       value: reports.tickets?.total        ?? 0,                  icon: Ticket,      accent: 'var(--color-primary)', caption: t('reports.stats.total.universityCaption') },
  { key: 'open',   label: t('reports.stats.open.label'),        value: reports.tickets?.open         ?? 0,                  icon: Clock,       accent: '#d97706',              caption: t('reports.stats.open.universityCaption') },
  { key: 'cancel', label: t('reports.stats.cancelled.label'),   value: reports.tickets?.cancelled    ?? 0,                  icon: XCircle,     accent: '#dc2626',              caption: t('reports.stats.cancelled.caption') },
  { key: 'eval',   label: t('reports.stats.evaluationRate.label'), value: `${reports.evaluations?.completion_rate ?? 0}%`,    icon: Star,        accent: '#059669',              caption: t('reports.stats.evaluationRate.universityCaption') },
]);

const statusRows = computed(() => {
    const entries = Object.entries(reports.tickets?.by_status ?? {});
    const total = entries.reduce((sum, [, v]) => sum + (v || 0), 0) || 1;
    return entries
      .sort((a, b) => (b[1] || 0) - (a[1] || 0))
      .map(([status, value]) => ({
        label: statusLabel(status),
        value,
        percentage: Math.round((value / total) * 100),
      }));
});

const artaRows = computed(() => {
    const onTrack = reports.arta?.on_track ?? 0;
    const warning = reports.arta?.warning ?? 0;
    const breached = reports.arta?.breached ?? 0;
    const total = onTrack + warning + breached || 1;
    return [
        { label: t('reports.arta.onTrack'),  value: onTrack,  percentage: Math.round((onTrack / total) * 100),  color: 'text-emerald-700', bar: 'bg-emerald-500' },
        { label: t('reports.arta.warning'),  value: warning,  percentage: Math.round((warning / total) * 100),  color: 'text-amber-700',   bar: 'bg-amber-500' },
        { label: t('reports.arta.breached'), value: breached, percentage: Math.round((breached / total) * 100), color: 'text-red-700',     bar: 'bg-red-500' },
    ];
});

const officeRows = computed(() => reports.offices ?? []);

onMounted(load);

function load() {
  return reports.fetchReports();
}
</script>
