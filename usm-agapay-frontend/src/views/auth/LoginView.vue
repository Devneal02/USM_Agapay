<template>
  <div class="min-h-screen bg-background flex font-sans">
    <!-- ── Left editorial panel ────────────────────────────────────── -->
    <aside class="hidden lg:flex flex-col justify-between relative overflow-hidden grain w-[52%] xl:w-[55%] px-12 xl:px-20 py-12"
           style="background: var(--color-background);">
      <!-- Subtle emerald orb -->
      <div class="absolute -top-40 -right-40 w-[32rem] h-[32rem] rounded-full pointer-events-none motion-safe:animate-fade-orb"
           style="background: radial-gradient(circle, color-mix(in srgb, var(--color-primary) 12%, transparent), transparent 70%);"
           aria-hidden="true" />
      <div class="absolute -bottom-32 -left-24 w-[24rem] h-[24rem] rounded-full pointer-events-none motion-safe:animate-fade-orb-slow"
           style="background: radial-gradient(circle, color-mix(in srgb, var(--color-primary) 6%, transparent), transparent 70%);"
           aria-hidden="true" />

      <!-- Top: brand mark -->
      <div class="relative z-10 motion-safe:animate-rise" style="animation-delay: 60ms;">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-md bg-white flex items-center justify-center motion-safe:transition-transform motion-safe:duration-300 overflow-hidden"
               style="box-shadow: 0 4px 14px -4px color-mix(in srgb, var(--color-primary) 45%, transparent);">
            <img src="/logo.png" alt="USM Agapay Logo" class="w-full h-full object-contain p-0.5" />
          </div>
          <div>
            <p class="text-base font-medium text-foreground leading-none">{{ t('brand.name') }}</p>
            <p class="font-sans text-[10px] tracking-[0.14em] uppercase text-muted-foreground mt-1">{{ t('brand.tagline') }}</p>
          </div>
        </div>
      </div>

      <!-- Middle: editorial hero -->
      <div class="relative z-10 max-w-xl">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium motion-safe:animate-rise"
           style="animation-delay: 160ms;">
          {{ t('login.editorial.kicker') }}
        </p>

        <h1 class="mt-5 text-foreground motion-safe:animate-rise text-balance font-semibold"
            style="font-size: clamp(2.75rem, 4.4vw, 4.5rem); line-height: 1.02; letter-spacing: -0.025em;">
          {{ t('login.editorial.headline') }}<br />
          <span style="color: var(--color-primary);">{{ t('login.editorial.headlineAccent') }}</span>
        </h1>

        <p class="mt-6 max-w-md text-base leading-relaxed text-muted-foreground text-pretty motion-safe:animate-rise"
           style="animation-delay: 360ms;">
          {{ t('login.editorial.description') }}
        </p>


      </div>

      <!-- Bottom: university attribution -->
      <div class="relative z-10 flex items-center gap-2 text-muted-foreground motion-safe:animate-rise"
           style="animation-delay: 660ms;">
        <Building2 :size="12" aria-hidden="true" />
        <p class="text-[11px] tracking-[0.14em]">{{ t('login.editorial.attribution') }}</p>
      </div>
    </aside>

    <!-- ── Right form panel ───────────────────────────────────────── -->
    <main class="flex-1 flex flex-col items-center justify-center p-6 sm:p-8 relative"
          style="background: var(--color-card);">
          
      <!-- Top controls (Theme & Language) -->
      <div class="absolute top-4 right-4 sm:top-6 sm:right-6 flex items-center gap-2 z-10 motion-safe:animate-rise" style="animation-delay: 100ms;">
        <LanguageSwitcher />
        <button @click="ui.toggleTheme()"
                class="p-2 rounded-md hover:bg-muted text-muted-foreground transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                :aria-label="t('nav.header.toggleTheme')" :title="t('nav.header.toggleTheme')">
          <Moon v-if="ui.isDark" size="16" />
          <Sun v-else size="16" />
        </button>
      </div>

      <div class="w-full max-w-[360px] motion-safe:animate-rise" style="animation-delay: 240ms;">
        <!-- Mobile brand mark -->
        <div class="flex items-center gap-3 mb-10 lg:hidden">
          <div class="w-10 h-10 rounded-md bg-white flex items-center justify-center overflow-hidden shadow-sm">
            <img src="/logo.png" alt="USM Agapay Logo" class="w-full h-full object-contain p-0.5" />
          </div>
          <div>
            <p class="text-base font-medium text-foreground leading-none">{{ t('brand.name') }}</p>
            <p class="text-[10px] tracking-[0.14em] uppercase text-muted-foreground mt-1">{{ t('brand.tagline') }}</p>
          </div>
        </div>

        <!-- Heading -->
        <div class="mb-7">
          <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
            {{ t('login.signInLabel') }}
          </p>
          <h2 class="mt-2 text-foreground text-balance font-semibold"
              style="font-size: 28px; line-height: 1.15; letter-spacing: -0.015em;">
            {{ t('login.title') }}.
          </h2>
          <p class="mt-2 text-sm text-muted-foreground text-pretty">
            {{ t('login.subtitle') }}
          </p>
        </div>

        <!-- Error alert -->
        <div v-if="errorMessage"
             class="mb-4 flex items-start gap-2 p-3 rounded-md bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 text-red-600 dark:text-red-400 text-sm motion-safe:animate-slide-down"
             role="alert">
          <AlertCircle :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>{{ errorMessage }}</span>
        </div>

        <!-- Email/Password Login Form -->
        <form @submit.prevent="handleEmailSignIn" class="w-full mb-6">
          <div class="space-y-4">
            <div>
              <label for="email" class="block text-sm font-medium text-foreground mb-1.5">{{ t('login.email') }}</label>
              <input id="email" v-model="email" type="email" required
                     class="w-full px-3 py-2.5 border border-border rounded-lg bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all duration-200 shadow-sm"
                     :placeholder="t('login.emailPlaceholder')" />
            </div>
            <div>
              <label for="password" class="block text-sm font-medium text-foreground mb-1.5">{{ t('login.password') }}</label>
              <input id="password" v-model="password" type="password" required
                     class="w-full px-3 py-2.5 border border-border rounded-lg bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all duration-200 shadow-sm"
                     :placeholder="t('login.passwordPlaceholder')" />
            </div>
            <button type="submit" :disabled="isLoading"
                    class="w-full flex items-center justify-center gap-2 bg-primary text-primary-foreground rounded-lg px-4 py-3 hover:bg-primary/90 transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-card shadow-sm disabled:opacity-50 disabled:cursor-not-allowed font-semibold motion-safe:hover:-translate-y-px motion-safe:active:translate-y-0 motion-safe:active:scale-[0.99] motion-reduce:transform-none">
              <span v-if="isLoading" class="w-4 h-4 border-2 border-primary-foreground border-t-transparent rounded-full motion-safe:animate-spin" aria-hidden="true" />
              <span>{{ isLoading ? t('login.submitting') : t('login.submit') }}</span>
            </button>
          </div>
        </form>

        <!-- Divider -->
        <div class="relative flex items-center mb-6">
          <div class="flex-grow border-t border-border"></div>
          <span class="shrink-0 px-3 text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
            {{ t('login.orContinueWith') }}
          </span>
          <div class="flex-grow border-t border-border"></div>
        </div>

        <!-- Google SSO -->
        <button
          @click="handleGoogleSignIn"
          :disabled="isLoading"
          class="w-full flex items-center justify-center gap-2.5 bg-card border-2 border-border rounded-lg px-4 py-3 hover:border-primary/50 transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-card motion-safe:hover:-translate-y-px motion-safe:active:translate-y-0 motion-safe:active:scale-[0.99] motion-reduce:transform-none shadow-sm font-semibold disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <svg v-if="!isLoading" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
            <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.565 24 12.255 24z"/>
            <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 000 10.76l3.98-3.09z"/>
            <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.69 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
          </svg>
          <span v-else class="w-4 h-4 border-2 border-primary border-t-transparent rounded-full motion-safe:animate-spin" aria-hidden="true" />
          <span class="text-sm text-foreground">{{ isLoading ? t('login.redirecting') : t('login.continueWithGoogle') }}</span>
        </button>

        <!-- Editorial rule — demo access divider -->
        <div v-if="showDemoLogin">
          <button @click="isDemoVisible = !isDemoVisible" type="button" class="editorial-rule w-full text-center hover:text-foreground transition-colors cursor-pointer">
            {{ t('login.demoLogin') }}
          </button>

          <!-- Demo access — cleaner, 2x2 grid -->
          <div v-if="isDemoVisible" class="grid grid-cols-2 gap-2 mt-4 motion-safe:animate-slide-down">
            <button
              v-for="role in ROLES"
              :key="role.key"
              @click="handleDemoSignIn(role.key)"
              :disabled="isLoading"
              :class="['group flex items-center gap-2.5 px-3 py-2.5 rounded-md border text-left transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 focus-visible:ring-offset-card motion-safe:hover:-translate-y-px motion-safe:active:translate-y-0 motion-reduce:transform-none disabled:opacity-50 disabled:cursor-not-allowed',
                        'border-border bg-card hover:border-primary/40 hover:bg-muted']"
            >
              <span class="shrink-0 w-7 h-7 rounded flex items-center justify-center bg-muted text-muted-foreground transition-colors group-hover:bg-primary/10 group-hover:text-primary"
                    aria-hidden="true">
                <component :is="role.icon" :size="14" />
              </span>
              <span class="flex-1 min-w-0">
                <span class="block text-foreground text-sm font-semibold leading-tight">{{ role.label || t(`login.demoRoles.${role.key}.label`) }}</span>
                <span class="block text-muted-foreground text-[10px] tracking-[0.14em] uppercase mt-0.5">{{ role.tag || t(`login.demoRoles.${role.key}.tag`) }}</span>
              </span>
            </button>
          </div>
        </div>
      </div>

      <p class="text-muted-foreground absolute bottom-6 tabular-nums text-[11px]">
        {{ t('login.copyright', { year: new Date().getFullYear() }) }}
      </p>
    </main>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { GraduationCap, Shield, Clock, Ticket, Building2, AlertCircle, Sun, Moon } from 'lucide-vue-next';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import { useI18n } from '@/composables/useI18n';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const ui = useUiStore();
const { t } = useI18n();

// Vite sets import.meta.env.PROD = true when building for production.
// Hide demo buttons in production builds unless explicitly enabled via env or query.
const showDemoLogin = computed(() => {
  return !import.meta.env.PROD || 
         import.meta.env.VITE_ENABLE_DEMO_LOGIN === 'true' || 
         route.query.demo === 'true';
});

const isLoading = ref(false);
const localError = ref(null);

const email = ref('');
const password = ref('');
const isDemoVisible = ref(false);

const ROLES = [
  { key: 'client_1',        icon: Ticket,    label: 'QA Client 1',       tag: 'Client' },
  { key: 'client_2',        icon: Ticket,    label: 'QA Client 2',       tag: 'Client' },
  { key: 'service_staff_1', icon: Clock,     label: 'QA Staff 1',        tag: 'Service Staff' },
  { key: 'service_staff_2', icon: Clock,     label: 'QA Staff 2',        tag: 'Service Staff' },
  { key: 'office_admin_1',  icon: Building2, label: 'QA Office Admin 1', tag: 'Office Admin' },
  { key: 'office_admin_2',  icon: Building2, label: 'QA Office Admin 2', tag: 'Office Admin' },
  { key: 'system_admin',    icon: Shield,    label: 'QA System Admin',   tag: 'Platform' },
];

const errorMessage = computed(() => {
  if (localError.value) return localError.value;
  if (auth.error) return auth.error;
  const reason = route.query.reason;
  if (!reason) return null;
  const reasonKey = {
    suspended:    'login.errors.suspended',
    disabled:     'login.errors.disabled',
    conflict:     'login.errors.conflict',
    oauth_failed: 'login.errors.oauthFailed',
    oauth_state:  'login.errors.oauthState',
  }[reason];
  if (reasonKey) return t(reasonKey);
  return route.query.message ?? t('login.errors.generic');
});

async function handleGoogleSignIn() {
  if (isLoading.value) return;
  isLoading.value = true;
  localError.value = null;
  try {
    const { data } = await api.get('/auth/google/redirect');
    window.location.href = data.redirect_url;
  } catch {
    localError.value = t('login.errors.googleStartFailed');
    isLoading.value = false;
  }
}

async function handleEmailSignIn() {
  if (isLoading.value) return;
  if (!email.value || !password.value) {
    localError.value = t('login.errors.missingCredentials') || 'Please enter both email and password.';
    return;
  }
  
  isLoading.value = true;
  localError.value = null;
  try {
    const data = await auth.loginWithEmail(email.value, password.value);
    
    const getDest = (roleKey) => {
      if (roleKey === 'service_staff' || roleKey?.startsWith('service_staff')) return '/queue';
      return '/dashboard';
    };
    const dest = getDest(data.user.role);
    await router.push(route.query.redirect?.toString() || dest);
  } catch {
    localError.value = auth.error ?? t('login.errors.signInFailed');
  } finally {
    isLoading.value = false;
  }
}

async function handleDemoSignIn(roleKey) {
  if (isLoading.value) return;
  isLoading.value = true;
  localError.value = null;
  try {
    await auth.loginWithDemo(roleKey);
    const getDest = (key) => {
      if (key.startsWith('service_staff')) return '/queue';
      return '/dashboard';
    };
    const dest = getDest(roleKey);
    await router.push(route.query.redirect?.toString() || dest);
  } catch {
    localError.value = auth.error ?? t('login.errors.signInFailed');
  } finally {
    isLoading.value = false;
  }
}
</script>

<style scoped>
/* ── Editorial entrance: subtle rise + fade ─────────────────────── */
@keyframes editorial-rise {
  from { opacity: 0; transform: translateY(12px); }
  to   { opacity: 1; transform: translateY(0); }
}
@keyframes editorial-orb {
  from { opacity: 0; transform: scale(0.92); }
  to   { opacity: 1; transform: scale(1); }
}

.animate-rise {
  animation: editorial-rise 700ms cubic-bezier(0.16, 1, 0.3, 1) both;
}
.animate-fade-orb {
  animation: editorial-orb 1200ms cubic-bezier(0.16, 1, 0.3, 1) 200ms both;
}
.animate-fade-orb-slow {
  animation: editorial-orb 1500ms cubic-bezier(0.16, 1, 0.3, 1) 400ms both;
}

@media (prefers-reduced-motion: reduce) {
  .animate-rise,
  .animate-fade-orb,
  .animate-fade-orb-slow {
    animation: none !important;
  }
}
</style>
