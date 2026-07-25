<template>
  <div class="absolute inset-x-0 top-1/2 -translate-y-1/2 flex items-center justify-between px-3 z-20 pointer-events-none">
    <button
      @click="$emit('prev')"
      :aria-label="t('common.previous')"
      class="pointer-events-auto w-10 h-10 flex items-center justify-center rounded-full bg-black/30 backdrop-blur-sm text-white/70
             hover:bg-white/20 hover:text-white hover:scale-105 active:scale-95
             transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/50"
    >
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="15 18 9 12 15 6"/>
      </svg>
    </button>
    <button
      @click="$emit('next')"
      :aria-label="t('common.next')"
      class="pointer-events-auto w-10 h-10 flex items-center justify-center rounded-full bg-black/30 backdrop-blur-sm text-white/70
             hover:bg-white/20 hover:text-white hover:scale-105 active:scale-95
             transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/50"
    >
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="9 18 15 12 9 6"/>
      </svg>
    </button>
  </div>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n'
const { t } = useI18n()

defineEmits(['prev', 'next'])
</script>
