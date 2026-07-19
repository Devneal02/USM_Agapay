/**
 * stores/ui.js
 *
 * Pinia store — global UI state (sidebar, modals, toasts, loading overlay).
 *
 * State shape:
 *   sidebarCollapsed   — sidebar is in icon-only mode
 *   sidebarOpen        — mobile drawer visible
 *   theme              — 'light' | 'dark' | 'system'
 *   toasts             — array of { id, type, message, duration }
 *   modals             — map of modal name → { open: bool, props: {} }
 *   activeLoadingCount — number of in-flight loading operations
 *   isLoadingVisible   — whether the LoadingOverlay should be on screen
 *
 * Loading overlay behavior:
 *   - Suppressed for operations that finish under SHOW_DELAY (200ms)
 *   - Once shown, stays on screen for at least MIN_DISPLAY (300ms)
 *   - Tracks multiple concurrent operations via a counter; the overlay
 *     only hides after every started operation has been stopped.
 */

import { defineStore } from "pinia";
import { ref, reactive, computed } from "vue";

let _toastIdCounter = 0;

const SHOW_DELAY = 200;
const MIN_DISPLAY = 300;

export const useUiStore = defineStore("ui", () => {
  // ── State ────────────────────────────────────────────────────
  const sidebarCollapsed = ref(false);
  const sidebarOpen = ref(false); // mobile drawer
  const theme = ref(localStorage.getItem("theme") || "system");
  const isDark = ref(false);

  const toasts = ref([]);
  const modals = reactive({});
  const activeLoadingCount = ref(0);
  const isLoadingVisible = ref(false);

  // Set of caller-supplied ids — supports concurrent loaders
  // (e.g. two components each requesting loading independently).
  const _activeLoaders = new Set();
  let _showTimer = null;
  let _hideTimer = null;
  let _shownAt = 0;

  // ── Actions ──────────────────────────────────────────────────

  function applyTheme() {
    const isSystemDark = window.matchMedia("(prefers-color-scheme: dark)").matches;
    const shouldBeDark = theme.value === "dark" || (theme.value === "system" && isSystemDark);
    
    isDark.value = shouldBeDark;
    
    if (shouldBeDark) {
      document.documentElement.classList.add("dark");
    } else {
      document.documentElement.classList.remove("dark");
    }
  }

  // Initialize theme
  applyTheme();

  // Listen for system theme changes
  window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", () => {
    if (theme.value === "system") applyTheme();
  });

  function setTheme(newTheme) {
    theme.value = newTheme;
    if (newTheme === "system") {
      localStorage.removeItem("theme");
    } else {
      localStorage.setItem("theme", newTheme);
    }
    applyTheme();
  }

  function toggleTheme() {
    setTheme(isDark.value ? "light" : "dark");
  }

  // Sidebar
  function toggleSidebar() {
    sidebarCollapsed.value = !sidebarCollapsed.value;
  }
  function openMobileSidebar() {
    sidebarOpen.value = true;
  }
  function closeMobileSidebar() {
    sidebarOpen.value = false;
  }

  // Toasts
  /**
   * Show a toast notification.
   * @param {'success'|'error'|'warning'|'info'} type
   * @param {string} message
   * @param {number} duration  ms before auto-dismiss (0 = sticky)
   */
  function toast(type, message, duration = 2000) {
    const id = ++_toastIdCounter;
    toasts.value.push({ id, type, message, duration });
    if (duration > 0) {
      setTimeout(() => dismissToast(id), duration);
    }
    return id;
  }

  // Shorthand helpers
  const toastSuccess = (msg, d) => toast("success", msg, d);
  const toastError = (msg, d) => toast("error", msg, d);
  const toastWarning = (msg, d) => toast("warning", msg, d);
  const toastInfo = (msg, d) => toast("info", msg, d);

  function dismissToast(id) {
    toasts.value = toasts.value.filter((t) => t.id !== id);
  }

  // Modals
  function openModal(name, props = {}) {
    modals[name] = { open: true, props };
  }
  function closeModal(name) {
    if (modals[name]) modals[name].open = false;
  }
  function isModalOpen(name) {
    return modals[name]?.open ?? false;
  }
  function modalProps(name) {
    return modals[name]?.props ?? {};
  }

  // Global loading overlay — id-based counter with delayed visibility.
  // The overlay only becomes visible after SHOW_DELAY and only hides once
  // every started operation has stopped AND the minimum display window
  // has elapsed.
  function startLoading(id) {
    if (!id) {
      // eslint-disable-next-line no-console
      console.warn("[ui] startLoading() called without an id — ignoring");
      return;
    }
    const wasEmpty = _activeLoaders.size === 0;
    _activeLoaders.add(id);
    activeLoadingCount.value = _activeLoaders.size;

    if (wasEmpty && !_showTimer && !isLoadingVisible.value) {
      _showTimer = setTimeout(() => {
        _showTimer = null;
        if (_activeLoaders.size > 0) {
          isLoadingVisible.value = true;
          _shownAt = Date.now();
        }
      }, SHOW_DELAY);
    }
  }

  function stopLoading(id) {
    if (!id || !_activeLoaders.has(id)) return;
    _activeLoaders.delete(id);
    activeLoadingCount.value = _activeLoaders.size;

    if (_activeLoaders.size > 0) return;

    if (_showTimer) {
      clearTimeout(_showTimer);
      _showTimer = null;
      return; // never became visible — nothing to hide
    }

    if (!isLoadingVisible.value) return;
    if (_hideTimer) return; // already scheduled

    const elapsed = Date.now() - _shownAt;
    const wait = Math.max(0, MIN_DISPLAY - elapsed);
    _hideTimer = setTimeout(() => {
      _hideTimer = null;
      isLoadingVisible.value = false;
    }, wait);
  }

  /** Force-hide the overlay and clear all pending timers (e.g. on logout). */
  function clearLoading() {
    if (_showTimer) {
      clearTimeout(_showTimer);
      _showTimer = null;
    }
    if (_hideTimer) {
      clearTimeout(_hideTimer);
      _hideTimer = null;
    }
    _activeLoaders.clear();
    activeLoadingCount.value = 0;
    isLoadingVisible.value = false;
  }

  const isLoading = computed(() => activeLoadingCount.value > 0);

  return {
    // state
    sidebarCollapsed,
    sidebarOpen,
    isDark,
    toasts,
    modals,
    activeLoadingCount,
    isLoadingVisible,
    isLoading,
    // actions
    theme,
    setTheme,
    toggleTheme,
    // sidebar
    toggleSidebar,
    openMobileSidebar,
    closeMobileSidebar,
    // toasts
    toast,
    toastSuccess,
    toastError,
    toastWarning,
    toastInfo,
    dismissToast,
    // modals
    openModal,
    closeModal,
    isModalOpen,
    modalProps,
    // global loading
    startLoading,
    stopLoading,
    clearLoading,
  };
});
