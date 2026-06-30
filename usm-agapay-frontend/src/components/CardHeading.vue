<template>
  <component :is="tag" :class="['font-semibold text-foreground', sizeClass]">
    <slot />
  </component>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  tag: { type: String, default: 'h2' },
  size: { type: String, default: 'lg' },
});

const sizeClass = computed(() => ({
  sm: 'text-sm',
  base: 'text-base',
  lg: 'text-lg',
  xl: 'text-xl',
  '2xl': 'text-2xl',
  '3xl': 'text-3xl',
  '4xl': 'text-4xl',
}[props.size]));
</script>
