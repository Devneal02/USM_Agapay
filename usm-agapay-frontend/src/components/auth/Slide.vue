<template>
  <div
    class="absolute inset-0 transition-opacity duration-700 ease-out"
    :class="active ? 'opacity-100' : 'opacity-0'"
  >
    <img
      :src="slide.image"
      :alt="slide.heading"
      loading="lazy"
      class="absolute inset-0 w-full h-full object-cover"
    />
    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/30 to-black/10" />
    <div
      class="absolute bottom-0 left-0 right-0 p-8 sm:p-10 xl:p-14 transition-all duration-700 ease-out"
      :class="active ? 'translate-y-0 opacity-100' : 'translate-y-6 opacity-0'"
    >
      <p class="text-xs sm:text-sm font-semibold uppercase tracking-[0.15em] text-white/60 mb-3">
        {{ slide.kicker }}
      </p>
      <h2 class="text-xl sm:text-2xl xl:text-3xl font-bold text-white leading-tight max-w-lg">
        {{ slide.heading }}
      </h2>
      <p class="mt-3 text-sm sm:text-base text-white/80 leading-relaxed max-w-md">
        {{ slide.description }}
      </p>
    </div>
  </div>
</template>

<script setup>
defineProps({
  slide: { type: Object, required: true },
  active: { type: Boolean, default: false }
})
</script>
