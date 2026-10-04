<template>
  <WidgetShell title="Ready for your review" kicker="NEXT STEPS" :loading="loading && !data" :error="error" :empty="!loading && data?.length === 0" empty-message="No resolved requests to review right now." @retry="retry">
    <template #actions><RouterLink to="/tickets?status=resolved" class="text-sm text-primary hover:underline">View resolved</RouterLink></template>
    <p class="px-5 pt-4 pb-2 text-sm text-muted-foreground">Review the outcome of these requests and submit feedback when available.</p>
    <ul class="divide-y divide-border"><TicketListItem v-for="ticket in data || []" :key="ticket.id" :ticket="ticket" /></ul>
  </WidgetShell>
</template>
<script setup>
import { toRef } from 'vue';
import { RouterLink } from 'vue-router';
import api from '@/services/api';
import WidgetShell from './WidgetShell.vue';
import TicketListItem from './TicketListItem.vue';
import { useWidgetLoader } from '@/composables/useWidgetLoader';
const props = defineProps({ refreshKey: { type: Number, default: 0 } });
const { loading, error, data, retry } = useWidgetLoader(async () => (await api.get('/tickets', { params: { status: 'resolved', per_page: 5 } })).data.data || [], { refreshSignal: toRef(props, 'refreshKey') });
</script>
