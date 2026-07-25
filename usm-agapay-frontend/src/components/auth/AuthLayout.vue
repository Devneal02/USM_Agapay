<template>
  <div class="auth-layout min-h-screen bg-background flex font-sans">
    <slot name="slideshow" />
    <main
      class="w-full lg:w-[40%] flex flex-col p-6 sm:p-8 relative min-h-screen overflow-hidden"
      style="background: var(--color-card)"
    >
      <div
        v-if="mobileBg"
        class="absolute inset-0 lg:hidden"
        aria-hidden="true"
      >
        <img
          :src="mobileBg"
          alt=""
          class="w-full h-full object-cover opacity-15"
        />
      </div>
      <div
        class="absolute top-4 right-4 sm:top-6 sm:right-6 flex items-center gap-2 z-10"
        style="animation-delay: 100ms"
      >
        <slot name="controls" />
      </div>
      <div class="relative z-[1] flex-1 flex flex-col items-center justify-center w-full max-w-[460px] mx-auto">
        <slot name="card" />
      </div>
      <div class="relative z-[1] flex flex-col items-center gap-3 pt-6 mt-auto">
        <slot name="footer" />
      </div>
    </main>
  </div>
</template>

<script setup>
defineProps({
  mobileBg: { type: String, default: '' }
})
</script>
