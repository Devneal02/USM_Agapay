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
  animation: progress-indeterminate 1.4s ease-in-out infinite;
  transform-origin: left;
  pointer-events: none;
}

@keyframes progress-indeterminate {
  0%   { transform: scaleX(0);   opacity: 1; }
  40%  { transform: scaleX(0.6); opacity: 1; }
  100% { transform: scaleX(1);   opacity: 0.2; }
}

/* Entrance */
.progress-enter-active {
  transition: opacity 0.15s ease;
}
.progress-enter-from {
  opacity: 0;
}

/* Exit — quick fade + scale to full width */
.progress-leave-active {
  transition: opacity 0.3s ease, transform 0.3s ease;
}
.progress-leave-to {
  opacity: 0;
  transform: scaleX(1);
}
</style>
