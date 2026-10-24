<template>
  <div class="w-full max-w-[420px] motion-safe:animate-scale-in">
    <div v-if="$slots.tabs" class="motion-safe:animate-slide-up" style="animation-delay: 80ms">
      <slot name="tabs" />
    </div>

    <div class="mt-6 sm:mt-10 motion-safe:animate-slide-up" style="animation-delay: 140ms">
      <slot name="heading" />
    </div>

    <div class="mt-5 sm:mt-8 motion-safe:animate-slide-up" style="animation-delay: 200ms">
      <slot name="actions" />
    </div>

    <div class="mt-4 sm:mt-6 motion-safe:animate-slide-up" style="animation-delay: 260ms">
      <slot name="extra" />
    </div>
  </div>
</template>

<script setup>
defineOptions({ name: 'LoginPanel' })
</script>
