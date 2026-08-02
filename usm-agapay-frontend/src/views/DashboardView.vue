<template>
  <div class="app-page w-full">
    <!-- Dynamic Component Based on User Role.
         <Transition> is given a key on the role so Vue treats role
         changes (e.g. user re-login with a different role) as a
         real component swap and runs the fade-up animation. -->
    <Transition name="role-switch" mode="out-in" appear>
      <div :key="activeRoleKey">
        <ClientDashboard v-if="auth.isClient" />
        <StaffDashboard v-else-if="auth.isStaff" />
        <OfficeAdminDashboard v-else-if="auth.isOfficeAdmin" />
        <ExecutiveDashboard v-else-if="auth.isAdmin" />

        <!-- Fallback if roles aren't properly loaded yet.
             Skeleton placeholders match the layout footprint of the
             real dashboards to prevent CLS once content arrives. -->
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
          <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 bg-card border border-border rounded-lg p-4 space-y-3">
              <SkeletonLoader type="text" :lines="1" size="md" />
              <SkeletonLoader type="text" :lines="5" />
            </div>
            <div class="bg-card border border-border rounded-lg p-4 space-y-3">
              <SkeletonLoader type="text" :lines="1" size="md" />
              <SkeletonLoader type="text" :lines="4" />
            </div>
          </div>
        </div>
      </div>
    </Transition>

    <!-- Error banner — only shown when the initial data fetch fails.
         Kept outside the transition so it stays visible while the
         dashboard skeleton re-renders. -->
    <div v-if="loadError" class="max-w-[1400px] mx-auto px-4 md:px-6 pb-4">
      <div class="p-4 bg-red-50 dark:bg-red-500/10 text-red-700 rounded-md text-sm animate-slide-down motion-reduce:[animation:none!important]">
        {{ loadError }}
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useAuthStore } from '@/stores/auth';
import { useTicketsStore } from '@/stores/tickets';
import { useReportsStore } from '@/stores/reports';
import { useNotificationsStore } from '@/stores/notifications';
import { useI18n } from '@/composables/useI18n';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';

// Import all specific dashboards
import ClientDashboard from '@/views/dashboards/ClientDashboard.vue';
import StaffDashboard from '@/views/dashboards/StaffDashboard.vue';
import OfficeAdminDashboard from '@/modules/office-admin/OfficeDashboardPage.vue';
import ExecutiveDashboard from '@/views/dashboards/ExecutiveDashboard.vue';

const auth = useAuthStore();
const tickets = useTicketsStore();
const reports = useReportsStore();
const notifications = useNotificationsStore();
const { t } = useI18n();
const loadError = ref(null);

// Stable role key so <Transition> only re-runs when the role itself
// changes — not on every reactive update from the stores.
const activeRoleKey = computed(() => {
  if (auth.isClient) return 'client';
  if (auth.isStaff) return 'staff';
  if (auth.isOfficeAdmin) return 'office-admin';
  if (auth.isAdmin) return 'admin';
  return 'loading';
});

onMounted(async () => {
    loadError.value = null;

    const jobs = [notifications.fetchNotifications()];

    if (auth.isClient) {
        jobs.push(tickets.fetchTickets({ per_page: 8 }));
    } else if (auth.isStaff) {
        jobs.push(reports.fetchReports());
        jobs.push(tickets.fetchQueue());
        jobs.push(tickets.fetchAssignedTickets({ per_page: 4, status: 'open,in_progress' }));
    } else if (auth.isAdmin) {
        jobs.push(reports.fetchReports());
    }
    // office_admin: OfficeDashboardPage fetches and renders its own data,
    // so we intentionally send no reports/queue requests from here.

    try {
        const results = await Promise.allSettled(jobs);
        const failed = results.find((result) => result.status === 'rejected');
        if (failed) {
            loadError.value = t('dashboard.error.someDataFailed');
        }
    } catch (err) {
        loadError.value = t('dashboard.error.loadFailed');
    }
});
</script>

<style scoped>
.app-page {
  /* Let the main app layout handle the background */
  background: transparent;
}

/* Role-switch transition: fade + slide-up.
 * Respects prefers-reduced-motion via the global override in app.css
 * (all animation/transition durations collapse to 0.01ms). */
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
