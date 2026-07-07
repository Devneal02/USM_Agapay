<template>
  <div class="app-page">
    <AppPageHeader
      kicker="Admin"
      title="Roles & Permissions"
      subtitle="Manage roles and their permissions"
    />

    <div v-if="rolesStore.error" class="error-strip mb-4" role="alert">
      <span>{{ rolesStore.error }}</span>
    </div>

    <!-- Desktop table (md+) -->
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Role</th>
            <th>Description</th>
            <th>Permissions</th>
            <th class="text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <template v-if="rolesStore.loading">
            <tr>
              <td :colspan="4" class="p-0">
                <div class="h-20 animate-pulse bg-muted/20"></div>
              </td>
            </tr>
          </template>
          <template v-else>
            <tr
              v-for="role in rolesStore.roles"
              :key="role.id"
              class="row-hover"
            >
              <td>
                <p class="font-semibold text-foreground">{{ role.name }}</p>
                <p class="text-xs text-muted-foreground">{{ role.slug }}</p>
              </td>
              <td>{{ role.description }}</td>
              <td class="text-xs text-muted-foreground">
                {{ role.permissions.length }} permissions
              </td>
              <td class="text-right">
                <button
                  type="button"
                  class="btn btn-ghost"
                  @click="openEdit(role)"
                >
                  Edit
                </button>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <!-- Edit Modal -->
    <div
      v-if="modalOpen"
      class="modal-backdrop"
      role="dialog"
      aria-modal="true"
    >
      <form class="modal-panel max-w-2xl" @submit.prevent="save">
        <div class="modal-header">
          <h2 class="modal-title">Edit Role: {{ form.name }}</h2>
          <button
            type="button"
            class="rounded p-1 text-muted-foreground hover:bg-muted"
            @click="modalOpen = false"
          >
            <X :size="18" aria-hidden="true" />
          </button>
        </div>

        <div class="modal-body space-y-4 !p-0">
          <div class="px-6 pt-4">
            <!-- Tabs Navigation -->
            <div class="flex items-center gap-6 border-b border-border">
              <button
                v-for="tab in permissionTabs"
                :key="tab.id"
                type="button"
                class="pb-3 text-sm font-medium transition-colors relative"
                :class="[
                  activeTabId === tab.id 
                    ? 'text-primary' 
                    : 'text-muted-foreground hover:text-foreground'
                ]"
                @click="activeTabId = tab.id"
              >
                {{ tab.label }}
                <div 
                  v-if="activeTabId === tab.id" 
                  class="absolute bottom-0 left-0 right-0 h-[3px] bg-primary rounded-t-md"
                ></div>
              </button>
            </div>
          </div>

          <div class="px-6 pb-6 space-y-4">
            <div class="max-h-[50vh] overflow-y-auto pr-2 space-y-4">
              <section
                v-for="group in currentTabGroups"
                :key="group.key"
                class="rounded-lg border border-border overflow-hidden"
              >
                <div class="flex items-center justify-between gap-3 bg-muted/40 px-3 py-2">
                  <div>
                    <h4 class="text-sm font-semibold text-foreground">{{ group.label }}</h4>
                    <p class="text-xs text-muted-foreground">{{ group.items.length }} permissions</p>
                  </div>
                </div>
                <div class="grid gap-2 p-2">
                  <label
                    v-for="permission in group.items"
                    :key="permission.id"
                    class="flex items-start gap-3 rounded-md border border-border/70 p-3 hover:bg-muted/50"
                  >
                    <input
                      type="checkbox"
                      class="mt-1"
                      :checked="form.permissions.includes(permission.slug)"
                      @change="togglePermission(permission.slug)"
                    />
                    <div>
                      <p class="font-medium text-sm text-foreground">
                        {{ permission.name }}
                      </p>
                      <p class="text-xs text-muted-foreground">
                        {{ permission.description || permission.slug }}
                      </p>
                    </div>
                  </label>
                </div>
              </section>
            </div>
          </div>

          <div v-if="saveError" class="error-strip mx-6" role="alert">
            <span>{{ saveError }}</span>
          </div>
        </div>

        <div class="modal-footer">
          <button
            type="button"
            class="btn btn-ghost"
            @click="modalOpen = false"
          >
            Cancel
          </button>
          <button
            type="submit"
            class="btn btn-primary"
            :disabled="rolesStore.loading"
          >
            Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { X } from "lucide-vue-next";
import AppPageHeader from "@/components/AppPageHeader.vue";
import { useSpotieRolesStore } from "@/stores/spotieRoles";
import { useAuthStore } from "@/stores/auth";
import { useUiStore } from "@/stores/ui";

const rolesStore = useSpotieRolesStore();
const authStore = useAuthStore();
const ui = useUiStore();

const modalOpen = ref(false);
const saveError = ref(null);
const form = reactive({
  id: null,
  name: "",
  permissions: [],
});

const permissionTabs = [
  { id: 'operations', label: 'Operations', categories: ['tickets', 'evaluations', 'arta'] },
  { id: 'admin', label: 'Administration', categories: ['offices', 'services', 'users', 'roles'] },
  { id: 'system', label: 'System & Reports', categories: ['reports', 'audit', 'dashboard', 'health', 'system'] },
  { id: 'communications', label: 'Communications', categories: ['notifications'] }
];
const activeTabId = ref('operations');

const categoryLabels = {
  tickets: "Tickets",
  offices: "Offices",
  services: "Services",
  users: "Users",
  roles: "Roles",
  reports: "Reports",
  evaluations: "Evaluations",
  arta: "ARTA",
  audit: "Audit",
  notifications: "Notifications",
  dashboard: "Dashboard",
  health: "Health",
  system: "System",
};

const groupedPermissions = computed(() => {
  const groups = new Map();

  for (const permission of rolesStore.permissions) {
    const key = permission.slug?.split(".")[0] || "other";
    if (!groups.has(key)) {
      groups.set(key, {
        key,
        label: categoryLabels[key] || key.replace(/^\w/, (letter) => letter.toUpperCase()),
        items: [],
      });
    }
    groups.get(key).items.push(permission);
  }

  return Array.from(groups.values()).map((group) => ({
    ...group,
    items: [...group.items].sort((a, b) => a.slug.localeCompare(b.slug)),
  }));
});

const currentTabGroups = computed(() => {
  const tab = permissionTabs.find(t => t.id === activeTabId.value);
  if (!tab) return [];
  // Only include groups that are assigned to this tab
  return groupedPermissions.value.filter(g => tab.categories.includes(g.key));
});

onMounted(async () => {
  await Promise.all([rolesStore.fetchRoles(), rolesStore.fetchPermissions()]);
});

function openEdit(role) {
  Object.assign(form, {
    id: role.id,
    name: role.name,
    permissions: role.permissions.map((p) => p.slug),
  });
  activeTabId.value = 'operations';
  saveError.value = null;
  modalOpen.value = true;
}

function togglePermission(slug) {
  if (form.permissions.includes(slug)) {
    form.permissions = form.permissions.filter((p) => p !== slug);
  } else {
    form.permissions.push(slug);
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
    modalOpen.value = false;
    await rolesStore.fetchRoles();
    await authStore.fetchMe();
  } catch (err) {
    saveError.value = rolesStore.error || "Failed to save role";
  }
}
</script>

