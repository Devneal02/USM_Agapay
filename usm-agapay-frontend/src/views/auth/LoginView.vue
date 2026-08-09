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
            <div class="flex items-center gap-3">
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
            </div>
          </div>
        </template>
      </LoginPanel>
    </template>
  </AuthLayout>
</template>

<script setup>
import { ref, computed } from "vue";
import { useRoute } from "vue-router";
import {
  AlertCircle,
  Sun,
  Moon,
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
const auth = useAuthStore();
const ui = useUiStore();
const { t } = useI18n();

const isLoading = ref(false);
const localError = ref(null);
const activeTab = ref("login");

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

<style scoped></style>
