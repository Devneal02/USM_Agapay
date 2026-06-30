<template>
  <section class="metric-card">
    <div class="metric-card-header">
      <span class="metric-card-label">{{ label }}</span>
      <span v-if="$slots.icon" :class="['metric-card-icon', toneClass]">
        <slot name="icon" />
      </span>
    </div>
    <div class="metric-card-value tabular-nums">{{ value }}</div>
    <p v-if="meta" class="metric-card-meta text-pretty">{{ meta }}</p>
  </section>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    meta: { type: String, default: '' },
    tone: { type: String, default: 'slate' },
});

const toneClass = computed(() => ({
    emerald: 'metric-card-icon-emerald',
    amber: 'metric-card-icon-amber',
    red: 'metric-card-icon-red',
    blue: 'metric-card-icon-blue',
}[props.tone] ?? 'metric-card-icon-slate'));
</script>
