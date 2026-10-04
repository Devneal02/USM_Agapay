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

import { ref, onMounted, onBeforeUnmount, watch } from "vue";

export function useWidgetLoader(fetcher, options = {}) {
  const { initialData = null, autoLoad = true, refreshSignal = null } = options;

  const loading = ref(autoLoad);
  const error = ref(null);
  const data = ref(initialData);
  let generation = 0;
  onBeforeUnmount(() => { generation++; });

  async function load() {
    const current = ++generation;
    loading.value = true;
    error.value = null;
    try {
      const result = await fetcher();
      if (current !== generation) return;
      data.value = result;
      return data.value;
    } catch (err) {
      if (current !== generation) return;
      error.value =
        err?.response?.data?.message ?? err?.message ?? "Failed to load widget data.";
      throw err;
    } finally {
      if (current === generation) loading.value = false;
    }
  }

  if (refreshSignal) {
    watch(refreshSignal, () => {
      load().catch(() => {});
    });
  }

  if (autoLoad) {
    onMounted(() => {
      load().catch(() => {});
    });
  }

  return { loading, error, data, load, retry: () => load().catch(() => {}) };
}
