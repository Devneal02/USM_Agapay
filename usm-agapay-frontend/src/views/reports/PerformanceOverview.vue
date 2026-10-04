<template>
  <div class="app-page w-full min-w-0 space-y-5" :aria-busy="loading">
    <AppPageHeader kicker="REPORTS" :title="title" :subtitle="subtitle">
      <template #actions>
        <ReportExportDropdown v-if="scope !== 'personal' && data && !loading && !error && can('reports.export')" :scope="scope" :params="applied" />
        <button class="btn btn-ghost" type="button" :disabled="loading || missingOffice" @click="load(applied)"><RefreshCcw :size="16" :class="{ 'animate-spin': loading }" />Refresh</button>
      </template>
    </AppPageHeader>

    <div v-if="missingOffice" role="status" class="p-5 rounded-lg border border-amber-300 bg-amber-50 text-amber-950">
      <h2 class="font-semibold">No office assigned</h2><p class="text-sm mt-1">Ask a system administrator to assign your office. Your office report will appear here once assigned.</p>
    </div>
    <template v-else>
      <p v-if="scope === 'office'" class="text-sm font-medium">Office: {{ office.name }}</p>
      <form v-if="scope !== 'personal'" class="panel p-4 sm:p-5 space-y-4" @submit.prevent="apply">
        <div class="flex flex-wrap items-center gap-2"><span class="text-sm font-medium mr-1">Period</span><button v-for="preset in presets" :key="preset.label" type="button" class="btn btn-ghost text-sm" @click="setPeriod(preset.days)">{{ preset.label }}</button></div>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-3 items-end">
          <label class="text-sm space-y-1">From<input v-model="draft.date_from" aria-label="From" type="date" class="input w-full" :max="draft.date_to || undefined" /></label>
          <label class="text-sm space-y-1">To<input v-model="draft.date_to" aria-label="To" type="date" class="input w-full" :min="draft.date_from || undefined" /></label>
          <label class="text-sm space-y-1">Status<select v-model="draft.status" aria-label="Status" class="select w-full"><option value="">All statuses</option><option v-for="(label, key) in statusNames" v-show="!['active', 'cancelled'].includes(key)" :key="key" :value="key">{{ label }}</option></select></label>
          <label v-if="scope === 'university'" class="text-sm space-y-1">Office<select v-model="draft.office_id" aria-label="Office" class="select w-full"><option value="">All offices</option><option v-for="item in offices" :key="item.id" :value="item.id">{{ item.name }}</option></select></label>
          <div class="flex flex-wrap gap-2"><button type="submit" class="btn btn-primary" :disabled="loading">Apply filters</button><button type="button" class="btn btn-ghost" :disabled="loading" @click="reset">Reset</button></div>
        </div>
        <p v-if="validation" role="alert" class="text-sm text-red-600">{{ validation }}</p>
        <p class="text-xs text-muted-foreground">Dates select tickets by creation date. Statuses show their current state; completion can happen after the selected period.</p>
      </form>

      <div v-if="error" role="alert" class="error-strip flex flex-wrap items-center gap-3"><AlertCircle :size="18" /><span class="flex-1">{{ error }}</span><button type="button" class="btn btn-ghost" @click="load(applied)">Try again</button></div>
      <SkeletonStatsGrid v-if="loading && !data" :count="4" />
      <template v-if="data">
        <div class="flex flex-wrap justify-between gap-2 text-sm text-muted-foreground" role="status"><span>{{ periodLabel }}<span v-if="applied.status"> · {{ statusNames[applied.status] }}</span><span v-if="applied.office_id && scope === 'university'"> · {{ offices.find(o => String(o.id) === String(applied.office_id))?.name || 'Selected office' }}</span></span><span>{{ loading ? 'Updating…' : `Updated ${updatedAt}` }}</span></div>
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
          <section v-for="card in model.cards" :key="card.label" class="panel p-4 sm:p-5 min-w-0"><h2 class="text-sm font-medium text-muted-foreground">{{ card.label }}</h2><p class="text-3xl font-semibold tabular-nums mt-2">{{ card.value }}</p><p class="text-xs text-muted-foreground mt-2">{{ card.note }}</p></section>
        </div>
        <section v-if="model.total === 0" class="panel p-8 text-center"><h2 class="font-semibold text-lg">No tickets in this selection</h2><p class="text-sm text-muted-foreground mt-2">Try a wider date range or clear the status filter. Empty results do not indicate poor performance.</p></section>
        <template v-else>

          <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 min-w-0">
            <section v-if="scope !== 'personal'" class="panel min-w-0">
              <div class="panel-header"><div><h2 class="panel-title">Ticket activity</h2><p class="text-sm text-muted-foreground mt-1">Monthly totals for tickets in this selection.</p></div></div>
              <div class="panel-body"><LineChart :labels="model.trend.map(row => row.month)" :datasets="trendDatasets" :height="240" integer-values />
                <details v-if="model.trend.length" class="mt-3 text-sm"><summary class="cursor-pointer text-primary py-2">View chart data</summary><div class="overflow-x-auto"><table class="w-full text-left"><caption class="sr-only">Monthly ticket activity</caption><thead><tr><th class="py-2">Month</th><th>Received</th><th v-if="model.hasResolutionTrend">Completed</th></tr></thead><tbody><tr v-for="row in model.trend" :key="row.month" class="border-t border-border"><td class="py-2">{{ row.month }}</td><td>{{ count(row.received) }}</td><td v-if="model.hasResolutionTrend">{{ count(row.resolved) }}</td></tr></tbody></table></div></details>
              </div>
            </section>
            <ReportBreakdown title="Current ticket status" :rows="model.statuses" description="Counts include only this report's selection." />
            <ReportBreakdown v-if="scope !== 'personal'" title="Demand by service" :rows="model.services" description="Most requested services first." />
            <ReportBreakdown v-if="scope === 'office'" title="Age of active tickets" :rows="aging" description="Elapsed calendar time since creation, not an ARTA deadline." />
            <section v-if="scope !== 'personal'" class="panel p-5"><h2 class="panel-title">How to read this report</h2><ul class="mt-3 space-y-3 text-sm text-muted-foreground"><li>Completed includes both resolved and closed tickets. Cancelled tickets remain in the received total.</li><li>Completion rate measures this selection; it is not a staff rating or an ARTA compliance score.</li><li>Average resolution time: <strong class="text-foreground">{{ model.completed && data.average_resolution_time_hours != null ? `${Number(data.average_resolution_time_hours).toFixed(1)} hours` : 'Not available' }}</strong>. Measured from creation to resolution, where recorded.</li></ul></section>
          </div>
          <section v-if="scope === 'university' && data.office_comparisons?.length" class="panel min-w-0">
            <div class="panel-header"><div><h2 class="panel-title">Office comparison</h2><p class="text-sm text-muted-foreground mt-1">Compare volume and outcomes together. Small samples are not a ranking.</p></div></div>
            <div class="overflow-x-auto"><table class="w-full text-left text-sm min-w-[560px]"><caption class="sr-only">Office results in the selected period</caption><thead class="bg-muted/40"><tr><th class="p-4">Office</th><th class="p-4">Received</th><th class="p-4">Completed</th><th class="p-4">Cancelled</th><th class="p-4">Completion</th></tr></thead><tbody><tr v-for="row in officeComparison" :key="row.office_id" class="border-t border-border"><th class="p-4 font-medium">{{ row.office_name }}</th><td class="p-4">{{ count(row.total_tickets) }}</td><td class="p-4">{{ count(row.resolved_tickets) }}</td><td class="p-4">{{ count(row.cancelled_tickets) }}</td><td class="p-4">{{ percent(row.resolved_tickets, row.total_tickets) }}</td></tr></tbody></table></div>
          </section>
          <ReportBreakdown v-if="scope === 'office'" title="Current staff workload" :rows="workload" description="Live active tickets in this office, across all dates. Use this to balance assignments." />
          <section v-if="scope === 'staff' && data.recent_tickets?.length" class="panel"><div class="panel-header"><h2 class="panel-title">Recently updated assignments</h2></div><ul class="divide-y divide-border"><li v-for="ticket in data.recent_tickets" :key="ticket.id" class="p-4 flex justify-between gap-3"><RouterLink v-if="can('tickets.details')" :to="`/tickets/${ticket.id}`" class="text-primary font-medium break-words">{{ ticket.title }}</RouterLink><span v-else>{{ ticket.title }}</span><span class="text-sm text-muted-foreground shrink-0">{{ statusNames[ticket.status] || ticket.status }}</span></li></ul></section>
        </template>
      </template>
    </template>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { AlertCircle, ArrowRight, RefreshCcw } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import SkeletonStatsGrid from '@/components/reports/SkeletonStatsGrid.vue';
import ReportExportDropdown from '@/components/reports/ReportExportDropdown.vue';
import ReportBreakdown from '@/components/reports/ReportBreakdown.vue';
import LineChart from '@/components/charts/LineChart.vue';
import { usePageContext } from '@/composables/usePageContext';
import api from '@/services/api';
import { count, datePreset, percent, reportModel, statusNames } from '@/modules/reports/presentation';

const props = defineProps({ scope: { type: String, required: true } });
const { auth, can, context } = usePageContext();
const titles = { staff: 'My work report', office: 'Office performance', university: 'University service overview', personal: 'My request overview' };
const title = computed(() => titles[props.scope]);
const subtitle = computed(() => props.scope === 'personal' ? 'Track the progress of requests visible to your account.' : 'Understand demand, track outcomes, and decide what needs attention.');
const office = computed(() => context.value.offices[0]);
const missingOffice = computed(() => props.scope === 'office' && !office.value);
const presets = [{ label: 'Last 7 days', days: 7 }, { label: 'Last 30 days', days: 30 }, { label: 'Last 90 days', days: 90 }, { label: 'All time', days: 0 }];
const draft = ref({ ...datePreset(30), status: '', office_id: '' });
const applied = ref({});
const data = ref(null), loading = ref(true), error = ref(''), validation = ref(''), updatedAt = ref('');
const offices = ref([]);
let generation = 0;
const model = computed(() => reportModel(data.value || {}, props.scope));
const periodLabel = computed(() => applied.value.date_from || applied.value.date_to ? `${applied.value.date_from || 'Beginning'} to ${applied.value.date_to || 'today'}` : 'All time');
const trendDatasets = computed(() => [
  { label: 'Received', data: model.value.trend.map(row => row.received), borderColor: '#059669' },
  ...(model.value.hasResolutionTrend ? [{ label: 'Completed', data: model.value.trend.map(row => row.resolved), borderColor: '#2563eb' }] : []),
]);
const ageNames = { under_24h: 'Under 24 hours', '1_3_days': '1–3 days', '4_7_days': '4–7 days', '1_2_weeks': '1–2 weeks', '2_4_weeks': '2–4 weeks', over_month: 'Over 4 weeks' };
const aging = computed(() => Object.entries(data.value?.ticket_aging || {}).map(([key, value]) => ({ label: ageNames[key] || key, count: Number(value) })));
const workload = computed(() => (data.value?.staff_workload_distribution || []).map(row => ({ label: row.staff_name, count: Number(row.active_tickets) })).sort((a, b) => b.count - a.count));
const officeComparison = computed(() => [...(data.value?.office_comparisons || [])].sort((a, b) => b.total_tickets - a.total_tickets));
function setPeriod(days) { Object.assign(draft.value, datePreset(days)); }
function reset() { draft.value = { ...datePreset(30), status: '', office_id: '' }; apply(); }
function apply() {
  validation.value = '';
  if (draft.value.date_from && draft.value.date_to && draft.value.date_from > draft.value.date_to) { validation.value = 'The start date must be on or before the end date.'; return; }
  const params = Object.fromEntries(Object.entries(draft.value).filter(([, value]) => value !== ''));
  if (props.scope === 'office') params.office_id = office.value?.id;
  load(params);
}
async function load(params = {}) {
  const current = ++generation;
  if (missingOffice.value) { loading.value = false; data.value = null; return; }
  loading.value = true; error.value = '';
  // A new filter selection must never label old results as new results.
  const changed = JSON.stringify(params) !== JSON.stringify(applied.value);
  if (changed) data.value = null;
  applied.value = { ...params };
  try {
    const endpoint = props.scope === 'personal' ? '/reports/tickets' : `/reports/performance/${props.scope}`;
    const response = await api.get(endpoint, { params });
    if (current !== generation) return;
    data.value = response.data.data;
    updatedAt.value = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  } catch (err) {
    if (current !== generation) return;
    error.value = data.value ? 'Refresh failed. The last successful report is shown below.' : err.response?.data?.message || 'Unable to load this report. Please try again.';
  } finally { if (current === generation) loading.value = false; }
}
watch(() => [props.scope, office.value?.id, auth.user?.id], () => {
  generation++; data.value = null; error.value = ''; offices.value = [];
  if (props.scope === 'personal') load({}); else apply();
  if (props.scope === 'university' && can('offices.view')) {
    const id = auth.user?.id;
    api.get('/offices', { params: { per_page: 250 } }).then(response => { if (auth.user?.id === id) offices.value = response.data.data || []; }).catch(() => {});
  }
}, { immediate: true });
onBeforeUnmount(() => { generation++; });
</script>
