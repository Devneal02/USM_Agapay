<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('admin.users.kicker')"
      :title="t('admin.users.title')"
      :subtitle="t('admin.users.subtitle')"
    />

    <div class="toolbar">
      <div class="relative flex-1 min-w-0">
        <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
        <input v-model.trim="filters.search" type="search" class="input pl-9 w-full" :placeholder="t('admin.users.searchPlaceholder')">
      </div>
      <div class="flex flex-col sm:flex-row gap-1.5 sm:gap-2.5 w-full sm:w-auto">
        <select v-model="filters.role" class="select w-full sm:w-auto sm:max-w-[155px]" :aria-label="t('admin.users.filterRoleAria')">
          <option value="">{{ t('admin.users.allRoles') }}</option>
          <option v-for="role in roleOptions" :key="role.slug" :value="role.slug">{{ role.name }}</option>
        </select>
        <select v-model="filters.status" class="select w-full sm:w-auto sm:max-w-[155px]" :aria-label="t('admin.users.filterStatusAria')">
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
    <div class="overflow-x-auto overflow-y-auto max-h-[70vh] rounded-lg border border-border bg-card">
      <table class="w-full text-sm">
        <thead>
          <tr class="sticky top-0 z-10 border-b border-border bg-muted">
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t('admin.users.columnUser') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell">{{ t('admin.users.columnRole') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground md:table-cell">{{ t('admin.users.columnStatus') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">{{ t('admin.users.columnOffices') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground xl:table-cell">{{ t('common.dateCreated') }}</th>
            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t('common.actions') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <template v-if="users.loading">
            <tr>
              <td :colspan="6" class="p-0">
                <SkeletonLoader type="table-row" :lines="6" />
              </td>
            </tr>
          </template>
          <template v-else-if="users.items.length === 0">
            <tr>
              <td :colspan="6">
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
                <div class="flex items-center gap-3">
                  <img
                    v-if="user.avatar_url"
                    :src="user.avatar_url"
                    :alt="user.name"
                    class="h-8 w-8 shrink-0 rounded-full object-cover"
                    referrerpolicy="no-referrer"
                  />
                  <div
                    v-else
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary"
                  >
                    <span class="text-xs font-semibold text-primary-foreground">{{ getAvatarInitials(user.name, user.email) }}</span>
                  </div>
                  <div>
                    <p class="font-medium text-foreground">{{ user.name }}</p>
                    <p class="text-xs text-muted-foreground">{{ user.email }}</p>
                    <!-- Mobile details -->
                    <div class="mt-1 flex flex-wrap gap-1.5 sm:hidden">
                      <span :class="['inline-flex items-center gap-1 rounded-full px-1.5 py-0.5 text-[10px] font-medium', roleColor(user.role)]">
                        {{ roleLabel(user.role) }}
                      </span>
                      <StatusBadge :status="user.status" size="sm" />
                    </div>
                  </div>
                </div>
              </td>
              <td class="hidden px-4 py-3 sm:table-cell">
                <span :class="['inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium', roleColor(user.role)]">
                  {{ roleLabel(user.role) }}
                </span>
              </td>
              <td class="hidden px-4 py-3 md:table-cell">
                <StatusBadge :status="user.status" />
              </td>
              <td class="hidden px-4 py-3 lg:table-cell text-muted-foreground">
                {{ (user.offices ?? []).map((office) => office.code).join(', ') || '—' }}
              </td>
              <td class="hidden px-4 py-3 xl:table-cell text-muted-foreground whitespace-nowrap">
                {{ formatDate(user.created_at) }}
              </td>
              <td class="px-4 py-3 text-right">
                <TableActionMenu v-slot="{ close }">
                  <button v-can="'users.edit'" type="button" @click="openStatusModal(user); close()">
                    <ToggleLeft :size="14" />
                    Change Status
                  </button>
                  <button v-can="'users.edit'" type="button" @click="openEdit(user); close()">
                    <Pencil :size="14" />
                    {{ t('common.edit') }}
                  </button>
                  <button v-can="'users.edit'" type="button" @click="openAssignOffice(user); close()">
                    <Building2 :size="14" />
                    Assign Office
                  </button>
                  <button v-can="'roles.assign_role'" type="button" @click="openAssignRole(user); close()">
                    <Shield :size="14" />
                    {{ t('admin.users.assignRole') }}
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

    <!-- Pagination -->
    <AppPagination
      v-if="users.pagination.last_page > 1"
      :current-page="users.pagination.current_page"
      :total-pages="users.pagination.last_page"
      :total-items="users.pagination.total"
      item-label="users"
      :disabled="users.loading"
      custom-class="mt-4 border-t-0 p-0"
      @change="gotoPage"
    />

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

              <div>
                <label class="mb-1.5 block text-sm font-medium text-foreground">{{ t('admin.users.editModal.officeAssignments') }}</label>
                <p class="mb-2 text-xs text-muted-foreground">{{ t('admin.users.editModal.officeAssignmentsHint') }}</p>
                <div class="grid max-h-40 gap-2 overflow-y-auto rounded-lg border border-border p-3">
                  <label v-for="office in offices.items" :key="office.id" class="flex items-center gap-2 text-sm text-muted-foreground cursor-pointer">
                    <input
                      type="radio"
                      name="edit_office_select"
                      :checked="form.office_ids.includes(office.id)"
                      class="rounded border-input text-primary focus:ring-primary cursor-pointer"
                      @change="toggleOffice(office.id)"
                    >
                    <span class="cursor-pointer">{{ office.name }}</span>
                  </label>
                  <div v-if="offices.items.length === 0" class="text-sm text-muted-foreground italic py-2 text-center">
                    No offices available
                  </div>
                </div>
              </div>


              <div v-if="saveError" class="flex items-center gap-2 rounded-md bg-destructive/10 p-3 text-sm text-destructive" role="alert">
                <AlertCircle :size="18" aria-hidden="true" />
                <span>{{ saveError }}</span>
              </div>
            </main>

            <footer class="flex items-center justify-end gap-2 border-t border-border px-5 py-4">
              <button type="button" class="btn btn-ghost" @click="modalOpen = false">
                {{ t('common.cancel') }}
              </button>
              <button type="submit" class="btn btn-primary" :disabled="users.saving">
                <Loader2 v-if="users.saving" :size="14" class="animate-spin motion-reduce:animate-none" />
                {{ t('admin.users.editModal.save') }}
              </button>
            </footer>
          </form>
        </div>
      </div>
    </AnimatedTransition>

    <!-- Assign Office Modal -->
    <AnimatedTransition variant="scale">
      <div v-if="assignOfficeOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="assignOfficeOpen = false" role="dialog" aria-modal="true">
        <div class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
          <header class="flex items-center justify-between border-b border-border px-5 py-4">
            <div>
              <h2 class="text-lg font-semibold text-foreground">Assign Office</h2>
              <p class="mt-1 text-sm text-muted-foreground">Select an office for <strong class="text-foreground">{{ assignOfficeTarget?.name }}</strong>.</p>
            </div>
            <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" aria-label="Close" @click="assignOfficeOpen = false">
              <X :size="18" aria-hidden="true" />
            </button>
          </header>

          <form class="flex min-h-0 flex-1 flex-col" style="max-height: 60vh;" @submit.prevent="saveAssignOffice">
            <main class="flex min-h-0 flex-1 flex-col space-y-4 px-5 py-4">
              <div class="relative shrink-0">
                <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                <input
                  v-model="assignOfficeSearch"
                  type="text"
                  placeholder="Search offices..."
                  class="input w-full pl-9"
                />
              </div>

              <div class="flex-1 overflow-y-auto rounded-md border border-border p-1 bg-muted/20">
                <label class="flex items-center gap-3 rounded-sm px-3 py-2 text-sm text-foreground hover:bg-muted/50 cursor-pointer transition-colors" :class="{ 'bg-muted/50 font-medium': assignOfficeIds.length === 0 }" title="Remove office assignment">
                  <input
                    type="radio"
                    name="assign_office_select"
                    :checked="assignOfficeIds.length === 0"
                    class="rounded border-input text-primary focus:ring-primary cursor-pointer"
                    @change="clearAssignOffice"
                  >
                  <span class="flex-1 cursor-pointer truncate text-muted-foreground">No office (remove assignment)</span>
                </label>
                <label v-for="office in filteredAssignOffices" :key="office.id" class="flex items-center gap-3 rounded-sm px-3 py-2 text-sm text-foreground hover:bg-muted/50 cursor-pointer transition-colors" :class="{ 'bg-muted/50 font-medium': assignOfficeIds.includes(office.id) }">
                  <input
                    type="radio"
                    name="assign_office_select"
                    :checked="assignOfficeIds.includes(office.id)"
                    class="rounded border-input text-primary focus:ring-primary cursor-pointer"
                    @change="toggleAssignOffice(office.id)"
                  >
                  <span class="flex-1 cursor-pointer truncate">{{ office.name }}</span>
                </label>
                <div v-if="filteredAssignOffices.length === 0" class="text-sm text-muted-foreground italic py-8 text-center">
                  No offices found.
                </div>
              </div>

              <div v-if="assignOfficeError" class="flex items-center gap-2 rounded-md bg-destructive/10 p-3 text-sm text-destructive" role="alert">
                <AlertCircle :size="18" aria-hidden="true" />
                <span>{{ assignOfficeError }}</span>
              </div>
            </main>

            <footer class="flex items-center justify-end gap-2 border-t border-border px-5 py-4">
              <button type="button" class="btn btn-ghost" @click="assignOfficeOpen = false">
                {{ t('common.cancel') }}
              </button>
              <button type="submit" class="btn btn-primary" :disabled="assignOfficeSaving">
                <Loader2 v-if="assignOfficeSaving" :size="14" class="animate-spin motion-reduce:animate-none" />
                Save Assignment
              </button>
            </footer>
          </form>
        </div>
      </div>
    </AnimatedTransition>

    <!-- Assign Role Modal -->
    <AnimatedTransition variant="scale">
      <div v-if="assignRoleOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="assignRoleOpen = false" role="dialog" aria-modal="true">
        <div class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
          <header class="flex items-center justify-between border-b border-border px-5 py-4">
            <div>
              <h2 class="text-lg font-semibold text-foreground">{{ t('admin.users.assignRoleModal.title') }}</h2>
              <p class="mt-1 text-sm text-muted-foreground">{{ t('admin.users.assignRoleModal.description', { name: assignRoleTarget?.name }, 'Assign a new role to {name}.') }}</p>
            </div>
            <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" :aria-label="t('admin.users.editModal.closeAria')" @click="assignRoleOpen = false">
              <X :size="18" aria-hidden="true" />
            </button>
          </header>

          <form class="flex min-h-0 flex-1 flex-col overflow-y-auto" @submit.prevent="saveAssignRole">
            <main class="space-y-4 px-5 py-4">
              <FeedbackInput
                :label="t('admin.users.assignRoleModal.role')"
                input-id="assign-role"
              >
                <template #default>
                  <div class="grid max-h-60 gap-3 overflow-y-auto rounded-lg border border-border p-4 bg-muted/20">
                    <label v-for="role in roleOptions" :key="role.slug" class="flex items-center gap-3 text-sm text-foreground cursor-pointer group">
                      <input
                        type="radio"
                        name="assign_role"
                        :value="role.slug"
                        v-model="assignRoleValue"
                        class="h-4 w-4 border-input text-primary focus:ring-primary accent-primary cursor-pointer"
                      >
                      <span class="group-hover:text-primary transition-colors">{{ role.name }}</span>
                    </label>
                  </div>
                </template>
              </FeedbackInput>

              <div v-if="assignRoleError" class="flex items-center gap-2 rounded-md bg-destructive/10 p-3 text-sm text-destructive" role="alert">
                <AlertCircle :size="18" aria-hidden="true" />
                <span>{{ assignRoleError }}</span>
              </div>
            </main>

            <footer class="flex items-center justify-end gap-2 border-t border-border px-5 py-4">
              <button type="button" class="btn btn-ghost" @click="assignRoleOpen = false">
                {{ t('common.cancel') }}
              </button>
              <button type="submit" class="btn btn-primary" :disabled="assignRoleSaving">
                <Loader2 v-if="assignRoleSaving" :size="14" class="animate-spin motion-reduce:animate-none" />
                {{ t('admin.users.assignRoleModal.save') }}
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
    <StatusToggleModal
      v-model:is-open="statusModalOpen"
      v-model:status="statusModalValue"
      :saving="statusSaving"
      @save="saveStatus"
    />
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
    ToggleLeft,
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import AppConfirmDialog from '@/components/AppConfirmDialog.vue';
import AppPagination from '@/components/AppPagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import StatusToggleModal from '@/components/StatusToggleModal.vue';
import { useUsersStore } from '@/stores/users';
import { useAuthStore } from '@/stores/auth';
import { useOfficesStore } from '@/stores/offices';
import { useUiStore } from '@/stores/ui';
import { useSpotieRolesStore } from '@/stores/spotieRoles';
import { apiErrorMessage, roleLabel, roleColor, formatDate, getAvatarInitials } from '@/utils/format';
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
    status: 'active',
    office_ids: [],
});

const roleOptions = computed(() => {
    if (rolesStore.roles.length > 0) return rolesStore.roles;
    return [
        { slug: 'client', name: t('role.client') },
        { slug: 'service_staff', name: t('role.service_staff') },
        { slug: 'office_admin', name: t('role.office_admin') },
        { slug: 'system_admin', name: t('role.system_admin') },
    ];
});


const deleteModalOpen = ref(false);
const deleteSaveError = ref(null);
const deleteTarget = ref(null);

const impersonateModalOpen = ref(false);
const impersonateTarget = ref(null);
const router = useRouter();

const page = ref(1);

let timer = null;

watch(filters, () => {
    window.clearTimeout(timer);
    page.value = 1;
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
        page: page.value,
        per_page: 15,
    });
}

function gotoPage(target) {
    page.value = target;
    loadUsers();
}

function openEdit(user) {
    Object.assign(form, {
        id: user.id,
        name: user.name,
        status: user.status,
        office_ids: (user.offices ?? []).map((office) => office.id),
    });
    saveError.value = null;
    submitAttempted.value = false;
    modalOpen.value = true;
}

const statusModalOpen = ref(false);
const statusModalUser = ref(null);
const statusModalValue = ref(false);
const statusSaving = ref(false);

function openStatusModal(user) {
    statusModalUser.value = user;
    statusModalValue.value = user.status === 'active';
    statusModalOpen.value = true;
}

async function saveStatus() {
    if (!statusModalUser.value) return;
    statusSaving.value = true;
    try {
        const newStatus = statusModalValue.value ? 'active' : 'disabled';
        await users.changeUserStatus(statusModalUser.value.id, { status: newStatus });
        statusModalOpen.value = false;
        ui.toastSuccess(t('admin.users.toast.statusUpdated', { status: newStatus }));
        await loadUsers();
    } catch (error) {
        ui.toastError(apiErrorMessage(error, t('admin.users.errors.statusUpdate')));
    } finally {
        statusSaving.value = false;
    }
}

function toggleAssignOffice(id) {
    // A user is assigned to a single office only.
    assignOfficeIds.value = [id];
}

function toggleOffice(id) {
    // A user is assigned to a single office only.
    form.office_ids = form.office_ids.includes(id) ? [] : [id];
}

async function save() {
    submitAttempted.value = true;
    if (!form.name) return;
    saveError.value = null;

    try {
        await users.updateUser(form.id, {
            name: form.name,
            status: form.status,
            office_ids: form.office_ids,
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

const assignOfficeOpen = ref(false);
const assignOfficeSaving = ref(false);
const assignOfficeError = ref(null);
const assignOfficeTarget = ref(null);
const assignOfficeIds = ref([]);
const assignOfficeSearch = ref('');

const filteredAssignOffices = computed(() => {
    let result = offices.items;
    if (assignOfficeSearch.value) {
        const q = assignOfficeSearch.value.toLowerCase();
        result = result.filter(o => o.name.toLowerCase().includes(q) || o.abbreviation?.toLowerCase().includes(q));
    }
    return result.slice(0, 50);
});

function openAssignOffice(user) {
    assignOfficeTarget.value = user;
    assignOfficeIds.value = (user.offices ?? []).map((office) => office.id);
    assignOfficeError.value = null;
    assignOfficeSearch.value = '';
    assignOfficeOpen.value = true;
}

function clearAssignOffice() {
    assignOfficeIds.value = [];
}

async function saveAssignOffice() {
    if (!assignOfficeTarget.value) return;
    assignOfficeError.value = null;
    assignOfficeSaving.value = true;
    try {
        await users.updateUser(assignOfficeTarget.value.id, { office_ids: assignOfficeIds.value });
        assignOfficeOpen.value = false;
        ui.toastSuccess('Office assigned successfully');
        await loadUsers();
    } catch (err) {
        assignOfficeError.value = apiErrorMessage(err, 'Failed to assign office');
    } finally {
        assignOfficeSaving.value = false;
    }
}

const assignRoleOpen = ref(false);
const assignRoleSaving = ref(false);
const assignRoleError = ref(null);
const assignRoleTarget = ref(null);
const assignRoleValue = ref('');

function openAssignRole(user) {
    assignRoleTarget.value = user;
    assignRoleValue.value = user.role;
    assignRoleError.value = null;
    assignRoleOpen.value = true;
}

async function saveAssignRole() {
    if (!assignRoleTarget.value) return;
    if (assignRoleValue.value === assignRoleTarget.value.role) {
        assignRoleOpen.value = false;
        return;
    }
    assignRoleError.value = null;
    assignRoleSaving.value = true;

    try {
        await users.changeUserRole(assignRoleTarget.value.id, { role: assignRoleValue.value });
        assignRoleOpen.value = false;
        assignRoleTarget.value = null;
        ui.toastSuccess(t('admin.users.toast.roleAssigned', { role: roleLabel(assignRoleValue.value) }, 'Role updated to {role}.'));
        await loadUsers();
        await auth.fetchMe();
    } catch (err) {
        assignRoleError.value = apiErrorMessage(err, t('admin.users.errors.roleAssign'));
        ui.toastError(assignRoleError.value);
    } finally {
        assignRoleSaving.value = false;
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
