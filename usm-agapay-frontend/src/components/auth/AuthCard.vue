<template>
  <div
    class="w-full rounded-2xl bg-card border border-border pt-10 sm:pt-12 px-6 sm:px-8 pb-6 sm:pb-8
           shadow-lg shadow-black/[0.03] lg:shadow-none lg:border-none lg:bg-transparent lg:p-0
           motion-safe:animate-scale-in"
    style="animation-delay: 150ms"
  >
    <div class="motion-safe:animate-slide-up" style="animation-delay: 250ms">
      <slot name="tabs" />
    </div>
    <div class="mt-8 motion-safe:animate-slide-up" style="animation-delay: 350ms">
      <slot name="heading" />
    </div>
    <div class="mt-6 motion-safe:animate-slide-up" style="animation-delay: 450ms">
      <slot name="actions" />
    </div>
    <div class="mt-6 motion-safe:animate-slide-up" style="animation-delay: 550ms">
      <slot name="extra" />
    </div>
  </div>
</template>
