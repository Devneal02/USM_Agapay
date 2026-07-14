<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('admin.users.kicker')"
      :title="t('admin.users.title')"
      :subtitle="t('admin.users.subtitle')"
    />

    <div class="toolbar">
      <div class="relative min-w-[220px] flex-1">
        <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
        <input v-model.trim="filters.search" type="search" class="input pl-9" :placeholder="t('admin.users.searchPlaceholder')">
      </div>
      <div class="flex gap-1.5 sm:gap-2.5 w-full sm:w-auto">
        <select v-model="filters.role" class="select flex-1 sm:max-w-[155px]" :aria-label="t('admin.users.filterRoleAria')">
          <option value="">{{ t('admin.users.allRoles') }}</option>
          <option value="client">{{ t('role.client') }}</option>
          <option value="service_staff">{{ t('role.service_staff') }}</option>
          <option value="office_admin">{{ t('role.office_admin') }}</option>
          <option value="system_admin">{{ t('role.system_admin') }}</option>
        </select>
        <select v-model="filters.status" class="select flex-1 sm:max-w-[155px]" :aria-label="t('admin.users.filterStatusAria')">
          <option value="">{{ t('admin.users.allStatuses') }}</option>
          <option value="active">{{ t('status.active') }}</option>
          <option value="warning">{{ t('status.warning-user') }}</option>
          <option value="suspended">{{ t('status.suspended') }}</option>
          <option value="disabled">{{ t('status.disabled') }}</option>
        </select>
      </div>
    </div>

    <div v-if="users.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ users.error }}</span>
    </div>

    <!-- Mobile card list (under md) -->
    <div class="md:hidden space-y-3">
      <div v-if="users.loading" class="space-y-3" aria-busy="true" aria-live="polite">
        <SkeletonLoader
          v-for="n in 4"
          :key="`user-mob-skel-${n}`"
          type="card"
        />
      </div>

      <article
        v-for="user in users.items"
        v-else
        :key="`user-mob-${user.id}`"
        class="rounded-lg border border-border bg-card p-4 space-y-3"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-foreground truncate">{{ user.name }}</p>
            <p class="mt-0.5 text-xs text-muted-foreground truncate">{{ user.email }}</p>
          </div>
          <span
            :class="[
              'status-pill shrink-0',
              user.status === 'active' ? 'status-pill-emerald'
                : user.status === 'warning' ? 'status-pill-amber'
                : 'status-pill-red',
            ]"
          >
            {{ titleCase(user.status) }}
          </span>
        </div>

        <dl class="text-xs space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <dt class="text-muted-foreground">{{ t('admin.users.columnRole') }}</dt>
            <dd class="text-right text-foreground">{{ roleLabel(user.role) }}</dd>
          </div>
          <div class="flex items-center justify-between gap-2">
            <dt class="text-muted-foreground">{{ t('admin.users.columnIdentifier') }}</dt>
            <dd class="text-right text-foreground truncate max-w-[60%]">{{ user.employee_id || user.alumni_id || '—' }}</dd>
          </div>
          <div class="flex items-center justify-between gap-2">
            <dt class="text-muted-foreground">{{ t('admin.users.columnOffices') }}</dt>
            <dd class="text-right text-foreground truncate max-w-[60%]">{{ (user.offices ?? []).map((office) => office.code).join(', ') || '—' }}</dd>
          </div>
        </dl>

        <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-border/60">
          <button
            v-can="'users.edit'"
            type="button"
            class="btn btn-ghost min-h-[44px] flex-1 sm:flex-none"
            @click="openStatusChange(user)"
          >
            {{ t('admin.users.changeStatus') }}
          </button>
          <button
            v-can="'users.edit'"
            type="button"
            class="btn btn-ghost min-h-[44px] flex-1 sm:flex-none"
            @click="openEdit(user)"
          >
            {{ t('common.edit') }}
          </button>
          <button
            type="button"
            class="btn btn-ghost min-h-[44px] flex-1 sm:flex-none"
            @click="openPermissions(user)"
          >
            {{ t('admin.users.viewPermissions') }}
          </button>
        </div>
      </article>

      <EmptyState
        v-if="!users.loading && !users.items.length"
        variant="editorial"
        :title="t('admin.users.emptyTitle')"
        :description="t('admin.users.emptyDescription')"
      >
        <template #icon><Users :size="22" /></template>
      </EmptyState>
    </div>

    <!-- Desktop table (md+) -->
    <div class="table-wrap hidden md:block">
      <table class="data-table">
        <thead>
          <tr>
            <th>{{ t('admin.users.columnUser') }}</th>
            <th>{{ t('admin.users.columnRole') }}</th>
            <th>{{ t('admin.users.columnStatus') }}</th>
            <th>{{ t('admin.users.columnOffices') }}</th>
            <th class="text-right">{{ t('common.actions') }}</th>
          </tr>
        </thead>
        <tbody>
          <template v-if="users.loading">
            <tr>
              <td :colspan="5" class="p-0">
                <SkeletonLoader type="table-row" :lines="6" />
              </td>
            </tr>
          </template>
          <template v-else>
            <tr v-for="user in users.items" :key="user.id" class="row-hover">
              <td>
                <p class="font-semibold text-foreground">{{ user.name }}</p>
                <p class="text-xs text-muted-foreground">{{ user.email }}</p>
              </td>
              <td>{{ roleLabel(user.role) }}</td>
              <td>
                <span :class="['status-pill', user.status === 'active' ? 'status-pill-emerald' : user.status === 'warning' ? 'status-pill-amber' : 'status-pill-red']">
                  {{ titleCase(user.status) }}
                </span>
              </td>
              <td class="text-xs text-muted-foreground">
                {{ (user.offices ?? []).map((office) => office.code).join(', ') || '—' }}
              </td>
              <td class="text-right">
                <TableActionMenu v-slot="{ close }">
                  <button v-can="'users.edit'" type="button" @click="openStatusChange(user); close()">{{ t('admin.users.changeStatus') }}</button>
                  <button v-can="'users.edit'" type="button" @click="openEdit(user); close()">{{ t('common.edit') }}</button>
                  <button type="button" @click="openPermissions(user); close()">{{ t('admin.users.viewPermissions') }}</button>
                </TableActionMenu>
              </td>
            </tr>
            <tr v-if="!users.items.length">
              <td colspan="5">
                <EmptyState
                  variant="editorial"
                  :title="t('admin.users.emptyTitle')"
                  :description="t('admin.users.emptyDescription')"
                >
                  <template #icon><Users :size="22" /></template>
                </EmptyState>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <AnimatedTransition variant="scale">
      <div v-if="modalOpen" class="modal-backdrop" role="dialog" aria-modal="true">
        <form class="modal-panel" @submit.prevent="save">
          <div class="modal-header">
          <h2 class="modal-title">{{ t('admin.users.editModal.title') }}</h2>
          <button type="button" class="rounded p-1 text-muted-foreground hover:bg-muted" :aria-label="t('admin.users.editModal.closeAria')" @click="modalOpen = false">
            <X :size="18" aria-hidden="true" />
          </button>
        </div>

        <div class="modal-body space-y-4">
          <FeedbackInput
            :label="t('admin.users.editModal.name')"
            input-id="user-name"
            required
            :state="(submitAttempted && !form.name) ? 'error' : 'idle'"
            :error="(submitAttempted && !form.name) ? t('admin.users.editModal.nameRequired') : ''"
          >
            <template #default="{ inputId }">
              <input :id="inputId" v-model.trim="form.name" type="text" class="input" required>
            </template>
          </FeedbackInput>

          <div class="two-col-grid">
            <FeedbackInput
              :label="t('admin.users.editModal.role')"
              input-id="user-role"
            >
              <template #default="{ inputId }">
                <select :id="inputId" v-model="form.role" class="select">
                  <option value="client">{{ t('role.client') }}</option>
                  <option value="service_staff">{{ t('role.service_staff') }}</option>
                  <option value="office_admin">{{ t('role.office_admin') }}</option>
                  <option value="system_admin">{{ t('role.system_admin') }}</option>
                </select>
              </template>
            </FeedbackInput>

            <FeedbackInput
              :label="t('admin.users.editModal.status')"
              input-id="user-status"
            >
              <template #default="{ inputId }">
                <select :id="inputId" v-model="form.status" class="select">
                  <option value="active">{{ t('status.active') }}</option>
                  <option value="warning">{{ t('status.warning-user') }}</option>
                  <option value="suspended">{{ t('status.suspended') }}</option>
                  <option value="disabled">{{ t('status.disabled') }}</option>
                </select>
              </template>
            </FeedbackInput>
          </div>

          <FeedbackInput
            v-show="['service_staff', 'office_admin'].includes(form.role)"
            :label="t('admin.users.editModal.officeAssignments')"
            input-id="user-offices"
            :hint="t('admin.users.editModal.officeAssignmentsHint')"
          >
            <template #default>
              <div class="grid max-h-48 gap-2 overflow-y-auto rounded-lg border border-border p-3">
                <label v-for="office in offices.items" :key="office.id" class="flex items-center gap-2 text-sm text-muted-foreground">
                  <input
                    type="checkbox"
                    :checked="form.office_ids.includes(office.id)"
                    :disabled="!['service_staff', 'office_admin'].includes(form.role)"
                    @change="toggleOffice(office.id)"
                  >
                  {{ office.name }}
                </label>
              </div>
            </template>
          </FeedbackInput>

          <div v-if="saveError" class="error-strip" role="alert">
            <AlertCircle :size="18" aria-hidden="true" />
            <span>{{ saveError }}</span>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" @click="modalOpen = false">{{ t('common.cancel') }}</button>
          <button type="submit" class="btn btn-primary" :disabled="users.saving">
            <Loader2 v-if="users.saving" :size="14" class="animate-spin motion-reduce:animate-none" />
            {{ t('admin.users.editModal.save') }}
          </button>
        </div>
        </form>
      </div>
    </AnimatedTransition>

    <AnimatedTransition variant="scale">
      <div v-if="statusModalOpen" class="modal-backdrop" role="dialog" aria-modal="true">
        <form class="modal-panel" @submit.prevent="saveStatusChange">
          <div class="modal-header">
            <div>
              <h2 class="modal-title">{{ t('admin.users.statusModal.title') }}</h2>
              <p v-if="statusForm.id" class="text-xs text-muted-foreground mt-0.5">
                {{ statusForm.name }} · {{ statusForm.email }}
              </p>
            </div>
            <button type="button" class="rounded p-1 text-muted-foreground hover:bg-muted" :aria-label="t('admin.users.editModal.closeAria')" @click="statusModalOpen = false">
              <X :size="18" aria-hidden="true" />
            </button>
          </div>

          <div class="modal-body space-y-4">
            <FeedbackInput
              :label="t('admin.users.statusModal.newStatus')"
              input-id="user-status-new"
              required
            >
              <template #default="{ inputId }">
                <select :id="inputId" v-model="statusForm.status" class="select" required>
                  <option value="active">{{ t('status.active') }}</option>
                  <option value="warning">{{ t('status.warning-user') }}</option>
                  <option value="suspended">{{ t('status.suspended') }}</option>
                  <option value="disabled">{{ t('status.disabled') }}</option>
                </select>
              </template>
            </FeedbackInput>

            <FeedbackInput
              :label="t('admin.users.statusModal.reason')"
              input-id="user-status-reason"
              :hint="t('admin.users.statusModal.reasonHint')"
            >
              <template #default="{ inputId }">
                <textarea
                  :id="inputId"
                  v-model="statusForm.reason"
                  class="input min-h-[96px] resize-y"
                  maxlength="500"
                  :placeholder="t('admin.users.statusModal.reasonPlaceholder')"
                ></textarea>
              </template>
            </FeedbackInput>

            <div v-if="statusSaveError" class="error-strip" role="alert">
              <AlertCircle :size="18" aria-hidden="true" />
              <span>{{ statusSaveError }}</span>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" @click="statusModalOpen = false">{{ t('common.cancel') }}</button>
            <button type="submit" class="btn btn-primary" :disabled="users.saving || !statusForm.status">
              <Loader2 v-if="users.saving" :size="14" class="animate-spin motion-reduce:animate-none" />
              {{ t('admin.users.statusModal.submit') }}
            </button>
          </div>
        </form>
      </div>
    </AnimatedTransition>

    <!-- User Permissions Modal -->
    <AnimatedTransition variant="scale">
      <div v-if="permissionsModalOpen" class="modal-backdrop" role="dialog" aria-modal="true">
        <div class="modal-panel max-w-2xl">
          <div class="modal-header">
            <div>
              <h2 class="modal-title">{{ t('admin.users.permissionsModal.title') }}</h2>
              <p v-if="permissionsForm.userName" class="text-xs text-muted-foreground mt-0.5">
                {{ permissionsForm.userName }} · {{ permissionsForm.userEmail }}
              </p>
            </div>
            <button type="button" class="rounded p-1 text-muted-foreground hover:bg-muted" :aria-label="t('admin.users.editModal.closeAria')" @click="permissionsModalOpen = false">
              <X :size="18" aria-hidden="true" />
            </button>
          </div>

          <div class="modal-body space-y-4">
            <!-- Role Badge -->
            <div class="flex items-center gap-3 p-3 bg-muted/30 rounded-lg">
              <Shield :size="16" class="text-primary" />
              <div>
                <p class="text-sm font-medium text-foreground">{{ roleLabel(permissionsForm.role) }}</p>
                <p class="text-xs text-muted-foreground">{{ t('admin.users.permissionsModal.roleDescription') }}</p>
              </div>
            </div>

            <!-- Permissions List -->
            <div>
              <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-semibold text-foreground">{{ t('admin.users.permissionsModal.permissions') }}</h3>
                <span class="text-xs text-muted-foreground bg-muted px-2 py-0.5 rounded-full">
                  {{ permissionsForm.permissions.length }} {{ t('admin.users.permissionsModal.total') }}
                </span>
              </div>

              <div v-if="permissionsForm.permissions.length > 0" class="max-h-64 overflow-y-auto custom-scrollbar space-y-1">
                <div v-for="group in groupedUserPermissions" :key="group.key" class="mb-3">
                  <div class="flex items-center gap-2 mb-1.5">
                    <span class="text-xs font-semibold text-muted-foreground uppercase tracking-wider">{{ group.label }}</span>
                    <span class="text-[10px] text-muted-foreground bg-muted/50 px-1.5 py-0.5 rounded">{{ group.items.length }}</span>
                  </div>
                  <div class="flex flex-wrap gap-1.5">
                    <span v-for="perm in group.items" :key="perm" class="inline-flex items-center px-2 py-1 bg-primary/10 text-primary text-xs font-medium rounded-md border border-primary/20">
                      {{ formatPermName(perm) }}
                    </span>
                  </div>
                </div>
              </div>

              <div v-else class="text-center py-8">
                <Shield :size="24" class="text-muted-foreground/30 mx-auto mb-2" />
                <p class="text-sm text-muted-foreground">{{ t('admin.users.permissionsModal.noPermissions') }}</p>
              </div>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" @click="permissionsModalOpen = false">{{ t('common.close') }}</button>
          </div>
        </div>
      </div>
    </AnimatedTransition>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref, watch, computed } from 'vue';
import {
    AlertCircle,
    Loader2,
    Search,
    Users,
    X,
    Shield,
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import { useOfficesStore } from '@/stores/offices';
import { useUsersStore } from '@/stores/users';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import { useSpotieRolesStore } from '@/stores/spotieRoles';
import { apiErrorMessage, roleLabel, titleCase } from '@/utils/format';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();
const users = useUsersStore();
const offices = useOfficesStore();
const auth = useAuthStore();
const ui = useUiStore();
const rolesStore = useSpotieRolesStore();
const filters = reactive({ search: '', role: '', status: '' });
const modalOpen = ref(false);
const saveError = ref(null);
const submitAttempted = ref(false);
const form = reactive({
    id: null,
    name: '',
    role: 'client',
    status: 'active',
    office_ids: [],
});

const statusModalOpen = ref(false);
const statusSaveError = ref(null);
const statusForm = reactive({
    id: null,
    name: '',
    email: '',
    status: 'active',
    reason: '',
});

const permissionsModalOpen = ref(false);
const permissionsForm = reactive({
    userId: null,
    userName: '',
    userEmail: '',
    role: '',
    permissions: [],
});

const permCategoryLabels = {
    tickets: 'Tickets',
    offices: 'Offices',
    services: 'Services',
    users: 'Users',
    roles: 'Roles',
    reports: 'Reports',
    evaluations: 'Evaluations',
    arta: 'ARTA',
    audit: 'Audit',
    notifications: 'Notifications',
    dashboard: 'Dashboard',
    health: 'Health',
    system: 'System',
    profile: 'Profile',
    settings: 'Settings',
    help: 'Help',
    faq: 'FAQ',
};

function formatPermName(slug) {
    if (!slug) return '';
    return slug.split('.').map(part => 
        part.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())
    ).join(' › ');
}

const groupedUserPermissions = computed(() => {
    const groups = new Map();
    
    for (const perm of permissionsForm.permissions) {
        const key = perm.split('.')[0] || 'other';
        if (!groups.has(key)) {
            groups.set(key, {
                key,
                label: permCategoryLabels[key] || key.charAt(0).toUpperCase() + key.slice(1),
                items: [],
            });
        }
        groups.get(key).items.push(perm);
    }
    
    return Array.from(groups.values())
        .map(g => ({ ...g, items: g.items.sort() }))
        .sort((a, b) => a.label.localeCompare(b.label));
});

let timer = null;

watch(filters, () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(loadUsers, 250);
}, { deep: true });

onMounted(async () => {
    await Promise.allSettled([offices.fetchOffices(), loadUsers(), rolesStore.fetchRoles()]);
});

function loadUsers() {
    return users.fetchUsers({
        search: filters.search || undefined,
        role: filters.role || undefined,
        status: filters.status || undefined,
        per_page: 100,
    });
}

function openEdit(user) {
    Object.assign(form, {
        id: user.id,
        name: user.name,
        role: user.role,
        status: user.status,
        office_ids: (user.offices ?? []).map((office) => office.id),
    });
    saveError.value = null;
    submitAttempted.value = false;
    modalOpen.value = true;
}

function openStatusChange(user) {
    Object.assign(statusForm, {
        id: user.id,
        name: user.name,
        email: user.email,
        status: user.status,
        reason: '',
    });
    statusSaveError.value = null;
    statusModalOpen.value = true;
}

function openPermissions(user) {
    // Get permissions from the role's permissions (from the roles store)
    const rolePerms = rolesStore.roles.find(r => r.slug === user.role)?.permissions ?? [];
    Object.assign(permissionsForm, {
        userId: user.id,
        userName: user.name,
        userEmail: user.email,
        role: user.role,
        permissions: rolePerms.map(p => p.slug).sort(),
    });
    permissionsModalOpen.value = true;
}

function toggleOffice(id) {
    if (form.office_ids.includes(id)) {
        form.office_ids = form.office_ids.filter((officeId) => officeId !== id);
    } else {
        form.office_ids = [...form.office_ids, id];
    }
}

async function save() {
    submitAttempted.value = true;
    if (!form.name) return;
    saveError.value = null;

    try {
        await users.updateUser(form.id, {
            name: form.name,
            role: form.role,
            status: form.status,
            office_ids: ['service_staff', 'office_admin'].includes(form.role) ? form.office_ids : [],
        });
        modalOpen.value = false;
        await loadUsers();
        await auth.fetchMe();
    } catch (err) {
        saveError.value = apiErrorMessage(err, t('admin.users.errors.save'));
    }
}

async function saveStatusChange() {
    if (!statusForm.id || !statusForm.status) return;
    statusSaveError.value = null;

    try {
        await users.changeUserStatus(statusForm.id, {
            status: statusForm.status,
            reason: statusForm.reason.trim() || undefined,
        });
        ui.toastSuccess(t('admin.users.toast.statusUpdated', { status: titleCase(statusForm.status) }));
        statusModalOpen.value = false;
        await loadUsers();
    } catch (err) {
        statusSaveError.value = apiErrorMessage(err, t('admin.users.errors.statusChange'));
    }
}
</script>

<style scoped>
@media (max-width: 639px) {
  .toolbar {
    padding: 0.5rem;
    gap: 0.375rem;
  }

  .toolbar .select {
    padding-top: 0.3rem;
    padding-bottom: 0.3rem;
    font-size: 0.8125rem;
  }

  .toolbar .input {
    padding-top: 0.3rem;
    padding-bottom: 0.3rem;
    font-size: 0.8125rem;
  }
}
</style>
