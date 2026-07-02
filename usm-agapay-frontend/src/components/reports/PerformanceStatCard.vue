<template>
  <div class="stat-card group" :style="{ '--accent-color': accent }">
    <div class="flex items-start justify-between gap-2">
      <p class="text-[11px] uppercase tracking-[0.12em] text-muted-foreground font-semibold">
        {{ label }}
      </p>
      <component :is="icon" v-if="icon" :size="16" class="stat-icon shrink-0" :style="{ color: accent }" aria-hidden="true" />
    </div>
    <p class="mt-2 font-mono-tabular text-2xl md:text-[1.75rem] font-bold text-foreground leading-none tracking-tight">
      {{ formattedValue }}
    </p>
    <p v-if="sublabel" class="mt-1.5 text-xs text-muted-foreground">
      {{ sublabel }}
    </p>
    <div v-if="trend !== undefined && trend !== null" class="flex items-center gap-1 mt-2">
      <TrendingUp v-if="trend > 0" :size="12" class="text-emerald-600" />
      <TrendingDown v-else-if="trend < 0" :size="12" class="text-red-500" />
      <Minus v-else :size="12" class="text-muted-foreground" />
      <span :class="['text-xs font-medium', trend > 0 ? 'text-emerald-600' : trend < 0 ? 'text-red-500' : 'text-muted-foreground']">
        {{ trend > 0 ? '+' : '' }}{{ trend }}%
      </span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { TrendingUp, TrendingDown, Minus } from 'lucide-vue-next';

const props = defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], required: true },
  sublabel: { type: String, default: '' },
  icon: { type: [Object, Function], default: null },
  accent: { type: String, default: 'var(--color-primary)' },
  trend: { type: Number, default: undefined },
  format: { type: String, default: '' },
});

const formattedValue = computed(() => {
  if (props.format === 'hours') {
    const h = Math.floor(Number(props.value));
    const m = Math.round((Number(props.value) - h) * 60);
    return `${h}h ${m}m`;
  }
  if (props.format === 'percentage') {
    return `${props.value}%`;
  }
  if (props.format === 'rating') {
    return `${props.value} / 5`;
  }
  return props.value;
});
</script>

<style scoped>
.stat-card {
  position: relative;
  padding: 1.25rem;
  background: var(--color-card);
  border: 1px solid var(--color-border);
  border-radius: 0.75rem;
  box-shadow: 0 1px 3px 0 rgb(15 23 42 / 0.04), 0 1px 2px -1px rgb(15 23 42 / 0.03);
  transition: box-shadow 0.2s, transform 0.2s;
  overflow: hidden;
}
.stat-card::before {
  content: '';
  position: absolute;
  inset: 0;
  left: 0;
  width: 3px;
  background: var(--accent-color);
  border-radius: 0.75rem 0 0 0.75rem;
}
.stat-card:hover {
  box-shadow: 0 4px 12px 0 rgb(15 23 42 / 0.08);
  transform: translateY(-1px);
}
.stat-icon {
  transition: transform 0.2s;
}
.stat-card:hover .stat-icon {
  transform: scale(1.1);
}
</style>
