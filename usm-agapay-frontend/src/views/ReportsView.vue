<template>
  <div class="app-page w-full">
    <!-- Registry-driven reports. Each visible module is a full analytics
         section; the page just stacks them, never role-switches. -->
    <div v-if="visibleModules.length === 0" class="bg-card border border-border rounded-lg p-8 text-center text-sm text-muted-foreground">
      {{ t('reports.empty.noAccess') }}
    </div>

    <div v-for="module in visibleModules" :key="module.id" class="mb-8">
      <component :is="module.component" />
    </div>
  </div>
</template>

<script setup>
import { computed, defineAsyncComponent } from 'vue';
import { usePageContext } from '@/composables/usePageContext';
import { useI18n } from '@/composables/useI18n';
import { visibleReportModules } from '@/modules/reports/registry';

const { can, context } = usePageContext();
const { t } = useI18n();

const visibleModules = computed(() => {
  const entries = visibleReportModules({ can, context: context.value });
  return entries.map((entry) => ({
    ...entry,
    component: defineAsyncComponent(entry.component),
  }));
});
</script>

<style scoped>
.app-page {
  background: transparent;
}
</style>
