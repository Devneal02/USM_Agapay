<template>
  <div class="auth-layout relative flex min-h-[100dvh] flex-col overflow-hidden bg-background font-sans">
    <BackgroundDecor />

    <Navigation>
      <template #controls>
        <slot name="controls" />
      </template>
    </Navigation>

    <main class="relative z-10 flex flex-1 flex-col">
      <div class="grid flex-1 lg:grid-cols-[minmax(0,40fr)_minmax(0,60fr)]">
        <section class="flex items-center justify-center px-6 py-12 sm:px-10 lg:col-start-2 lg:row-start-1 lg:px-10 lg:py-16">
          <slot name="card" />
        </section>

        <div class="hidden lg:block lg:col-start-1 lg:row-start-1 lg:sticky lg:top-[10dvh] lg:h-[80dvh] lg:self-start">
          <LandingPanel class="h-full" />
        </div>
      </div>
    </main>

    <Footer />
  </div>
</template>

<script setup>
import BackgroundDecor from './BackgroundDecor.vue'
import Navigation from './Navigation.vue'
import LandingPanel from './LandingPanel.vue'
import Footer from './Footer.vue'

defineOptions({ name: 'AuthLayout' })
</script>
