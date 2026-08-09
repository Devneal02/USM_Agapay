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

          <div v-if="showDemoLogin" class="mt-6">
            <button
              @click="isDemoVisible = !isDemoVisible"
              type="button"
              class="w-full text-center text-[11px] uppercase tracking-[0.14em] text-muted-foreground hover:text-foreground transition-colors cursor-pointer font-medium relative before:absolute before:right-[calc(50%+4rem)] before:top-1/2 before:-translate-y-1/2 before:w-[18%] before:h-px before:bg-border after:absolute after:left-[calc(50%+4rem)] after:top-1/2 after:-translate-y-1/2 after:w-[18%] after:h-px after:bg-border"
            >
              {{ t("login.demoLogin") }}
            </button>

            <div
              v-if="isDemoVisible"
              class="grid grid-cols-2 gap-2.5 mt-4 motion-safe:animate-slide-down"
            >
              <button
                v-for="role in ROLES"
                :key="role.key"
                @click="handleDemoSignIn(role.key)"
                :disabled="isLoading"
                :class="[
                  'group flex items-center gap-2.5 px-3 py-2.5 rounded-lg border text-left transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 focus-visible:ring-offset-card motion-safe:hover:-translate-y-px motion-safe:active:translate-y-0 motion-reduce:transform-none disabled:opacity-50 disabled:cursor-not-allowed',
                  'border-border bg-card hover:border-primary/40 hover:bg-muted',
                  role.key === 'system_admin'
                    ? 'col-span-2 justify-center'
                    : '',
                ]"
              >
                <span
                  class="shrink-0 w-7 h-7 rounded-lg flex items-center justify-center bg-muted text-muted-foreground transition-colors group-hover:bg-primary/10 group-hover:text-primary"
                  aria-hidden="true"
                >
                  <component :is="role.icon" :size="14" />
                </span>
                <span
                  :class="[
                    role.key === 'system_admin' ? 'flex-none' : 'flex-1',
                    'min-w-0',
                  ]"
                >
                  <span
                    class="block text-foreground text-sm font-semibold leading-tight"
                    >{{
                      role.label || t(`login.demoRoles.${role.key}.label`)
                    }}</span
                  >
                  <span
                    class="block text-muted-foreground text-[10px] tracking-[0.14em] uppercase mt-0.5"
                    >{{
                      role.tag || t(`login.demoRoles.${role.key}.tag`)
                    }}</span
                  >
                </span>
              </button>
            </div>
          </div>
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
const activeTab = ref("login");

const tabs = computed(() => [
  { label: t("login.tabLogin"), value: "login" },
  { label: t("login.tabSignUp"), value: "signup" },
]);

const ROLES = [
  { key: "client_1", icon: Ticket, label: "Client 1", tag: "Client" },
  { key: "client_2", icon: Ticket, label: "Client 2", tag: "Client" },
  {
    key: "service_staff_1",
    icon: Clock,
    label: "ARO Staff",
    tag: "Service Staff",
  },
  {
    key: "service_staff_2",
    icon: Clock,
    label: "ICTO Staff",
    tag: "Service Staff",
  },
  {
    key: "office_admin_1",
    icon: Building2,
    label: "ARO Office Admin",
    tag: "Office Administrator",
  },
  {
    key: "office_admin_2",
    icon: Building2,
    label: "ICTO Office Admin",
    tag: "Office Administrator",
  },
  {
    key: "system_admin",
    icon: Shield,
    label: " System Admin",
    tag: "System Administrator",
  },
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
    const mode = activeTab.value === "signup" ? "signup" : "login";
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
