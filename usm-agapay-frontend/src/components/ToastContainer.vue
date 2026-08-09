<template>
  <div
    aria-live="polite"
    class="toast-container fixed top-16 md:top-20 left-1/2 -translate-x-1/2 z-[100] flex flex-col gap-2 p-4 sm:p-6 w-full sm:w-[480px] max-w-full pointer-events-none"
  >
    <TransitionGroup
      tag="div"
      name="toast"
      class="flex flex-col gap-2"
      enter-active-class="toast-enter-active"
      enter-from-class="toast-enter-from"
      enter-to-class="toast-enter-to"
      leave-active-class="toast-leave-active"
      leave-from-class="toast-leave-from"
      leave-to-class="toast-leave-to"
      move-active-class="toast-move-active"
    >
      <div
        v-for="toast in ui.toasts"
        :key="toast.id"
        class="pointer-events-auto overflow-hidden relative rounded-xl border p-4 shadow-xl backdrop-blur-md flex items-start gap-3"
        :class="[
          toast.type === 'success' ? 'bg-emerald-50/90 border-emerald-200/50 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/20 dark:text-emerald-400' :
          toast.type === 'error' ? 'bg-red-50/90 border-red-200/50 text-red-800 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400' :
          toast.type === 'warning' ? 'bg-amber-50/90 border-amber-200/50 text-amber-800 dark:bg-amber-500/10 dark:border-amber-500/20 dark:text-amber-400' :
          'bg-background/90 border-border text-foreground'
        ]"
      >
        <!-- Icon -->
        <div class="shrink-0 mt-0.5">
          <CheckCircle2 v-if="toast.type === 'success'" size="18" class="text-emerald-600 dark:text-emerald-400" />
          <AlertCircle v-else-if="toast.type === 'error'" size="18" class="text-red-600 dark:text-red-400" />
          <AlertTriangle v-else-if="toast.type === 'warning'" size="18" class="text-amber-600 dark:text-amber-400" />
          <Info v-else size="18" class="text-blue-600 dark:text-blue-400" />
        </div>

        <!-- Message -->
        <div class="flex-1 text-sm font-medium leading-relaxed">
          {{ toast.message }}
        </div>

        <!-- Dismiss -->
        <button
          @click="ui.dismissToast(toast.id)"
          class="shrink-0 rounded-md p-1 opacity-50 hover:opacity-100 transition-all duration-150 active:scale-90 transform-gpu focus:outline-none focus:ring-2 focus:ring-primary"
          aria-label="Dismiss notification"
        >
          <X size="14" />
        </button>

        <!-- Progress bar visualizer -->
        <div
          v-if="toast.duration"
          class="absolute bottom-0 left-0 h-1 bg-current opacity-20"
          :style="`animation: toast-progress ${toast.duration}ms linear forwards; width: 100%;`"
        />
      </div>
    </TransitionGroup>
  </div>
</template>

<script setup>
import { useUiStore } from '@/stores/ui';
import { CheckCircle2, AlertCircle, AlertTriangle, Info, X } from 'lucide-vue-next';

const ui = useUiStore();
</script>

<style scoped>
/* Progress bar countdown */
@keyframes toast-progress {
  from { width: 100%; }
  to   { width: 0%; }
}

/* Slide-down entrance (from above) */
.toast-enter-active {
  transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.4s ease-out;
}
.toast-enter-from {
  transform: translateY(-100%);
  opacity: 0;
}
.toast-enter-to {
  transform: translateY(0);
  opacity: 1;
}

/* Fade-out exit */
.toast-leave-active {
  transition: transform 0.3s ease-in, opacity 0.3s ease-in;
}
.toast-leave-from {
  transform: translateY(0);
  opacity: 1;
}
.toast-leave-to {
  transform: translateY(-16px);
  opacity: 0;
}

/* Sibling move transition when items are added/removed */
.toast-move-active {
  transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

/* Stagger entrance for the first few toasts */
.toast-enter-active {
  transition-delay: 0s;
}
.toast-container > div > div:nth-child(2).toast-enter-active {
  transition-delay: 0.05s;
}
.toast-container > div > div:nth-child(3).toast-enter-active {
  transition-delay: 0.1s;
}
.toast-container > div > div:nth-child(4).toast-enter-active {
  transition-delay: 0.15s;
}

@media (prefers-reduced-motion: reduce) {
  .toast-enter-active,
  .toast-leave-active,
  .toast-move-active {
    animation: none !important;
    transition: none !important;
  }
}
</style>
