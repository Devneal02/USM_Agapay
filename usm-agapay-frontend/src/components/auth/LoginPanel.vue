<template>
  <div
    class="w-full max-w-[460px] rounded-3xl border border-border bg-card px-6 py-8 shadow-[0_1px_2px_rgba(15,23,42,0.04),0_16px_48px_-16px_rgba(15,23,42,0.14)] sm:px-11 sm:py-11 motion-safe:animate-scale-in"
  >
    <div v-if="$slots.tabs" class="motion-safe:animate-slide-up" style="animation-delay: 80ms">
      <slot name="tabs" />
    </div>

    <div class="mt-10 motion-safe:animate-slide-up" style="animation-delay: 140ms">
      <slot name="heading" />
    </div>

    <div class="mt-8 motion-safe:animate-slide-up" style="animation-delay: 200ms">
      <slot name="actions" />
    </div>

    <div class="mt-6 motion-safe:animate-slide-up" style="animation-delay: 260ms">
      <slot name="extra" />
    </div>
  </div>
</template>

<script setup>
defineOptions({ name: 'LoginPanel' })
</script>
