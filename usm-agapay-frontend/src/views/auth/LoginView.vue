<template>
  <AuthLayout>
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
      <LoginPanel>
        <template #tabs>
          <AuthTabs
            :activeTab="activeTab"
            :tabs="tabs"
            @update:activeTab="activeTab = $event"
          />
        </template>

        <template #heading>
          <div
            class="flex items-end justify-between border-b border-border pb-4"
          >
            <div>
              <h2 class="text-3xl font-bold text-foreground tracking-tight">
                {{
                  activeTab === "login" ? "Welcome back." : "Create an account."
                }}
              </h2>
              <p class="mt-2 text-sm text-muted-foreground">
                {{
                  activeTab === "login"
                    ? t("login.signInToContinue")
                    : t("login.signUpToStart")
                }}
              </p>
            </div>
          </div>
        </template>

        <template #actions>
          <div
            v-if="errorMessage"
            class="mb-5 flex items-start gap-2.5 p-3.5 rounded-lg bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 text-red-600 dark:text-red-400 text-sm motion-safe:animate-slide-down"
            role="alert"
          >
            <AlertCircle
              :size="16"
              class="mt-0.5 shrink-0"
              aria-hidden="true"
            />
            <span>{{ errorMessage }}</span>
          </div>

          <GoogleAuthButton
            :loading="isLoading"
            :disabled="isLoading"
            :label="
              activeTab === 'login'
                ? t('login.continueWithGoogle')
                : t('login.signUpWithGoogle')
            "
            @click="handleGoogleSignIn"
          />
        </template>

        <template #extra>
          <div class="flex flex-col items-center gap-3 mt-4">
            <p
              class="text-[11px] text-muted-foreground/70 leading-relaxed text-center"
            >
              {{ t("login.terms") }}
            </p>
            <div class="flex flex-wrap justify-center items-center gap-3">
              <RouterLink
                to="/terms"
                class="text-[11px] text-primary hover:text-primary-700 underline underline-offset-2 transition-colors font-medium"
                >{{ t("login.termsOfService") }}</RouterLink
              >
              <span
                class="w-1 h-1 rounded-full bg-muted-foreground/20"
                aria-hidden="true"
              />
              <RouterLink
                to="/privacy"
                class="text-[11px] text-primary hover:text-primary-700 underline underline-offset-2 transition-colors font-medium"
                >{{ t("login.privacyPolicy") }}</RouterLink
              >
              <RouterLink to="/cookies" class="text-[11px] text-primary underline underline-offset-2 font-medium">{{ t("page.cookies") }}</RouterLink>
            </div>
          </div>
        </template>
      </LoginPanel>
    </template>
  </AuthLayout>

  <Teleport to="body">
    <Transition name="fade-overlay">
      <div
        v-if="isCompletingGoogleSignIn"
        class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-950/45 backdrop-blur-md px-4"
        role="dialog"
        aria-modal="true"
        aria-label="Completing sign-in"
      >
        <div class="relative w-full max-w-sm rounded-xl bg-card border border-border shadow-2xl p-6 sm:p-8 flex flex-col items-center text-center gap-4 animate-in fade-in zoom-in duration-200">
          <div class="relative w-14 h-14 flex items-center justify-center">
            <span class="absolute inset-0 rounded-full bg-primary/18 animate-ping" style="animation-duration: 1.6s;" />
            <Loader2 :size="28" class="animate-spin text-primary relative z-10" />
          </div>
          <div>
            <h3 class="text-base font-semibold text-foreground">Completing sign-in</h3>
            <p class="text-xs text-muted-foreground mt-1.5">Please wait a moment while we securely process your request.</p>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { useRoute, useRouter } from "vue-router";
import {
  AlertCircle,
  Sun,
  Moon,
  Loader2,
} from "lucide-vue-next";
import api from "@/services/api";
import { useAuthStore } from "@/stores/auth";
import { useUiStore } from "@/stores/ui";
import { useI18n } from "@/composables/useI18n";
import LanguageSwitcher from "@/components/LanguageSwitcher.vue";

import AuthLayout from "@/components/auth/AuthLayout.vue";
import LoginPanel from "@/components/auth/LoginPanel.vue";
import AuthTabs from "@/components/auth/AuthTabs.vue";
import GoogleAuthButton from "@/components/auth/GoogleAuthButton.vue";

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const ui = useUiStore();
const { t } = useI18n();

const isLoading = ref(false);
const localError = ref(null);
const activeTab = ref("login");
const isCompletingGoogleSignIn = ref(false);

onMounted(async () => {
  const code = route.query.code;
  if (code) {
    isCompletingGoogleSignIn.value = true;
    try {
      await auth.loginWithGoogle(code);
      await router.replace(auth.safeHome());
      return;
    } catch (err) {
      isCompletingGoogleSignIn.value = false;
      const status = err.response?.status;
      if (status === 403) {
        const reason = err.response?.data?.message ?? '';
        if (reason.toLowerCase().includes('suspend')) {
          ui.toastError(t("login.errors.suspended"), 6000);
          const query = { ...route.query };
          delete query.code;
          await router.replace({ query });
          return;
        }
        if (reason.toLowerCase().includes('disabled')) {
          ui.toastError(t("login.errors.disabled"), 6000);
          const query = { ...route.query };
          delete query.code;
          await router.replace({ query });
          return;
        }
      }
      const msg =
        err.response?.data?.message ??
        err.response?.data?.error   ??
        err.response?.data?.msg     ??
        err.message                 ??
        null;
      localError.value = msg ?? t("login.errors.generic");
      ui.toastError(localError.value);
    } finally {
      isCompletingGoogleSignIn.value = false;
      // Successful navigation already removed the code. Never start another
      // navigation against the destination from the callback's cleanup.
      if (route.name === 'login' && route.query.code === code) {
        const query = { ...route.query };
        delete query.code;
        await router.replace({ query });
      }
    }
  }

  const errorParam = route.query.error;
  if (errorParam) {
    if (errorParam === "account_exists") {
      ui.toastWarning(t("login.errors.conflict"), 6000);
    } else if (errorParam === "account_not_found") {
      activeTab.value = "signup";
      ui.toastWarning(t("login.errors.noAccount"), 6000);
    } else if (errorParam === "disabled") {
      ui.toastError(t("login.errors.disabled"), 6000);
    } else if (errorParam === "suspended") {
      ui.toastError(t("login.errors.suspended"), 6000);
    } else if (errorParam === "oauth_state") {
      ui.toastError(t("login.errors.oauthState"), 6000);
    } else if (errorParam === "oauth_failed") {
      ui.toastError(t("login.errors.oauthFailed"), 6000);
    }

    const query = { ...route.query };
    delete query.error;
    router.replace({ query });
  }
});

const tabs = computed(() => [
  { label: t("login.tabLogin"), value: "login" },
  { label: t("login.tabSignUp"), value: "signup" },
]);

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
    const mode = activeTab.value === "signup" ? "signup" : "login";
    const { data } = await api.get(`/auth/google/redirect?mode=${mode}`);
    window.location.href = data.redirect_url;
  } catch {
    localError.value = t("login.errors.googleStartFailed");
    ui.toastError(localError.value);
    isLoading.value = false;
  }
}
</script>

<style scoped>
.fade-overlay-enter-active,
.fade-overlay-leave-active {
  transition: opacity 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
.fade-overlay-enter-from,
.fade-overlay-leave-to {
  opacity: 0;
}
.fade-overlay-enter-active > div,
.fade-overlay-leave-active > div {
  transition: transform 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.1), opacity 0.2s ease-out;
}
.fade-overlay-enter-from > div,
.fade-overlay-leave-to > div {
  transform: scale(0.95) translateY(8px);
  opacity: 0;
}
</style>
