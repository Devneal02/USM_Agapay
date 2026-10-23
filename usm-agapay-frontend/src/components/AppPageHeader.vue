<template>
  <header class="mt-1 sm:mt-2 mb-3 sm:mb-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3 sm:gap-4 min-w-0">
    <div class="min-w-0 flex-1">
      <p v-if="kicker && isDashboard" class="text-[10px] uppercase tracking-[0.14em] text-primary font-medium mb-0.5 sm:mb-1">
        {{ kicker }}
      </p>
      <h1 class="text-xl sm:text-2xl font-semibold text-foreground leading-tight flex flex-wrap items-center gap-2 sm:gap-3">
        <slot name="title">{{ title }}</slot>
      </h1>
      <div v-if="subtitle || $slots.subtitle" class="mt-0.5 text-xs sm:text-[13px] text-muted-foreground/90 sm:max-w-2xl leading-relaxed">
        <slot name="subtitle">{{ subtitle }}</slot>
      </div>
    </div>
    <div v-if="$slots.actions || showBack" class="page-header-actions flex flex-row flex-wrap items-center gap-2 sm:gap-3 shrink-0">
      <button
        v-if="showBack"
        type="button"
        class="btn btn-outline shrink-0 text-xs sm:text-sm px-2.5 sm:px-3 py-1.5 sm:py-2"
        @click="goBack"
      >
        <ArrowLeft :size="15" class="mr-1.5" aria-hidden="true" />
        {{ t('common.back', 'Back') }}
      </button>
      <slot name="actions" />
    </div>
  </header>
</template>

<script setup>
import { useRouter } from 'vue-router';
import { useI18n } from '@/composables/useI18n';
import { ArrowLeft } from 'lucide-vue-next';

const router = useRouter();
const { t } = useI18n();

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  kicker: { type: String, default: '' },
  isDashboard: { type: Boolean, default: false },
  showBack: { type: Boolean, default: false },
  backRoute: { type: [String, Object], default: null },
});

function goBack() {
  if (props.backRoute) {
    router.push(props.backRoute);
  } else {
    router.back();
  }
}
</script>


