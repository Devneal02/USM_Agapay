<template>
  <component
    :is="tag"
    :class="[baseClass, fontClass, toneClass, spacingClass]"
  >
    <slot />
  </component>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  tag: { type: String, default: 'p' },
  tone: { type: String, default: 'muted' },
  mb: { type: String, default: '3' },
  font: { type: String, default: 'serif' },
});

// 11px (not text-xs/12px) is intentional: the 0.14em tracking and uppercase
// treatment were tuned at this size. Bumping to 12px requires re-tuning kerning.
const baseClass = 'text-[11px] tracking-[0.14em] uppercase';

const fontClass = computed(() => ({
  'serif': '',
  'mono-tabular': 'font-mono-tabular',
  'mono': 'font-mono',
}[props.font]));

const toneClass = computed(() => ({
  muted: 'text-muted-foreground',
  default: 'text-foreground',
  primary: 'text-primary',
}[props.tone]));

const spacingClass = computed(() => ({
  '0': 'mb-0',
  '1': 'mb-1',
  '2': 'mb-2',
  '3': 'mb-3',
  '4': 'mb-4',
}[props.mb]));
</script>
