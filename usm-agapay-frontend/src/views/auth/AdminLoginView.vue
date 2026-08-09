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
        <template #heading>
          <div class="border-b border-border pb-4">
            <div class="flex items-center gap-3">
              <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary" aria-hidden="true">
                <Shield :size="20" />
              </span>
              <div>
                <h2 class="text-2xl font-bold text-foreground tracking-tight">
                  {{ t('login.admin.title') }}
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                  {{ t('login.admin.subtitle') }}
                </p>
              </div>
            </div>
          </div>
        </template>

        <template #actions>
          <form @submit.prevent="handleSubmit" novalidate>
            <div
              v-if="errorMessage"
              class="mb-5 flex items-start gap-2.5 p-3.5 rounded-lg bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 text-red-600 dark:text-red-400 text-sm motion-safe:animate-slide-down"
              role="alert"
            >
              <AlertCircle :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />
              <span>{{ errorMessage }}</span>
            </div>

            <div class="space-y-5">
              <div>
                <label for="admin-email" class="mb-1.5 block text-sm font-medium text-foreground">
                  {{ t('login.email') }}
                </label>
                <div class="relative">
                  <Mail :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                  <input
                    id="admin-email"
                    v-model.trim="form.email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    :placeholder="t('login.emailPlaceholder')"
                    :disabled="isLoading"
                    class="h-11 w-full rounded-xl border border-border bg-input-background pl-10 pr-3 text-sm text-foreground outline-none transition-colors placeholder:text-muted-foreground/70 focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-60 disabled:cursor-not-allowed"
                    :class="fieldErrors.email ? 'border-red-500 focus-visible:ring-red-500' : ''"
                  >
                </div>
                <p v-if="fieldErrors.email" class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ fieldErrors.email }}</p>
              </div>

              <div>
                <label for="admin-password" class="mb-1.5 block text-sm font-medium text-foreground">
                  {{ t('login.password') }}
                </label>
                <div class="relative">
                  <Lock :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                  <input
                    id="admin-password"
                    v-model="form.password"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    :placeholder="t('login.passwordPlaceholder')"
                    :disabled="isLoading"
                    class="h-11 w-full rounded-xl border border-border bg-input-background pl-10 pr-3 text-sm text-foreground outline-none transition-colors placeholder:text-muted-foreground/70 focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-60 disabled:cursor-not-allowed"
                    :class="fieldErrors.password ? 'border-red-500 focus-visible:ring-red-500' : ''"
                  >
                </div>
                <p v-if="fieldErrors.password" class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400">{{ fieldErrors.password }}</p>
              </div>

              <button
                type="submit"
                :disabled="isLoading"
                :aria-busy="isLoading"
                class="inline-flex w-full items-center justify-center gap-2.5 rounded-xl bg-primary px-5 py-3.5 text-sm font-semibold text-primary-foreground shadow-sm transition-all duration-200 hover:bg-primary-700 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-card disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:shadow-none"
              >
                <Loader2 v-if="isLoading" :size="16" class="motion-safe:animate-spin" aria-hidden="true" />
                <span>{{ isLoading ? t('login.submitting') : t('login.submit') }}</span>
              </button>
            </div>
          </form>
        </template>

        <template #extra>
          <div class="flex flex-col items-center gap-4 mt-2">
            <p class="text-[11px] text-muted-foreground/70 leading-relaxed text-center">
              {{ t('login.admin.restrictedNotice') }}
            </p>
            <RouterLink
              to="/login"
              class="inline-flex items-center gap-1.5 text-[11px] font-medium text-primary hover:text-primary-700 underline underline-offset-2 transition-colors"
            >
              <ArrowLeft :size="12" aria-hidden="true" />
              {{ t('login.admin.backToPublic') }}
            </RouterLink>
          </div>
        </template>
      </LoginPanel>
    </template>
  </AuthLayout>
</template>

<script setup>
import { reactive, ref, computed } from "vue";
import { useRoute, useRouter } from "vue-router";
import { AlertCircle, ArrowLeft, Lock, Loader2, Mail, Moon, Shield, Sun } from "lucide-vue-next";
import { useAuthStore } from "@/stores/auth";
import { useUiStore } from "@/stores/ui";
import { useI18n } from "@/composables/useI18n";
import LanguageSwitcher from "@/components/LanguageSwitcher.vue";

import AuthLayout from "@/components/auth/AuthLayout.vue";
import LoginPanel from "@/components/auth/LoginPanel.vue";

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const ui = useUiStore();
const { t } = useI18n();

const form = reactive({
  email: "",
  password: "",
});

const fieldErrors = reactive({ email: null, password: null });
const isLoading = ref(false);

const errorMessage = computed(() => auth.error || null);

function validate() {
  fieldErrors.email = null;
  fieldErrors.password = null;

  if (!form.email) {
    fieldErrors.email = t("login.errors.required", "This field is required.");
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) {
    fieldErrors.email = t("login.errors.invalidEmail", "Enter a valid email address.");
  }

  if (!form.password) {
    fieldErrors.password = t("login.errors.required", "This field is required.");
  }

  return !fieldErrors.email && !fieldErrors.password;
}

async function handleSubmit() {
  if (isLoading.value || !validate()) return;
  isLoading.value = true;
  try {
    await auth.adminLogin(form.email, form.password);
    ui.toastSuccess(t("login.toast.success", "Logged in successfully"));
    const dest = auth.safeHome();
    await router.push(route.query.redirect?.toString() || dest);
  } catch {
    ui.toastError(auth.error ?? t("login.errors.signInFailed"));
  } finally {
    isLoading.value = false;
  }
}
</script>
