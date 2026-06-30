<template>
  <header class="relative grain overflow-hidden rounded-2xl border border-border bg-card px-6 py-7 md:px-8 md:py-9 mb-6">
    <div class="relative z-10 flex items-start justify-between flex-wrap gap-4">
      <div class="min-w-0">
        <p v-if="kicker" class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
          {{ kicker }}
        </p>
        <h1 class="mt-1 text-2xl md:text-3xl font-semibold text-foreground tracking-tight">
          {{ title }}
        </h1>
        <p v-if="subtitle" class="mt-2 max-w-xl text-sm text-muted-foreground leading-relaxed text-pretty">
          {{ subtitle }}
        </p>
      </div>
      <div v-if="$slots.actions" class="flex items-center gap-2 flex-wrap">
        <slot name="actions" />
      </div>
    </div>
    <div
      class="absolute -right-12 -bottom-12 w-48 h-48 rounded-full opacity-[0.04] pointer-events-none"
      style="background: radial-gradient(circle, var(--color-primary) 0%, transparent 70%);"
      aria-hidden="true"
    />
  </header>
</template>

<script setup>
defineProps({
  kicker:  { type: String, default: '' },
  title:   { type: String, required: true },
  subtitle:{ type: String, default: '' },
});
</script>
