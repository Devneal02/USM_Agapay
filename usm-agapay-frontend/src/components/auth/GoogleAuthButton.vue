<template>
  <button
    @click="$emit('click')"
    :disabled="disabled || loading"
    :aria-busy="loading"
    class="group relative inline-flex w-full items-center justify-center gap-3 rounded-xl border border-border bg-input-background px-5 py-3.5 text-foreground
           dark:border-white/15 dark:bg-[#334155] dark:shadow-[0_1px_3px_rgba(0,0,0,0.4)] shadow-[0_1px_2px_rgba(15,23,42,0.06)]
           transition-all duration-200 ease-out
           hover:border-primary/30 hover:shadow-[0_8px_24px_-12px_rgba(27,94,32,0.4)] hover:-translate-y-0.5
           active:translate-y-0 active:scale-[0.99]
           focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-card
           disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-y-0 disabled:hover:shadow-none
           motion-reduce:transform-none motion-reduce:hover:shadow-none"
  >
    <span class="flex items-center justify-center" aria-hidden="true">
      <svg v-if="!loading" width="20" height="20" viewBox="0 0 24 24" class="shrink-0">
        <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
        <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z"/>
        <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 000 10.76l3.98-3.09z"/>
        <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
      </svg>
      <svg v-else class="w-5 h-5 motion-safe:animate-spin text-primary dark:text-primary-300" viewBox="0 0 24 24" fill="none">
        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity="0.25"/>
        <path d="M12 2a10 10 0 019.95 9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
      </svg>
    </span>
    <span class="text-sm font-semibold">
      {{ loading ? t('login.redirecting') : label }}
    </span>
  </button>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n'
const { t } = useI18n()

defineProps({
  loading: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  label: { type: String, required: true }
})

defineEmits(['click'])
</script>
