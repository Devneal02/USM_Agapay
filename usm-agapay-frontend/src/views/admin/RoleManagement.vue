<template>
  <div class="app-page">
    <AppPageHeader
      kicker="IDENTITY"
      title="Roles & Permissions"
      subtitle="Manage system roles and assign permissions to control access to administrative modules."
    />

    <div
      class="h-[calc(100vh-14rem)] min-h-[600px] flex rounded-2xl border border-border/60 bg-card/60 backdrop-blur-xl shadow-xl shadow-black/5 mt-6 overflow-hidden relative"
    >
      <!-- Left Sidebar: Roles List -->
      <aside
        class="w-72 lg:w-80 flex flex-col border-r border-border/50 bg-background/40 shrink-0 z-10"
      >
        <div
          class="flex items-center p-5 border-b border-border/50 h-16 shrink-0 bg-background/20"
        >
          <h2
            class="font-bold text-xs tracking-[0.2em] text-muted-foreground uppercase"
          >
            Roles
          </h2>
        </div>

        <div class="flex-1 overflow-y-auto custom-scrollbar p-3">
          <div v-if="rolesStore.loading" class="space-y-3">
            <div
              v-for="i in 5"
              :key="i"
              class="h-14 bg-muted/40 animate-pulse rounded-xl"
            ></div>
          </div>
          <div v-else class="space-y-1">
            <button
              v-for="role in rolesStore.roles"
              :key="role.id"
              class="w-full text-left px-4 py-3.5 rounded-xl transition-all duration-300 flex flex-col relative overflow-hidden group"
              :class="
                selectedRole?.id === role.id
                  ? 'bg-primary shadow-md shadow-primary/20 scale-[1.02]'
                  : 'hover:bg-muted/60 hover:scale-[1.01] bg-transparent'
              "
              @click="selectRole(role)"
            >
              <!-- Animated background gradient for selected state -->
              <div
                v-if="selectedRole?.id === role.id"
                class="absolute inset-0 bg-gradient-to-br from-white/10 to-transparent opacity-50"
              ></div>

              <div class="relative z-10 flex items-center justify-between">
                <span
                  class="font-semibold text-sm tracking-wide"
                  :class="
                    selectedRole?.id === role.id
                      ? 'text-primary-foreground'
                      : 'text-foreground group-hover:text-primary transition-colors'
                  "
                  >{{ role.name }}</span
                >
                <span
                  class="text-xs font-medium px-2 py-0.5 rounded-full"
                  :class="
                    selectedRole?.id === role.id
                      ? 'bg-primary-foreground/20 text-primary-foreground'
                      : 'bg-muted text-muted-foreground'
                  "
                  >{{ role.permissions?.length || 0 }}</span
                >
              </div>

              <span
                class="relative z-10 text-xs mt-1.5 line-clamp-1"
                :class="
                  selectedRole?.id === role.id
                    ? 'text-primary-foreground/80'
                    : 'text-muted-foreground/70'
                "
                >{{ role.description || "No description provided." }}</span
              >
            </button>
          </div>
        </div>
      </aside>

      <!-- Right Main Content: Permissions -->
      <main
        class="flex-1 flex flex-col overflow-hidden bg-background/20 relative"
      >
        <div
          v-if="saveError"
          class="absolute top-4 left-1/2 -translate-x-1/2 z-50 bg-destructive/10 backdrop-blur-md border border-destructive/30 text-destructive px-5 py-2.5 rounded-full text-sm font-medium flex items-center shadow-lg shadow-destructive/10 transform transition-all duration-300"
        >
          <span class="mr-4">{{ saveError }}</span>
          <button
            @click="saveError = null"
            class="hover:bg-destructive/20 p-1 rounded-full transition-colors"
          >
            <X :size="14" />
          </button>
        </div>

        <template v-if="selectedRole">
          <!-- Main Header -->
          <header
            class="flex items-center justify-between p-5 border-b border-border/50 bg-card/40 h-16 shrink-0 gap-4 backdrop-blur-sm z-10"
          >
            <div class="flex items-center gap-3 overflow-hidden">
              <div
                class="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center shrink-0"
              >
                <Key class="text-primary" :size="16" />
              </div>
              <h2
                class="font-bold text-foreground flex items-center whitespace-nowrap overflow-hidden text-ellipsis"
              >
                PERMISSIONS
                <span
                  class="text-muted-foreground/70 font-medium text-sm ml-3 hidden sm:flex items-center gap-2"
                >
                  <span class="w-1 h-1 rounded-full bg-border"></span>
                  {{ selectedRole.name }}
                  <span class="bg-muted px-2 py-0.5 rounded-md text-xs"
                    >{{ selectedPermissionsCount }}/{{
                      totalPermissionsCount
                    }}</span
                  >
                </span>
              </h2>
            </div>

            <div class="flex items-center gap-3 shrink-0">
              <div class="relative hidden md:block min-w-[240px]">
                <Search
                  :size="15"
                  class="absolute left-3.5 top-1/2 -translate-y-1/2 text-muted-foreground/60"
                  aria-hidden="true"
                />
                <input
                  v-model="searchQuery"
                  type="search"
                  placeholder="Search permissions..."
                  class="w-full bg-muted/40 border border-border/50 rounded-full pl-10 pr-4 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary/50 transition-all placeholder:text-muted-foreground/50"
                />
              </div>
              <button
                class="btn btn-primary rounded-full px-5 h-9 shadow-lg shadow-primary/20 hover:shadow-primary/40 transition-all duration-300"
                :disabled="rolesStore.loading || !hasChanges"
                @click="save"
              >
                <Save :size="15" class="mr-1.5" /> Save Changes
              </button>
            </div>
          </header>

          <!-- Permissions Content -->
          <div class="flex-1 overflow-y-auto custom-scrollbar relative">
            <!-- Dependency Summary Banner -->
            <div
              v-if="dependencySummary.autoAdded.length > 0"
              class="mx-4 mt-4 p-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg"
            >
              <div class="flex items-start gap-2">
                <Link2
                  :size="14"
                  class="text-amber-600 dark:text-amber-400 mt-0.5 shrink-0"
                />
                <div class="text-xs">
                  <p class="font-semibold text-amber-700 dark:text-amber-300">
                    Dependencies Auto-Selected
                  </p>
                  <p class="text-amber-600/80 dark:text-amber-400/80 mt-1">
                    {{ dependencySummary.autoAdded.length }} prerequisite
                    permission(s) were automatically added to maintain
                    consistency.
                  </p>
                  <div class="flex flex-wrap gap-1 mt-2">
                    <span
                      v-for="dep in dependencySummary.autoAdded.slice(0, 5)"
                      :key="dep"
                      class="inline-flex items-center px-1.5 py-0.5 bg-amber-100 dark:bg-amber-800/30 rounded text-[10px] font-medium text-amber-700 dark:text-amber-300"
                    >
                      {{ getPermissionName(dep) }}
                    </span>
                    <span
                      v-if="dependencySummary.autoAdded.length > 5"
                      class="text-[10px] text-amber-600 dark:text-amber-400"
                      >+{{ dependencySummary.autoAdded.length - 5 }} more</span
                    >
                  </div>
                </div>
              </div>
            </div>
            <div class="p-4 space-y-4 pb-12">
              <div
                v-for="group in filteredGroups"
                :key="group.key"
                class="bg-card/40 border border-border/40 rounded-xl overflow-hidden hover:border-border/80 transition-colors duration-300 shadow-sm"
              >
                <div
                  class="flex items-center px-4 py-3.5 bg-muted/10 hover:bg-muted/30 transition-colors cursor-pointer"
                  @click="
                    group.items.length > 1
                      ? toggleGroupExpand(group.key)
                      : toggleGroupSelect(group)
                  "
                >
                  <button
                    v-if="group.items.length > 1"
                    class="text-muted-foreground hover:text-foreground transition-transform duration-300 mr-2 flex items-center justify-center w-6 h-6 rounded-full hover:bg-muted/50"
                    :class="{ 'rotate-90': expandedGroups[group.key] }"
                  >
                    <ChevronRight :size="16" />
                  </button>
                  <div v-else class="w-8"></div>

                  <button
                    class="mr-4 flex items-center justify-center w-5 h-5 rounded-md border transition-all duration-200"
                    :class="
                      isGroupAllSelected(group)
                        ? 'bg-primary text-primary-foreground border-primary shadow-sm shadow-primary/30'
                        : isGroupSomeSelected(group)
                          ? 'bg-primary/20 text-primary border-primary/40'
                          : 'bg-transparent border-border hover:border-primary/50 text-transparent'
                    "
                    @click.stop="toggleGroupSelect(group)"
                  >
                    <Check
                      v-if="isGroupAllSelected(group)"
                      :size="12"
                      stroke-width="3"
                    />
                    <Minus
                      v-else-if="isGroupSomeSelected(group)"
                      :size="12"
                      stroke-width="3"
                    />
                  </button>

                  <span
                    class="text-sm font-bold uppercase text-foreground tracking-wider flex-1"
                    >{{ group.label }}</span
                  >
                  <span
                    v-if="group.items.length > 1"
                    class="text-xs font-semibold text-muted-foreground bg-background border border-border/50 px-2.5 py-0.5 rounded-full shadow-sm"
                    >{{ getGroupSelectedCount(group) }} /
                    {{ group.items.length }}</span
                  >
                </div>

                <!-- Expanded state items -->
                <div
                  v-if="group.items.length > 1"
                  v-show="expandedGroups[group.key]"
                  class="bg-background/30 border-t border-border/30 p-2 space-y-1"
                >
                  <label
                    v-for="item in group.items"
                    :key="item.slug"
                    class="flex items-start p-3 cursor-pointer hover:bg-muted/40 rounded-lg transition-all duration-200 group"
                    :class="{
                      'opacity-60 cursor-not-allowed':
                        isLockedByDependent(item.slug) &&
                        form.permissions.includes(item.slug),
                    }"
                  >
                    <div class="pt-0.5">
                      <div
                        class="mr-4 flex items-center justify-center w-5 h-5 rounded-md border transition-all duration-200 group-hover:border-primary/50"
                        :class="
                          form.permissions.includes(item.slug)
                            ? 'bg-primary border-primary text-primary-foreground shadow-sm shadow-primary/20'
                            : 'border-border/80 bg-transparent text-transparent'
                        "
                      >
                        <Check
                          v-if="form.permissions.includes(item.slug)"
                          :size="12"
                          stroke-width="3"
                        />
                      </div>
                    </div>
                    <input
                      type="checkbox"
                      class="sr-only"
                      :checked="form.permissions.includes(item.slug)"
                      @change="togglePermission(item.slug)"
                    />
                    <div class="flex-1">
                      <div class="flex items-center gap-2 flex-wrap">
                        <p
                          class="text-sm font-semibold text-foreground group-hover:text-primary transition-colors duration-200"
                        >
                          {{ item.displayName }}
                        </p>
                        <span
                          v-if="
                            getDependencyInfo(item.slug).directDeps.length > 0
                          "
                          class="inline-flex items-center gap-1 text-[10px] font-medium text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 px-1.5 py-0.5 rounded-full border border-amber-200 dark:border-amber-800"
                          :title="
                            'Requires: ' +
                            getDependencyInfo(item.slug)
                              .directDeps.map((d) => getPermissionName(d))
                              .join(', ')
                          "
                        >
                          <Link2 :size="10" />
                          requires
                          {{ getDependencyInfo(item.slug).directDeps.length }}
                        </span>
                        <span
                          v-if="isLockedByDependent(item.slug)"
                          class="inline-flex items-center gap-1 text-[10px] font-medium text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20 px-1.5 py-0.5 rounded-full border border-blue-200 dark:border-blue-800"
                        >
                          <svg
                            xmlns="http://www.w3.org/2000/svg"
                            width="10"
                            height="10"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                          >
                            <rect
                              width="18"
                              height="11"
                              x="3"
                              y="11"
                              rx="2"
                              ry="2"
                            />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                          </svg>
                          locked
                        </span>
                        <span
                          v-if="
                            getDependencyInfo(item.slug).directDependents
                              .length > 0 &&
                            form.permissions.includes(item.slug)
                          "
                          class="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 px-1.5 py-0.5 rounded-full border border-emerald-200 dark:border-emerald-800"
                          :title="
                            'Required by: ' +
                            getDependencyInfo(item.slug)
                              .directDependents.map((d) => getPermissionName(d))
                              .join(', ')
                          "
                        >
                          <Info :size="10" />
                          enables
                          {{
                            getDependencyInfo(item.slug).directDependents.length
                          }}
                        </span>
                      </div>
                      <p
                        v-if="item.description"
                        class="text-xs text-muted-foreground/80 mt-1 leading-relaxed"
                      >
                        {{ item.description }}
                      </p>
                      <!-- Dependency Details -->
                      <div
                        v-if="
                          getDependencyInfo(item.slug).directDeps.length > 0 &&
                          form.permissions.includes(item.slug)
                        "
                        class="mt-1.5 flex flex-wrap gap-1"
                      >
                        <span class="text-[10px] text-muted-foreground"
                          >Requires:</span
                        >
                        <span
                          v-for="dep in getDependencyInfo(item.slug).directDeps"
                          :key="dep"
                          class="text-[10px] font-medium text-amber-600/80 dark:text-amber-400/80"
                        >
                          {{ getPermissionName(dep) }}
                        </span>
                      </div>
                      <!-- Auto-added indicator -->
                        <div
                        v-if="
                          form.permissions.includes(item.slug) &&
                          !initialPermissions.includes(item.slug) &&
                          isAutoAddedDep(item.slug)
                        "
                        class="mt-1 flex items-center gap-1"
                      >
                        <span
                          class="text-[10px] font-medium text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 px-1.5 py-0.5 rounded border border-amber-200 dark:border-amber-800"
                        >
                          Auto-added (dependency)
                        </span>
                      </div>
                    </div>
                  </label>
                </div>
              </div>

              <div
                v-if="filteredGroups.length === 0"
                class="py-20 flex flex-col items-center justify-center text-muted-foreground"
              >
                <Search
                  class="text-muted-foreground/30 mb-4"
                  :size="48"
                  stroke-width="1.5"
                />
                <p class="font-medium text-foreground">No permissions found</p>
                <p class="text-sm mt-1">Try adjusting your search query.</p>
              </div>
            </div>
          </div>
        </template>

        <div
          v-else
          class="flex-1 flex flex-col items-center justify-center text-muted-foreground bg-gradient-to-br from-background to-muted/20"
        >
          <div
            class="w-24 h-24 rounded-full bg-muted/30 flex items-center justify-center mb-6 shadow-inner border border-border/50"
          >
            <Shield
              class="text-muted-foreground/40"
              :size="40"
              stroke-width="1.5"
            />
          </div>
          <p class="text-lg font-semibold text-foreground tracking-tight">
            No Role Selected
          </p>
          <p class="text-sm mt-2 max-w-xs text-center text-muted-foreground/80">
            Select a role from the sidebar to manage its system permissions and
            capabilities.
          </p>
        </div>
      </main>
    </div>
  </div>
</template>

<style scoped>
/* Custom scrollbar for a more premium look */
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background-color: rgba(156, 163, 175, 0.2);
  border-radius: 20px;
}
.custom-scrollbar:hover::-webkit-scrollbar-thumb {
  background-color: rgba(156, 163, 175, 0.4);
}
.dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background-color: rgba(255, 255, 255, 0.1);
}
.dark .custom-scrollbar:hover::-webkit-scrollbar-thumb {
  background-color: rgba(255, 255, 255, 0.2);
}
</style>

<script setup>
import { computed, onMounted, reactive, ref, watch } from "vue";
import AppPageHeader from "@/components/AppPageHeader.vue";
import {
  Plus,
  Search,
  Save,
  Key,
  ChevronRight,
  Check,
  Minus,
  Square,
  Shield,
  X,
  Link2,
  Info,
} from "lucide-vue-next";
import { useSpotieRolesStore } from "@/stores/spotieRoles";
import { useAuthStore } from "@/stores/auth";
import { useUiStore } from "@/stores/ui";

const rolesStore = useSpotieRolesStore();
const authStore = useAuthStore();
const ui = useUiStore();

const selectedRole = ref(null);
const saveError = ref(null);
const searchQuery = ref("");
const expandedGroups = reactive({});

const form = reactive({
  id: null,
  name: "",
  permissions: [],
});

const initialPermissions = ref([]);

const hasChanges = computed(() => {
  if (!selectedRole.value) return false;
  if (form.permissions.length !== initialPermissions.value.length) return true;

  const sortedForm = [...form.permissions].sort();
  const sortedInitial = [...initialPermissions.value].sort();

  for (let i = 0; i < sortedForm.length; i++) {
    if (sortedForm[i] !== sortedInitial[i]) return true;
  }
  return false;
});

const categoryLabels = {
  tickets: "Tickets",
  offices: "Offices",
  staff: "Staff",
  services: "Services",
  users: "Users",
  reports: "Reports",
  evaluations: "Evaluations",
  faq: "FAQ",
  arta: "ARTA",
  audit: "Audit",
  notifications: "Notifications",
  dashboard: "Dashboard",
  health: "Health",
  system: "System",
  profile: "Profile",
  settings: "Settings",
  help: "Help",
  permissions: "Permissions",
  other: "Other Features",
};

function formatName(str) {
  if (!str) return "";
  return str
    .replace(/_/g, " ")
    .replace(/-/g, " ")
    .replace(/\b\w/g, (l) => l.toUpperCase());
}

function getPermissionName(slug) {
  const perm = rolesStore.permissions.find(p => p.slug === slug);
  if (perm) {
    if (slug.startsWith("access_") && slug.endsWith("_page")) {
      return formatName(slug.replace("access_", "").replace("_page", ""));
    }
    return formatName(perm.name);
  }
  return formatName(slug.replace(/\./g, " "));
}

const groupedPermissions = computed(() => {
  const groups = new Map();

  for (const permission of rolesStore.permissions) {
    let key = permission.slug?.split(".")[0] || "other";
    let isPageAccess = false;

    if (
      permission.slug?.startsWith("access_") &&
      permission.slug?.endsWith("_page")
    ) {
      key = "pages";
      isPageAccess = true;
    }

    if (!groups.has(key)) {
      groups.set(key, {
        key,
        label: categoryLabels[key] || formatName(key),
        items: [],
      });
    }

    const itemClone = { ...permission };
    itemClone.displayName = isPageAccess
      ? formatName(permission.slug.replace("access_", "").replace("_page", ""))
      : formatName(permission.name);

    groups.get(key).items.push(itemClone);
  }

  return Array.from(groups.values())
    .map((group) => ({
      ...group,
      items: [...group.items].sort((a, b) => a.slug.localeCompare(b.slug)),
    }))
    .sort((a, b) => a.label.localeCompare(b.label));
});

const filteredGroups = computed(() => {
  if (!searchQuery.value) return groupedPermissions.value;

  const query = searchQuery.value.toLowerCase();

  return groupedPermissions.value
    .map((group) => {
      // If group label matches, return all items
      if (group.label.toLowerCase().includes(query)) {
        return group;
      }
      // Otherwise filter items
      const filteredItems = group.items.filter(
        (item) =>
          item.displayName.toLowerCase().includes(query) ||
          item.slug.toLowerCase().includes(query) ||
          (item.description && item.description.toLowerCase().includes(query)),
      );

      if (filteredItems.length > 0) {
        return { ...group, items: filteredItems };
      }
      return null;
    })
    .filter(Boolean);
});

// Auto-expand all groups when searching
watch(searchQuery, (newVal) => {
  if (newVal) {
    filteredGroups.value.forEach((group) => {
      expandedGroups[group.key] = true;
    });
  }
});

const totalPermissionsCount = computed(() => rolesStore.permissions.length);
const selectedPermissionsCount = computed(() => form.permissions.length);

const dependencySummary = computed(() => {
  const autoAdded = [];
  const locked = [];

  for (const slug of form.permissions) {
    const deps = rolesStore.getDirectDependencies(slug);
    for (const dep of deps) {
      if (
        form.permissions.includes(dep) &&
        !initialPermissions.value.includes(dep)
      ) {
        autoAdded.push(dep);
      }
    }
    if (isLockedByDependent(slug)) {
      locked.push(slug);
    }
  }

  return { autoAdded: [...new Set(autoAdded)], locked: [...new Set(locked)] };
});

onMounted(async () => {
  await Promise.all([
    rolesStore.fetchRoles(),
    rolesStore.fetchPermissions(),
    rolesStore.fetchDependencies(),
  ]);

  // Default collapse all groups
  groupedPermissions.value.forEach((group) => {
    expandedGroups[group.key] = false;
  });

  if (rolesStore.roles.length > 0) {
    selectRole(rolesStore.roles[0]);
  }
});

function selectRole(role) {
  selectedRole.value = role;
  form.id = role.id;
  form.name = role.name;
  form.permissions = Array.isArray(role.permissions)
    ? role.permissions.map((p) => p.slug)
    : [];
  initialPermissions.value = [...form.permissions];
  saveError.value = null;
  searchQuery.value = "";
}

function togglePermission(slug) {
  if (form.permissions.includes(slug)) {
    // Deselecting: also deselect all dependents (permissions that require this one)
    const dependents = rolesStore.getAllDependents(slug);
    const toRemove = new Set([slug, ...dependents]);
    form.permissions = form.permissions.filter((p) => !toRemove.has(p));
  } else {
    // Selecting: also select all required dependencies
    const deps = rolesStore.getAllDependencies(slug);
    const toAdd = [slug, ...deps].filter((s) => !form.permissions.includes(s));
    form.permissions.push(...toAdd);
  }
}

function getDependencyInfo(slug) {
  const directDeps = rolesStore.getDirectDependencies(slug);
  const directDependents = rolesStore.getDirectDependents(slug);
  return { directDeps, directDependents };
}

function isLockedByDependent(slug) {
  // A permission is locked if it's required by any currently selected permission
  if (!form.permissions.includes(slug)) return false;
  const dependents = rolesStore.getDirectDependents(slug);
  return dependents.some((dep) => form.permissions.includes(dep));
}

function isAutoAddedDep(slug) {
  // Check if this permission was auto-added as a dependency
  if (initialPermissions.value.includes(slug)) return false;
  const deps = rolesStore.getDirectDependencies(slug);
  return deps.some((dep) => form.permissions.includes(dep));
}

function toggleGroupExpand(key) {
  expandedGroups[key] = !expandedGroups[key];
}

function getGroupSelectedCount(group) {
  return group.items.filter((item) => form.permissions.includes(item.slug))
    .length;
}

function isGroupAllSelected(group) {
  return (
    getGroupSelectedCount(group) === group.items.length &&
    group.items.length > 0
  );
}

function isGroupSomeSelected(group) {
  const count = getGroupSelectedCount(group);
  return count > 0 && count < group.items.length;
}

function toggleGroupSelect(group) {
  const allSelected = isGroupAllSelected(group);
  const slugs = group.items.map((item) => item.slug);

  if (allSelected) {
    // Deselecting group: also deselect all dependents of these permissions
    const allDependents = new Set();
    for (const slug of slugs) {
      allDependents.add(slug);
      rolesStore.getAllDependents(slug).forEach((d) => allDependents.add(d));
    }
    form.permissions = form.permissions.filter((p) => !allDependents.has(p));
  } else {
    // Selecting group: also select all required dependencies
    const toAdd = new Set();
    for (const slug of slugs) {
      if (!form.permissions.includes(slug)) toAdd.add(slug);
      rolesStore.getAllDependencies(slug).forEach((d) => {
        if (!form.permissions.includes(d)) toAdd.add(d);
      });
    }
    form.permissions.push(...toAdd);
  }
}

async function save() {
  saveError.value = null;
  try {
    await rolesStore.updateRole(form.id, {
      name: form.name,
      permissions: form.permissions,
    });

    ui.toastSuccess("Role permissions updated successfully");
    initialPermissions.value = [...form.permissions];

    // Fetch fresh data
    await rolesStore.fetchRoles();
    await authStore.fetchMe();

    // Re-select role with fresh server data so form.permissions & initialPermissions match
    const freshRole = rolesStore.roles.find((r) => r.id === form.id);
    if (freshRole) {
      selectRole(freshRole);
    }
  } catch (err) {
    saveError.value = rolesStore.error || "Failed to save role";
  }
}
</script>
