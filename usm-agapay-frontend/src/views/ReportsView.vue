<template>
  <div class="app-page w-full min-h-full">
    <Transition name="role-switch" mode="out-in" appear>
      <div :key="activeRoleKey">
        <StaffPerformanceView v-if="auth.isStaff" />
        <OfficeAdminPerformanceView v-else-if="auth.isOfficeAdmin" />
        <UniversityPerformanceView v-else-if="auth.isAdmin" />

        <div v-else class="space-y-5">
          <div class="flex items-start justify-between flex-wrap gap-3">
            <div class="space-y-2">
              <SkeletonLoader type="text" :lines="1" size="lg" />
              <SkeletonLoader type="text" :lines="1" size="sm" />
            </div>
            <SkeletonLoader type="text" :lines="1" size="md" />
          </div>
          <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <SkeletonLoader v-for="n in 4" :key="n" type="card" />
          </div>
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="bg-card border border-border rounded-lg p-4 space-y-3">
              <SkeletonLoader type="text" :lines="1" size="md" />
              <SkeletonLoader type="text" :lines="8" />
            </div>
            <div class="bg-card border border-border rounded-lg p-4 space-y-3">
              <SkeletonLoader type="text" :lines="1" size="md" />
              <SkeletonLoader type="text" :lines="8" />
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useAuthStore } from '@/stores/auth';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';

import StaffPerformanceView from '@/views/reports/StaffPerformanceView.vue';
import OfficeAdminPerformanceView from '@/views/reports/OfficeAdminPerformanceView.vue';
import UniversityPerformanceView from '@/views/reports/UniversityPerformanceView.vue';

const auth = useAuthStore();

const activeRoleKey = computed(() => {
  if (auth.isStaff) return 'staff';
  if (auth.isOfficeAdmin) return 'office-admin';
  if (auth.isAdmin) return 'admin';
  return 'loading';
});
</script>

<style scoped>
.app-page {
  background: transparent;
}

.role-switch-enter-active,
.role-switch-leave-active {
  transition: opacity 200ms ease-out, transform 200ms ease-out;
}
.role-switch-enter-from {
  opacity: 0;
  transform: translateY(8px);
}
.role-switch-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}
</style>
