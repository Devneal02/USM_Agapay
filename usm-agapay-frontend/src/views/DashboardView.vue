<template>
  <div class="app-page w-full">
    <AppPageHeader
      :is-dashboard="true"
      :title="t('dashboard.welcomeName', { name })"
      :subtitle="subtitle"
    >
      <template #title>
        <span>
          {{ welcomeParts.before }}<span class="text-emerald-600 dark:text-emerald-400 font-semibold">{{ name }}</span>{{ welcomeParts.after }}
        </span>
      </template>
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost text-xs sm:text-sm px-2 sm:px-2.5 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
          :aria-label="t('common.refresh')"
          :title="t('common.refresh')"
          @click="refreshNonce++"
        >
          <RefreshCcw :size="14" class="sm:size-[15px]" />
          <span class="hidden sm:inline ml-1 sm:ml-1.5">{{ t('common.refresh') }}</span>
        </button>
        <RouterLink
          v-if="context.canCreateTickets"
          to="/tickets/new"
          class="btn btn-primary text-xs sm:text-sm px-2.5 sm:px-3 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none"
        >
          <Plus :size="14" class="sm:size-[15px]" aria-hidden="true" />
          <span>{{ t('dashboard.client.newRequest') }}</span>
        </RouterLink>
      </template>
    </AppPageHeader>

    <div v-if="['office', 'staff'].includes(context.profileId) && !context.hasOffice" role="status" class="rounded-lg border border-amber-300 bg-amber-50 text-amber-950 p-4 mb-4 text-sm">You are not assigned to an office. Ask a system administrator to set your office assignment. Your permitted personal widgets remain available.</div>

    <!-- Registry-driven widget grid. The shared layout engine resolves
         cols/rows/priority from the registry (sorted by priority, merged
         with the active Presentation Profile's layout), and RegistryGrid
         turns that metadata into a 12-column grid. Each widget fetches its
         own data, so a failed widget never blanks the ones around it. -->
    <RegistryGrid transition-name="widget">
      <div
        v-for="widget in visibleWidgets"
        :key="widget.id"
        class="min-w-0 motion-reduce:[animation:none!important] animate-slide-up"
        :style="{ '--grid-cols': widget.cols, '--grid-rows': widget.rows }"
      >
        <component :is="widget.component" :refresh-key="refreshNonce" />
      </div>
    </RegistryGrid>

    <div
      v-if="visibleWidgets.length === 0"
      class="bg-card border border-border rounded-lg p-8 text-center text-sm text-muted-foreground"
    >
      {{ t('dashboard.empty') }}
    </div>
  </div>
</template>

<script setup>
import { computed, defineAsyncComponent, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { Plus, RefreshCcw } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import RegistryGrid from '@/components/layout/RegistryGrid.vue';
import { usePageContext } from '@/composables/usePageContext';
import { useI18n } from '@/composables/useI18n';
import { visibleDashboardWidgets } from '@/modules/dashboard/registry';

const { auth, can, context } = usePageContext();
const { t } = useI18n();

const refreshNonce = ref(0);

const greeting = computed(() => {
  const h = new Date().getHours();
  if (h < 12) return t('dashboard.client.greetingMorning');
  if (h < 18) return t('dashboard.client.greetingAfternoon');
  return t('dashboard.client.greetingEvening');
});

const name = computed(
  () => auth.user?.first_name || auth.user?.name || t('dashboard.client.fallbackName'),
);

const welcomeParts = computed(() => {
  const full = t('dashboard.welcomeName', { name: '__NAME__' });
  const [before, after] = full.split('__NAME__');
  return {
    before: before ?? 'Welcome, ',
    after: after ?? '.',
  };
});

// Header copy is driven by the user's Presentation Profile (composition
// metadata), never by role names or capability branching. The profile ids
// map to existing locale blocks.
const profileKicker = {
  system: () => t('dashboard.executive.kicker'),
  office: () => t('dashboard.office.kicker', 'Office Dashboard'),
  staff: () => t('dashboard.staff.kicker'),
  client: () => `${greeting.value},`,
};

const profileSubtitle = {
  system: () => t('dashboard.executive.subtitle'),
  office: () =>
    t(
      'dashboard.office.subtitle',
      'Monitor your office performance, staff workload, and ticket activity.',
    ),
  staff: () => t('dashboard.staff.subtitle'),
  client: () => t('dashboard.client.subtitle'),
};

const kicker = computed(
  () => profileKicker[context.value.profileId]?.() ?? `${greeting.value},`,
);

const subtitle = computed(
  () => profileSubtitle[context.value.profileId]?.() ?? t('dashboard.client.subtitle'),
);

// The visible widgets for the current user (permission + context).
const widgetCache = new Map();
function getAsyncWidget(entry) {
  if (!widgetCache.has(entry.id)) {
    widgetCache.set(entry.id, defineAsyncComponent({
      loader: entry.component,
      delay: 200,
      timeout: 15000,
    }));
  }
  return widgetCache.get(entry.id);
}

const visibleWidgets = computed(() => {
  const entries = visibleDashboardWidgets({ can, context: context.value });
  return entries.map((entry) => ({
    ...entry,
    component: getAsyncWidget(entry),
  }));
});
</script>

<style scoped>
.app-page {
  background: transparent;
}

.widget-enter-active,
.widget-leave-active {
  transition: opacity 200ms ease-out, transform 200ms ease-out;
}
.widget-enter-from {
  opacity: 0;
  transform: translateY(8px);
}
.widget-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}
</style>
