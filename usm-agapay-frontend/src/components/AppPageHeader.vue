<template>
  <header class="mt-2 mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between sm:flex-wrap min-w-0">
    <div class="min-w-0 sm:flex-1">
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
    <div v-if="$slots.actions" class="page-header-actions flex flex-wrap items-center gap-2 w-full sm:w-auto sm:shrink-0">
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

<style scoped>
@media (max-width: 639px) {
  .page-header-actions :deep(.btn) {
    width: 100%;
    min-height: 2.25rem;
  }
}
</style>
