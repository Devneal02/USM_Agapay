<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('help.kicker')"
      :title="t('help.title')"
      :subtitle="t('help.subtitle')"
    />

    <div class="w-full">
      <section class="flex flex-col h-full overflow-hidden rounded-lg border border-border bg-card motion-reduce:animate-none animate-slide-up" style="animation-delay: 0ms;">
        <header class="px-5 py-4 border-b border-border bg-muted/30 flex items-center gap-2">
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
            class="inline-flex items-center justify-center gap-1.5 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow hover:bg-primary/90 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring transition-colors"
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
