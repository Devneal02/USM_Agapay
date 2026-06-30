<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('reports.kicker')"
      :title="pageTitle"
      :subtitle="pageSubtitle"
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
          <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('reports.office.distribution.kicker') }}</p>
          <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('reports.office.distribution.title') }}</h2>
        </div>
        <div class="panel-body space-y-3">
          <div
            v-for="(row, i) in statusRows"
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
          <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('reports.office.compliance.title') }}</h2>
        </div>
        <div class="panel-body space-y-4">
          <div class="success-strip">
            <ShieldCheck :size="18" aria-hidden="true" />
            <span>{{ t('reports.complianceRate', { value: arta?.compliance_rate ?? 100 }) }}</span>
          </div>
          <div class="space-y-3">
            <div
              v-for="(row, i) in artaRows"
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
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('reports.office.recent.kicker') }}</p>
        <h2 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('reports.office.recent.title') }}</h2>
      </div>
      <div class="table-wrap border-0 rounded-none">
        <table class="data-table">
          <thead>
            <tr>
              <th>{{ t('reports.columns.ticket') }}</th>
              <th>{{ t('reports.columns.service') }}</th>
              <th>{{ t('reports.columns.status') }}</th>
              <th>{{ t('reports.columns.updated') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="ticket in recentTickets" :key="ticket.id" class="row-hover">
              <td>
                <RouterLink :to="`/tickets/${ticket.id}`" class="font-mono-tabular text-xs text-foreground hover:text-primary">
                  #{{ ticket.id }}
                </RouterLink>
                <p class="text-sm text-foreground truncate max-w-[24rem]">{{ ticket.title }}</p>
              </td>
              <td class="text-muted-foreground">{{ ticket.service?.name ?? '—' }}</td>
              <td>
                <StatusPill :value="ticket.status" />
              </td>
              <td class="text-xs text-muted-foreground font-mono-tabular">{{ formatDateTime(ticket.updated_at) }}</td>
            </tr>
            <tr v-if="!loading && !recentTickets.length">
              <td colspan="4" class="text-muted-foreground">{{ t('reports.empty.office') }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, RouterLink } from 'vue-router';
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
import StatusPill from '@/components/StatusPill.vue';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import { useOfficesStore } from '@/stores/offices';
import { useReportsStore } from '@/stores/reports';
import { useI18n } from '@/composables/useI18n';
import { apiErrorMessage, formatDateTime, statusLabel } from '@/utils/format';

const props = defineProps({
  officeId: { type: [String, Number], default: null },
});

const route = useRoute();
const auth = useAuthStore();
const offices = useOfficesStore();
const reports = useReportsStore();
const { t } = useI18n();

const loading = ref(false);
const error = ref(null);
const recentTickets = ref([]);

const resolvedOfficeId = computed(() => {
  if (props.officeId) return Number(props.officeId);
  if (route.params.officeId) return Number(route.params.officeId);
  return auth.user?.office?.id ?? auth.user?.offices?.[0]?.id ?? null;
});

const officeMeta = computed(() => {
  if (! resolvedOfficeId.value) return null;
  return offices.items.find((o) => o.id === resolvedOfficeId.value)
      ?? auth.user?.offices?.find((o) => o.id === resolvedOfficeId.value)
      ?? null;
});

const pageTitle = computed(() => officeMeta.value
  ? t('reports.office.titlePattern', { name: officeMeta.value.name })
  : t('reports.office.fallbackTitle'));
const pageSubtitle = computed(() => t('reports.office.subtitle'));

const tickets = computed(() => reports.tickets);
const arta = computed(() => reports.arta);

const stats = computed(() => [
  { key: 'total',  label: t('reports.stats.total.label'),           value: tickets.value?.total     ?? 0,                       icon: Ticket,      accent: 'var(--color-primary)', caption: t('reports.stats.total.officeCaption') },
  { key: 'open',   label: t('reports.stats.open.label'),            value: tickets.value?.open      ?? 0,                       icon: Clock,       accent: '#d97706',              caption: t('reports.stats.open.officeCaption') },
  { key: 'done',   label: t('reports.stats.resolved.label'),        value: tickets.value?.resolved  ?? 0,                       icon: CheckCircle2,accent: '#059669',              caption: t('reports.stats.resolved.caption') },
  { key: 'eval',   label: t('reports.stats.evaluationRate.label'),  value: `${reports.evaluations?.completion_rate ?? 0}%`,        icon: Star,        accent: '#2563eb',              caption: t('reports.stats.evaluationRate.officeCaption') },
]);

const statusRows = computed(() => {
    const entries = Object.entries(tickets.value?.by_status ?? {});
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
    const onTrack = arta.value?.on_track ?? 0;
    const warning = arta.value?.warning ?? 0;
    const breached = arta.value?.breached ?? 0;
    const total = onTrack + warning + breached || 1;
    return [
        { label: t('reports.arta.onTrack'),  value: onTrack,  percentage: Math.round((onTrack / total) * 100),  color: 'text-emerald-700', bar: 'bg-emerald-500' },
        { label: t('reports.arta.warning'),  value: warning,  percentage: Math.round((warning / total) * 100),  color: 'text-amber-700',   bar: 'bg-amber-500' },
        { label: t('reports.arta.breached'), value: breached, percentage: Math.round((breached / total) * 100), color: 'text-red-700',     bar: 'bg-red-500' },
    ];
});

onMounted(async () => {
  if (! offices.items.length) await offices.fetchOffices();
  await load();
});

async function load() {
  if (! resolvedOfficeId.value) {
    error.value = t('reports.office.errors.noOfficeSelected');
    return;
  }
  loading.value = true;
  error.value = null;
  try {
    await reports.fetchReports({ office_id: resolvedOfficeId.value });
    const { data } = await api.get('/tickets', {
      params: { office_id: resolvedOfficeId.value, per_page: 10, sort: '-updated_at' },
    });
    recentTickets.value = data.data ?? data ?? [];
  } catch (err) {
    error.value = apiErrorMessage(err, t('reports.office.errors.load'));
  } finally {
    loading.value = false;
  }
}
</script>
