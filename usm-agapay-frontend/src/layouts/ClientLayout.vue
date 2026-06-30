<template>
  <!--
    ClientLayout.vue
    ─────────────────────────────────────────────────────────────
    Minimal layout for client-facing pages.
    Uses AppLayout underneath but restricts nav to client-only items.
    Extend this if client pages need a different chrome from staff.
  -->
  <AppLayout>

    <slot />
  </AppLayout>
</template>

<script setup>
import AppLayout from './AppLayout.vue';
</script>
