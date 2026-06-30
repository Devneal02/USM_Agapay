/**
 * composables/useLoadingState.js
 *
 * Wrapper over ui.startLoading / ui.stopLoading that gives each consumer
 * a unique id (so concurrent callers don't trip each other), a safe
 * `withLoading(fn)` helper, and automatic cleanup on component unmount.
 *
 * The minimum-display / no-flash-for-fast-ops timing lives in the store;
 * this composable only signals intent.
 *
 * Usage:
 *   const { isLoading, withLoading } = useLoadingState();
 *   await withLoading(() => api.fetchTickets());
 *
 *   // or manual:
 *   startLoading();
 *   try { await ... } finally { stopLoading(); }
 */

import { computed, getCurrentInstance, onUnmounted } from "vue";
import { storeToRefs } from "pinia";
import { useUiStore } from "@/stores/ui";

let _idCounter = 0;

export function useLoadingState() {
  const uiStore = useUiStore();
  const { isLoadingVisible } = storeToRefs(uiStore);

  const id = `loading_${++_idCounter}_${Date.now().toString(36)}`;
  let active = false;

  function startLoading() {
    if (active) return;
    active = true;
    uiStore.startLoading(id);
  }

  function stopLoading() {
    if (!active) return;
    active = false;
    uiStore.stopLoading(id);
  }

  async function withLoading(fn) {
    startLoading();
    try {
      return await fn();
    } finally {
      stopLoading();
    }
  }

  if (getCurrentInstance()) {
    onUnmounted(stopLoading);
  }

  return {
    id,
    isLoading: computed(() => isLoadingVisible.value),
    startLoading,
    stopLoading,
    withLoading,
  };
}
