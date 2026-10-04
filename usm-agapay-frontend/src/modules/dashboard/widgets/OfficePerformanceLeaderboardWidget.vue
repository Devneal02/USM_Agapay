<template>
  <WidgetShell title="Office workload" kicker="CURRENT QUEUES" :loading="loading && !data" :error="error" :empty="!loading && data?.length === 0" empty-message="No offices are available." @retry="retry">
    <template #actions><RouterLink to="/reports" class="text-sm text-primary hover:underline">Compare offices</RouterLink></template>
    <div class="p-5 space-y-4">

      <div v-for="office in ranked" :key="office.id" class="space-y-1.5">
        <div class="flex justify-between gap-3 text-sm"><span class="min-w-0 break-words font-medium">{{ office.name }}</span><strong class="shrink-0 tabular-nums">{{ office.open_tickets_count || 0 }} active</strong></div>
        <progress class="w-full h-2 accent-emerald-600" :value="office.open_tickets_count || 0" :max="maximum" :aria-label="office.name + ' active tickets'" />
        <p class="text-xs text-muted-foreground">{{ office.staff_count || 0 }} staff · {{ office.services_count || 0 }} services</p>
      </div>
    </div>
  </WidgetShell>
</template>
<script setup>
import { computed, toRef } from 'vue';
import { RouterLink } from 'vue-router';
import api from '@/services/api';
import WidgetShell from './WidgetShell.vue';
import { useWidgetLoader } from '@/composables/useWidgetLoader';
const props = defineProps({ refreshKey: { type: Number, default: 0 } });
const { loading, error, data, retry } = useWidgetLoader(async () => (await api.get('/reports/offices')).data.data || [], { refreshSignal: toRef(props, 'refreshKey') });
const ranked = computed(() => [...(data.value || [])].filter(office => office.active).sort((a, b) => b.open_tickets_count - a.open_tickets_count || a.name.localeCompare(b.name)).slice(0, 8));
const maximum = computed(() => Math.max(1, ...ranked.value.map(office => Number(office.open_tickets_count) || 0)));
</script>