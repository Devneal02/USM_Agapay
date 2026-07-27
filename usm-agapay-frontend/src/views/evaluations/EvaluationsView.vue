<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('evaluations.page.kicker')"
      :title="t('evaluations.page.title')"
      :subtitle="t('evaluations.page.subtitle')"
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95"
          :disabled="loading"
          @click="loadData"
        >
          <RefreshCcw :size="16" aria-hidden="true" :class="loading ? 'animate-spin motion-reduce:animate-none' : ''" />
          {{ t('reports.refresh') }}
        </button>
      </template>
    </AppPageHeader>

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>



    <section v-if="data" class="mb-6">


      <div v-if="pending.length" class="w-full">
        <div
          v-for="item in pending.slice(0, 1)"
          :key="item.ticket_id"
          class="editorial-card overflow-hidden motion-reduce:animate-none animate-slide-up"
        >
          <div class="p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3 mb-3">
              <div class="min-w-0">
                <RouterLink
                  :to="`/tickets/${item.ticket_id}`"
                  class="font-mono-tabular text-xs text-muted-foreground hover:text-primary transition-colors"
                >
                  #{{ String(item.ticket_id).slice(0, 8) }}
                </RouterLink>
                <h3 class="text-sm font-medium text-foreground mt-1 line-clamp-2">{{ item.ticket_title || 'Untitled Ticket' }}</h3>
              </div>
            </div>
            <div class="space-y-1.5 mb-4 text-xs text-muted-foreground">
              <div v-if="item.service_name" class="flex items-center gap-1.5">
                <Wrench :size="12" class="shrink-0" />
                <span class="truncate">{{ item.service_name }}</span>
              </div>
              <div v-if="item.office_name" class="flex items-center gap-1.5">
                <Building :size="12" class="shrink-0" />
                <span class="truncate">{{ item.office_name }}</span>
              </div>
              <div class="flex items-center gap-1.5">
                <MessageSquare :size="12" class="shrink-0" />
                <span>{{ t('evaluations.pendingCard.questions', { count: item.question_count }) }}</span>
              </div>
              <div v-if="item.resolved_at" class="flex items-center gap-1.5">
                <Calendar :size="12" class="shrink-0" />
                <span>{{ t('evaluations.pendingCard.resolvedOn', { date: formatDate(item.resolved_at) }) }}</span>
              </div>
            </div>

            <RouterLink
              :to="`/tickets/${item.ticket_id}/evaluate`"
              :class="[
                'w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium transition-all duration-150 hover:scale-[1.02] active:scale-[0.98] motion-reduce:transition-none',
                item.has_template
                  ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                  : 'bg-muted text-muted-foreground cursor-not-allowed',
              ]"
              :disabled="!item.has_template"
            >
              <Star :size="14" />
              {{ item.has_template ? t('evaluations.pending.evaluate') : t('evaluations.pendingCard.noTemplate') }}
            </RouterLink>
          </div>
        </div>
      </div>

      <div v-else class="editorial-card p-8 text-center">
        <div class="w-12 h-12 bg-emerald-100 dark:bg-emerald-900/30 rounded-full flex items-center justify-center mx-auto mb-3">
          <CheckCircle2 :size="24" class="text-emerald-600 dark:text-emerald-400" />
        </div>
        <h3 class="text-sm font-semibold text-foreground mb-1">{{ t('evaluations.pending.empty.title') }}</h3>
        <p class="text-xs text-muted-foreground">{{ t('evaluations.pending.empty.description') }}</p>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import {
  AlertCircle, RefreshCcw, Clock, Wrench, Building, MessageSquare, Calendar,
  Star, CheckCircle2,
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';

import { useEvaluationsStore } from '@/stores/evaluations';
import { useI18n } from '@/composables/useI18n';
import { formatDate } from '@/utils/format';

const store = useEvaluationsStore();
const { t } = useI18n();

const loading = ref(false);
const error = ref(null);
const data = ref(null);

let _unmounted = false;
onMounted(() => loadData());
onUnmounted(() => { _unmounted = true; });

async function loadData() {
  if (_unmounted) return;
  loading.value = true;
  error.value = null;
  try {
    const result = await store.fetchMyEvaluations();
    if (_unmounted) return;
    data.value = result;
  } catch (err) {
    if (_unmounted) return;
    error.value = 'Failed to load evaluations. Please try again.';
  } finally {
    if (!_unmounted) loading.value = false;
  }
}

const pending = computed(() => data.value?.pending || []);
</script>
