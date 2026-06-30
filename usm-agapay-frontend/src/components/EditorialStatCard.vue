<template>
  <div
    :style="{ animationDelay: animationDelay, '--accent-color': accent }"
    class="stat-block motion-reduce:[animation:none!important] animate-slide-up"
  >
    <div class="flex items-start justify-between gap-2">
      <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
        {{ label }}
      </p>
      <component
        :is="icon"
        v-if="icon"
        :size="14"
        :style="{ color: accent }"
        aria-hidden="true"
      />
    </div>
    <p class="mt-3 font-mono-tabular text-3xl md:text-4xl font-medium text-foreground leading-none">
      {{ value }}
    </p>
    <p v-if="caption" class="mt-2 text-xs text-muted-foreground">
      {{ caption }}
    </p>
  </div>
</template>

<script setup>
defineProps({
  label:    { type: String, required: true },
  value:    { type: [String, Number], required: true },
  caption:  { type: String, default: '' },
  icon:     { type: [Object, Function], default: null },
  accent:   { type: String, default: 'var(--color-primary)' },
  animationDelay: { type: String, default: '0ms' },
});
</script>
