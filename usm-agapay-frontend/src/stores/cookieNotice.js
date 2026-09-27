import { defineStore } from 'pinia';
import { computed, onScopeDispose, ref, watch } from 'vue';
import { useAuthStore } from '@/stores/auth';

// Bump when the storage notice materially changes so it is shown again.
export const COOKIE_NOTICE_VERSION = 1;

export const useCookieNoticeStore = defineStore('cookieNotice', () => {
  const auth = useAuthStore();
  const acknowledged = ref(false);
  const acknowledgedInMemory = new Set();
  const storageKey = computed(() => auth.user?.id == null ? null :
    `agapay_cookie_notice:v${COOKIE_NOTICE_VERSION}:user:${auth.user.id}`);

  function refresh() {
    const key = storageKey.value;
    acknowledged.value = false;
    if (!key) return;
    try {
      acknowledged.value = localStorage.getItem(key) === 'acknowledged';
    } catch { /* Restricted storage must not block sign-in or dismissal. */ }
    acknowledged.value ||= acknowledgedInMemory.has(key);
  }

  function acknowledge() {
    const key = storageKey.value;
    if (!key || auth.isImpersonating) return;
    acknowledgedInMemory.add(key);
    acknowledged.value = true;
    try { localStorage.setItem(key, 'acknowledged'); }
    catch { /* Remember for this running app when persistent storage is blocked. */ }
  }

  watch(storageKey, refresh, { immediate: true });
  const onStorage = (event) => {
    if (event.key === storageKey.value || event.key === null) refresh();
  };
  window.addEventListener('storage', onStorage);
  onScopeDispose(() => window.removeEventListener('storage', onStorage));

  return { acknowledged, acknowledge };
});
