<template>
  <div class="app-page">
    <AppPageHeader
      kicker="Administration"
      title="Site Settings"
      subtitle="Manage your site branding, name, and footer."
    />

    <div v-if="loading" class="space-y-4 mt-6">
      <SkeletonLoader v-for="n in 4" :key="n" type="card" />
    </div>

    <form v-else @submit.prevent="save" class="mt-6 space-y-6 max-w-none">
      <!-- Site Name & Tagline -->
      <section class="editorial-card overflow-hidden">
        <header class="px-4 sm:px-5 py-4 border-b border-border">
          <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">Branding</p>
            <h3 class="mt-0.5 text-lg font-semibold text-foreground">Site Identity</h3>
          </div>
        </header>
        <div class="p-4 sm:p-6 space-y-4">
          <div class="form-field">
            <label class="form-label" for="site-name">Site Name</label>
            <input id="site-name" v-model="form.site_name" type="text" class="input" maxlength="255" />
          </div>
          <div class="form-field">
            <label class="form-label" for="tagline">Tagline</label>
            <input id="tagline" v-model="form.tagline" type="text" class="input" maxlength="255" placeholder="Optional" />
          </div>
        </div>
      </section>

      <!-- Logos -->
      <section class="editorial-card overflow-hidden">
        <header class="px-4 sm:px-5 py-4 border-b border-border">
          <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">Branding</p>
            <h3 class="mt-0.5 text-lg font-semibold text-foreground">Logos &amp; Favicon</h3>
          </div>
        </header>
        <div class="p-4 sm:p-6">
          <div class="grid gap-6 sm:grid-cols-2">
            <div class="space-y-6">
              <div class="form-field">
                <label class="form-label">Logo (Light Mode)</label>
                <p class="text-xs text-muted-foreground mb-2">PNG, SVG, or JPG. Max 2MB.</p>
                <div class="flex items-center gap-4">
                  <div v-if="logoLightPreview" class="w-20 h-20 rounded-lg border border-border bg-white flex items-center justify-center p-2 shadow-xs overflow-hidden">
                    <img :src="logoLightPreview" alt="Logo light preview" class="max-w-full max-h-full object-contain" />
                  </div>
                  <div v-else class="w-20 h-20 rounded-lg border border-border bg-muted/30 flex items-center justify-center text-muted-foreground/40">
                    <ImageIcon :size="28" />
                  </div>
                  <div class="flex flex-col gap-1.5">
                    <label class="btn btn-ghost cursor-pointer text-sm">
                      <Upload :size="14" class="mr-1.5" />
                      {{ form.logo_light ? form.logo_light.name : 'Choose file' }}
                      <input type="file" accept="image/png,image/svg+xml,image/jpeg" class="sr-only" @change="onFileChange('logo_light', $event)" />
                    </label>
                    <button v-if="form.logo_light" type="button" class="text-xs text-destructive hover:underline text-left" @click="removeFile('logo_light')">Remove</button>
                  </div>
                </div>
              </div>

              <div class="form-field">
                <label class="form-label">Logo (Dark Mode)</label>
                <p class="text-xs text-muted-foreground mb-2">PNG, SVG, or JPG. Max 2MB.</p>
                <div class="flex items-center gap-4">
                  <div v-if="logoDarkPreview" class="w-20 h-20 rounded-lg border border-border bg-gray-900 flex items-center justify-center p-2 shadow-xs overflow-hidden">
                    <img :src="logoDarkPreview" alt="Logo dark preview" class="max-w-full max-h-full object-contain" />
                  </div>
                  <div v-else class="w-20 h-20 rounded-lg border border-border bg-muted/30 flex items-center justify-center text-muted-foreground/40">
                    <ImageIcon :size="28" />
                  </div>
                  <div class="flex flex-col gap-1.5">
                    <label class="btn btn-ghost cursor-pointer text-sm">
                      <Upload :size="14" class="mr-1.5" />
                      {{ form.logo_dark ? form.logo_dark.name : 'Choose file' }}
                      <input type="file" accept="image/png,image/svg+xml,image/jpeg" class="sr-only" @change="onFileChange('logo_dark', $event)" />
                    </label>
                    <button v-if="form.logo_dark" type="button" class="text-xs text-destructive hover:underline text-left" @click="removeFile('logo_dark')">Remove</button>
                  </div>
                </div>
              </div>
            </div>

            <div class="space-y-6">
              <div class="form-field">
                <label class="form-label">Favicon</label>
                <p class="text-xs text-muted-foreground mb-2">ICO, PNG, or SVG. Max 1MB.</p>
                <div class="flex items-center gap-4">
                  <div v-if="faviconPreview" class="w-10 h-10 rounded-lg border border-border bg-card flex items-center justify-center p-1 shadow-xs overflow-hidden">
                    <img :src="faviconPreview" alt="Favicon preview" class="max-w-full max-h-full object-contain" />
                  </div>
                  <div v-else class="w-10 h-10 rounded-lg border border-border bg-muted/30 flex items-center justify-center text-muted-foreground/40">
                    <ImageIcon :size="18" />
                  </div>
                  <div class="flex flex-col gap-1.5">
                    <label class="btn btn-ghost cursor-pointer text-sm">
                      <Upload :size="14" class="mr-1.5" />
                      {{ form.favicon ? form.favicon.name : 'Choose file' }}
                      <input type="file" accept="image/x-icon,image/png,image/svg+xml" class="sr-only" @change="onFileChange('favicon', $event)" />
                    </label>
                    <button v-if="form.favicon" type="button" class="text-xs text-destructive hover:underline text-left" @click="removeFile('favicon')">Remove</button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Footer -->
      <section class="editorial-card overflow-hidden">
        <header class="px-4 sm:px-5 py-4 border-b border-border">
          <div>
            <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">Content</p>
            <h3 class="mt-0.5 text-lg font-semibold text-foreground">Footer</h3>
          </div>
        </header>
        <div class="p-4 sm:p-6">
          <div class="form-field">
            <label class="form-label" for="footer-text">Footer Text</label>
            <textarea id="footer-text" v-model="form.footer_text" class="input resize-none" rows="3" maxlength="1000" placeholder="Optional"></textarea>
          </div>
        </div>
      </section>

      <!-- Actions -->
      <div class="flex items-center gap-3 pb-8">
        <button type="submit" class="btn btn-primary" :disabled="saving">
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
import { Image as ImageIcon, Upload, Check } from 'lucide-vue-next';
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

const existingUrls = ref({
  logo_light_url: null,
  logo_dark_url: null,
  favicon_url: null,
});

const logoLightPreview = computed(() => {
  if (form.value.logo_light) return URL.createObjectURL(form.value.logo_light);
  return existingUrls.value.logo_light_url;
});

const logoDarkPreview = computed(() => {
  if (form.value.logo_dark) return URL.createObjectURL(form.value.logo_dark);
  return existingUrls.value.logo_dark_url;
});

const faviconPreview = computed(() => {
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

function onFileChange(field, event) {
  const file = event.target.files?.[0];
  if (file) {
    form.value[field] = file;
  }
}

function removeFile(field) {
  form.value[field] = null;
}

async function save() {
  saving.value = true;
  try {
    const payload = new FormData();
    payload.append('site_name', form.value.site_name);
    if (form.value.tagline) payload.append('tagline', form.value.tagline);
    if (form.value.footer_text) payload.append('footer_text', form.value.footer_text);
    if (form.value.logo_light) payload.append('logo_light', form.value.logo_light);
    if (form.value.logo_dark) payload.append('logo_dark', form.value.logo_dark);
    if (form.value.favicon) payload.append('favicon', form.value.favicon);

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
