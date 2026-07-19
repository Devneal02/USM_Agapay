<template>
  <!--
    StaffLayout.vue
    ─────────────────────────────────────────────────────────────
    Layout for staff views (queue, reports).
    Wraps AppLayout and adds a staff-specific context bar below the topbar
    showing the current office context.
  -->
  <AppLayout>

    <template #default>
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
</style>
