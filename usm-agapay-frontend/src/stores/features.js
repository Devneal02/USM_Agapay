/**
 * stores/features.js
 *
 * Pinia store for the system-wide feature catalog.
 *
 *   catalog         — public catalog (status + maintenance messages), used by
 *                     the router guard, sidebar hiding, and in-page notices
 *   adminCatalog    — full catalog (permissions + latest history) for the
 *                     SystemAdmin Feature Management page
 *
 * Feature statuses are non-fatal: if the catalog cannot be loaded the app
 * keeps working with every feature treated as active.
 */
import { defineStore } from "pinia";
import { reactive, ref } from "vue";
import api from "@/services/api";
import { featureKeyForPermission } from "@/config/features";
import { apiErrorMessage } from "@/utils/format";

export const useFeaturesStore = defineStore("features", () => {
  const catalog = ref([]);
  const adminCatalog = ref([]);
  const catalogLoaded = ref(false);
  const loading = ref(false);
  const saving = ref(false);
  const error = ref(null);

  const history = ref([]);
  const historyFeatureKey = ref(null);
  const historyLoading = ref(false);
  const pagination = reactive({
    current_page: 1,
    last_page: 1,
    per_page: 20,
    total: 0,
  });

  function statusOf(featureKey) {
    return catalog.value.find((f) => f.key === featureKey)?.status ?? "active";
  }

  function maintenanceMessageOf(featureKey) {
    return (
      catalog.value.find((f) => f.key === featureKey)?.maintenance_message ??
      null
    );
  }

  /** Whether a menu item for this permission should be hidden from the nav. */
  function isNavigationHiddenForPermission(permissionSlug) {
    const key = featureKeyForPermission(permissionSlug);
    if (!key) return false;
    return statusOf(key) === "disabled";
  }

  /** Best-effort load that never throws — used by the router guard. */
  async function ensureCatalog() {
    if (catalogLoaded.value) return catalog.value;
    try {
      await fetchCatalog();
    } catch {
      // Keep defaults: catalog stays empty, every feature treated as active.
    }
    return catalog.value;
  }

  async function fetchCatalog() {
    loading.value = true;
    error.value = null;
    try {
      const { data } = await api.get("/features");
      catalog.value = data.data ?? [];
      catalogLoaded.value = true;
      return catalog.value;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to load feature status.");
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function fetchAdminCatalog() {
    loading.value = true;
    error.value = null;
    try {
      const { data } = await api.get("/admin/features");
      adminCatalog.value = data.data ?? [];
      await ensureCatalog();
      return adminCatalog.value;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to load feature catalog.");
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function setStatus(featureKey, { status, note, maintenance_message }) {
    saving.value = true;
    error.value = null;
    try {
      const { data } = await api.put(`/admin/features/${featureKey}/status`, {
        status,
        note: note || undefined,
        maintenance_message: maintenance_message || undefined,
      });
      catalogLoaded.value = false;
      await ensureCatalog();
      return data.data;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to update feature status.");
      throw err;
    } finally {
      saving.value = false;
    }
  }

  async function fetchHistory(featureKey, { page = 1, per_page = 20 } = {}) {
    historyLoading.value = true;
    error.value = null;
    try {
      const { data } = await api.get(`/admin/features/${featureKey}/history`, {
        params: { page, per_page },
      });
      historyFeatureKey.value = featureKey;
      history.value = data.data ?? [];
      Object.assign(pagination, {
        current_page: data.current_page ?? 1,
        last_page: data.last_page ?? 1,
        per_page: data.per_page ?? per_page,
        total: data.total ?? history.value.length,
      });
      return history.value;
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to load feature history.");
      throw err;
    } finally {
      historyLoading.value = false;
    }
  }

  return {
    catalog,
    adminCatalog,
    catalogLoaded,
    loading,
    saving,
    error,
    history,
    historyFeatureKey,
    historyLoading,
    pagination,

    statusOf,
    maintenanceMessageOf,
    isNavigationHiddenForPermission,
    ensureCatalog,
    fetchCatalog,
    fetchAdminCatalog,
    setStatus,
    fetchHistory,
  };
});