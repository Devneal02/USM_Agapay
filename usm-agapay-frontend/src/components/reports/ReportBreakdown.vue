<template>
  <section class="panel min-w-0">
    <div class="panel-header"><div><h2 class="panel-title">{{ title }}</h2><p v-if="description" class="text-sm text-muted-foreground mt-1">{{ description }}</p></div></div>
    <div class="panel-body">
      <p v-if="!rows.length" class="text-sm text-muted-foreground py-5">No records for this selection.</p>
      <ul v-else class="space-y-4">
        <li v-for="(row, index) in visible" :key="`${row.label}-${index}`">
          <div class="flex justify-between gap-4 text-sm mb-1.5"><span class="min-w-0 break-words">{{ row.label }}</span><strong class="tabular-nums shrink-0">{{ count(row.count) }}</strong></div>
          <div class="h-2 rounded-full bg-muted overflow-hidden" aria-hidden="true"><div class="h-full rounded-full bg-primary" :style="{ width: `${Math.min(100, row.count / maximum * 100)}%` }" /></div>
        </li>
      </ul>
      <button v-if="rows.length > 8" type="button" class="btn btn-ghost mt-4" :aria-expanded="expanded" @click="expanded = !expanded">{{ expanded ? 'Show fewer' : `Show all ${rows.length}` }}</button>
    </div>
  </section>
</template>
<script setup>
import { computed, ref } from 'vue';
import { count } from '@/modules/reports/presentation';
const props = defineProps({ title: String, description: String, rows: { type: Array, default: () => [] } });
const expanded = ref(false);
const maximum = computed(() => Math.max(1, ...props.rows.map(row => row.count)));
const visible = computed(() => expanded.value ? props.rows : props.rows.slice(0, 8));
</script>
