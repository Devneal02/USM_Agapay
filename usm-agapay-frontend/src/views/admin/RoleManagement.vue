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

        <div class="modal-body space-y-4">
          <div class="space-y-4">
            <h3 class="font-medium text-foreground">Permissions</h3>
            <div class="grid gap-2 max-h-[60vh] overflow-y-auto pr-2">
              <label
                v-for="permission in rolesStore.permissions"
                :key="permission.id"
                class="flex items-start gap-3 rounded-lg border border-border p-3 hover:bg-muted/50"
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
          </div>

          <div v-if="saveError" class="error-strip" role="alert">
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
import { onMounted, reactive, ref } from "vue";
import { X } from "lucide-vue-next";
import AppPageHeader from "@/components/AppPageHeader.vue";
import { useSpotieRolesStore } from "@/stores/spotieRoles";
import { useUiStore } from "@/stores/ui";

const rolesStore = useSpotieRolesStore();
const ui = useUiStore();

const modalOpen = ref(false);
const saveError = ref(null);
const form = reactive({
  id: null,
  name: "",
  permissions: [],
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
  } catch (err) {
    saveError.value = rolesStore.error || "Failed to save role";
  }
}
</script>
