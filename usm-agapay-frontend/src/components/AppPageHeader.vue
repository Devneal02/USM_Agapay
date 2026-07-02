<template>
  <header class="mb-5 sm:mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between sm:flex-wrap min-w-0">
    <div class="min-w-0 sm:flex-1">
      <p v-if="kicker" class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">
        {{ kicker }}
      </p>
      <h1 class="mt-1 text-[1.625rem] md:text-[1.875rem] font-bold text-foreground leading-tight text-balance tracking-tight">
        {{ title }}
      </h1>
      <p v-if="subtitle" class="mt-1.5 text-sm text-muted-foreground max-w-2xl text-pretty leading-relaxed">
        {{ subtitle }}
      </p>
    </div>
    <div v-if="$slots.actions" class="page-header-actions flex flex-wrap items-center gap-2 w-full sm:w-auto sm:shrink-0">
      <slot name="actions" />
    </div>
  </header>
</template>

<script setup>
defineProps({
  kicker: { type: String, default: '' },
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
});
</script>

<style scoped>
@media (max-width: 639px) {
  .page-header-actions :deep(.btn) {
    width: 100%;
    min-height: 2.75rem;
  }
}
</style>
