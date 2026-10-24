<template>
  <div
    :class="[
      'bg-card border border-border rounded-xl p-3 sm:p-4 flex flex-col gap-2.5 sm:gap-3 min-w-0',
      'transition-all duration-150 ease-out transform-gpu',
      'animate-scale-in',
      interactive ? 'hover:scale-[1.02] hover:shadow-md active:scale-[0.98] cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary' : '',
      'motion-reduce:animate-none motion-reduce:hover:scale-100 motion-reduce:transition-none',
    ]"
  >
    <div class="flex items-start justify-between">
      <div class="text-muted-foreground text-xs sm:text-sm font-medium">{{ label }}</div>
      <div v-if="$slots.icon || icon" :class="['w-7 h-7 sm:w-8 sm:h-8 rounded-lg flex items-center justify-center', iconBgClass]">
        <slot name="icon">
          <component :is="icon" v-if="icon" />
        </slot>
      </div>
    </div>
    <div>
      <div class="text-foreground font-semibold break-words tabular-nums text-xl sm:text-2xl leading-tight">{{ value }}</div>
      <div v-if="sublabel" class="text-muted-foreground text-[11px] sm:text-xs mt-0.5">{{ sublabel }}</div>
    </div>
    <div v-if="change !== undefined" class="flex items-center gap-1">
      <TrendingUp v-if="isPositive" size="12" class="text-emerald-600" />
      <TrendingDown v-else-if="isNegative" size="12" class="text-red-500" />
      <Minus v-else size="12" class="text-muted-foreground" />

      <span :class="['text-[11px] sm:text-xs font-medium', isPositive ? 'text-emerald-600' : isNegative ? 'text-red-500' : 'text-muted-foreground']">
        {{ isPositive ? '+' : '' }}{{ change }}%
      </span>
      <span v-if="changeLabel" class="text-[11px] sm:text-xs text-muted-foreground">{{ changeLabel }}</span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { TrendingUp, TrendingDown, Minus } from 'lucide-vue-next';

const props = defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], required: true },
  change: { type: Number, default: undefined },
  changeLabel: { type: String, default: '' },
  icon: { type: [Object, Function], default: null },
  accent: {
    type: String,
    default: 'emerald',
    validator: (v) => ['emerald', 'blue', 'amber', 'red', 'purple'].includes(v)
  },
  sublabel: { type: String, default: '' },
  // When true, the card responds to hover with a subtle scale-up + shadow.
  // Use this for cards that wrap a clickable surface (RouterLink / @click).
  interactive: { type: Boolean, default: false },
});

const accentMap = {
  emerald: "bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-500",
  blue: "bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-400",
  amber: "bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-500",
  red: "bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-400",
  purple: "bg-purple-50 dark:bg-purple-500/10 text-purple-700 dark:text-purple-400",
};

const iconBgClass = computed(() => accentMap[props.accent]);
const isPositive = computed(() => props.change !== undefined && props.change > 0);
const isNegative = computed(() => props.change !== undefined && props.change < 0);
</script>
