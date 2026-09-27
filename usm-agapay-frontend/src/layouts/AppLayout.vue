<template>
  <div class="flex flex-col h-dvh bg-background overflow-hidden font-sans">
    <!-- Impersonation Banner -->
    <div
      v-if="authStore.isImpersonating"
      class="relative z-[60] flex items-center justify-between gap-2 px-3 sm:px-5 py-2 bg-emerald-500/10 border-b border-emerald-500/20 text-emerald-700 dark:text-emerald-400 shrink-0"
      role="banner"
    >
      <div class="flex items-center gap-2 min-w-0 flex-1">
        <UserCog
          :size="14"
          class="shrink-0 text-emerald-600 dark:text-emerald-400"
          aria-hidden="true"
        />
        <p
          class="flex-1 min-w-0 truncate text-[11px] sm:text-[13px] font-medium"
        >
          {{ t("auth.impersonation.banner") }}
          <span class="font-semibold">{{ authStore.user?.name }}</span>
        </p>
      </div>
      <button
        type="button"
        @click="handleStopImpersonation"
        :disabled="authStore.loading"
        class="inline-flex items-center gap-1 rounded-md bg-emerald-500/15 border border-emerald-500/30 px-2 py-0.5 text-[10px] sm:text-xs font-semibold transition-colors duration-150 hover:bg-emerald-500/25 disabled:opacity-60 text-emerald-700 dark:text-emerald-400 shrink-0"
      >
        <Loader2
          v-if="authStore.loading"
          :size="10"
          class="animate-spin motion-reduce:animate-none"
        />
        {{ t("auth.impersonation.stop") }}
      </button>
    </div>

    <div class="flex flex-1 overflow-hidden relative">
      <!-- Mobile Sidebar Overlay -->
      <Transition
        enter-active-class="transition-opacity ease-linear duration-300"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition-opacity ease-linear duration-300"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
      >
        <div
          v-if="ui.sidebarOpen"
          @click="ui.closeMobileSidebar()"
          class="absolute inset-0 bg-black/40 backdrop-blur-md z-[45] md:hidden"
          aria-hidden="true"
        />
      </Transition>

      <!-- Sidebar -->
      <aside
        :class="[
          'absolute inset-y-0 left-0 z-50 flex w-64 flex-col bg-sidebar border-r border-sidebar-border pt-[env(safe-area-inset-top)] md:relative md:inset-y-auto md:left-auto md:z-auto md:flex md:pt-0 transition-all duration-300',
          ui.sidebarOpen
            ? 'translate-x-0'
            : '-translate-x-full md:translate-x-0',
          ui.sidebarCollapsed ? 'md:w-[72px]' : 'md:w-64',
        ]"
      >
        <div
          class="flex items-center justify-between px-3 sm:px-4 md:px-5 pt-7 pb-4 sm:py-5 shrink-0"
        >
          <RouterLink
            :to="authStore.safeHome()"
            class="flex items-center gap-2.5 overflow-hidden group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded-md"
          >
            <div
              class="w-8 h-8 rounded-md bg-white flex items-center justify-center shrink-0 shadow-sm shadow-primary/20 overflow-hidden transition-transform group-hover:scale-105 relative"
            >
              <img
                :src="logoLightUrl || '/logo.png'"
                alt="USM Agapay Logo"
                class="w-full h-full object-contain p-0.5 transition-opacity"
                :class="{ 'group-hover:opacity-0': ui.sidebarCollapsed }"
              />

              <button
                v-if="ui.sidebarCollapsed"
                @click.prevent="ui.toggleSidebar()"
                class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-sidebar-accent text-sidebar-foreground cursor-pointer"
                :aria-label="t('nav.header.expandSidebar')"
              >
                <PanelLeft size="16" />
              </button>
            </div>
            <div
              class="min-w-0 flex-1"
              :class="ui.sidebarCollapsed ? 'md:hidden' : ''"
            >
              <div
                class="text-sidebar-foreground font-bold tracking-tight leading-none transition-colors"
                style="font-size: 14px"
              >
                {{ siteName || t("brand.name") }}
              </div>
              <div
                class="text-sidebar-foreground/60 leading-normal mt-0.5 truncate"
                style="font-size: 10px"
              >
                {{ tagline || t("brand.tagline") }}
              </div>
            </div>
          </RouterLink>

          <!-- Desktop Sidebar Toggle -->
          <button
            v-show="!ui.sidebarCollapsed"
            @click="ui.toggleSidebar()"
            :aria-label="
              ui.sidebarCollapsed
                ? t('nav.header.expandSidebar')
                : t('nav.header.collapseSidebar')
            "
            class="hidden md:flex p-1 text-sidebar-foreground/50 hover:text-sidebar-foreground hover:bg-sidebar-accent rounded-md transition-colors duration-150 active:scale-95 transform-gpu focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary shrink-0"
          >
            <PanelLeft size="16" />
          </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto py-3 px-2 space-y-4">
          <div v-for="group in navGroups" :key="group.name">
            <div
              class="text-sidebar-foreground/50 px-2 mb-1"
              :class="ui.sidebarCollapsed ? 'md:hidden' : ''"
              style="
                font-size: 10px;
                font-weight: 600;
                letter-spacing: 0.08em;
                text-transform: uppercase;
              "
            >
              {{ t(groupKey(group.name)) }}
            </div>
            <div class="space-y-0.5">
              <template v-for="item in group.items" :key="item.name">
                <div v-if="item.children" class="space-y-0.5">
                  <button
                    @click="openMenus[item.name] = !openMenus[item.name]"
                    :title="
                      ui.sidebarCollapsed && !ui.sidebarOpen
                        ? item.label
                        : undefined
                    "
                    :aria-label="item.label"
                    :class="[
                      'w-full flex items-center px-2 py-1 rounded-md text-[14px] font-medium transition-colors duration-150 active:scale-[0.98] transform-gpu relative group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 focus-visible:ring-offset-sidebar',
                      'text-sidebar-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                      ui.sidebarCollapsed && !ui.sidebarOpen
                        ? 'justify-center'
                        : 'justify-between',
                    ]"
                  >
                    <div class="flex items-center gap-2.5 min-w-0">
                      <component
                        v-if="item.icon"
                        :is="item.icon"
                        :size="18"
                        class="shrink-0 text-sidebar-foreground [stroke-width:2.25]"
                      />
                      <span
                        class="flex-1 text-left truncate"
                        :class="ui.sidebarCollapsed ? 'md:hidden' : ''"
                        >{{ item.label }}</span
                      >
                    </div>
                    <ChevronDown
                      :size="14"
                      :class="[
                        'shrink-0 text-sidebar-foreground/50 transition-transform duration-200',
                        openMenus[item.name] ? 'rotate-180' : '',
                        ui.sidebarCollapsed ? 'md:hidden' : '',
                      ]"
                    />
                  </button>
                  <!-- Children -->
                  <div
                    v-show="openMenus[item.name]"
                    class="pl-7 pr-2 py-1 space-y-0.5"
                    :class="ui.sidebarCollapsed ? 'md:hidden' : ''"
                  >
                    <RouterLink
                      v-for="child in item.children"
                      :key="child.name"
                      :to="child.to"
                      custom
                      v-slot="{ isActive, navigate }"
                    >
                      <button
                        @click="() => handleNav(navigate, child.to)"
                        :aria-label="child.label"
                        :aria-current="isActive ? 'page' : undefined"
                        :class="[
                          'w-full flex items-center gap-2 px-2 py-1 rounded-md text-[14px] font-medium transition-colors duration-150 relative group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary',
                          isActive
                            ? 'bg-sidebar-accent/50 text-sidebar-accent-foreground font-semibold'
                            : 'text-sidebar-foreground/80 hover:bg-sidebar-accent/40 hover:text-sidebar-accent-foreground',
                        ]"
                      >
                        <component
                          v-if="child.icon"
                          :is="child.icon"
                          :size="18"
                          :class="[
                            'shrink-0 [stroke-width:2.25]',
                            isActive
                              ? 'text-sidebar-accent-foreground'
                              : 'text-sidebar-foreground/80',
                          ]"
                        />
                        <span class="flex-1 text-left truncate">{{
                          child.label
                        }}</span>
                      </button>
                    </RouterLink>
                  </div>
                </div>
                <RouterLink
                  v-else
                  :to="item.to"
                  custom
                  v-slot="{ isActive, navigate }"
                >
                  <button
                    @click="() => handleNav(navigate, item.to)"
                    :title="
                      ui.sidebarCollapsed && !ui.sidebarOpen
                        ? item.label
                        : undefined
                    "
                    :aria-label="item.label"
                    :aria-current="isActive ? 'page' : undefined"
                    :class="[
                      'w-full flex items-center gap-2.5 px-2 py-1 rounded-md text-[14px] font-medium transition-colors duration-150 active:scale-[0.98] transform-gpu relative group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 focus-visible:ring-offset-sidebar',
                      isActive
                        ? 'bg-sidebar-accent text-sidebar-accent-foreground font-semibold'
                        : 'text-sidebar-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                      ui.sidebarCollapsed && !ui.sidebarOpen
                        ? 'justify-center'
                        : '',
                    ]"
                  >
                    <component
                      v-if="item.icon"
                      :is="item.icon"
                      :size="18"
                      :class="[
                        'shrink-0 [stroke-width:2.25]',
                        isActive
                          ? 'text-sidebar-accent-foreground'
                          : 'text-sidebar-foreground',
                      ]"
                    />
                    <span
                      class="flex-1 text-left truncate"
                      :class="ui.sidebarCollapsed ? 'md:hidden' : ''"
                      >{{ item.label }}</span
                    >

                    <template v-if="item.badge">
                      <span
                        class="bg-primary text-primary-foreground text-xs rounded-full min-w-[18px] h-[18px] flex items-center justify-center px-1"
                        :class="ui.sidebarCollapsed ? 'md:hidden' : ''"
                      >
                        {{ item.badge }}
                      </span>
                      <span
                        class="hidden absolute top-0.5 right-0.5 w-2 h-2 bg-primary rounded-full"
                        :class="ui.sidebarCollapsed ? 'md:block' : ''"
                      />
                    </template>
                  </button>
                </RouterLink>
              </template>
            </div>
          </div>
        </nav>
      </aside>

      <!-- Main Content Area -->
      <div class="flex-1 flex flex-col min-w-0 overflow-hidden relative">
        <!-- Header -->
        <header
          class="relative z-40 bg-background/80 backdrop-blur-md border-b border-border flex items-center px-3 sm:px-4 md:px-5 py-3 sm:py-3.5 gap-2 sm:gap-4 shrink-0"
        >
          <!-- Mobile Menu Toggle -->
          <button
            @click="ui.openMobileSidebar()"
            class="md:hidden p-1.5 -ml-1.5 text-muted-foreground hover:bg-muted rounded-md transition-colors duration-150 active:scale-95 transform-gpu focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          >
            <Menu size="20" />
          </button>

          <!-- Title / Breadcrumbs -->
          <div class="flex-1 md:flex-none min-w-0 flex items-center"></div>

          <div class="hidden md:block flex-1" />

          <!-- Office Badge -->
          <span
            v-if="authStore.user?.offices?.length"
            class="hidden sm:inline-flex items-center gap-1.5 rounded-md border border-border bg-muted px-2 py-0.5 text-xs font-medium text-foreground"
          >
            <Building2 :size="12" class="text-muted-foreground" />
            {{ authStore.user.offices.map((o) => o.name).join(", ") }}
          </span>

          <!-- Language Switcher (English / Tagalog / Bisaya) -->
          <LanguageSwitcher />

          <!-- Theme Toggle -->
          <button
            @click="ui.toggleTheme()"
            class="relative size-8 flex items-center justify-center rounded-md hover:bg-muted transition-colors duration-150 active:scale-95 transform-gpu focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
            :aria-label="t('nav.header.toggleTheme')"
            :title="t('nav.header.toggleTheme')"
          >
            <Moon v-if="ui.isDark" size="16" class="text-muted-foreground" />
            <Sun v-else size="16" class="text-muted-foreground" />
          </button>

          <!-- Notifications -->
          <AppNotificationBell
            v-if="
              authStore.hasPermission('notifications.view') &&
              !features.isNavigationHiddenForPermission('notifications.view')
            "
          />

          <!-- User Profile Dropdown -->
          <div class="relative" v-click-outside="() => (profileOpen = false)">
            <button
              @click="profileOpen = !profileOpen"
              class="flex items-center gap-2.5 rounded-md px-2 py-1.5 hover:bg-muted transition-colors duration-150 active:scale-[0.98] transform-gpu focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
              :aria-label="t('common.profile')"
              :aria-expanded="profileOpen"
            >
              <img
                v-if="authStore.user?.avatar_url"
                :src="authStore.user.avatar_url"
                :alt="authStore.user?.name"
                class="w-8 h-8 rounded-full object-cover shrink-0"
                referrerpolicy="no-referrer"
              />
              <div
                v-else
                class="w-8 h-8 rounded-full bg-primary flex items-center justify-center shrink-0"
              >
                <span class="text-white text-xs font-semibold">{{
                  avatarInitials
                }}</span>
              </div>

              <div
                class="hidden sm:flex flex-col text-left max-w-[160px] md:max-w-[200px] overflow-hidden"
              >
                <span
                  class="font-semibold text-sm text-foreground truncate leading-tight"
                >
                  {{ authStore.fullName }}
                </span>
                <span
                  class="text-xs text-muted-foreground truncate leading-tight"
                >
                  {{ authStore.user?.email }}
                </span>
              </div>

              <ChevronDown
                size="14"
                class="text-muted-foreground hidden sm:block shrink-0 ml-1"
              />
            </button>

            <Transition
              enter-active-class="transition ease-out duration-100"
              enter-from-class="transform opacity-0 scale-95"
              enter-to-class="transform opacity-100 scale-100"
              leave-active-class="transition ease-in duration-75"
              leave-from-class="transform opacity-100 scale-100"
              leave-to-class="transform opacity-0 scale-95"
            >
              <div
                v-if="profileOpen"
                class="absolute right-0 top-10 w-56 bg-popover border border-border rounded-lg shadow-lg py-1 z-50 text-popover-foreground"
              >
                <!-- User Info Header -->
                <div
                  class="sm:hidden px-3.5 py-2.5 border-b border-border mb-1"
                >
                  <div class="font-semibold text-sm text-foreground truncate">
                    {{ authStore.fullName }}
                  </div>
                  <div class="text-xs text-muted-foreground truncate mt-0.5">
                    {{ authStore.user?.email }}
                  </div>
                </div>

                <RouterLink
                  to="/profile"
                  class="w-full flex items-center gap-2 px-3 py-2 text-sm text-left transition-colors duration-150 text-foreground hover:bg-muted active:scale-[0.99] transform-gpu"
                  @click="profileOpen = false"
                >
                  <User size="14" /> {{ t("common.profile") }}
                </RouterLink>

                <button
                  v-if="!authStore.isImpersonating"
                  class="w-full flex items-center gap-2 px-3 py-2 text-sm text-left transition-colors duration-150 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10 active:scale-[0.99] transform-gpu"
                  @click="triggerLogout"
                >
                  <LogOut size="14" /> {{ t("common.signOut") }}
                </button>
              </div>
            </Transition>
          </div>
        </header>

        <!-- Page Content -->
        <main
          ref="mainContent"
          class="flex-1 flex flex-col overflow-y-auto bg-background px-4 py-3 sm:px-5 md:px-5 md:py-4"
        >
          <slot />

          <!-- Footer -->
          <footer
            class="mt-auto pt-8 pb-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-muted-foreground shrink-0"
          >
            <span>{{ footerText || defaultFooterText }}</span>
            <RouterLink to="/terms" class="hover:underline">{{
              t("page.terms")
            }}</RouterLink>
            <RouterLink to="/privacy" class="hover:underline">{{
              t("page.privacy")
            }}</RouterLink>
            <RouterLink to="/cookies" class="hover:underline">{{
              t("page.cookies")
            }}</RouterLink>
          </footer>
        </main>

        <AppConfirmDialog
          v-model:open="confirmLeaveOpen"
          title="Unsaved Changes"
          description="You have unsaved changes in your schedule. Are you sure you want to leave without saving?"
          confirm-label="Leave"
          cancel-label="Stay"
          @confirm="onConfirmLeave"
          @cancel="onCancelLeave"
        />

        <AppConfirmDialog
          v-model:open="confirmLogoutOpen"
          :title="t('nav.logout.confirmTitle', 'Sign Out')"
          :description="
            t(
              'nav.logout.confirmDesc',
              'Are you sure you want to sign out of USM Agapay?',
            )
          "
          :confirm-label="t('nav.logout.confirmLabel', 'Sign Out')"
          :cancel-label="t('nav.logout.cancelLabel', 'Cancel')"
          tone="destructive"
          @confirm="handleLogout"
        />
      </div>

      <!-- Idle-session timeout warning + countdown -->
      <SessionTimeoutModal
        :show="sessionTimeout.showWarning.value"
        :seconds="sessionTimeout.secondsRemaining.value"
        @stay="sessionTimeout.stayLoggedIn()"
      />
    </div>

    <!-- Logging out overlay -->
    <Teleport to="body">
      <Transition name="fade-overlay">
        <div
          v-if="isLoggingOut"
          class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-950/45 backdrop-blur-md px-4"
          role="dialog"
          aria-modal="true"
          aria-label="Signing out"
        >
          <div
            class="relative w-full max-w-sm rounded-xl bg-card border border-border shadow-2xl p-6 sm:p-8 flex flex-col items-center text-center gap-4 animate-in fade-in zoom-in duration-200"
          >
            <div class="relative w-14 h-14 flex items-center justify-center">
              <span
                class="absolute inset-0 rounded-full bg-primary/18 animate-ping"
                style="animation-duration: 1.6s"
              />
              <Loader2
                :size="28"
                class="animate-spin text-primary relative z-10"
              />
            </div>
            <div>
              <h3 class="text-base font-semibold text-foreground">
                Signing out
              </h3>
              <p class="text-xs text-muted-foreground mt-1.5">
                Please wait while we securely sign you out.
              </p>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, watch, ref } from "vue";
import { featureKeyForPermission } from "@/config/features";
import { useRoute, useRouter, RouterLink, RouterView } from "vue-router";
import {
  BarChart3,
  Bell,
  Calendar,
  ChevronDown,
  ChevronUp,
  ChevronLeft,
  ChevronRight,
  ClipboardList,
  FileText,
  GraduationCap,
  LayoutDashboard,
  LogOut,
  Plus,
  Inbox,
  Search,
  Menu,
  Command,
  User,
  Settings,
  HelpCircle,
  UserCircle,
  Users,
  Building2,
  AlertTriangle,
  Zap,
  Star,
  Sun,
  Moon,
  Loader2,
  PanelLeft,
  UserCog,
  Info,
} from "lucide-vue-next";
import { useUiStore } from "@/stores/ui";
import { useAuthStore } from "@/stores/auth";
import { useTicketsStore } from "@/stores/tickets";
import { useFeaturesStore } from "@/stores/features";
import { useAuth } from "@/composables/useAuth";
import { useNotifications } from "@/composables/useNotifications";
import { useSiteSettings } from "@/composables/useSiteSettings";
import { useI18n } from "@/composables/useI18n";
import { useRealtime } from "@/composables/useRealtime";
import AppNotificationBell from "@/components/AppNotificationBell.vue";
import LanguageSwitcher from "@/components/LanguageSwitcher.vue";
import AppConfirmDialog from "@/components/AppConfirmDialog.vue";

import SessionTimeoutModal from "@/components/SessionTimeoutModal.vue";
import { useSessionTimeout } from "@/composables/useSessionTimeout";
import {
  getCoreNavigation,
  getVisibleModules,
  UNIVERSAL_ITEMS,
} from "@/config/navigation";
import {
  titleCase,
  roleLabel as getRoleLabel,
  roleColor as getRoleColor,
} from "@/utils/format";
import { useDirtyStore } from "@/stores/dirty";

const ui = useUiStore();
const authStore = useAuthStore();
const ticketsStore = useTicketsStore();
const features = useFeaturesStore();
const { logout } = useAuth();
const notifications = useNotifications();
const siteSettings = useSiteSettings();
const { siteName, tagline, footerText, logoLightUrl } = siteSettings;
const { t } = useI18n();
const realtime = useRealtime();
const route = useRoute();
const router = useRouter();

const sessionTimeout = useSessionTimeout();

const profileOpen = ref(false);
const openMenus = ref({});
const dirtyStore = useDirtyStore();
const confirmLeaveOpen = ref(false);
const confirmLogoutOpen = ref(false);
const isLoggingOut = ref(false);
const mainContent = ref(null);
let pendingNavigation = null;

const defaultFooterText = "© 2026 University of Southern Mindanao";

function handleNav(navigate) {
  if (dirtyStore.scheduleDirty) {
    pendingNavigation = () => {
      navigate();
      ui.closeMobileSidebar();
      dirtyStore.setScheduleDirty(false);
    };
    confirmLeaveOpen.value = true;
    return;
  }
  navigate();
  ui.closeMobileSidebar();
}

function onConfirmLeave() {
  confirmLeaveOpen.value = false;
  setTimeout(() => {
    pendingNavigation?.();
    pendingNavigation = null;
  }, 150);
}

function onCancelLeave() {
  pendingNavigation = null;
}

function triggerLogout() {
  profileOpen.value = false;
  confirmLogoutOpen.value = true;
}

// Directive for click outside
const vClickOutside = {
  mounted(el, binding) {
    el.clickOutsideEvent = (event) => {
      if (!(el === event.target || el.contains(event.target))) {
        binding.value(event);
      }
    };
    document.addEventListener("click", el.clickOutsideEvent);
  },
  unmounted(el) {
    document.removeEventListener("click", el.clickOutsideEvent);
  },
};

const pageTitle = computed(() => {
  const key = route.meta?.titleKey;
  return key ? t(key) : "USM Agapay";
});

const avatarInitials = computed(() => {
  const name = authStore.fullName || authStore.user?.email || "USM";
  return name
    .split(/[.\s@_-]+/)
    .filter(Boolean)
    .map((n) => n[0])
    .slice(0, 2)
    .join("")
    .toUpperCase();
});

const roleLabel = computed(() => getRoleLabel(authStore.role));

const roleColor = computed(() => getRoleColor(authStore.role));

const activeOfficeId = computed(() => {
  const offices = authStore.user?.offices ?? [];
  return offices.at(-1)?.id ?? null;
});

const navItems = computed(() => {
  const hasPermission = (perm) => authStore.hasPermission(perm);

  // Hide entries belonging to a disabled feature. Items under maintenance stay
  // visible so the user reaches the in-app maintenance notice.
  const featureVisible = (item) =>
    !item.permission ||
    !features.isNavigationHiddenForPermission(item.permission);
  const filterByFeature = (items) =>
    items
      .map((item) => {
        if (!featureVisible(item)) return null;
        if (item.children?.length) {
          const visibleChildren = item.children.filter(featureVisible);
          if (!visibleChildren.length) return null;
          return { ...item, children: visibleChildren };
        }
        return item;
      })
      .filter(Boolean);

  const core = filterByFeature(
    getCoreNavigation(authStore.role, authStore.presentationProfile).filter(
      (item) => !item.permission || hasPermission(item.permission),
    ),
  );
  const modules = filterByFeature(getVisibleModules(hasPermission));
  const universal = filterByFeature(
    UNIVERSAL_ITEMS.filter(
      (item) => !item.permission || hasPermission(item.permission),
    ),
  );
  const all = [...core, ...modules, ...universal];

  return all.map((item) => {
    let to = item.to;
    if (to === "DYNAMIC_OFFICE_SCHEDULES") {
      to = activeOfficeId.value
        ? `/office/${activeOfficeId.value}/schedules`
        : "/office/schedules";
    } else if (to === "DYNAMIC_OFFICE_STAFF") {
      to = activeOfficeId.value
        ? `/office/${activeOfficeId.value}/staff`
        : "/office/staff";
    } else if (to === "DYNAMIC_OFFICE_SERVICES") {
      to = activeOfficeId.value
        ? `/office/${activeOfficeId.value}/services`
        : "/office/services";
    }

    let badge = item.badge;
    if (item.name === "notifications") {
      badge = null;
    }
    if (
      item.name === "tickets" &&
      !authStore.isClient &&
      ticketsStore.newCount > 0
    ) {
      badge =
        ticketsStore.newCount > 99 ? "99+" : String(ticketsStore.newCount);
    }

    return {
      ...item,
      to,
      badge,
      label: item.labelKey ? t(item.labelKey) : item.label,
      children: item.children
        ? item.children.map((c) => ({
            ...c,
            label: c.labelKey ? t(c.labelKey) : c.label,
          }))
        : undefined,
    };
  });
});

const navGroups = computed(() => {
  const groups = [];
  navItems.value.forEach((item) => {
    let group = groups.find((entry) => entry.name === item.group);
    if (!group) {
      group = { name: item.group, items: [] };
      groups.push(group);
    }
    group.items.push(item);
  });
  return groups;
});

// Map English group labels emitted by navItems to i18n keys.
// Defaults to the raw label if no mapping is found.
function groupKey(name) {
  const map = {
    Main: "nav.groups.main",
    Operations: "nav.groups.operations",
    Office: "nav.groups.office",
    Reports: "nav.groups.reports",
    Management: "nav.groups.management",
    Support: "nav.groups.support",
    System: "nav.groups.system",
    Account: "nav.groups.account",
  };
  return map[name] ?? name;
}

const mobileNavItems = computed(() => navItems.value);

async function handleLogout() {
  confirmLogoutOpen.value = false;
  isLoggingOut.value = true;
  realtime.teardown();
  await logout();
  isLoggingOut.value = false;
  ui.toastSuccess(t("login.toast.logoutSuccess", "Logged out successfully"));
  router.push({ name: "login" });
}

async function handleStopImpersonation() {
  if (authStore.loading) return;
  realtime.teardown();
  try {
    await authStore.stopImpersonation();
    ui.toastSuccess(
      t("auth.impersonation.stopped", "Returned to your account"),
    );
    ticketsStore.fetchNewTicketCount();
    if (authStore.user?.id) {
      realtime.subscribeToUserChannel(authStore.user.id);
    }
    router.push(authStore.isAuthenticated ? { name: "admin-users" } : "/login");
  } catch (err) {
    ui.toastError(
      t("auth.impersonation.stopError", "Could not end impersonation") +
        ": " +
        (err.response?.data?.message ?? ""),
    );
  }
}

let checkingFeatureAccess = false;
async function refreshFeatureAccess() {
  if (
    checkingFeatureAccess ||
    !authStore.token ||
    document.visibilityState === "hidden"
  )
    return;
  checkingFeatureAccess = true;
  const token = authStore.token;
  try {
    await features.ensureCatalog({ force: true });
    if (authStore.token !== token || authStore.isSystemAdmin) return;
    const key = featureKeyForPermission(route.meta?.permission);
    if (key && ["disabled", "maintenance"].includes(features.statusOf(key))) {
      await router.replace({
        name: "feature-maintenance",
        params: { featureKey: key },
      });
    }
  } finally {
    checkingFeatureAccess = false;
  }
}

onUnmounted(() => {
  window.removeEventListener("focus", refreshFeatureAccess);
  document.removeEventListener("visibilitychange", refreshFeatureAccess);
});

onMounted(() => {
  window.addEventListener("focus", refreshFeatureAccess);
  document.addEventListener("visibilitychange", refreshFeatureAccess);
  siteSettings.fetchSettings();
  features.ensureCatalog();
  if (authStore.hasPermission("notifications.view")) {
    notifications.fetchNotifications();
  }
  if (authStore.user?.id) {
    realtime.subscribeToUserChannel(authStore.user.id);
  }
  if (authStore.hasPermission("tickets.view")) {
    ticketsStore.fetchNewTicketCount();
  }

  // Re-run checking for initial theme (handled by UI store, but kept here for fallback)
  if (
    ui.isDark ||
    (!("theme" in localStorage) &&
      window.matchMedia("(prefers-color-scheme: dark)").matches)
  ) {
    document.documentElement.classList.add("dark");
  } else {
    document.documentElement.classList.remove("dark");
  }
});

watch(
  () => authStore.user?.id,
  (userId) => {
    if (userId) {
      features.ensureCatalog();
      if (authStore.hasPermission("notifications.view")) {
        notifications.fetchNotifications();
      }
      realtime.subscribeToUserChannel(userId);
      if (authStore.hasPermission("tickets.view")) {
        ticketsStore.fetchNewTicketCount();
      }
    }
  },
);

watch(
  () => route.path,
  (path) => {
    if (authStore.hasPermission("tickets.view") && path !== "/tickets") {
      ticketsStore.fetchNewTicketCount();
    }
    if (mainContent.value) {
      mainContent.value.scrollTop = 0;
    }
  },
);

// Idle-session timeout: run while a token is present; restart (fresh clock)
// whenever the session identity changes (login / impersonation swap / stop).
watch(
  () => authStore.token,
  () => {
    sessionTimeout.stop();
    if (authStore.token) {
      sessionTimeout.start();
    }
  },
  { immediate: true },
);
</script>
