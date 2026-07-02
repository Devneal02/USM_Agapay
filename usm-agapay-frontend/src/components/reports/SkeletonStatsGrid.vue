<template>
  <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4 mb-6">
    <div v-for="n in count" :key="n" class="stat-block">
      <div class="h-3 w-20 rounded bg-muted animate-pulse motion-reduce:animate-none mb-3" />
      <div class="h-8 w-24 rounded bg-muted animate-pulse motion-reduce:animate-none mb-2" />
      <div class="h-3 w-32 rounded bg-muted animate-pulse motion-reduce:animate-none" />
    </div>
  </section>
</template>

<script setup>
defineProps({
  count: { type: Number, default: 4 },
});
</script>
