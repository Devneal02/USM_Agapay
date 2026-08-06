<template>
  <div class="relative flex min-h-[100dvh] flex-col overflow-hidden bg-background font-sans">
    <Navigation>
      <template #controls>
        <RouterLink
          to="/login"
          class="inline-flex items-center rounded-lg border border-border bg-card px-3.5 py-1.5 text-sm font-semibold text-foreground transition-colors hover:border-primary/40 hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
        >
          {{ t('login.tabLogin') }}
        </RouterLink>
      </template>
    </Navigation>

    <main class="relative z-10 flex-1 px-4 sm:px-6 lg:px-10">
      <AboutView />
    </main>

    <Footer />
  </div>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n'

import Navigation from '@/components/auth/Navigation.vue'
import Footer from '@/components/auth/Footer.vue'
import AboutView from '@/views/AboutView.vue'

defineOptions({ name: 'PublicAboutView' })

const { t } = useI18n()
</script>
