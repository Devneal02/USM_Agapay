<template>
  <div class="callback-shell" role="main" aria-live="polite">
    <!-- Success / loading state -->
    <div v-if="!failed" class="callback-card">
      <div class="spinner-ring" aria-hidden="true">
        <svg viewBox="0 0 52 52" fill="none">
          <circle class="track" cx="26" cy="26" r="22" stroke-width="3"/>
          <circle class="arc"   cx="26" cy="26" r="22" stroke-width="3"
                  stroke-dasharray="138" stroke-dashoffset="100"
                  stroke-linecap="round"/>
        </svg>
      </div>
      <p class="callback-msg">Completing sign-in…</p>
    </div>

    <!-- Error state -->
    <div v-else class="callback-card error-card">
      <div class="error-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
             stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"/>
          <line x1="12" y1="8" x2="12" y2="12"/>
          <line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
      </div>
      <p class="callback-msg">{{ errorMessage }}</p>
      <button id="btn-retry-signin" class="retry-btn" @click="goLogin">
        Try again
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const route  = useRoute();
const router = useRouter();
const store  = useAuthStore();

const failed       = ref(false);
const errorMessage = ref('Sign-in failed. Please try again.');

onMounted(async () => {
  const code = route.query.code;

  if (!code) {
    failed.value       = true;
    errorMessage.value = 'Invalid sign-in link. Please try again from the login page.';
    return;
  }

  try {
    const data = await Promise.race([
      store.loginWithGoogle(code),
      new Promise((_, reject) => setTimeout(() => reject(new Error('timedout')), 20000)),
    ]);

    const roleDest = {};
    const dest = roleDest[data?.user?.role] ?? store.safeHome();
    await router.replace(dest);
  } catch (err) {
    failed.value = true;
    if (err?.message === 'timedout') {
      errorMessage.value = 'Sign-in timed out. Please try again.';
      return;
    }
    const status = err.response?.status;

    if (status === 403) {
      const reason = err.response?.data?.message ?? '';
      if (reason.toLowerCase().includes('suspend')) {
        await router.replace('/auth/error?reason=suspended');
        return;
      }
      if (reason.toLowerCase().includes('disabled')) {
        await router.replace('/auth/error?reason=disabled');
        return;
      }
    }

    // Try multiple error-message keys the backend might use
    const msg =
      err.response?.data?.message ??
      err.response?.data?.error   ??
      err.response?.data?.msg     ??
      err.message                 ??
      null;

    errorMessage.value = msg ?? 'Sign-in could not be completed. Please try again.';
  }
});

function goLogin() {
  router.replace('/login');
}
</script>

<style scoped>
.callback-shell {
  min-height: 100dvh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #05080f;
  padding: 1.5rem;
}

.callback-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1.25rem;
  padding: 2.5rem 2rem;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 18px;
  backdrop-filter: blur(20px);
  box-shadow: 0 24px 48px rgba(0, 0, 0, 0.4);
  animation: pop-in 0.4s cubic-bezier(0.16, 1, 0.3, 1) both;
}

@keyframes pop-in {
  from { opacity: 0; transform: scale(0.95); }
  to   { opacity: 1; transform: scale(1); }
}

/* Spinner */
.spinner-ring svg {
  width: 56px;
  height: 56px;
  animation: spin 1.2s linear infinite;
}
.spinner-ring .track { stroke: rgba(255,255,255,0.08); }
.spinner-ring .arc {
  stroke: #6366f1;
  transform-origin: center;
  transition: stroke-dashoffset 0.35s ease;
}

@keyframes spin { to { transform: rotate(360deg); } }

/* Error icon */
.error-card { border-color: rgba(239, 68, 68, 0.25); }
.error-icon {
  width: 52px;
  height: 52px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: rgba(239, 68, 68, 0.12);
  color: #f87171;
}
.error-icon svg { width: 26px; height: 26px; }

.callback-msg {
  font-size: 0.9rem;
  color: rgba(255, 255, 255, 0.65);
  text-align: center;
  margin: 0;
  max-width: 260px;
  line-height: 1.5;
}

.retry-btn {
  margin-top: 0.25rem;
  padding: 0.6rem 1.5rem;
  border-radius: 8px;
  border: 1px solid rgba(255,255,255,0.12);
  background: rgba(255, 255, 255, 0.06);
  color: #e5e7eb;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: background 150ms, border-color 150ms;
}
.retry-btn:hover {
  background: rgba(255, 255, 255, 0.12);
  border-color: rgba(255, 255, 255, 0.22);
}
</style>
