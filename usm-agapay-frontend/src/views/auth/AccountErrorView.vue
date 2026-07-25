<template>
  <div class="error-shell" role="main">
    <!-- Background orbs (reuse design language from login page) -->
    <div class="orb orb-1" aria-hidden="true" />
    <div class="orb orb-2" aria-hidden="true" />

    <div class="error-card">
      <!-- Icon -->
      <div class="icon-wrap" :class="iconWrapClass" aria-hidden="true">
        <component :is="iconComponent" />
      </div>

      <!-- Heading + body -->
      <h1 class="error-heading">{{ config.heading }}</h1>
      <p class="error-body">{{ config.body }}</p>

      <!-- Actions -->
      <div class="error-actions">
        <button
          id="btn-error-back"
          class="btn-primary"
          @click="goLogin"
        >
          Back to Sign In
        </button>

        <a
          v-if="config.showContact"
          id="btn-error-contact"
          class="btn-secondary"
          :href="config.contactHref"
        >
          Contact Administrator
        </a>
      </div>

      <!-- Reference ID for support -->
      <p v-if="referenceId" class="reference-id">
        Reference: <code>{{ referenceId }}</code>
      </p>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';

const route  = useRoute();
const router = useRouter();

const reason     = computed(() => route.query.reason ?? 'unknown');
const referenceId = computed(() =>
  ['suspended', 'disabled'].includes(reason.value)
    ? `AGP-${Date.now().toString(36).toUpperCase()}`
    : null,
);

// Configuration per reason code
const configs = {
  suspended: {
    heading:     'Account Suspended',
    body:        'Your account has been temporarily suspended due to a policy violation. Please contact the university administrator to appeal or learn more.',
    showContact: true,
    contactHref: 'mailto:agapay.admin@usm.edu.ph',
    icon:        'icon-suspended',
    color:       'amber',
  },
  disabled: {
    heading:     'Account Disabled',
    body:        'Your account has been disabled by an administrator. This may be due to inactivity or a compliance issue. Please reach out to the administrator for assistance.',
    showContact: true,
    contactHref: 'mailto:agapay.admin@usm.edu.ph',
    icon:        'icon-disabled',
    color:       'red',
  },
  conflict: {
    heading:     'Account Conflict',
    body:        route.query.message
                   ? decodeURIComponent(route.query.message)
                   : 'A conflict was detected with your account identifiers. Please contact the support team.',
    showContact: true,
    contactHref: 'mailto:agapay.admin@usm.edu.ph',
    icon:        'icon-conflict',
    color:       'amber',
  },
  oauth_failed: {
    heading:     'Sign-In Failed',
    body:        'We could not complete the Google sign-in process. This may be a temporary issue. Please try again.',
    showContact: false,
    contactHref: null,
    icon:        'icon-error',
    color:       'red',
  },
  oauth_state: {
    heading:     'Sign-In Verification Failed',
    body:        'The sign-in request could not be verified. Please return to the sign-in page and try again.',
    showContact: false,
    contactHref: null,
    icon:        'icon-error',
    color:       'red',
  },
  no_account: {
    heading:     'No Account Found',
    body:        'No account is associated with this Google account. Please sign up first to create your account.',
    showContact: false,
    contactHref: null,
    icon:        'icon-error',
    color:       'amber',
  },
};

const config = computed(() => configs[reason.value] ?? {
  heading:     'Something Went Wrong',
  body:        'An unexpected error occurred. Please return to the sign-in page and try again.',
  showContact: false,
  contactHref: null,
  icon:        'icon-error',
  color:       'red',
});

const iconWrapClass = computed(() => `icon-${config.value.color}`);

function goLogin() {
  router.replace('/login');
}
</script>

<style scoped>
/* ── Shell ────────────────────────────────────────────────────── */
.error-shell {
  min-height: 100dvh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #05080f;
  padding: 1.5rem;
  position: relative;
  overflow: hidden;
  font-family: 'Inter', 'Outfit', system-ui, sans-serif;
}

.orb {
  position: absolute;
  border-radius: 9999px;
  filter: blur(90px);
  opacity: 0.25;
  pointer-events: none;
}
.orb-1 {
  width: 480px; height: 480px;
  background: radial-gradient(circle, #7f1d1d, #ef4444);
  top: -160px; right: -100px;
}
.orb-2 {
  width: 360px; height: 360px;
  background: radial-gradient(circle, #78350f, #f59e0b);
  bottom: -120px; left: -80px;
}

/* ── Card ─────────────────────────────────────────────────────── */
.error-card {
  position: relative;
  z-index: 10;
  width: 100%;
  max-width: 420px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1rem;
  padding: 2.75rem 2rem;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 20px;
  backdrop-filter: blur(24px);
  box-shadow: 0 32px 64px rgba(0, 0, 0, 0.5);
  animation: card-in 0.5s cubic-bezier(0.16, 1, 0.3, 1) both;
  text-align: center;
}

@keyframes card-in {
  from { opacity: 0; transform: translateY(24px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ── Icon ─────────────────────────────────────────────────────── */
.icon-wrap {
  width: 68px;
  height: 68px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 0.5rem;
}
.icon-red    { background: rgba(239, 68, 68, 0.15); color: #f87171; }
.icon-amber  { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }

.icon-wrap :deep(svg) { width: 32px; height: 32px; }

/* ── Text ─────────────────────────────────────────────────────── */
.error-heading {
  font-size: 1.35rem;
  font-weight: 800;
  color: #fff;
  margin: 0;
}

.error-body {
  font-size: 0.875rem;
  color: rgba(255, 255, 255, 0.5);
  line-height: 1.65;
  margin: 0;
  max-width: 320px;
}

/* ── Actions ──────────────────────────────────────────────────── */
.error-actions {
  display: flex;
  flex-direction: column;
  gap: 0.625rem;
  width: 100%;
  margin-top: 0.5rem;
}

.btn-primary {
  width: 100%;
  padding: 0.7rem 1.25rem;
  border-radius: 10px;
  border: none;
  background: linear-gradient(135deg, #1d4ed8, #6366f1);
  color: #fff;
  font-size: 0.9rem;
  font-weight: 600;
  cursor: pointer;
  transition: opacity 150ms, transform 150ms;
}
.btn-primary:hover {
  opacity: 0.9;
  transform: translateY(-1px);
}

.btn-secondary {
  width: 100%;
  padding: 0.7rem 1.25rem;
  border-radius: 10px;
  border: 1px solid rgba(255, 255, 255, 0.12);
  background: rgba(255, 255, 255, 0.06);
  color: rgba(255, 255, 255, 0.7);
  font-size: 0.9rem;
  font-weight: 500;
  cursor: pointer;
  text-decoration: none;
  display: inline-block;
  text-align: center;
  transition: background 150ms, border-color 150ms;
}
.btn-secondary:hover {
  background: rgba(255, 255, 255, 0.10);
  border-color: rgba(255, 255, 255, 0.20);
  color: #fff;
}

/* ── Reference ID ─────────────────────────────────────────────── */
.reference-id {
  font-size: 0.72rem;
  color: rgba(255, 255, 255, 0.25);
  margin: 0.5rem 0 0;
}
.reference-id code {
  font-family: 'Courier New', monospace;
}
</style>
