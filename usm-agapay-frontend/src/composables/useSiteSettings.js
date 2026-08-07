/**
 * composables/useSiteSettings.js
 *
 * Composable over the site settings Pinia store. Components call this
 * instead of importing the store directly.
 */

import { useSiteSettingsStore } from '@/stores/siteSettings';
import { storeToRefs }           from 'pinia';

export function useSiteSettings() {
    const store = useSiteSettingsStore();
    const {
        data, loading, loaded,
        siteName, tagline, footerText,
        logoLightUrl, logoDarkUrl, faviconUrl,
    } = storeToRefs(store);

    return {
        // reactive state
        data, loading, loaded,
        siteName, tagline, footerText,
        logoLightUrl, logoDarkUrl, faviconUrl,
        // actions
        fetchSettings: store.fetchSettings,
    };
}
