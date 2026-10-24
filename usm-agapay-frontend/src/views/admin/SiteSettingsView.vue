<template>
  <div class="app-page">
    <AppPageHeader
      title="Brand Settings"
      subtitle="Manage your site branding, name, and footer."
    />

    <div v-if="loading" class="space-y-4 mt-6">
      <SkeletonLoader v-for="n in 3" :key="n" type="card" />
    </div>

    <form v-else @submit.prevent="save" class="mt-6 space-y-6 max-w-none">
      <!-- Site Identity -->
      <section class="editorial-card overflow-hidden motion-reduce:animate-none animate-slide-up" style="animation-delay: 0ms">
        <header class="px-3.5 sm:px-5 py-3 sm:py-4 border-b border-border flex items-center gap-3">
          <Type :size="16" class="text-muted-foreground shrink-0" />
          <div>
            <h3 class="text-base sm:text-lg font-semibold text-foreground">Site Identity</h3>
            <p class="text-xs text-muted-foreground mt-0.5">Set the name and tagline displayed across the platform.</p>
          </div>
        </header>
        <div class="p-3.5 sm:p-5 md:p-6 space-y-3 sm:space-y-4">
          <div class="form-field max-w-md">
            <label class="form-label" for="site-name">Site Name</label>
            <input id="site-name" v-model="form.site_name" type="text" class="input" maxlength="255" />
            <p class="text-xs text-muted-foreground mt-1">Appears in the sidebar, browser tab, and footer.</p>
          </div>
          <div class="form-field max-w-md">
            <label class="form-label" for="tagline">Tagline</label>
            <input id="tagline" v-model="form.tagline" type="text" class="input" maxlength="255" placeholder="e.g. University Ticketing System" />
          </div>
        </div>
      </section>

      <!-- Logos & Favicon -->
      <section class="editorial-card overflow-hidden motion-reduce:animate-none animate-slide-up" style="animation-delay: 60ms">
        <header class="px-3.5 sm:px-5 py-3 sm:py-4 border-b border-border flex items-center gap-3">
          <ImageIcon :size="16" class="text-muted-foreground shrink-0" />
          <div>
            <h3 class="text-base sm:text-lg font-semibold text-foreground">Logos & Favicon</h3>
            <p class="text-xs text-muted-foreground mt-0.5">Upload your light/dark mode logos and browser favicon.</p>
          </div>
        </header>
        <div class="p-3.5 sm:p-5 md:p-6">
          <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">

            <!-- Logo Light -->
            <div class="rounded-xl border border-border bg-card overflow-hidden">
              <div class="aspect-[3/2] flex items-center justify-center p-6 bg-muted/20 border-b border-border">
                <img v-if="logoLightPreview" :src="logoLightPreview" alt="Logo light preview" class="max-w-full max-h-full object-contain" />
                <div v-else class="flex flex-col items-center gap-2 text-muted-foreground/40">
                  <ImageIcon :size="32" />
                  <span class="text-xs">No logo set</span>
                </div>
              </div>
              <div class="p-3 space-y-2">
                <div class="flex items-center justify-between">
                  <div>
                    <p class="text-sm font-medium text-foreground">Light Mode</p>
                    <p class="text-[11px] text-muted-foreground">PNG, SVG, JPG · Max 2 MB</p>
                  </div>
                </div>
                <div v-if="form.logo_light" class="text-xs text-muted-foreground truncate px-0.5">
                  <span class="font-medium text-foreground">New:</span> {{ form.logo_light.name }}
                </div>
                <div class="flex items-center gap-2">
                  <label class="btn btn-ghost cursor-pointer text-xs flex-1 justify-center">
                    <RefreshCw :size="12" class="mr-1.5" />
                    {{ logoLightPreview ? 'Replace' : 'Upload' }}
                    <input type="file" accept="image/png,image/svg+xml,image/jpeg" class="sr-only" @change="onFileChange('logo_light', $event, 2)" />
                  </label>
                  <button
                    v-if="form.logo_light || existingUrls.logo_light_url"
                    type="button"
                    class="btn btn-ghost text-xs text-destructive hover:text-destructive"
                    @click="clearImage('logo_light')"
                  >
                    <Trash2 :size="12" class="mr-1" />
                    Remove
                  </button>
                </div>
              </div>
            </div>

            <!-- Logo Dark -->
            <div class="rounded-xl border border-border bg-card overflow-hidden">
              <div class="aspect-[3/2] flex items-center justify-center p-6 bg-muted/20 border-b border-border">
                <img v-if="logoDarkPreview" :src="logoDarkPreview" alt="Logo dark preview" class="max-w-full max-h-full object-contain" />
                <div v-else class="flex flex-col items-center gap-2 text-muted-foreground/40">
                  <ImageIcon :size="32" />
                  <span class="text-xs">No logo set</span>
                </div>
              </div>
              <div class="p-3 space-y-2">
                <div class="flex items-center justify-between">
                  <div>
                    <p class="text-sm font-medium text-foreground">Dark Mode</p>
                    <p class="text-[11px] text-muted-foreground">PNG, SVG, JPG · Max 2 MB</p>
                  </div>
                </div>
                <div v-if="form.logo_dark" class="text-xs text-muted-foreground truncate px-0.5">
                  <span class="font-medium text-foreground">New:</span> {{ form.logo_dark.name }}
                </div>
                <div class="flex items-center gap-2">
                  <label class="btn btn-ghost cursor-pointer text-xs flex-1 justify-center">
                    <RefreshCw :size="12" class="mr-1.5" />
                    {{ logoDarkPreview ? 'Replace' : 'Upload' }}
                    <input type="file" accept="image/png,image/svg+xml,image/jpeg" class="sr-only" @change="onFileChange('logo_dark', $event, 2)" />
                  </label>
                  <button
                    v-if="form.logo_dark || existingUrls.logo_dark_url"
                    type="button"
                    class="btn btn-ghost text-xs text-destructive hover:text-destructive"
                    @click="clearImage('logo_dark')"
                  >
                    <Trash2 :size="12" class="mr-1" />
                    Remove
                  </button>
                </div>
              </div>
            </div>

            <!-- Favicon -->
            <div class="rounded-xl border border-border bg-card overflow-hidden">
              <div class="aspect-[3/2] flex items-center justify-center p-6 bg-muted/20 border-b border-border">
                <div v-if="faviconPreview" class="w-16 h-16 rounded-xl border border-border bg-card shadow-sm flex items-center justify-center p-2 overflow-hidden">
                  <img :src="faviconPreview" alt="Favicon preview" class="max-w-full max-h-full object-contain" />
                </div>
                <div v-else class="flex flex-col items-center gap-2 text-muted-foreground/40">
                  <ImageIcon :size="32" />
                  <span class="text-xs">No favicon set</span>
                </div>
              </div>
              <div class="p-3 space-y-2">
                <div class="flex items-center justify-between">
                  <div>
                    <p class="text-sm font-medium text-foreground">Favicon</p>
                    <p class="text-[11px] text-muted-foreground">ICO, PNG, SVG · Max 1 MB</p>
                  </div>
                </div>
                <div v-if="form.favicon" class="text-xs text-muted-foreground truncate px-0.5">
                  <span class="font-medium text-foreground">New:</span> {{ form.favicon.name }}
                </div>
                <div class="flex items-center gap-2">
                  <label class="btn btn-ghost cursor-pointer text-xs flex-1 justify-center">
                    <RefreshCw :size="12" class="mr-1.5" />
                    {{ faviconPreview ? 'Replace' : 'Upload' }}
                    <input type="file" accept="image/x-icon,image/png,image/svg+xml" class="sr-only" @change="onFileChange('favicon', $event, 1)" />
                  </label>
                  <button
                    v-if="form.favicon || existingUrls.favicon_url"
                    type="button"
                    class="btn btn-ghost text-xs text-destructive hover:text-destructive"
                    @click="clearImage('favicon')"
                  >
                    <Trash2 :size="12" class="mr-1" />
                    Remove
                  </button>
                </div>
              </div>
            </div>

          </div>
        </div>
      </section>

      <!-- Footer -->
      <section class="editorial-card overflow-hidden motion-reduce:animate-none animate-slide-up" style="animation-delay: 120ms">
        <header class="px-3.5 sm:px-5 py-3 sm:py-4 border-b border-border flex items-center gap-3">
          <PanelBottom :size="16" class="text-muted-foreground shrink-0" />
          <div>
            <h3 class="text-base sm:text-lg font-semibold text-foreground">Footer</h3>
            <p class="text-xs text-muted-foreground mt-0.5">Customize the text shown at the bottom of every page.</p>
          </div>
        </header>
        <div class="p-3.5 sm:p-5 md:p-6">
          <div class="form-field max-w-md">
            <label class="form-label" for="footer-text">Footer Text</label>
            <input type="text" id="footer-text" v-model="form.footer_text" class="input" maxlength="255" placeholder="e.g. © 2026 University of Southern Mindanao" />
            <p class="text-xs text-muted-foreground mt-1">{{ form.footer_text?.length || 0 }} / 255 characters</p>
          </div>
        </div>
      </section>

      <!-- Actions -->
      <div class="flex items-center gap-3 pb-8">
        <button type="submit" class="btn btn-primary rounded-full w-36 h-8 text-xs justify-center transition-all duration-300 shrink-0" :disabled="saving">
          <Loader2 v-if="saving" :size="14" class="animate-spin mr-1.5" />
          <Save v-else :size="14" class="mr-1.5" />
          {{ saving ? 'Saving...' : 'Save Changes' }}
        </button>
        <Transition
          enter-active-class="transition-all duration-300 ease-out motion-reduce:transition-none"
          enter-from-class="opacity-0 -translate-y-1"
          enter-to-class="opacity-100 translate-y-0"
          leave-active-class="transition-all duration-200 ease-in motion-reduce:transition-none"
          leave-from-class="opacity-100"
          leave-to-class="opacity-0 -translate-y-1"
        >
          <p v-if="savedAt" class="text-xs text-emerald-700 dark:text-emerald-300 flex items-center gap-1.5" role="status" aria-live="polite">
            <Check :size="12" />
            Settings saved.
          </p>
        </Transition>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue';
import {
  Image as ImageIcon,
  RefreshCw,
  Trash2,
  Check,
  Type,
  PanelBottom,
  Loader2,
  Save,
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import { useUiStore } from '@/stores/ui';
import api from '@/services/api';
import { useSiteSettings } from '@/composables/useSiteSettings';
import { apiErrorMessage } from '@/utils/format';

const ui = useUiStore();
const { fetchSettings: refetchSiteSettings } = useSiteSettings();

const loading = ref(true);
const saving = ref(false);
const savedAt = ref(0);
let saveTimer = null;

const form = ref({
  site_name: '',
  tagline: '',
  footer_text: '',
  logo_light: null,
  logo_dark: null,
  favicon: null,
});

// Track fields where the user explicitly wants to remove an existing image
const removals = ref({
  logo_light: false,
  logo_dark: false,
  favicon: false,
});

const existingUrls = ref({
  logo_light_url: null,
  logo_dark_url: null,
  favicon_url: null,
});

const logoLightPreview = computed(() => {
  if (removals.value.logo_light) return null;
  if (form.value.logo_light) return URL.createObjectURL(form.value.logo_light);
  return existingUrls.value.logo_light_url;
});

const logoDarkPreview = computed(() => {
  if (removals.value.logo_dark) return null;
  if (form.value.logo_dark) return URL.createObjectURL(form.value.logo_dark);
  return existingUrls.value.logo_dark_url;
});

const faviconPreview = computed(() => {
  if (removals.value.favicon) return null;
  if (form.value.favicon) return URL.createObjectURL(form.value.favicon);
  return existingUrls.value.favicon_url;
});

async function fetchSettings() {
  loading.value = true;
  try {
    const { data } = await api.get('/admin/site');
    const s = data.data;
    form.value.site_name = s.site_name || '';
    form.value.tagline = s.tagline || '';
    form.value.footer_text = s.footer_text || '';
    existingUrls.value.logo_light_url = s.logo_light_url || null;
    existingUrls.value.logo_dark_url = s.logo_dark_url || null;
    existingUrls.value.favicon_url = s.favicon_url || null;
  } catch (err) {
    ui.toastError(apiErrorMessage(err, 'Failed to load site settings.'));
  } finally {
    loading.value = false;
  }
}

function onFileChange(field, event, maxMb) {
  const file = event.target.files?.[0];
  if (!file) return;

  const maxBytes = (maxMb || 2) * 1024 * 1024;
  if (file.size > maxBytes) {
    ui.toastError(`File is too large. Maximum size is ${maxMb} MB.`);
    event.target.value = '';
    return;
  }

  form.value[field] = file;
  removals.value[field] = false;
}

function clearImage(field) {
  form.value[field] = null;
  removals.value[field] = true;
}

async function save() {
  saving.value = true;
  try {
    const payload = new FormData();
    payload.append('site_name', form.value.site_name);
    payload.append('tagline', form.value.tagline || '');
    payload.append('footer_text', form.value.footer_text || '');

    for (const field of ['logo_light', 'logo_dark', 'favicon']) {
      if (form.value[field]) {
        payload.append(field, form.value[field]);
      } else if (removals.value[field]) {
        payload.append(`remove_${field}`, '1');
      }
    }

    const { data } = await api.post('/admin/site', payload, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    const s = data.data;
    existingUrls.value.logo_light_url = s.logo_light_url || null;
    existingUrls.value.logo_dark_url = s.logo_dark_url || null;
    existingUrls.value.favicon_url = s.favicon_url || null;
    form.value.logo_light = null;
    form.value.logo_dark = null;
    form.value.favicon = null;
    removals.value = { logo_light: false, logo_dark: false, favicon: false };

    await refetchSiteSettings(true);

    savedAt.value = Date.now();
    ui.toastSuccess('Site settings saved.');
    if (saveTimer) clearTimeout(saveTimer);
    saveTimer = setTimeout(() => { savedAt.value = 0; }, 1800);
  } catch (err) {
    ui.toastError(apiErrorMessage(err, 'Failed to save site settings.'));
  } finally {
    saving.value = false;
  }
}

onMounted(fetchSettings);
</script>
