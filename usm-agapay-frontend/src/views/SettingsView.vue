<template>
  <div class="app-page">
    <AppPageHeader
      kicker="System preferences"
      title="Settings"
      subtitle="Manage your application experience, appearance, and accessibility."
    />

    <div class="space-y-6">
      <!-- Appearance Section -->
      <section
        class="editorial-card overflow-hidden motion-reduce:animate-none animate-slide-up"
        style="animation-delay: 0ms"
      >
        <header
          class="px-4 sm:px-5 py-4 border-b border-border flex items-center gap-2"
        >
          <Monitor :size="16" class="text-muted-foreground" />
          <div>
            <p
              class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium"
            >
              Appearance
            </p>
            <h3 class="mt-0.5 text-lg font-semibold text-foreground">Theme</h3>
          </div>
        </header>
        <div class="p-4 sm:p-6">
          <div class="flex flex-col gap-4 max-w-xl">
            <div>
              <h3 class="text-lg font-semibold text-foreground">Appearance settings</h3>
              <p class="text-sm text-muted-foreground">Update your account's appearance settings</p>
            </div>
            
            <div class="inline-flex items-center p-1 bg-muted rounded-xl border border-border w-fit mt-2">
              <button 
                @click="ui.setTheme('light')"
                class="flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-medium transition-colors"
                :class="ui.theme === 'light' ? 'bg-background shadow-sm text-foreground' : 'text-muted-foreground hover:text-foreground'"
              >
                <Sun :size="16" /> Light
              </button>
              <button 
                @click="ui.setTheme('dark')"
                class="flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-medium transition-colors"
                :class="ui.theme === 'dark' ? 'bg-background shadow-sm text-foreground' : 'text-muted-foreground hover:text-foreground'"
              >
                <Moon :size="16" /> Dark
              </button>
              <button 
                @click="ui.setTheme('system')"
                class="flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-medium transition-colors"
                :class="ui.theme === 'system' ? 'bg-background shadow-sm text-foreground' : 'text-muted-foreground hover:text-foreground'"
              >
                <Monitor :size="16" /> System
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- Language Section -->
      <section
        class="editorial-card overflow-hidden motion-reduce:animate-none animate-slide-up"
        style="animation-delay: 80ms"
      >
        <header
          class="px-4 sm:px-5 py-4 border-b border-border flex items-center gap-2"
        >
          <Globe :size="16" class="text-muted-foreground" />
          <div>
            <p
              class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium"
            >
              Language
            </p>
            <h3 class="mt-0.5 text-lg font-semibold text-foreground">
              Language & Region
            </h3>
          </div>
        </header>
        <div class="p-4 sm:p-6">
          <div class="form-field max-w-sm">
            <label class="form-label" for="system-language"
              >System Language</label
            >
            <select
              id="system-language"
              :value="locale"
              class="input min-h-11"
              @change="onLanguageChange($event.target.value)"
            >
              <option
                v-for="loc in availableLocales"
                :key="loc.code"
                :value="loc.code"
              >
                {{ loc.label }}
              </option>
            </select>
            <Transition
              enter-active-class="transition-all duration-300 ease-out motion-reduce:transition-none"
              enter-from-class="opacity-0 -translate-y-1"
              enter-to-class="opacity-100 translate-y-0"
              leave-active-class="transition-all duration-200 ease-in motion-reduce:transition-none"
              leave-from-class="opacity-100"
              leave-to-class="opacity-0 -translate-y-1"
            >
              <p
                v-if="languageSavedAt"
                class="text-xs text-emerald-700 dark:text-emerald-300 flex items-center gap-1.5"
                role="status"
                aria-live="polite"
              >
                <Check :size="12" />
                Language preference saved.
              </p>
            </Transition>
          </div>
        </div>
      </section>

      <!-- Admin: Cancellation Flag Settings (system_admin only) -->
      <section
        v-if="auth.isSystemAdmin"
        class="editorial-card overflow-hidden motion-reduce:animate-none animate-slide-up"
        style="animation-delay: 160ms"
      >
        <header
          class="px-4 sm:px-5 py-4 border-b border-border flex items-center gap-2"
        >
          <Shield :size="16" class="text-muted-foreground" />
          <div>
            <p
              class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium"
            >
              Administration
            </p>
            <h3 class="mt-0.5 text-lg font-semibold text-foreground">
              Cancellation Flag
            </h3>
          </div>
        </header>
        <div class="p-4 sm:p-6">
          <p class="text-sm text-muted-foreground mb-4">
            Configure the threshold and window for office/staff cancellation flagging.
          </p>
          <div class="flex flex-col gap-4 max-w-sm">
            <div class="form-field">
              <label class="form-label" for="flag-threshold">
                Rate Threshold (%)
              </label>
              <input
                id="flag-threshold"
                v-model.number="flagThreshold"
                type="number"
                min="1"
                max="100"
                class="input"
              />
              <p class="text-xs text-muted-foreground mt-1">
                Offices/staff above this cancellation rate are flagged.
              </p>
            </div>
            <div class="form-field">
              <label class="form-label" for="flag-window">
                Rolling Window (days)
              </label>
              <input
                id="flag-window"
                v-model.number="flagWindow"
                type="number"
                min="1"
                max="365"
                class="input"
              />
              <p class="text-xs text-muted-foreground mt-1">
                Number of days to look back for the rate calculation.
              </p>
            </div>
            <div class="flex items-center gap-3">
              <button
                type="button"
                class="btn btn-primary"
                :disabled="settingsStore.saving"
                @click="saveFlagSettings"
              >
                {{ settingsStore.saving ? "Saving..." : "Save" }}
              </button>
              <Transition
                enter-active-class="transition-all duration-300 ease-out motion-reduce:transition-none"
                enter-from-class="opacity-0 -translate-y-1"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition-all duration-200 ease-in motion-reduce:transition-none"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0 -translate-y-1"
              >
                <p
                  v-if="settingsSavedAt"
                  class="text-xs text-emerald-700 dark:text-emerald-300 flex items-center gap-1.5"
                  role="status"
                  aria-live="polite"
                >
                  <Check :size="12" />
                  Settings saved.
                </p>
              </Transition>
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from "vue";
import { Monitor, Globe, Check, Sun, Moon, Shield } from "lucide-vue-next";
import AppPageHeader from "@/components/AppPageHeader.vue";
import { useUiStore } from "@/stores/ui";
import { useI18n } from "@/composables/useI18n";
import { useAuthStore } from "@/stores/auth";
import { useSettingsStore } from "@/stores/settings";

const ui = useUiStore();
const auth = useAuthStore();
const settingsStore = useSettingsStore();
const { locale, availableLocales, setLocale } = useI18n();

const languageSavedAt = ref(0);
let savedTimer = null;

const flagThreshold = ref(20);
const flagWindow = ref(30);
const settingsSavedAt = ref(0);
let settingsSaveTimer = null;

onMounted(async () => {
  if (auth.isSystemAdmin) {
    await settingsStore.fetchSettings();
    flagThreshold.value = Number(settingsStore.settings.cancellation_flag_rate_threshold) || 20;
    flagWindow.value = Number(settingsStore.settings.cancellation_flag_window_days) || 30;
  }
});

watch(locale, () => {
  languageSavedAt.value = Date.now();
  if (savedTimer) clearTimeout(savedTimer);
  savedTimer = setTimeout(() => {
    languageSavedAt.value = 0;
  }, 1800);
});

function onLanguageChange(code) {
  if (code !== locale.value) {
    setLocale(code);
    ui.toastSuccess("Language preference saved");
  }
}

async function saveFlagSettings() {
  try {
    await settingsStore.updateSettings({
      cancellation_flag_rate_threshold: flagThreshold.value,
      cancellation_flag_window_days: flagWindow.value,
    });
    settingsSavedAt.value = Date.now();
    ui.toastSuccess("Settings saved successfully");
    if (settingsSaveTimer) clearTimeout(settingsSaveTimer);
    settingsSaveTimer = setTimeout(() => {
      settingsSavedAt.value = 0;
    }, 1800);
  } catch (error) {
    console.error("Failed to save settings", error);
    ui.toastError("Failed to save settings");
  }
}
</script>
