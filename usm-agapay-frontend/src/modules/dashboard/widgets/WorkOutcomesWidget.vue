<template>
  <WidgetShell title="My work outcomes" kicker="LAST 30 DAYS" :loading="loading && !data" :error="error" @retry="retry">
    <template #actions><RouterLink to="/reports" class="text-sm text-primary hover:underline">Full report</RouterLink></template>
    <div v-if="data" class="p-5"><p class="text-sm text-muted-foreground mb-4">Assigned tickets created in the last 30 days. Completed includes resolved and closed.</p><dl class="grid grid-cols-2 gap-4"><div v-for="card in model.cards" :key="card.label"><dt class="text-sm text-muted-foreground">{{ card.label }}</dt><dd class="text-2xl font-semibold tabular-nums mt-1">{{ card.value }}</dd></div></dl></div>
  </WidgetShell>
</template>
<script setup>
import { computed, toRef } from 'vue';
import { RouterLink } from 'vue-router';
import api from '@/services/api';
import WidgetShell from './WidgetShell.vue';
import { useWidgetLoader } from '@/composables/useWidgetLoader';
import { datePreset, reportModel } from '@/modules/reports/presentation';
const props = defineProps({ refreshKey: { type: Number, default: 0 } });
const { loading, error, data, retry } = useWidgetLoader(async () => (await api.get('/reports/performance/staff', { params: datePreset(30) })).data.data, { refreshSignal: toRef(props, 'refreshKey') });
const model = computed(() => reportModel(data.value || {}, 'staff'));
</script>
