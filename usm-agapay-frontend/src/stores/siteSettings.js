import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '@/services/api';

export const useSiteSettingsStore = defineStore('siteSettings', () => {
    const data = ref(null);
    const loading = ref(false);
    const loaded = ref(false);

    const siteName = computed(() => data.value?.site_name || '');
    const tagline = computed(() => data.value?.tagline || '');
    const footerText = computed(() => data.value?.footer_text || '');
    const logoLightUrl = computed(() => data.value?.logo_light_url || null);
    const logoDarkUrl = computed(() => data.value?.logo_dark_url || null);
    const faviconUrl = computed(() => data.value?.favicon_url || null);

    function applyDocumentBranding() {
        if (!data.value) return;
        if (data.value.favicon_url) {
            let link = document.querySelector("link[rel='icon']");
            if (!link) {
                link = document.createElement('link');
                link.rel = 'icon';
                document.head.appendChild(link);
            }
            link.href = data.value.favicon_url;
        }
    }

    async function fetchSettings(force = false) {
        if (loaded.value && !force) return data.value;
        loading.value = true;
        try {
            const { data: body } = await api.get('/site');
            data.value = body.data ?? body;
            loaded.value = true;
            applyDocumentBranding();
        } catch (err) {
            console.error('Failed to load site settings:', err);
            // Ignore — the UI falls back to default branding.
        } finally {
            loading.value = false;
        }
        return data.value;
    }

    return {
        data, loading, loaded,
        siteName, tagline, footerText,
        logoLightUrl, logoDarkUrl, faviconUrl,
        fetchSettings,
    };
});
