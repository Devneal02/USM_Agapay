/**
 * composables/useI18n.js
 *
 * Composable over the i18n Pinia store.
 * Components call this instead of importing the store directly - same pattern
 * as useNotifications / useAuth.
 *
 * Exposes:
 *   locale           - ref<string>, the active locale code
 *   availableLocales - frozen array of { code, label } for switchers.
 *                      Read straight off the store because `storeToRefs`
 *                      does not wrap plain frozen values; returning it
 *                      here keeps the contract uniform for consumers.
 *   isReady          - ref<boolean>, true once the active locale's messages
 *                      are loaded
 *   t(key, fallback) - translate a dot-notation key
 *   setLocale(code)  - switch the active locale (persists + updates header)
 */

import { useI18nStore } from "@/stores/i18n";
import { storeToRefs } from "pinia";

export function useI18n() {
  const store = useI18nStore();
  const { locale, isReady } = storeToRefs(store);

  return {
    // reactive state
    locale,
    availableLocales: store.availableLocales,
    isReady,
    // actions (bound to the store, not refs - safe to destructure)
    t: store.t,
    setLocale: store.setLocale,
  };
}
