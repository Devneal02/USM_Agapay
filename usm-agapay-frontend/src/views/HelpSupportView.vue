<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('help.kicker')"
      :title="t('help.title')"
      :subtitle="t('help.subtitle')"
    />

    <div class="w-full">
      <section class="editorial-card flex flex-col h-full motion-reduce:animate-none animate-slide-up" style="animation-delay: 0ms;">
        <header class="px-5 py-4 border-b border-border flex items-center gap-2">
          <LifeBuoy :size="16" class="text-muted-foreground" />
          <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('help.contactLabel') }}</p>
            <h3 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('help.supportTeam') }}</h3>
          </div>
        </header>
        <div class="p-6 flex-1 flex flex-col items-center justify-center text-center">
          <div class="w-16 h-16 rounded-full bg-primary/10 flex items-center justify-center mb-4">
            <Mail class="text-primary" :size="24" />
          </div>
          <h4 class="text-xl font-semibold text-foreground mb-2">{{ t('help.needDirectHelp') }}</h4>
          <p class="text-muted-foreground text-sm mb-6 max-w-sm">
            {{ t('help.supportDescription') }}
          </p>
          <a
            href="mailto:support@usm.edu.ph"
            class="inline-flex items-center gap-1.5 px-4 py-2 bg-foreground text-background rounded-full text-sm font-medium hover:opacity-90 transition-all duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-foreground focus-visible:ring-offset-2"
          >
            {{ t('help.emailSupport') }}
          </a>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { LifeBuoy, Mail } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();
</script>
