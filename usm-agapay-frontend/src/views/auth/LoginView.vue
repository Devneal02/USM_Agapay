<template>
  <AuthLayout mobileBg="/images/admin.png">
    <template #slideshow>
      <div class="hidden lg:flex relative w-[60%] h-screen overflow-hidden bg-zinc-950 flex-col">
        <img
          src="/images/admin.png"
          alt=""
          class="absolute inset-0 w-full h-full object-cover"
        />
        <div class="absolute inset-0 bg-gradient-to-br from-primary/40 via-primary/15 to-black/75" />
        <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/5 to-transparent" />

        <div class="relative z-10 flex items-center gap-4 px-12 xl:px-16 pt-10 xl:pt-14">
          <div class="w-12 h-12 rounded-lg bg-[#ffffff] flex items-center justify-center overflow-hidden shadow-sm">
            <img :src="logoLightUrl || '/logo.png'" alt="" class="w-full h-full object-contain p-1" />
          </div>
          <div>
            <p class="text-lg font-semibold text-[#ffffff]/90 tracking-tight">{{ siteName || t('brand.name') }}</p>
            <p class="text-xs uppercase tracking-[0.14em] text-[#ffffff]/45 mt-0.5 font-medium">{{ tagline || t('brand.tagline') }}</p>
          </div>
        </div>

        <div class="relative z-10 mt-auto px-12 xl:px-16 pb-20 xl:pb-24">
          <p class="text-xs font-semibold uppercase tracking-[0.2em] text-primary-300 mb-4">
            {{ t('login.slides.0.kicker') }}
          </p>
          <h2 class="text-[2rem] xl:text-[2.5rem] font-bold text-[#ffffff] leading-[1.08] tracking-[-0.02em] max-w-xl">
            {{ t('login.slides.0.heading') }}
          </h2>
          <p class="mt-5 text-sm xl:text-base text-[#ffffff]/65 leading-relaxed max-w-lg">
            {{ t('login.slides.0.description') }}
          </p>
        </div>
      </div>
    </template>

    <template #controls>
      <LanguageSwitcher />
      <button
        @click="ui.toggleTheme()"
        class="p-2 rounded-md hover:bg-muted text-muted-foreground transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
        :aria-label="t('nav.header.toggleTheme')"
        :title="t('nav.header.toggleTheme')"
      >
        <Moon v-if="ui.isDark" size="16" />
        <Sun v-else size="16" />
      </button>
    </template>

    <template #card>
      <AuthCard>

        <template #tabs>
          <AuthTabs
            :activeTab="activeTab"
            :tabs="tabs"
            @update:activeTab="activeTab = $event"
          />
        </template>

        <template #heading>
          <div class="text-center">
            <h2 class="text-[26px] font-bold text-foreground leading-tight tracking-[-0.02em]">
              {{ activeTab === 'login' ? t('login.welcomeBack') : t('login.createAccount') }}
            </h2>
            <p class="mt-2.5 text-sm text-muted-foreground leading-relaxed max-w-xs mx-auto">
              {{ activeTab === 'login' ? t('login.signInToContinue') : t('login.signUpToStart') }}
            </p>
          </div>
        </template>

        <template #actions>
          <div v-if="errorMessage" class="mb-5 flex items-start gap-2.5 p-3.5 rounded-lg bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 text-red-600 dark:text-red-400 text-sm motion-safe:animate-slide-down" role="alert">
            <AlertCircle :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />
            <span>{{ errorMessage }}</span>
          </div>

          <GoogleAuthButton
            :loading="isLoading"
            :disabled="isLoading"
            :label="activeTab === 'login' ? t('login.continueWithGoogle') : t('login.signUpWithGoogle')"
            @click="handleGoogleSignIn"
          />

          <div v-if="showDemoLogin" class="mt-6">
            <button
              @click="isDemoVisible = !isDemoVisible"
              type="button"
              class="w-full text-center text-[11px] uppercase tracking-[0.14em] text-muted-foreground hover:text-foreground transition-colors cursor-pointer font-medium relative before:absolute before:right-[calc(50%+4rem)] before:top-1/2 before:-translate-y-1/2 before:w-[18%] before:h-px before:bg-border after:absolute after:left-[calc(50%+4rem)] after:top-1/2 after:-translate-y-1/2 after:w-[18%] after:h-px after:bg-border"
            >
              {{ t("login.demoLogin") }}
            </button>

            <div v-if="isDemoVisible" class="grid grid-cols-2 gap-2.5 mt-4 motion-safe:animate-slide-down">
              <button
                v-for="role in ROLES"
                :key="role.key"
                @click="handleDemoSignIn(role.key)"
                :disabled="isLoading"
                :class="[
                  'group flex items-center gap-2.5 px-3 py-2.5 rounded-lg border text-left transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 focus-visible:ring-offset-card motion-safe:hover:-translate-y-px motion-safe:active:translate-y-0 motion-reduce:transform-none disabled:opacity-50 disabled:cursor-not-allowed',
                  'border-border bg-card hover:border-primary/40 hover:bg-muted',
                  role.key === 'system_admin' ? 'col-span-2 justify-center' : ''
                ]"
              >
                <span class="shrink-0 w-7 h-7 rounded-lg flex items-center justify-center bg-muted text-muted-foreground transition-colors group-hover:bg-primary/10 group-hover:text-primary" aria-hidden="true">
                  <component :is="role.icon" :size="14" />
                </span>
                <span :class="[role.key === 'system_admin' ? 'flex-none' : 'flex-1', 'min-w-0']">
                  <span class="block text-foreground text-sm font-semibold leading-tight">{{ role.label || t(`login.demoRoles.${role.key}.label`) }}</span>
                  <span class="block text-muted-foreground text-[10px] tracking-[0.14em] uppercase mt-0.5">{{ role.tag || t(`login.demoRoles.${role.key}.tag`) }}</span>
                </span>
              </button>
            </div>
          </div>
        </template>

        <template #extra>
          <div class="flex flex-col items-center gap-3">
            <p class="text-[11px] text-muted-foreground/70 leading-relaxed text-center">
              {{ t('login.terms') }}
            </p>
            <div class="flex items-center gap-3">
              <RouterLink to="/terms" class="text-[11px] text-primary hover:text-primary-700 underline underline-offset-2 transition-colors font-medium">{{ t('login.termsOfService') }}</RouterLink>
              <span class="w-1 h-1 rounded-full bg-muted-foreground/20" aria-hidden="true" />
              <RouterLink to="/privacy" class="text-[11px] text-primary hover:text-primary-700 underline underline-offset-2 transition-colors font-medium">{{ t('login.privacyPolicy') }}</RouterLink>
            </div>
          </div>
        </template>
      </AuthCard>
    </template>

    <template #footer>
      <p class="text-[11px] text-muted-foreground/50 tabular-nums">
        {{ t("login.copyright", { year: new Date().getFullYear() }) }}
      </p>
    </template>
  </AuthLayout>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { useRoute, useRouter } from "vue-router";
import {
  GraduationCap,
  Shield,
  Clock,
  Ticket,
  Building2,
  AlertCircle,
  Sun,
  Moon,
} from "lucide-vue-next";
import api from "@/services/api";
import { useAuthStore } from "@/stores/auth";
import { useUiStore } from "@/stores/ui";
import { useI18n } from "@/composables/useI18n";
import { useSiteSettings } from "@/composables/useSiteSettings";
import LanguageSwitcher from "@/components/LanguageSwitcher.vue";

import AuthLayout from "@/components/auth/AuthLayout.vue";
import AuthCard from "@/components/auth/AuthCard.vue";
import AuthTabs from "@/components/auth/AuthTabs.vue";
import GoogleAuthButton from "@/components/auth/GoogleAuthButton.vue";

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const ui = useUiStore();
const { t } = useI18n();
const { siteName, tagline, logoLightUrl, fetchSettings } = useSiteSettings();

onMounted(fetchSettings);

const showDemoLogin = computed(() => {
  return (
    !import.meta.env.PROD ||
    import.meta.env.VITE_ENABLE_DEMO_LOGIN === "true" ||
    route.query.demo === "true"
  );
});

const isLoading = ref(false);
const localError = ref(null);
const isDemoVisible = ref(false);
const activeTab = ref('login');

const tabs = computed(() => [
  { label: t('login.tabLogin'), value: 'login' },
  { label: t('login.tabSignUp'), value: 'signup' }
]);

const ROLES = [
  { key: "client_1", icon: Ticket, label: "Client 1", tag: "Client" },
  { key: "client_2", icon: Ticket, label: "Client 2", tag: "Client" },
  { key: "service_staff_1", icon: Clock, label: "ARO Staff", tag: "Service Staff" },
  { key: "service_staff_2", icon: Clock, label: "ICTO Staff", tag: "Service Staff" },
  { key: "office_admin_1", icon: Building2, label: "ARO Office Admin", tag: "Office Administrator" },
  { key: "office_admin_2", icon: Building2, label: "ICTO Office Admin", tag: "Office Administrator" },
  { key: "system_admin", icon: Shield, label: " System Admin", tag: "System Administrator" },
];

const errorMessage = computed(() => {
  if (localError.value) return localError.value;
  if (auth.error) return auth.error;
  const reason = route.query.reason;
  if (!reason) return null;
  const reasonKey = {
    suspended: "login.errors.suspended",
    disabled: "login.errors.disabled",
    conflict: "login.errors.conflict",
    oauth_failed: "login.errors.oauthFailed",
    oauth_state: "login.errors.oauthState",
    no_account: "login.errors.noAccount",
  }[reason];
  if (reasonKey) return t(reasonKey);
  return route.query.message ?? t("login.errors.generic");
});

async function handleGoogleSignIn() {
  if (isLoading.value) return;
  isLoading.value = true;
  localError.value = null;
  try {
    const mode = activeTab.value === 'signup' ? 'signup' : 'login';
    const { data } = await api.get(`/auth/google/redirect?mode=${mode}`);
    window.location.href = data.redirect_url;
  } catch {
    localError.value = t("login.errors.googleStartFailed");
    ui.toastError(localError.value);
    isLoading.value = false;
  }
}

async function handleDemoSignIn(roleKey) {
  if (isLoading.value) return;
  isLoading.value = true;
  localError.value = null;
  try {
    await auth.loginWithDemo(roleKey);
    ui.toastSuccess(t("login.toast.success", "Logged in successfully"));
    const dest = auth.safeHome();
    await router.push(route.query.redirect?.toString() || dest);
  } catch {
    localError.value = auth.error ?? t("login.errors.signInFailed");
    ui.toastError(localError.value);
  } finally {
    isLoading.value = false;
  }
}
</script>

<style scoped></style>
