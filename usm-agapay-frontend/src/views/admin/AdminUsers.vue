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

    <!-- Responsive Data Table -->
    <div class="overflow-hidden rounded-lg border border-border bg-card">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-border bg-muted/30">
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t('admin.users.columnUser') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell">{{ t('admin.users.columnRole') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground md:table-cell">{{ t('admin.users.columnStatus') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">{{ t('admin.users.columnOffices') }}</th>
            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t('common.actions') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <template v-if="users.loading">
            <tr>
              <td :colspan="5" class="p-0">
                <SkeletonLoader type="table-row" :lines="6" />
              </td>
            </tr>
          </template>
          <template v-else-if="users.items.length === 0">
            <tr>
              <td :colspan="5">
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
          <template v-else>
            <tr v-for="user in users.items" :key="user.id" class="transition-colors hover:bg-muted/20">
              <td class="px-4 py-3">
                <p class="font-medium text-foreground">{{ user.name }}</p>
                <p class="text-xs text-muted-foreground">{{ user.email }}</p>
                <!-- Mobile details -->
                <div class="mt-1 flex flex-wrap gap-1.5 sm:hidden">
                  <span class="rounded bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">{{ roleLabel(user.role) }}</span>
                  <span :class="['rounded px-1.5 py-0.5 text-[10px] font-medium', user.status === 'active' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' : user.status === 'warning' ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400' : 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400']">{{ titleCase(user.status) }}</span>
                </div>
              </td>
              <td class="hidden px-4 py-3 sm:table-cell">{{ roleLabel(user.role) }}</td>
              <td class="hidden px-4 py-3 md:table-cell">
                <span :class="['inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium', user.status === 'active' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' : user.status === 'warning' ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400' : 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400']">
                  {{ titleCase(user.status) }}
                </span>
              </td>
              <td class="hidden px-4 py-3 lg:table-cell text-muted-foreground">
                {{ (user.offices ?? []).map((office) => office.code).join(', ') || '—' }}
              </td>
              <td class="px-4 py-3 text-right">
                <TableActionMenu v-slot="{ close }">
                  <button v-can="'users.edit'" type="button" @click="openEdit(user); close()">
                    <Pencil :size="14" />
                    {{ t('common.edit') }}
                  </button>
                  <button v-if="canImpersonate(user)" type="button" @click="confirmImpersonate(user); close()">
                    <UserCog :size="14" />
                    {{ t('admin.users.impersonate') }}
                  </button>
                  <button v-can="'users.delete'" type="button" class="text-danger" @click="confirmDelete(user); close()">
                    <Trash2 :size="14" />
                    {{ t('common.delete') }}
                  </button>
                </TableActionMenu>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <AnimatedTransition variant="scale">
      <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="modalOpen = false" role="dialog" aria-modal="true">
        <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
          <header class="flex items-center justify-between border-b border-border px-5 py-4">
            <div>
              <h2 class="text-lg font-semibold text-foreground">{{ t('admin.users.editModal.title') }}</h2>
            </div>
            <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" :aria-label="t('admin.users.editModal.closeAria')" @click="modalOpen = false">
              <X :size="18" aria-hidden="true" />
            </button>
          </header>

          <form class="flex min-h-0 flex-1 flex-col overflow-y-auto" @submit.prevent="save">
            <main class="space-y-4 px-5 py-4">
              <FeedbackInput
                :label="t('admin.users.editModal.name')"
                input-id="user-name"
                required
                :state="(submitAttempted && !form.name) ? 'error' : 'idle'"
                :error="(submitAttempted && !form.name) ? t('admin.users.editModal.nameRequired') : ''"
              >
                <template #default="{ inputId }">
                  <input :id="inputId" v-model.trim="form.name" type="text" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring" required>
                </template>
              </FeedbackInput>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <FeedbackInput
                  :label="t('admin.users.editModal.role')"
                  input-id="user-role"
                >
                  <template #default="{ inputId }">
                    <select :id="inputId" v-model="form.role" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring">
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
                    <select :id="inputId" v-model="form.status" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring">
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
                :hint="t('admin.users.editModal.officeAdminSingleHint', 'Users in this role can only be assigned to one office.')"
              >
                <template #default>
                  <div class="grid max-h-48 gap-2 overflow-y-auto rounded-lg border border-border p-3">
                    <label v-for="office in offices.items" :key="office.id" class="flex items-center gap-2 text-sm text-muted-foreground">
                      <input
                        type="radio"
                        name="office_select"
                        :checked="form.office_ids.includes(office.id)"
                        class="rounded border-input text-primary focus:ring-primary"
                        @change="selectOffice(office.id)"
                      >
                      {{ office.name }}
                    </label>
                  </div>
                </template>
              </FeedbackInput>

              <div v-if="saveError" class="flex items-center gap-2 rounded-md bg-destructive/10 p-3 text-sm text-destructive" role="alert">
                <AlertCircle :size="18" aria-hidden="true" />
                <span>{{ saveError }}</span>
              </div>
            </main>

            <footer class="flex items-center justify-end gap-2 border-t border-border px-5 py-4">
              <button type="button" class="rounded-md border border-input px-4 py-2 text-sm font-medium hover:bg-accent" @click="modalOpen = false">
                {{ t('common.cancel') }}
              </button>
              <button type="submit" class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50" :disabled="users.saving">
                <Loader2 v-if="users.saving" :size="14" class="animate-spin motion-reduce:animate-none" />
                {{ t('admin.users.editModal.save') }}
              </button>
            </footer>
          </form>
        </div>
      </div>
    </AnimatedTransition>



    <!-- Impersonate Confirmation -->
    <AppConfirmDialog
      v-model:open="impersonateModalOpen"
      :title="t('admin.users.impersonateModal.title')"
      :confirm-label="t('admin.users.impersonateModal.confirm')"
      :cancel-label="t('common.cancel')"
      @confirm="handleImpersonate"
      @cancel="impersonateModalOpen = false"
    >
      <template #description>
        You are about to sign in as
        <strong class="text-foreground">{{ impersonateTarget?.name }}</strong>
        ({{ impersonateTarget?.email }}). You can return to your account anytime by pressing "Stop Impersonating".
      </template>
    </AppConfirmDialog>

    <!-- Delete User Confirmation -->
    <AppConfirmDialog
      v-model:open="deleteModalOpen"
      :title="t('admin.users.deleteModal.title')"
      :confirm-label="t('common.delete')"
      :cancel-label="t('common.cancel')"
      tone="destructive"
      @confirm="handleDelete"
      @cancel="deleteModalOpen = false"
    >
      <template #description>
        Are you sure you want to delete <strong class="text-foreground">{{ deleteTarget?.name }}</strong>? This action cannot be undone.
      </template>
    </AppConfirmDialog>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, reactive, watch } from 'vue';
import { useRouter } from 'vue-router';
import {
    AlertCircle,
    Building2,
    CheckCircle,
    Loader2,
    LogOut,
    Mail,
    RefreshCcw,
    Search,
    Shield,
    Users,
    X,
    XCircle,
    Pencil,
    Trash2,
    UserCog,
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import AppConfirmDialog from '@/components/AppConfirmDialog.vue';
import { useUsersStore } from '@/stores/users';
import { useAuthStore } from '@/stores/auth';
import { useOfficesStore } from '@/stores/offices';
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


const deleteModalOpen = ref(false);
const deleteSaveError = ref(null);
const deleteTarget = ref(null);

const impersonateModalOpen = ref(false);
const impersonateTarget = ref(null);
const router = useRouter();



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

function selectOffice(id) {
    form.office_ids = [id];
}

function toggleOffice(id) {
    if (form.office_ids.includes(id)) {
        form.office_ids = form.office_ids.filter((officeId) => officeId !== id);
    } else {
        form.office_ids = [...form.office_ids, id];
    }
}

watch(() => form.role, (newRole) => {
    if (['office_admin', 'service_staff'].includes(newRole) && form.office_ids.length > 1) {
        form.office_ids = [form.office_ids[0]];
    }
    if (!['service_staff', 'office_admin'].includes(newRole)) {
        form.office_ids = [];
    }
});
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
        ui.toastSuccess(t('admin.users.toast.saved', 'User updated successfully'));
        await loadUsers();
        await auth.fetchMe();
    } catch (err) {
        saveError.value = apiErrorMessage(err, t('admin.users.errors.save'));
        ui.toastError(saveError.value);
    }
}



function confirmDelete(user) {
    deleteTarget.value = user;
    deleteSaveError.value = null;
    deleteModalOpen.value = true;
}

const canImpersonate = (user) =>
    auth.hasPermission('users.impersonate') &&
    user.role !== 'system_admin' &&
    user.id !== auth.user?.id &&
    user.status !== 'suspended' &&
    user.status !== 'disabled';

function confirmImpersonate(user) {
    impersonateTarget.value = user;
    impersonateModalOpen.value = true;
}

async function handleImpersonate() {
    if (!impersonateTarget.value) return;
    const target = impersonateTarget.value;
    impersonateModalOpen.value = false;
    impersonateTarget.value = null;

    try {
        await auth.startImpersonation(target.id);
        ui.toastSuccess(t('admin.users.toast.impersonated', { name: target.name }, 'Now viewing as {name}'));
        router.push(auth.safeHome());
    } catch (err) {
        ui.toastError(apiErrorMessage(err, t('admin.users.errors.impersonate')));
    }
}

async function handleDelete() {
    if (!deleteTarget.value) return;
    deleteSaveError.value = null;

    try {
        await users.deleteUser(deleteTarget.value.id);
        ui.toastSuccess(t('admin.users.toast.userDeleted'));
        deleteModalOpen.value = false;
        deleteTarget.value = null;
        await loadUsers();
    } catch (err) {
        ui.toastError(apiErrorMessage(err, t('admin.users.errors.delete')));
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
