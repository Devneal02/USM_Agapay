<template>
  <div class="app-page w-full">
    <div v-if="!can('reports.view')" class="bg-card border border-border rounded-lg p-8 text-center text-sm text-muted-foreground">
      {{ t('reports.empty.noAccess') }}
    </div>

    <StaffPerformanceView v-else-if="context.profileId === 'staff'" />
    <OfficeAdminPerformanceView v-else-if="context.profileId === 'office'" />
    <UniversityPerformanceView v-else-if="context.profileId === 'system'" />
    <PerformanceOverview v-else scope="personal" />
  </div>
</template>

<script setup>
import { usePageContext } from '@/composables/usePageContext';
import { useI18n } from '@/composables/useI18n';

const { can, context } = usePageContext();
const { t } = useI18n();

import StaffPerformanceView from '@/views/reports/StaffPerformanceView.vue';
import OfficeAdminPerformanceView from '@/views/reports/OfficeAdminPerformanceView.vue';
import UniversityPerformanceView from '@/views/reports/UniversityPerformanceView.vue';
import PerformanceOverview from '@/views/reports/PerformanceOverview.vue';
</script>
