<template>
  <div class="flex h-dvh bg-background overflow-hidden font-sans">
    <!-- Mobile Sidebar Overlay -->
    <Transition enter-active-class="transition-opacity ease-linear duration-300" enter-from-class="opacity-0"
      enter-to-class="opacity-100" leave-active-class="transition-opacity ease-linear duration-300"
      leave-from-class="opacity-100" leave-to-class="opacity-0">
      <div v-if="ui.sidebarOpen" @click="ui.closeMobileSidebar()"
        class="fixed inset-0 bg-black/40 backdrop-blur-sm z-30 md:hidden" aria-hidden="true" />
    </Transition>

    <!-- Sidebar -->
    <aside :class="[
      'fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-sidebar border-r border-sidebar-border pt-[env(safe-area-inset-top)] md:static md:flex md:pt-0 transition-all duration-300',
      ui.sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0',
      ui.sidebarCollapsed ? 'md:w-[72px]' : 'md:w-64',
    ]">
      <!-- Logo area -->
      <div class="h-16 flex items-center px-4 shrink-0 border-b border-sidebar-border">
        <div class="flex items-center gap-2.5 overflow-hidden w-full">
          <div
            class="w-8 h-8 rounded-md bg-white flex items-center justify-center shrink-0 shadow-sm shadow-primary/20 overflow-hidden">
            <img src="/logo.png" alt="USM Agapay Logo" class="w-full h-full object-contain p-0.5" />
          </div>
          <div v-show="!ui.sidebarCollapsed || ui.sidebarOpen" class="min-w-0 flex-1">
            <div class="text-sidebar-foreground font-bold tracking-tight leading-none" style="font-size: 14px">
              {{ t("brand.name") }}
            </div>
            <div class="text-sidebar-foreground/60 leading-none mt-0.5 truncate" style="font-size: 10px">
              {{ t("brand.tagline") }}
            </div>
          </div>
        </div>
      </div>

      <!-- Navigation -->
      <nav class="flex-1 overflow-y-auto py-3 px-2 space-y-4">
        <div v-for="group in navGroups" :key="group.name">
          <div v-show="!ui.sidebarCollapsed || ui.sidebarOpen" class="text-sidebar-foreground/50 px-2 mb-1" style="
              font-size: 10px;
              font-weight: 600;
              letter-spacing: 0.08em;
              text-transform: uppercase;
            ">
            {{ t(groupKey(group.name)) }}
          </div>
          <div class="space-y-0.5">
            <template v-for="item in group.items" :key="item.name">
              <div v-if="item.children" class="space-y-0.5">
                <button @click="openMenus[item.name] = !openMenus[item.name]"
                  :title="ui.sidebarCollapsed && !ui.sidebarOpen ? item.label : undefined" :aria-label="item.label"
                  :class="[
                    'w-full flex items-center px-2 py-1.5 rounded-md text-sm transition-colors duration-150 active:scale-[0.98] transform-gpu relative group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 focus-visible:ring-offset-sidebar',
                    'text-sidebar-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                    ui.sidebarCollapsed && !ui.sidebarOpen ? 'justify-center' : 'justify-between'
                  ]">
                  <div class="flex items-center gap-2.5 min-w-0">
                    <component :is="item.icon" :size="16" class="shrink-0 text-sidebar-foreground/70" />
                    <span v-show="!ui.sidebarCollapsed || ui.sidebarOpen" class="flex-1 text-left truncate">{{
                      item.label }}</span>
                  </div>
                  <ChevronDown v-show="!ui.sidebarCollapsed || ui.sidebarOpen" :size="14"
                    :class="['shrink-0 text-sidebar-foreground/50 transition-transform duration-200', openMenus[item.name] ? 'rotate-180' : '']" />
                </button>
                <!-- Children -->
                <div v-show="(!ui.sidebarCollapsed || ui.sidebarOpen) && openMenus[item.name]"
                  class="pl-7 pr-2 py-1 space-y-0.5">
                  <RouterLink v-for="child in item.children" :key="child.name" :to="child.to" custom
                    v-slot="{ isActive, navigate }">
                    <button @click="() => handleNav(navigate, child.to)" :aria-label="child.label"
                      :aria-current="isActive ? 'page' : undefined" :class="[
                        'w-full flex items-center gap-2 px-2 py-1.5 rounded-md text-sm transition-colors duration-150 relative group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary',
                        isActive
                          ? 'bg-sidebar-accent/50 text-sidebar-accent-foreground font-medium'
                          : 'text-sidebar-foreground/80 hover:bg-sidebar-accent/40 hover:text-sidebar-accent-foreground',
                      ]">
                      <span class="flex-1 text-left truncate">{{ child.label }}</span>
                    </button>
                  </RouterLink>
                </div>
              </div>
              <RouterLink v-else :to="item.to" custom v-slot="{ isActive, navigate }">
                <button @click="() => handleNav(navigate, item.to)" :title="ui.sidebarCollapsed && !ui.sidebarOpen
                    ? item.label
                    : undefined
                  " :aria-label="item.label" :aria-current="isActive ? 'page' : undefined" :class="[
                    'w-full flex items-center gap-2.5 px-2 py-1.5 rounded-md text-sm transition-colors duration-150 active:scale-[0.98] transform-gpu relative group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 focus-visible:ring-offset-sidebar',
                    isActive
                      ? 'bg-sidebar-accent text-sidebar-accent-foreground font-medium'
                      : 'text-sidebar-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                    ui.sidebarCollapsed && !ui.sidebarOpen ? 'justify-center' : ''
                  ]">
                  <component :is="item.icon" :size="16" :class="[
                    'shrink-0',
                    isActive
                      ? 'text-sidebar-accent-foreground'
                      : 'text-sidebar-foreground/70',
                  ]" />
                  <span v-show="!ui.sidebarCollapsed || ui.sidebarOpen" class="flex-1 text-left truncate">{{ item.label
                    }}</span>

                  <span v-if="(!ui.sidebarCollapsed || ui.sidebarOpen) && item.badge"
                    class="bg-primary text-primary-foreground text-xs rounded-full min-w-[18px] h-[18px] flex items-center justify-center px-1">
                    {{ item.badge }}
                  </span>
                  <span v-else-if="
                    ui.sidebarCollapsed && !ui.sidebarOpen && item.badge
                  " class="absolute top-0.5 right-0.5 w-2 h-2 bg-primary rounded-full" />
                </button>
              </RouterLink>
            </template>
          </div>
        </div>
      </nav>

      <!-- Bottom controls -->
      <div class="border-t border-sidebar-border p-2 space-y-0.5 shrink-0">
        <div class="pt-1 border-t border-sidebar-border mt-1 hidden md:block">
          <button @click="ui.toggleSidebar()" :aria-label="ui.sidebarCollapsed
              ? t('nav.header.expandSidebar')
              : t('nav.header.collapseSidebar')
            " :aria-expanded="!ui.sidebarCollapsed"
            class="w-full flex items-center justify-center py-1.5 rounded-md text-sidebar-foreground/40 hover:text-sidebar-foreground hover:bg-sidebar-accent/40 transition-colors duration-150 active:scale-95 transform-gpu focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
            <ChevronRight v-if="ui.sidebarCollapsed" size="14" />
            <ChevronLeft v-else size="14" />
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden relative">
      <!-- Header -->
      <header
        class="relative z-40 min-h-16 bg-background/80 backdrop-blur-md border-b border-border flex items-center px-3 sm:px-4 md:px-6 py-2 gap-2 sm:gap-4 shrink-0">
        <!-- Mobile Menu Toggle -->
        <button @click="ui.openMobileSidebar()"
          class="md:hidden p-1.5 -ml-1.5 text-muted-foreground hover:bg-muted rounded-md transition-colors duration-150 active:scale-95 transform-gpu focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
          <Menu size="20" />
        </button>

        <!-- Title / Breadcrumbs -->
        <div class="flex-1 md:flex-none min-w-0"></div>

        <div class="hidden md:block flex-1" />



        <!-- Role Badge -->
        <span :class="[
          'hidden sm:inline-flex items-center gap-1 text-xs rounded-full px-2 py-0.5 font-medium',
          roleColor,
        ]">
          <Shield size="10" v-if="authStore.isAdmin || authStore.isOfficeAdmin" />
          {{ roleLabel }}
        </span>

        <!-- Language Switcher (English / Tagalog / Bisaya) -->
        <LanguageSwitcher />

        <!-- Theme Toggle -->
        <button @click="ui.toggleTheme()"
          class="relative size-8 flex items-center justify-center rounded-md hover:bg-muted transition-colors duration-150 active:scale-95 transform-gpu focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          :aria-label="t('nav.header.toggleTheme')" :title="t('nav.header.toggleTheme')">
          <Moon v-if="ui.isDark" size="16" class="text-muted-foreground" />
          <Sun v-else size="16" class="text-muted-foreground" />
        </button>

        <!-- Notifications -->
        <AppNotificationBell />

        <!-- User Profile Dropdown -->
        <div class="relative" v-click-outside="() => (profileOpen = false)">
          <button @click="profileOpen = !profileOpen"
            class="flex items-center gap-2 rounded-md px-1 py-1 hover:bg-muted transition-colors duration-150 active:scale-[0.98] transform-gpu focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
            :aria-label="t('common.profile')" :aria-expanded="profileOpen">
            <img v-if="authStore.user?.avatar_url" :src="authStore.user.avatar_url" :alt="authStore.user?.name"
              class="w-7 h-7 rounded-full object-cover" referrerpolicy="no-referrer" />
            <div v-else class="w-7 h-7 rounded-full bg-primary flex items-center justify-center">
              <span class="text-white text-xs font-semibold">{{
                avatarInitials
              }}</span>
            </div>
            <div class="hidden sm:block text-left">
              <div class="text-sm font-medium text-foreground leading-none max-w-[120px] truncate">
                {{ authStore.fullName }}
              </div>
              <div class="text-xs text-muted-foreground mt-0.5 truncate max-w-[120px]">
                {{ authStore.user?.email }}
              </div>
            </div>
            <ChevronDown size="12" class="text-muted-foreground hidden sm:block" />
          </button>

          <Transition enter-active-class="transition ease-out duration-100"
            enter-from-class="transform opacity-0 scale-95" enter-to-class="transform opacity-100 scale-100"
            leave-active-class="transition ease-in duration-75" leave-from-class="transform opacity-100 scale-100"
            leave-to-class="transform opacity-0 scale-95">
            <div v-if="profileOpen"
              class="absolute right-0 top-10 w-56 bg-popover border border-border rounded-lg shadow-lg py-1 z-50 text-popover-foreground">
              <div class="px-3 py-2 border-b border-border">
                <div class="font-medium text-sm truncate">
                  {{ authStore.fullName }}
                </div>
                <div class="text-xs text-muted-foreground truncate">
                  {{ authStore.user?.email }}
                </div>
                <span :class="[
                  'inline-flex sm:hidden items-center gap-1 text-xs rounded-full px-2 py-0.5 mt-1 font-medium',
                  roleColor,
                ]">
                  <Shield size="10" v-if="authStore.isAdmin || authStore.isOfficeAdmin" />
                  {{ roleLabel }}
                </span>
              </div>
              <RouterLink to="/profile"
                class="w-full flex items-center gap-2 px-3 py-2 text-sm text-left transition-colors duration-150 text-foreground hover:bg-muted active:scale-[0.99] transform-gpu"
                @click="profileOpen = false">
                <User size="14" /> {{ t("common.profile") }}
              </RouterLink>
              <button
                class="w-full flex items-center gap-2 px-3 py-2 text-sm text-left transition-colors duration-150 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10 active:scale-[0.99] transform-gpu"
                @click="handleLogout">
                <LogOut size="14" /> {{ t("common.signOut") }}
              </button>
            </div>
          </Transition>
        </div>
      </header>

      <!-- Page Content -->
      <main class="flex-1 overflow-y-auto bg-background px-4 py-4 sm:px-5 md:p-6">
        <slot />
      </main>
      <AppConfirmDialog v-model:open="confirmLeaveOpen" title="Unsaved Changes"
        description="You have unsaved changes. Are you sure you want to leave?" confirm-label="Leave"
        cancel-label="Stay" @confirm="onConfirmLeave" @cancel="onCancelLeave" />
    </div>

    <!-- Logging out overlay -->
    <Transition name="fade">
      <div v-if="isLoggingOut" class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-900/45 backdrop-blur-sm">
        <div class="flex flex-col items-center gap-4 py-7 px-8 bg-card border border-border rounded-2xl shadow-xl min-w-[12rem]">
          <Loader2 class="w-8 h-8 text-primary animate-spin" />
          <div class="text-center">
            <p class="text-sm font-semibold text-foreground">Logging out</p>
            <p class="text-xs text-muted-foreground mt-1">Please wait...</p>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { computed, onMounted, watch, ref } from "vue";
import { useRoute, RouterLink, RouterView } from "vue-router";
import {
  BarChart3,
  Bell,
  Calendar,
  ChevronDown,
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
  Shield,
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
} from "lucide-vue-next";
import { useUiStore } from "@/stores/ui";
import { useAuthStore } from "@/stores/auth";
import { useAuth } from "@/composables/useAuth";
import { useNotifications } from "@/composables/useNotifications";
import { useI18n } from "@/composables/useI18n";
import { useRealtime } from "@/composables/useRealtime";
import AppNotificationBell from "@/components/AppNotificationBell.vue";
import LanguageSwitcher from "@/components/LanguageSwitcher.vue";
import AppConfirmDialog from '@/components/AppConfirmDialog.vue';
import { useDirtyStore } from '@/stores/dirty';

const ui = useUiStore();
const authStore = useAuthStore();
const { logout } = useAuth();
const notifications = useNotifications();
const { t } = useI18n();
const realtime = useRealtime();
const route = useRoute();

const profileOpen = ref(false);
const openMenus = ref({});
const dirtyStore = useDirtyStore();
const confirmLeaveOpen = ref(false);
const isLoggingOut = ref(false);
let pendingNavigation = null;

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

const roleLabel = computed(() => {
  const map = {
    system_admin: t("nav.role.systemAdmin"),
    office_admin: t("nav.role.officeAdmin"),
    service_staff: t("nav.role.serviceStaff"),
    client: t("nav.role.client"),
  };
  return map[authStore.role] ?? t("nav.role.signedIn");
});

const roleColor = computed(() => {
  const map = {
    client: "bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400",
    service_staff:
      "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400",
    office_admin:
      "bg-teal-100 text-teal-700 dark:bg-teal-500/15 dark:text-teal-400",
    system_admin:
      "bg-purple-100 text-purple-700 dark:bg-purple-500/15 dark:text-purple-400",
  };
  return (
    map[authStore.role] ||
    "bg-muted text-muted-foreground dark:bg-slate-500/15 dark:text-muted-foreground"
  );
});

const firstOfficeId = computed(() => {
  const offices = authStore.user?.offices ?? [];
  return offices[0]?.id ?? null;
});

const navPermissions = {
  dashboard: "dashboard.view",
  "ticket-create": "tickets.create",
  tickets: "tickets.view",
  evaluations: "evaluations.submit",
  "staff-dashboard": "dashboard.view",
  "staff-assigned": "tickets.view",
  "staff-performance": "reports.performance.staff",
  "office-admin-dashboard": "dashboard.view",
  "office-ticket-queue": "tickets.view",
  "office-staff": "offices.staff.view",
  "office-performance": "reports.performance.office",
  "office-schedules": "offices.schedules.view",
  "executive-dashboard": "dashboard.view",
  "university-performance": "reports.performance.university",
  "audit-logs-reports": "reports.audit.view",
  "all-tickets": "tickets.view",
  "office-management": "offices.manage",
  "manage-services": "services.manage",
  "user-management": "users.manage",
  "admin-roles": "roles.manage",
  "arta-compliance": "arta.manage",
  "evaluation-templates": "evaluations.manage",
  "evaluation-results": "evaluations.results.view",
  "template-builder": "evaluations.manage",
  notifications: "notifications.view",
  profile: "profile.view",
  queue: "tickets.view",
  performance: "reports.view",
  staff: "offices.staff.view",
  offices: "offices.manage",
  users: "users.manage",
  arta: "arta.manage",
  "performance-offices-mobile": "reports.performance.office",
};

function hasNavPermission(item) {
  return authStore.hasPermission(item.permission ?? navPermissions[item.name]);
}

const navItems = computed(() => {
  const all = [
    // --- CLIENT ---
    {
      name: "dashboard",
      labelKey: "nav.items.dashboard",
      to: "/dashboard",
      icon: LayoutDashboard,
      group: "Main",
      roles: ["client"],
    },
    {
      name: "ticket-create",
      labelKey: "nav.items.createTicket",
      to: "/tickets/new",
      icon: Plus,
      group: "Main",
      roles: ["client"],
    },
    {
      name: "tickets",
      labelKey: "nav.items.myTickets",
      to: "/tickets",
      icon: FileText,
      group: "Main",
      roles: ["client"],
    },
    {
      name: "evaluations",
      labelKey: "nav.items.evaluations",
      to: "/evaluations",
      icon: Star,
      group: "Main",
      roles: ["client"],
    },

    // --- STAFF ---
    {
      name: "staff-dashboard",
      labelKey: "nav.items.staffDashboard",
      to: "/dashboard",
      icon: LayoutDashboard,
      group: "Staff",
      roles: ["service_staff"],
    },
    {
      name: "staff-assigned",
      labelKey: "nav.items.myAssignedTickets",
      to: "/staff/assigned",
      icon: Inbox,
      group: "Staff",
      roles: ["service_staff"],
    },
    {
      name: "staff-performance",
      labelKey: "nav.items.reports",
      to: "/reports/performance/staff",
      icon: BarChart3,
      group: "Staff",
      roles: ["service_staff"],
    },

    // --- OFFICE ADMIN ---
    {
      name: "office-admin-dashboard",
      labelKey: "nav.items.officeOverview",
      to: "/dashboard",
      icon: LayoutDashboard,
      group: "Office Admin",
      roles: ["office_admin"],
    },
    {
      name: "office-ticket-queue",
      labelKey: "nav.items.queue",
      to: "/office/queue",
      icon: ClipboardList,
      group: "Office Admin",
      roles: ["office_admin"],
    },
    {
      name: "office-staff",
      labelKey: "nav.items.officeStaff",
      to: "/admin/staff",
      icon: Users,
      group: "Office Admin",
      roles: ["office_admin"],
    },
    {
      name: "office-performance",
      labelKey: "nav.items.officeReports",
      to: "/reports/performance/office",
      icon: BarChart3,
      group: "Office Admin",
      roles: ["office_admin"],
    },
    {
      name: "office-schedules",
      labelKey: "nav.items.schedules",
      to: firstOfficeId.value
        ? `/office/${firstOfficeId.value}/schedules`
        : "/office/schedules",
      icon: Calendar,
      group: "Office Admin",
      roles: ["office_admin"],
    },
    {
      name: "manage-services-office",
      labelKey: "nav.items.manageServices",
      to: "/admin/services",
      icon: Settings,
      group: "Office Admin",
      roles: ["office_admin"],
    },
    {
      name: "arta-compliance-office",
      labelKey: "nav.items.artaSettings",
      to: "/admin/arta",
      icon: AlertTriangle,
      group: "Office Admin",
      roles: ["office_admin"],
    },

    // --- SYSTEM ADMIN ---
    {
      name: "executive-dashboard",
      labelKey: "nav.items.universityDashboard",
      to: "/dashboard",
      icon: LayoutDashboard,
      group: "Overview",
      roles: ["system_admin"],
    },
    {
      name: "all-tickets",
      labelKey: "nav.items.allTickets",
      to: "/admin/tickets",
      icon: Inbox,
      group: "Operations",
      roles: ["system_admin"],
    },
    {
      name: "university-performance",
      labelKey: "nav.items.reports",
      to: "/reports/performance/university",
      icon: BarChart3,
      group: "Reports",
      roles: ["system_admin"],
    },
    {
      name: "audit-logs-reports",
      labelKey: "nav.items.auditLogs",
      to: "/reports/performance/audit",
      icon: Shield,
      group: "Reports",
      roles: ["system_admin"],
    },
    {
      name: "manage-services",
      labelKey: "nav.items.manageServices",
      to: "/admin/services",
      icon: Settings,
      group: "Management",
      roles: ["system_admin"],
    },
    {
      name: "arta-compliance",
      labelKey: "nav.items.artaSettings",
      to: "/admin/arta",
      icon: AlertTriangle,
      group: "Management",
      roles: ["system_admin"],
    },
    {
      name: "office-management",
      labelKey: "nav.items.offices",
      to: "/admin/offices",
      icon: Building2,
      group: "Management",
      roles: ["system_admin"],
    },
    {
      name: "user-management",
      labelKey: "nav.items.users",
      to: "/admin/users",
      icon: Users,
      group: "Management",
      roles: ["system_admin"],
    },
    {
      name: "admin-roles",
      label: "Roles & Permissions",
      to: "/admin/roles",
      icon: Shield,
      group: "Management",
      roles: ["system_admin"],
    },
    {
      name: "evaluations-management",
      label: "Evaluations",
      icon: Star,
      group: "Management",
      roles: ["system_admin"],
      children: [
        {
          name: "evaluation-templates",
          label: "Evaluation Templates",
          to: "/admin/evaluations",
        },
        {
          name: "evaluation-results",
          label: "Evaluation Results",
          to: "/admin/evaluations/results",
        },
        {
          name: "template-builder",
          label: "Template Builder",
          to: "/admin/evaluations/create",
        }
      ]
    },

    // --- SHARED (Notifications & Profile) ---
    {
      name: "notifications",
      labelKey: "nav.items.notifications",
      to: "/notifications",
      icon: Bell,
      group: authStore.role === 'system_admin' ? 'Account' : 
             authStore.role === 'office_admin' ? 'Office Admin' :
             authStore.role === 'service_staff' ? 'Staff' : 'Main',
      roles: ["client", "service_staff", "office_admin", "system_admin"],
      badge: notifications.unreadCount || null,
    },
    {
      name: "profile",
      labelKey: "nav.items.profile",
      to: "/profile",
      icon: User,
      group: authStore.role === 'system_admin' ? 'Account' : 
             authStore.role === 'office_admin' ? 'Office Admin' :
             authStore.role === 'service_staff' ? 'Staff' : 'Main',
      roles: ["client", "service_staff", "office_admin", "system_admin"],
    },
  ];

  return all
    .filter((item) => item.roles.includes(authStore.role) && hasNavPermission(item))
    .map((item) => ({
      ...item,
      label: item.labelKey ? t(item.labelKey) : item.label,
      children: item.children
        ? item.children
          .filter((c) => hasNavPermission(c))
          .map((c) => ({
            ...c,
            label: c.labelKey ? t(c.labelKey) : c.label
          }))
        : undefined
    }));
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
    Staff: "nav.groups.staff",
    "Office Admin": "nav.groups.officeAdmin",
    Admin: "nav.groups.admin",
  };
  return map[name] ?? name;
}

const mobileNavItems = computed(() => {
  const resolve = (items) =>
    items
      .filter((item) => hasNavPermission(item))
      .map((item) => ({
        ...item,
        label: item.labelKey ? t(item.labelKey) : item.label,
      }));

  if (authStore.isClient) {
    return resolve([
      {
        name: "dashboard",
        labelKey: "nav.mobile.home",
        to: "/dashboard",
        icon: LayoutDashboard,
      },
      {
        name: "tickets",
        labelKey: "nav.mobile.tickets",
        to: "/tickets",
        icon: FileText,
      },
      {
        name: "notifications",
        labelKey: "nav.mobile.alerts",
        to: "/notifications",
        icon: Bell,
      },
      {
        name: "profile",
        labelKey: "nav.mobile.profile",
        to: "/profile",
        icon: UserCircle,
      },
    ]);
  } else if (authStore.role === "service_staff") {
    return resolve([
      {
        name: "dashboard",
        labelKey: "nav.mobile.mine",
        to: "/dashboard",
        icon: FileText,
      },
      {
        name: "tickets",
        labelKey: "nav.mobile.work",
        to: "/tickets",
        icon: Settings,
      },
      {
        name: "performance",
        labelKey: "nav.mobile.performance",
        to: "/reports/performance/staff",
        icon: BarChart3,
      },
      {
        name: "profile",
        labelKey: "nav.mobile.profile",
        to: "/profile",
        icon: UserCircle,
      },
    ]);
  } else if (authStore.isOfficeAdmin) {
    return resolve([
      {
        name: "dashboard",
        labelKey: "nav.mobile.office",
        to: "/dashboard",
        icon: LayoutDashboard,
      },
      {
        name: "queue",
        labelKey: "nav.mobile.queue",
        to: "/office/queue",
        icon: ClipboardList,
      },
      {
        name: "performance",
        labelKey: "nav.mobile.performance",
        to: "/reports/performance/office",
        icon: BarChart3,
      },
      {
        name: "staff",
        labelKey: "nav.mobile.staff",
        to: "/office/staff",
        icon: Users,
      },
      {
        name: "profile",
        labelKey: "nav.mobile.profile",
        to: "/profile",
        icon: UserCircle,
      },
    ]);
  } else {
    // Admin
    return resolve([
      {
        name: "dashboard",
        labelKey: "nav.mobile.overview",
        to: "/dashboard",
        icon: BarChart3,
      },
      {
        name: "offices",
        labelKey: "nav.mobile.offices",
        to: "/admin/offices",
        icon: Building2,
      },
      {
        name: "users",
        labelKey: "nav.mobile.users",
        to: "/admin/users",
        icon: Users,
      },
      {
        name: "admin-roles",
        label: "Roles",
        to: "/admin/roles",
        icon: Shield,
      },
      {
        name: "arta",
        labelKey: "nav.mobile.arta",
        to: "/admin/arta",
        icon: Settings,
      },
      {
        name: "performance-offices-mobile",
        labelKey: "nav.items.officeMonitor",
        to: "/reports/performance/offices",
        icon: Building2,
      },
      {
        name: "profile",
        labelKey: "nav.mobile.profile",
        to: "/profile",
        icon: UserCircle,
      },
    ]);
  }
});

async function handleLogout() {
  isLoggingOut.value = true;
  realtime.teardown();
  await logout();
  isLoggingOut.value = false;
}

onMounted(() => {
  notifications.fetchNotifications();
  if (authStore.user?.id) {
    realtime.subscribeToUserChannel(authStore.user.id);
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
      notifications.fetchNotifications();
      realtime.subscribeToUserChannel(userId);
    }
  },
);
</script>
