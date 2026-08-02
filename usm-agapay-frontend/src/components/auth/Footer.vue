<template>
  <footer class="relative z-10 w-full pb-8 pt-2">
    <div class="mx-auto flex w-full max-w-6xl flex-col items-center gap-2.5 px-6 sm:px-8 lg:px-10">
      <p class="tabular-nums text-[11px] text-muted-foreground/70">
        {{ t('login.copyright', { year: new Date().getFullYear() }) }}
      </p>
    </div>
  </footer>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n'

defineOptions({ name: 'Footer' })

const { t } = useI18n()
</script>
