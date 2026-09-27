<template>
  <Teleport to="body">
    <section
      v-if="visible"
      role="region"
      aria-labelledby="cookie-notice-title"
      class="fixed inset-x-3 bottom-3 z-[80] mx-auto max-w-3xl rounded-xl border border-border bg-card p-4 text-foreground shadow-xl sm:p-5 max-h-[70dvh] overflow-y-auto"
    >
      <h2 id="cookie-notice-title" class="text-base font-semibold">Cookies and browser storage</h2>
      <p class="mt-2 text-sm text-muted-foreground">
        Agapay uses cookies and browser storage for secure sign-in, your preferences, and ticket drafts.
        We do not use advertising or third-party analytics trackers. There are no optional tracking cookies to accept or reject.
      </p>
      <p class="mt-2 text-xs text-muted-foreground">Your acknowledgement is remembered for this account on this browser.</p>
      <div class="mt-4 flex flex-wrap items-center justify-end gap-3">
        <RouterLink to="/cookies" class="btn btn-ghost">Read cookie policy</RouterLink>
        <button type="button" class="btn btn-primary" @click="notice.acknowledge">Got it</button>
      </div>
    </section>
  </Teleport>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useCookieNoticeStore } from '@/stores/cookieNotice';

const route = useRoute();
const auth = useAuthStore();
const notice = useCookieNoticeStore();
const visible = computed(() => route.meta.requiresAuth && auth.isAuthenticated &&
  auth.user?.id != null && !auth.isImpersonating && !notice.acknowledged);
</script>
