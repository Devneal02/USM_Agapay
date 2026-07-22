/**
 * useRouteProgress
 *
 * Shared reactive state for a top-of-page loading bar that runs
 * while a route transition is in flight (lazy component loading, etc.).
 *
 * The router guards in `router/index.js` call `start()` / `done()`
 * and `RouteProgressBar.vue` consumes the reactive state.
 */
import { ref } from 'vue';

const isLoading = ref(false);
let _timer = null;

export function useRouteProgress() {
  function start() {
    // Small delay so instant navigations (cached chunks) never flash
    clearTimeout(_timer);
    _timer = setTimeout(() => {
      isLoading.value = true;
    }, 120);
  }

  function done() {
    clearTimeout(_timer);
    isLoading.value = false;
  }

  return { isLoading, start, done };
}
