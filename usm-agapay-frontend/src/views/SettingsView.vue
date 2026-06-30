<template>
  <div class="app-page">
    <AppPageHeader
      kicker="System preferences"
      title="Settings"
      subtitle="Manage your application experience, appearance, and accessibility."
    />

    <div class="space-y-6">
      <!-- Appearance Section -->
      <section class="editorial-card overflow-hidden motion-reduce:animate-none animate-slide-up" style="animation-delay: 0ms;">
        <header class="px-4 sm:px-5 py-4 border-b border-border flex items-center gap-2">
          <Monitor :size="16" class="text-muted-foreground" />
          <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">Appearance</p>
            <h3 class="mt-0.5 text-lg font-semibold text-foreground">Theme</h3>
          </div>
        </header>
        <div class="p-4 sm:p-6">
          <div class="flex flex-col gap-4 max-w-xl">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
              <div>
                <div class="font-medium">Dark Mode</div>
                <div class="text-sm text-muted-foreground">Toggle the system color theme</div>
              </div>
              <button
                @click="ui.toggleTheme()"
                class="relative inline-flex h-11 w-11 min-h-11 min-w-11 shrink-0 items-center cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
                :class="ui.isDark ? 'bg-foreground' : 'bg-slate-200 dark:bg-slate-700'"
                role="switch"
                :aria-checked="ui.isDark"
              >
                <span
                  class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition-transform duration-200"
                  :class="ui.isDark ? 'translate-x-5' : 'translate-x-0'"
                />
              </button>
            </div>

            <hr class="border-border my-2" />

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4 opacity-50 pointer-events-none">
              <div>
                <div class="font-medium">High Contrast (Beta)</div>
                <div class="text-sm text-muted-foreground">Increase legibility across the app</div>
              </div>
              <button
                aria-hidden="true"
                tabindex="-1"
                class="relative inline-flex h-11 w-11 min-h-11 min-w-11 shrink-0 items-center cursor-not-allowed rounded-full border-2 border-transparent bg-slate-200 dark:bg-slate-700"
              >
                <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 translate-x-0" />
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- Language Section -->
      <section class="editorial-card overflow-hidden motion-reduce:animate-none animate-slide-up" style="animation-delay: 80ms;">
        <header class="px-4 sm:px-5 py-4 border-b border-border flex items-center gap-2">
          <Globe :size="16" class="text-muted-foreground" />
          <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">Language</p>
            <h3 class="mt-0.5 text-lg font-semibold text-foreground">Language & Region</h3>
          </div>
        </header>
        <div class="p-4 sm:p-6">
          <div class="form-field max-w-sm">
            <label class="form-label" for="system-language">System Language</label>
            <select
              id="system-language"
              :value="locale"
              class="input min-h-11"
              @change="onLanguageChange($event.target.value)"
            >
              <option v-for="loc in availableLocales" :key="loc.code" :value="loc.code">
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
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { Monitor, Globe, Check } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { useUiStore } from '@/stores/ui';
import { useI18n } from '@/composables/useI18n';

const ui = useUiStore();
const { locale, availableLocales, setLocale } = useI18n();

const languageSavedAt = ref(0);
let savedTimer = null;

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
  }
}
</script>
