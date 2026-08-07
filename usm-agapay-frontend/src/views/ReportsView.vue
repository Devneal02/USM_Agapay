<template>
  <div class="app-page w-full">
    <!-- Registry-driven reports. The shared layout engine resolves
         cols/rows/priority from the registry (same metadata as dashboard
         widgets), and RegistryGrid renders the modules so the page stays
         balanced for the active Presentation Profile. -->
    <div v-if="visibleModules.length === 0" class="bg-card border border-border rounded-lg p-8 text-center text-sm text-muted-foreground">
      {{ t('reports.empty.noAccess') }}
    </div>

    <RegistryGrid v-else>
      <div
        v-for="module in visibleModules"
        :key="module.id"
        :style="{ '--grid-cols': module.cols, '--grid-rows': module.rows }"
      >
        <component :is="module.component" />
      </div>
    </RegistryGrid>
  </div>
</template>

<script setup>
import { computed, defineAsyncComponent } from 'vue';
import RegistryGrid from '@/components/layout/RegistryGrid.vue';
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
