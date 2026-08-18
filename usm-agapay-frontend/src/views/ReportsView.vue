<template>
  <div class="app-page w-full">
    <div v-if="!can('reports.view')" class="bg-card border border-border rounded-lg p-8 text-center text-sm text-muted-foreground">
      {{ t('reports.empty.noAccess') }}
    </div>

    <StaffPerformanceView v-else-if="context.profileId === 'staff' && context.canResolveTickets" />
    <OfficeAdminPerformanceView v-else-if="context.profileId === 'office' && context.canManageOffice" />
    <UniversityPerformanceView v-else-if="context.profileId === 'system' && context.canAdminister" />

    <div v-else class="bg-card border border-border rounded-lg p-8 text-center text-sm text-muted-foreground">
      {{ t('reports.empty.noAccess') }}
    </div>
  </div>
</template>

<script setup>
import { defineAsyncComponent } from 'vue';
import { usePageContext } from '@/composables/usePageContext';
import { useI18n } from '@/composables/useI18n';

const { can, context } = usePageContext();
const { t } = useI18n();

const StaffPerformanceView = defineAsyncComponent(() => import('@/views/reports/StaffPerformanceView.vue'));
const OfficeAdminPerformanceView = defineAsyncComponent(() => import('@/views/reports/OfficeAdminPerformanceView.vue'));
const UniversityPerformanceView = defineAsyncComponent(() => import('@/views/reports/UniversityPerformanceView.vue'));
</script>
