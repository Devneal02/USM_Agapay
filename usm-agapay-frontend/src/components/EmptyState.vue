<template>
  <div :class="['empty-state', variant === 'editorial' ? 'empty-state-editorial' : '']">
    <div v-if="$slots.icon" :class="['empty-state-icon', variant === 'editorial' ? 'empty-state-icon-editorial' : '']" aria-hidden="true">
      <slot name="icon" />
    </div>
    <h2 :class="['empty-state-title', variant === 'editorial' ? 'font-medium' : '', 'text-balance']">
      {{ title }}
    </h2>
    <p :class="['empty-state-copy', variant === 'editorial' ? 'empty-state-copy-editorial' : '', 'text-pretty']">
      {{ description }}
    </p>
    <button
      v-if="actionLabel"
      type="button"
      class="btn btn-primary transition-transform duration-150 hover:scale-105 active:scale-95 transform-gpu focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
      @click="$emit('action')"
    >
      {{ actionLabel }}
    </button>
  </div>
</template>

<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, required: true },
    actionLabel: { type: String, default: '' },
    variant: { type: String, default: 'default', validator: (v) => ['default', 'editorial'].includes(v) },
});

defineEmits(['action']);
</script>

<style scoped>
/* Editorial variant — serif title, larger, calmer.
   Keeps the .empty-state shell so existing layout still works. */
.empty-state-editorial {
    min-height: 18rem;
    padding: 2.5rem 2rem;
    gap: 0.75rem;
}
.empty-state-icon-editorial {
    width: 3rem;
    height: 3rem;
    background: var(--color-muted);
    color: var(--color-foreground);
}
.empty-state-copy-editorial {
    max-width: 32rem;
}
</style>
