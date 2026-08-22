<template>
  <header class="mt-2 mb-4 flex flex-col sm:flex-row items-start sm:justify-between gap-5 sm:gap-3 min-w-0">
    <div class="min-w-0 flex-1">
      <p v-if="kicker && isDashboard" class="text-[10px] uppercase tracking-[0.14em] text-primary font-medium mb-1">
        {{ kicker }}
      </p>
      <h1 class="text-2xl font-semibold text-foreground leading-tight text-balance flex flex-wrap items-center gap-3">
        <slot name="title">{{ title }}</slot>
      </h1>
      <div v-if="subtitle || $slots.subtitle" class="mt-0.5 text-[13px] text-muted-foreground/90 max-w-2xl leading-relaxed text-balance">
        <slot name="subtitle">{{ subtitle }}</slot>
      </div>
    </div>
    <div v-if="$slots.actions" class="page-header-actions flex flex-row flex-nowrap items-center gap-3 shrink-0">
      <slot name="actions" />
    </div>
  </header>
</template>

<script setup>
defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  kicker: { type: String, default: '' },
  isDashboard: { type: Boolean, default: false },
});
</script>


