<template>
  <section class="bg-card border border-border rounded-lg overflow-hidden h-full flex flex-col">
    <header
      v-if="kicker || title || $slots.actions"
      class="flex flex-wrap items-end justify-between gap-3 px-4 sm:px-5 py-4 border-b border-border"
    >
      <div class="min-w-0">
        <p
          v-if="kicker"
          class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium"
        >
          {{ kicker }}
        </p>
        <h2 v-if="title" class="mt-0.5 text-lg font-semibold text-foreground break-words">
          {{ title }}
        </h2>
      </div>
      <div v-if="$slots.actions" class="flex items-center gap-2 shrink-0">
        <slot name="actions" />
      </div>
    </header>

    <!-- Skeleton while the widget's own data is still in flight. -->
    <slot name="skeleton" v-if="loading">
      <div class="p-5 space-y-3">
        <SkeletonLoader v-for="n in 3" :key="n" type="text" :lines="1" />
      </div>
    </slot>

    <template v-else>
      <div v-if="empty" class="p-8 text-center">
        <p class="text-sm text-foreground">{{ emptyMessage }}</p>
      </div>

      <slot v-else />

      <!-- Failure strip — content stays visible on failed refreshes so a
           dead endpoint never blanks an already-rendered widget. -->
      <div
        v-if="error"
        class="mx-5 mb-5 px-4 py-3 rounded-md border border-red-200 dark:border-red-500/20 bg-red-50 dark:bg-red-500/10 text-sm text-red-700 dark:text-red-300 flex items-center gap-2"
        role="alert"
      >
        <AlertCircle :size="15" class="shrink-0" />
        <span class="flex-1">{{ error }}</span>
        <button
          type="button"
          class="text-xs font-medium underline hover:no-underline shrink-0"
          @click="$emit('retry')"
        >
          {{ t('common.retry') }}
        </button>
      </div>
    </template>
  </section>
</template>

<script setup>
import { AlertCircle } from "lucide-vue-next";
import SkeletonLoader from "@/components/animations/SkeletonLoader.vue";
import { useI18n } from "@/composables/useI18n";

defineProps({
  kicker: { type: String, default: "" },
  title: { type: String, default: "" },
  loading: { type: Boolean, default: false },
  error: { type: String, default: null },
  empty: { type: Boolean, default: false },
  emptyMessage: { type: String, default: "" },
});

defineEmits(["retry"]);

const { t } = useI18n();
</script>
