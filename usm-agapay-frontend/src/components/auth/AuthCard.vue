<template>
  <div
    class="w-full rounded-2xl bg-card border border-border pt-10 sm:pt-12 px-6 sm:px-8 pb-6 sm:pb-8
           shadow-lg shadow-black/[0.03] lg:shadow-none lg:border-none lg:bg-transparent lg:p-0
           motion-safe:animate-scale-in"
    style="animation-delay: 150ms"
  >
    <div class="flex flex-col items-center text-center mb-10">
      <div
        class="w-14 h-14 rounded-xl bg-white flex items-center justify-center overflow-hidden shadow-sm border border-border mb-4"
      >
        <img
          src="/logo.png"
          alt="USM Agapay"
          class="w-full h-full object-contain p-1.5"
        />
      </div>
      <slot name="brand" />
    </div>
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
