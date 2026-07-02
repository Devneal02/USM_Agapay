<template>
  <div
    class="rounded-lg bg-muted animate-pulse motion-reduce:animate-none flex items-center justify-center"
    :style="{ height: height + 'px' }"
    aria-hidden="true"
  >
    <BarChart3 :size="24" class="text-muted-foreground/30" />
  </div>
</template>

<script setup>
import { BarChart3 } from 'lucide-vue-next';

defineProps({
  height: { type: Number, default: 250 },
});
</script>
