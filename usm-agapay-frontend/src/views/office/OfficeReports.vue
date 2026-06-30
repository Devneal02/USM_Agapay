<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('office.reports.kicker')"
      :title="t('office.reports.title')"
      :subtitle="t('office.reports.subtitle')"
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          :disabled="reports.loading"
          @click="load"
        >
          <RefreshCcw :size="16" aria-hidden="true" />
          {{ t('common.refresh') }}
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

    <div v-if="reports.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ reports.error }}</span>
    </div>

    <div class="two-col-grid">
      <section class="editorial-card motion-reduce:animate-none animate-slide-up" style="animation-delay: 220ms;">
        <header class="px-5 py-4 border-b border-border">
          <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('office.reports.statusCard.kicker') }}</p>
          <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('office.reports.statusCard.title') }}</h2>
        </header>
        <div class="p-5 space-y-3">
          <div
            v-for="(row, i) in statusRows"
            :key="row.label"
            class="space-y-1.5 animate-slide-up motion-reduce:animate-none"
            :style="{ animationDelay: `${260 + i * 50}ms` }"
          >
            <div class="flex items-center justify-between text-sm">
              <span class="font-medium text-muted-foreground">{{ row.label }}</span>
              <strong class="tabular-nums text-foreground">{{ row.value }}</strong>
            </div>
            <div class="h-2 rounded-full bg-muted overflow-hidden">
              <div
                class="h-full rounded-full bg-primary chart-bar-fill motion-reduce:animate-none"
                :style="{
                  width: `${row.percentage}%`,
                  animationDelay: `${320 + i * 50}ms`,
                }"
              />
            </div>
          </div>
          <p v-if="!statusRows.length" class="text-sm text-muted-foreground">{{ t('office.reports.statusCard.empty') }}</p>
        </div>
      </section>

      <section class="editorial-card motion-reduce:animate-none animate-slide-up" style="animation-delay: 280ms;">
        <header class="px-5 py-4 border-b border-border">
          <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('office.reports.artaCard.kicker') }}</p>
          <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('office.reports.artaCard.title') }}</h2>
        </header>
        <div class="p-5 space-y-4">
          <div class="success-strip">
            <ShieldCheck :size="18" aria-hidden="true" />
            <span>{{ t('office.reports.artaCard.complianceRate', { value: reports.arta?.compliance_rate ?? 100 }) }}</span>
          </div>
          <div class="space-y-3">
            <div
              v-for="(row, i) in artaRows"
              :key="row.label"
              class="space-y-1.5 animate-slide-up motion-reduce:animate-none"
              :style="{ animationDelay: `${320 + i * 60}ms` }"
            >
              <div class="flex items-center justify-between text-sm">
                <span class="text-muted-foreground">{{ row.label }}</span>
                <strong :class="row.color" class="tabular-nums">{{ row.value }}</strong>
              </div>
              <div class="h-2 rounded-full bg-muted overflow-hidden">
                <div
                  :class="['h-full rounded-full chart-bar-fill motion-reduce:animate-none', row.bar]"
                  :style="{
                    width: `${row.percentage}%`,
                    animationDelay: `${380 + i * 60}ms`,
                  }"
                />
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <section class="editorial-card mt-6 motion-reduce:animate-none animate-slide-up" style="animation-delay: 360ms;">
      <header class="px-5 py-4 border-b border-border">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('office.reports.rankingCard.kicker') }}</p>
        <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('office.reports.rankingCard.title') }}</h2>
      </header>

      <div class="table-wrap border-0 rounded-none">
        <table class="data-table">
          <thead>
            <tr>
              <th>{{ t('office.reports.rankingCard.headers.office') }}</th>
              <th>{{ t('office.reports.rankingCard.headers.services') }}</th>
              <th>{{ t('office.reports.rankingCard.headers.staff') }}</th>
              <th>{{ t('office.reports.rankingCard.headers.openTickets') }}</th>
              <th>{{ t('office.reports.rankingCard.headers.flags') }}</th>
              <th>{{ t('office.reports.rankingCard.headers.performance') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="office in reports.offices" :key="office.id">
              <td>
                <p class="font-semibold text-foreground">{{ office.name }}</p>
                <p class="text-xs text-muted-foreground">{{ office.code }}</p>
              </td>
              <td class="tabular-nums">{{ office.services_count }}</td>
              <td class="tabular-nums">{{ office.staff_count }}</td>
              <td class="tabular-nums">{{ office.open_tickets_count }}</td>
              <td class="tabular-nums">{{ office.flag_count }}</td>
              <td class="tabular-nums">
                <div class="flex items-center gap-2">
                  <div class="flex-1 h-1.5 rounded-full bg-muted overflow-hidden max-w-[6rem]">
                    <div
                      class="h-full rounded-full bg-emerald-500 chart-bar-fill motion-reduce:animate-none"
                      :style="{ width: `${Math.min(office.performance_score ?? 0, 100)}%` }"
                    />
                  </div>
                  <span>{{ office.performance_score }}</span>
                </div>
              </td>
            </tr>
            <tr v-if="!reports.loading && !reports.offices.length">
              <td colspan="6" class="text-muted-foreground">{{ t('office.reports.rankingCard.empty') }}</td>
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

const { t } = useI18n();
const reports = useReportsStore();

const stats = computed(() => [
  { key: 'total',  label: t('office.reports.stats.totalTickets.label'),    value: reports.tickets?.total        ?? 0,                       icon: Ticket,   accent: 'var(--color-primary)', caption: t('office.reports.stats.totalTickets.caption') },
  { key: 'open',   label: t('office.reports.stats.openTickets.label'),     value: reports.tickets?.open         ?? 0,                       icon: Clock,    accent: '#d97706',              caption: t('office.reports.stats.openTickets.caption') },
  { key: 'cancel', label: t('office.reports.stats.cancelled.label'),        value: reports.tickets?.cancelled    ?? 0,                       icon: XCircle,  accent: '#dc2626',              caption: t('office.reports.stats.cancelled.caption') },
  { key: 'eval',   label: t('office.reports.stats.evaluationRate.label'),  value: `${reports.evaluations?.completion_rate ?? 0}%`,          icon: Star,     accent: '#059669',              caption: t('office.reports.stats.evaluationRate.caption') },
]);

const statusRows = computed(() => {
    const entries = Object.entries(reports.tickets?.by_status ?? {});
    const total = entries.reduce((sum, [, v]) => sum + (v || 0), 0) || 1;
    return entries.map(([status, value]) => ({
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
        {
            label: t('office.reports.artaCard.onTrack'),
            value: onTrack,
            percentage: Math.round((onTrack / total) * 100),
            color: 'text-emerald-700',
            bar: 'bg-emerald-500',
        },
        {
            label: t('office.reports.artaCard.warnings'),
            value: warning,
            percentage: Math.round((warning / total) * 100),
            color: 'text-amber-700',
            bar: 'bg-amber-500',
        },
        {
            label: t('office.reports.artaCard.breaches'),
            value: breached,
            percentage: Math.round((breached / total) * 100),
            color: 'text-red-700',
            bar: 'bg-red-500',
        },
    ];
});

onMounted(load);

function load() {
    return reports.fetchReports();
}
</script>

<style scoped>
.chart-bar-fill {
    transform-origin: left center;
    animation: chart-bar-grow 800ms cubic-bezier(0.16, 1, 0.3, 1) both;
    animation-play-state: paused;
}

@keyframes chart-bar-grow {
    from { transform: scaleX(0); opacity: 0.4; }
    to   { transform: scaleX(1); opacity: 1; }
}

/* Resume animation once Vue inserts the node */
.animate-slide-up .chart-bar-fill,
.chart-bar-fill {
    animation-play-state: running;
}

@media (prefers-reduced-motion: reduce) {
    .chart-bar-fill {
        animation: none !important;
    }
}
</style>
