<template>
  <DataTable
    :columns="columns"
    :rows="rows"
    :row-key="(r) => r.office_id || r.officeId"
    :loading="loading"
    :empty-message="t('performance.empty.officeRankings')"
    :page-size="pageSize"
    search
    :search-placeholder="t('performance.filters.searchOffice')"
    use-mobile-cards
  >
    <template #rank="{ row, value }">
      <div class="flex items-center gap-2">
        <span
          v-if="value <= 3"
          :class="[
            'w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold text-white',
            value === 1 ? 'bg-yellow-400' : value === 2 ? 'bg-gray-400' : 'bg-amber-700'
          ]"
        >{{ value }}</span>
        <span v-else class="text-muted-foreground font-mono-tabular">{{ value }}</span>
      </div>
    </template>
    <template #completion_rate="{ value }">
      <div class="flex items-center gap-2">
        <div class="flex-1 h-1.5 rounded-full bg-muted overflow-hidden max-w-[4rem]">
          <div class="h-full rounded-full bg-primary" :style="{ width: `${Math.min(value ?? 0, 100)}%` }" />
        </div>
        <span class="font-mono-tabular text-xs">{{ value ?? 0 }}%</span>
      </div>
    </template>
  </DataTable>
</template>

<script setup>
import { computed } from 'vue';
import DataTable from '@/components/DataTable.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
  rows: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  pageSize: { type: Number, default: 10 },
});

const { t } = useI18n();

const columns = computed(() => [
  { key: 'rank', header: '#', sortable: false, width: 48 },
  { key: 'office_name', header: 'Office', sortable: true },
  { key: 'total_tickets', header: 'Total Tickets', sortable: true, align: 'right' },
  { key: 'completion_rate', header: 'Completion Rate', sortable: true },
  { key: 'average_resolution_time_hours', header: 'Avg Res. Time (h)', sortable: true, align: 'right' },
  { key: 'average_response_time_hours', header: 'Avg Resp. Time (h)', sortable: true, align: 'right' },
  { key: 'satisfaction_rating', header: 'Satisfaction', sortable: true, align: 'right' },
  { key: 'pending_tickets', header: 'Pending', sortable: true, align: 'right' },
]);
</script>
