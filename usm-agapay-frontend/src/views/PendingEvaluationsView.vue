<template>
  <div class="app-page space-y-5">
    <AppPageHeader
      :title="t('evaluations.pending.title')"
      :subtitle="t('evaluations.pending.subtitle')"
    />

    <div v-if="loading && !items.length" class="space-y-3">
      <SkeletonLoader v-for="n in 3" :key="`pe-skel-${n}`" type="card" />
    </div>

    <div v-else-if="!items.length" class="flex flex-col items-center justify-center rounded-lg border border-dashed border-border bg-muted/20 py-16 text-center">
      <CheckCircle2 :size="28" class="text-muted-foreground" />
      <h2 class="mt-3 text-base font-semibold text-foreground">{{ t('evaluations.pending.empty.title') }}</h2>
      <p class="mt-1 max-w-md text-sm text-muted-foreground">{{ t('evaluations.pending.empty.description') }}</p>
    </div>

    <div v-else class="space-y-3">
      <TransitionGroup name="ticket-list" tag="div" class="space-y-3">
        <div
          v-for="ticket in items"
          :key="ticket.id"
          class="group rounded-lg border border-border bg-card p-5 transition-shadow hover:shadow-md"
        >
          <div class="flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2 mb-1.5">
                <span class="font-mono-tabular text-xs text-muted-foreground">
                  {{ ticket.ticket_number || ticket.id }}
                </span>
                <StatusBadge :status="ticket.status" size="sm" />
              </div>
              <h3 class="text-[15px] font-medium text-foreground truncate leading-snug">
                {{ ticket.title }}
              </h3>
              <p v-if="ticket.service?.name" class="mt-1 text-xs text-muted-foreground">
                {{ ticket.service.name }}
                <span v-if="ticket.office?.name"> &middot; {{ ticket.office.name }}</span>
              </p>
              <p v-if="ticket.resolution_note" class="mt-2 text-sm text-muted-foreground line-clamp-2">
                {{ ticket.resolution_note }}
              </p>
            </div>
            <RouterLink
              :to="`/tickets/${ticket.id}/evaluate`"
              class="shrink-0 inline-flex items-center gap-1.5 rounded-md bg-primary px-3.5 py-2 text-xs font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            >
              <Star :size="14" />
              {{ t('evaluations.pending.evaluate') }}
            </RouterLink>
          </div>
        </div>
      </TransitionGroup>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { CheckCircle2, Star } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import api from '@/services/api';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();
const items = ref([]);
const loading = ref(true);

onMounted(async () => {
  try {
    const { data } = await api.get('/tickets', {
      params: { status: 'waiting_for_evaluation', per_page: 50 },
    });
    items.value = data.data ?? [];
  } catch {
    items.value = [];
  } finally {
    loading.value = false;
  }
});
</script>

<style scoped>
.ticket-list-enter-active,
.ticket-list-leave-active {
  transition: opacity 200ms ease-out, transform 200ms ease-out;
}
.ticket-list-enter-from {
  opacity: 0;
  transform: translateY(-6px);
}
.ticket-list-leave-to {
  opacity: 0;
  transform: translateX(8px);
}
.ticket-list-move {
  transition: transform 200ms ease-out;
}
</style>
