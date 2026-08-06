/**
 * composables/useWidgetLoader.js
 *
 * Per-widget data lifecycle for the registry-driven dashboard.
 *
 * Each widget fetches its own data through its own Promise, so a failed
 * widget never takes its siblings down. This composable centralises the
 * three states every widget needs:
 *
 *   loading — a fetch is in flight
 *   error   — last fetch failed (string | null)
 *   data    — last successful payload (initially `initialData`)
 *
 * `refreshSignal` lets the page trigger a reload of every widget with a
 * single reactive nonce (see DashboardView's Refresh button) without the
 * page knowing anything about the widget's data source.
 */

import { ref, onMounted, watch } from "vue";

export function useWidgetLoader(fetcher, options = {}) {
  const { initialData = null, autoLoad = true, refreshSignal = null } = options;

  const loading = ref(false);
  const error = ref(null);
  const data = ref(initialData);

  async function load() {
    loading.value = true;
    error.value = null;
    try {
      data.value = await fetcher();
      return data.value;
    } catch (err) {
      error.value =
        err?.response?.data?.message ?? err?.message ?? "Failed to load widget data.";
      throw err;
    } finally {
      loading.value = false;
    }
  }

  if (refreshSignal) {
    let firstRun = true;
    watch(refreshSignal, () => {
      if (firstRun) {
        firstRun = false;
        return;
      }
      load().catch(() => {});
    });
  }

  if (autoLoad) {
    onMounted(() => {
      load().catch(() => {});
    });
  }

  return { loading, error, data, load, retry: load };
}
