<template>
  <header class="relative z-30">
    <nav
      class="mx-auto flex w-full max-w-[1600px] items-center justify-between px-6 py-6 sm:px-8 lg:px-10"
      :aria-label="t('nav.header.main')"
    >
      <RouterLink
        to="/"
        class="group inline-flex items-center gap-2.5 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-background"
        :aria-label="t('brand.name')"
      >
        <div
          class="w-8 h-8 rounded-md bg-white flex items-center justify-center shrink-0 shadow-sm shadow-primary/20 overflow-hidden transition-transform group-hover:scale-105 relative"
        >
          <img
            :src="logoLightUrl || '/logo.png'"
            alt="USM Agapay Logo"
            class="w-full h-full object-contain p-0.5"
          />
        </div>
        <div class="flex flex-col min-w-0 justify-center">
          <div
            class="text-foreground font-bold tracking-tight leading-none"
            style="font-size: 14px"
          >
            {{ siteName || t("brand.name") }}
          </div>
          <div
            class="text-muted-foreground/60 leading-normal mt-0.5 truncate"
            style="font-size: 10px"
          >
            {{ tagline || t("brand.tagline") }}
          </div>
        </div>
      </RouterLink>

      <div class="flex items-center gap-4 sm:gap-5">


        <div class="flex items-center gap-1.5 sm:gap-2">
          <slot name="controls" />
        </div>
      </div>
    </nav>
  </header>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n'
import { useSiteSettings } from "@/composables/useSiteSettings";

defineOptions({ name: 'Navigation' })

const { t } = useI18n()
const { siteName, tagline, logoLightUrl } = useSiteSettings();
</script>
