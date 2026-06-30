<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('help.kicker')"
      :title="t('help.title')"
      :subtitle="t('help.subtitle')"
    />

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-5">
      <!-- Contact Support -->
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

      <!-- FAQs -->
      <section class="editorial-card flex flex-col h-full motion-reduce:animate-none animate-slide-up" style="animation-delay: 80ms;">
        <header class="px-5 py-4 border-b border-border flex items-center gap-2">
          <BookOpen :size="16" class="text-muted-foreground" />
          <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ t('help.faqLabel') }}</p>
            <h3 class="mt-0.5 text-lg font-semibold text-foreground">{{ t('help.faqTitle') }}</h3>
          </div>
        </header>
        <div class="p-6 flex-1">
          <div class="border border-border rounded-lg overflow-hidden divide-y divide-border">
            <div
              v-for="(faq, i) in faqs"
              :key="faq.id"
              class="bg-card"
            >
              <button
                type="button"
                class="w-full flex items-center justify-between gap-3 px-4 py-3 text-left transition-colors duration-200 ease-out motion-reduce:transition-none hover:bg-muted focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary/40"
                :aria-expanded="openFaqId === faq.id"
                :aria-controls="`faq-panel-${faq.id}`"
                @click="toggleFaq(faq.id)"
              >
                <h4 class="text-[15px] font-medium text-foreground">{{ t(faq.questionKey) }}</h4>
                <ChevronDown
                  :size="16"
                  :class="[
                    'text-muted-foreground shrink-0 transition-transform duration-300 ease-out motion-reduce:transition-none',
                    openFaqId === faq.id ? 'rotate-180 text-primary' : 'rotate-0',
                  ]"
                />
              </button>
              <Transition
                enter-active-class="transition-all duration-300 ease-out motion-reduce:transition-none overflow-hidden"
                enter-from-class="opacity-0 max-h-0"
                enter-to-class="opacity-100 max-h-40"
                leave-active-class="transition-all duration-200 ease-in motion-reduce:transition-none overflow-hidden"
                leave-from-class="opacity-100 max-h-40"
                leave-to-class="opacity-0 max-h-0"
              >
                <p
                  v-show="openFaqId === faq.id"
                  :id="`faq-panel-${faq.id}`"
                  class="px-4 pb-3 text-sm text-muted-foreground leading-relaxed"
                >
                  {{ t(faq.answerKey) }}
                </p>
              </Transition>
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { LifeBuoy, Mail, BookOpen, ChevronDown } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();

const faqs = [
  {
    id: 'track-ticket',
    questionKey: 'help.faqs.trackTicket.question',
    answerKey: 'help.faqs.trackTicket.answer',
  },
  {
    id: 'transferred-ticket',
    questionKey: 'help.faqs.transferredTicket.question',
    answerKey: 'help.faqs.transferredTicket.answer',
  },
  {
    id: 'reopen-ticket',
    questionKey: 'help.faqs.reopenTicket.question',
    answerKey: 'help.faqs.reopenTicket.answer',
  },
];

const openFaqId = ref('track-ticket');

const toggleFaq = (id) => {
  openFaqId.value = openFaqId.value === id ? null : id;
};
</script>
