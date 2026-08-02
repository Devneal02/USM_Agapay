<template>
  <header class="relative z-30">
    <nav
      class="mx-auto flex w-full max-w-[1600px] items-center justify-between px-6 py-6 sm:px-8 lg:px-10"
      :aria-label="t('nav.header.main')"
    >
      <RouterLink
        to="/"
        class="group inline-flex items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-background"
        :aria-label="t('brand.name')"
      >
        <span
          class="relative flex h-10 w-10 items-center justify-center overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-border dark:bg-card"
        >
          <img
            src="/logo.png"
            alt=""
            class="h-7 w-7 object-contain"
          />
        </span>
        <span class="flex flex-col leading-none">
          <span class="text-[15px] font-semibold tracking-tight text-foreground">
            {{ t('brand.name') }}
          </span>
          <span class="mt-1 text-[7px] font-medium uppercase tracking-[0.18em] text-muted-foreground sm:text-[8px]">
            {{ t('brand.tagline') }}
          </span>
        </span>
      </RouterLink>

      <div class="flex items-center gap-4 sm:gap-5">
        <RouterLink
          to="/about-public"
          class="rounded-sm px-2 py-1 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
        >
          {{ t('nav.items.about') }}
        </RouterLink>

        <div class="flex items-center gap-1.5 sm:gap-2">
          <slot name="controls" />
        </div>
      </div>
    </nav>
  </header>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n'

defineOptions({ name: 'Navigation' })

const { t } = useI18n()
</script>
