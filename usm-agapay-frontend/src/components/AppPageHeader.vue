<!--
  AppPageHeader Component
  Standardized top-level header for application pages.
  Aligns title, kicker, subtitle on the left, and actions/back buttons on the right horizontally aligned with the main header.
-->
<template>
  <header class="mt-1 sm:mt-2 mb-3 sm:mb-4 min-w-0">
    <div class="flex items-start justify-between gap-2.5 sm:gap-4 min-w-0">
      <div class="min-w-0 flex-1">
        <h1
          class="text-xl sm:text-2xl font-semibold text-foreground leading-tight flex flex-wrap items-center gap-2 sm:gap-3"
        >
          <slot name="title">{{ title }}</slot>
        </h1>
        <div
          v-if="subtitle || $slots.subtitle"
          class="mt-0.5 text-xs sm:text-[13px] text-muted-foreground/90 sm:max-w-2xl leading-relaxed"
        >
          <slot name="subtitle">{{ subtitle }}</slot>
        </div>
      </div>
      <div
        v-if="$slots.actions || showBack"
        class="page-header-actions flex items-center justify-end gap-1.5 sm:gap-2.5 shrink-0 pt-0.5"
      >
        <button
          v-if="showBack"
          type="button"
          class="btn btn-outline shrink-0 text-xs sm:text-sm px-2 sm:px-2.5 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
          :aria-label="t('common.back', 'Back')"
          :title="t('common.back', 'Back')"
          @click="goBack"
        >
          <ArrowLeft :size="14" class="sm:mr-1.5" aria-hidden="true" />
          <span class="hidden sm:inline">{{ t("common.back", "Back") }}</span>
        </button>
        <slot name="actions" />
      </div>
    </div>
  </header>
</template>

<script setup>
import { useRouter } from "vue-router";
import { useI18n } from "@/composables/useI18n";
import { ArrowLeft } from "lucide-vue-next";

const router = useRouter();
const { t } = useI18n();

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: "" },
  kicker: { type: String, default: "" },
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
