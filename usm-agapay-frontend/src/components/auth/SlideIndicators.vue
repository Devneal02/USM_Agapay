<template>
  <div class="absolute bottom-32 sm:bottom-36 xl:bottom-40 left-0 right-0 flex items-center justify-center gap-2 z-20">
    <button
      v-for="(_, index) in total"
      :key="index"
      @click="$emit('go', index)"
      :aria-label="`${t('common.goTo')} slide ${index + 1}`"
      :aria-current="current === index ? 'true' : 'false'"
      class="rounded-full transition-all duration-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/50"
      :class="current === index
        ? 'w-8 h-2 bg-white'
        : 'w-2 h-2 bg-white/40 hover:bg-white/60'"
    />
  </div>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n'
const { t } = useI18n()

defineProps({
  total: { type: Number, required: true },
  current: { type: Number, required: true }
})

defineEmits(['go'])
</script>
