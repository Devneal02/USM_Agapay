<template>
  <!--
    StaffLayout.vue
    ─────────────────────────────────────────────────────────────
    Layout for staff views (queue, reports).
    Wraps AppLayout and adds a staff-specific context bar below the topbar
    showing the current office context.
  -->
  <AppLayout>

    <!-- Staff context bar (office name + quick stats) -->
    <template #default>
      <div v-if="officesStore.current" class="staff-context-bar">
        <span class="office-badge">
          <!-- building icon -->
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
               stroke-linecap="round" stroke-linejoin="round" width="14" height="14">
            <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
            <path d="M9 22V12h6v10" /><path d="M3 9h18" />
          </svg>
          {{ officesStore.current?.name }}
        </span>
      </div>

      <slot />
    </template>
  </AppLayout>
</template>

<script setup>
import AppLayout    from './AppLayout.vue';
import { useOfficesStore } from '@/stores/offices';

const officesStore = useOfficesStore();
</script>

<style scoped>
.staff-context-bar {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1.25rem;
    padding: 0.5rem 0.875rem;
    background: var(--color-primary-50);
    border-radius: 8px;
    border: 1px solid var(--color-primary-100);
}
.office-badge {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--color-primary-800);
}
</style>
