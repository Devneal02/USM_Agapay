<template>
  <section role="status" aria-label="Loading reports" aria-busy="true">
    <div class="grid grid-cols-2 gap-3 mb-6" :class="count === 5 ? 'md:grid-cols-3 lg:grid-cols-5' : 'lg:grid-cols-4'">
      <div v-for="n in count" :key="n" class="panel p-5 min-w-0">
        <SkeletonLoader type="text" :lines="3" />
      </div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-5 mb-6">
      <div v-for="n in 6" :key="n" class="panel p-5">
        <SkeletonLoader type="text" :lines="1" />
        <div class="mt-5 h-[220px] rounded-lg bg-muted animate-pulse motion-reduce:animate-none" aria-hidden="true" />
      </div>
    </div>
  </section>
</template>

<script setup>
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
defineProps({
  count: { type: Number, default: 4 },
});
</script>
