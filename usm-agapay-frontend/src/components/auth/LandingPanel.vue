<template>
  <section
    class="relative hidden min-h-[60dvh] flex-col justify-center px-6 py-14 sm:px-10 lg:flex lg:min-h-full lg:px-16 xl:px-20"
  >

    <div class="relative z-10 mx-auto w-full max-w-xl">
      <!-- Branding header -->
      <div class="flex items-center gap-3 mb-8 sm:mb-10 motion-safe:animate-slide-up" style="animation-delay: 60ms">
        <span
          class="relative flex h-10 w-10 items-center justify-center overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-border dark:bg-card shrink-0"
        >
          <img
            src="/logo.png"
            alt=""
            class="h-7 w-7 object-contain"
          />
        </span>
        <span class="flex flex-col leading-none min-w-0">
          <span class="text-base font-semibold tracking-tight text-foreground truncate">
            {{ t('brand.name') }}
          </span>
          <span class="mt-1 text-[8px] font-medium uppercase tracking-[0.18em] text-muted-foreground truncate">
            {{ t('brand.tagline') }}
          </span>
        </span>
      </div>

      <h1
        class="motion-safe:animate-slide-up text-4xl font-bold leading-[1.05] tracking-[-0.04em] text-foreground sm:text-5xl xl:text-[3.4rem]"
        style="animation-delay: 120ms"
      >
        {{ t('login.hero.title') }}<br />
        <span
          class="text-primary"
        >
          {{ t('login.hero.titleAccent') }}
        </span>
      </h1>

      <p
        class="motion-safe:animate-slide-up mt-6 max-w-[500px] text-sm leading-relaxed text-muted-foreground sm:text-base"
        style="animation-delay: 180ms"
      >
        {{ t('login.hero.description') }}
      </p>

      <ul class="motion-safe:animate-slide-up mt-12 max-w-[500px]" style="animation-delay: 240ms">
        <li
          v-for="(item, index) in highlights"
          :key="index"
          class="flex items-center gap-3 border-t border-border/70 py-3.5 last:border-b"
        >
          <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true" />
          <span class="text-sm text-muted-foreground">{{ item }}</span>
        </li>
      </ul>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import { useI18n } from '@/composables/useI18n'

defineOptions({ name: 'LandingPanel' })

const { t } = useI18n()

const highlights = computed(() => [0, 1, 2, 3].map((i) => t(`login.highlights.${i}`)))
</script>
