import { defineStore } from "pinia";
import { ref } from "vue";
import api from "@/services/api";
import { apiErrorMessage } from "@/utils/format";

export const useSettingsStore = defineStore("settings", () => {
  const settings = ref({});
  const loading = ref(false);
  const saving = ref(false);
  const error = ref(null);

  async function fetchSettings() {
    loading.value = true;
    error.value = null;
    try {
      const { data } = await api.get("/settings");
      settings.value = data.data ?? {};
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to load settings.");
    } finally {
      loading.value = false;
    }
  }

  async function updateSettings(payload) {
    saving.value = true;
    error.value = null;
    try {
      await api.put("/settings", payload);
      Object.assign(settings.value, payload);
    } catch (err) {
      error.value = apiErrorMessage(err, "Failed to update settings.");
      throw err;
    } finally {
      saving.value = false;
    }
  }

  return { settings, loading, saving, error, fetchSettings, updateSettings };
});
