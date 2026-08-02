<template>
  <Transition name="progress">
    <div v-if="isLoading" class="route-progress-bar" role="progressbar" aria-label="Page loading" />
  </Transition>
</template>

<script setup>
import { useRouteProgress } from '@/composables/useRouteProgress';

const { isLoading } = useRouteProgress();
</script>

<style scoped>
.route-progress-bar {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 9999;
  height: 3px;
  background: var(--color-primary);
  transform-origin: left;
  pointer-events: none;
  /* Default state when visible is 90% */
  transform: scaleX(0.9);
}

/* Entrance */
.progress-enter-active {
  /* Slowly transition to 90% over 10 seconds */
  transition: transform 10s cubic-bezier(0.05, 0.5, 0, 1), opacity 0.15s ease;
}
.progress-enter-from {
  transform: scaleX(0);
  opacity: 0;
}

/* Exit - quick complete to 100% then fade */
.progress-leave-active {
  transition: transform 0.3s ease, opacity 0.3s ease 0.15s !important;
}
.progress-leave-to {
  transform: scaleX(1);
  opacity: 0;
}
</style>
