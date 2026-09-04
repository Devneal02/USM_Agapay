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
let _doneTimer = null;
let _loaders = 0;

export function useRouteProgress() {
  function start() {
    _loaders++;
    clearTimeout(_doneTimer); // Cancel any pending hide
    
    // Only start a new timer if it's not already loading
    if (!isLoading.value) {
      clearTimeout(_timer);
      _timer = setTimeout(() => {
        if (_loaders > 0) {
          isLoading.value = true;
        }
      }, 120);
    }
  }

  function done() {
    _loaders = 0; // Force reset to handle router redirect chains
    
    clearTimeout(_timer);
    clearTimeout(_doneTimer);
    // Wait a short delay to bridge instantaneous transitions
    _doneTimer = setTimeout(() => {
      isLoading.value = false;
    }, 50);
  }

  return { isLoading, start, done };
}
