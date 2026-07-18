<template>
  <div class="space-y-5">
    <!-- Page Header -->
    <AppPageHeader
      title="Office Staff"
      subtitle="Manage service staff assigned to your office."
    >
      <template #actions>
        <button
          type="button"
          class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
          @click="isAddModalOpen = true"
        >
          <UserPlus :size="16" />
          New Staff
        </button>
      </template>
    </AppPageHeader>

    <!-- Loading -->
    <div v-if="isLoading && staff.length === 0" class="flex justify-center rounded-lg border border-dashed border-border py-16">
      <Loader2 :size="28" class="animate-spin text-muted-foreground" />
    </div>

    <!-- Empty -->
    <div v-else-if="staff.length === 0" class="flex flex-col items-center justify-center rounded-lg border border-dashed border-border bg-muted/20 py-16 text-center">
      <Users :size="28" class="text-muted-foreground" />
      <h2 class="mt-3 text-base font-semibold text-foreground">No staff members</h2>
      <p class="mt-1 max-w-md text-sm text-muted-foreground">No service staff are currently assigned to this office.</p>
    </div>

    <!-- Staff Table -->
    <div v-else class="overflow-hidden rounded-lg border border-border bg-card">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-border bg-muted/30">
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">Staff Member</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell">Email</th>
            <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">Status</th>
            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-muted-foreground">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <tr v-for="member in staff" :key="member.id" class="transition-colors hover:bg-muted/20">
            <td class="px-4 py-3">
              <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold text-muted-foreground">
                  {{ initials(member.name) }}
                </span>
                <div class="min-w-0">
                  <p class="truncate font-medium text-foreground">{{ member.name }}</p>
                  <p class="truncate text-xs text-muted-foreground sm:hidden">{{ member.email }}</p>
                </div>
              </div>
            </td>
            <td class="hidden px-4 py-3 text-muted-foreground sm:table-cell">{{ member.email }}</td>
            <td class="px-4 py-3 text-center">
              <span
                class="status-pill"
                :class="member.status === 'active' ? 'status-pill-emerald' : 'status-pill-gray'"
              >
                <span class="inline-flex h-1.5 w-1.5 rounded-full" :class="member.status === 'active' ? 'bg-emerald-50' : 'bg-slate-300'" />
                {{ member.status === 'active' ? 'Active' : member.status }}
              </span>
            </td>
            <td class="px-4 py-3 text-right">
              <button
                type="button"
                class="inline-flex items-center gap-1 rounded-md border border-red-200 px-2.5 py-1.5 text-xs font-medium text-red-600 transition-colors hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-900/20"
                :disabled="isRemoving === member.id"
                @click="confirmRemove(member)"
              >
                <Loader2 v-if="isRemoving === member.id" :size="14" class="animate-spin" />
                <UserMinus v-else :size="14" />
                Remove
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Error -->
    <div v-if="errorMessage" class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400" role="alert">
      <AlertCircle :size="16" class="shrink-0" />
      <span>{{ errorMessage }}</span>
    </div>

    <!-- Add Staff Modal -->
    <div v-if="isAddModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="isAddModalOpen = false">
      <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
        <header class="flex items-center justify-between border-b border-border px-5 py-4">
          <div>
            <h2 class="text-lg font-semibold text-foreground">Add Staff Member</h2>
            <p class="mt-1 text-sm text-muted-foreground">Search for an existing service staff user to add to your office.</p>
          </div>
          <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" @click="isAddModalOpen = false">
            <X :size="18" />
          </button>
        </header>

        <main class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
          <div class="relative mb-4">
            <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <input
              v-model="addSearch"
              type="search"
              placeholder="Search by name or email"
              class="h-10 w-full rounded-md border border-input bg-background px-3 pl-9 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring"
              @input="searchAvailableStaff"
            />
          </div>

          <div v-if="isSearching" class="flex justify-center py-8">
            <Loader2 :size="24" class="animate-spin text-muted-foreground" />
          </div>

          <div v-else-if="availableStaff.length === 0 && addSearch.length >= 2" class="rounded-md border border-dashed border-border py-8 text-center text-sm text-muted-foreground">
            No matching service staff found.
          </div>

          <div v-else-if="addSearch.length < 2" class="rounded-md border border-dashed border-border py-8 text-center text-sm text-muted-foreground">
            Type at least 2 characters to search.
          </div>

          <div v-else class="space-y-1.5">
            <button
              v-for="user in availableStaff"
              :key="user.id"
              type="button"
              class="flex w-full items-center gap-3 rounded-lg border border-border p-3 text-left transition-colors hover:bg-muted/40"
              :disabled="isAdding === user.id"
              @click="addStaff(user)"
            >
              <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold text-muted-foreground">
                {{ initials(user.name) }}
              </span>
              <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium text-foreground">{{ user.name }}</span>
                <span class="block truncate text-xs text-muted-foreground">{{ user.email }}</span>
              </span>
              <Loader2 v-if="isAdding === user.id" :size="16" class="animate-spin text-primary" />
              <Plus v-else :size="16" class="text-primary" />
            </button>
          </div>

          <p v-if="addError" class="mt-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400">
            {{ addError }}
          </p>
        </main>
      </div>
    </div>

    <!-- Remove Confirmation Modal -->
    <div v-if="removingMember" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="removingMember = null">
      <div class="w-full max-w-sm rounded-lg border border-border bg-background p-5 shadow-xl">
        <h2 class="text-lg font-semibold text-foreground">Remove Staff Member</h2>
        <p class="mt-2 text-sm text-muted-foreground">
          Are you sure you want to remove <strong class="text-foreground">{{ removingMember.name }}</strong> from this office?
          They will no longer be able to access or process tickets for your office.
        </p>
        <div class="mt-5 flex items-center justify-end gap-2">
          <button type="button" class="rounded-md border border-input px-4 py-2 text-sm font-medium hover:bg-accent" @click="removingMember = null">
            Cancel
          </button>
          <button
            type="button"
            class="inline-flex items-center gap-2 rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-50"
            :disabled="isRemoving === removingMember.id"
            @click="removeStaff(removingMember)"
          >
            <Loader2 v-if="isRemoving === removingMember.id" :size="16" class="animate-spin" />
            Remove
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref, computed } from 'vue';
import {
  AlertCircle,
  Loader2,
  Plus,
  Search,
  UserMinus,
  UserPlus,
  Users,
  X,
} from 'lucide-vue-next';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import AppPageHeader from '@/components/AppPageHeader.vue';

const auth = useAuthStore();

const staff = ref([]);
const isLoading = ref(false);
const errorMessage = ref('');

const isAddModalOpen = ref(false);
const addSearch = ref('');
const availableStaff = ref([]);
const isSearching = ref(false);
const isAdding = ref(null);
const addError = ref('');

const removingMember = ref(null);
const isRemoving = ref(null);

const officeId = computed(() => auth.user?.offices?.[0]?.id || null);

async function fetchStaff() {
  if (!officeId.value) {
    errorMessage.value = 'No office is attached to your account.';
    return;
  }

  isLoading.value = true;
  errorMessage.value = '';

  try {
    const { data } = await api.get(`/offices/${officeId.value}/staff`);
    staff.value = Array.isArray(data.data) ? data.data : [];
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Failed to load staff.';
  } finally {
    isLoading.value = false;
  }
}

onMounted(fetchStaff);

let searchTimeout = null;
function searchAvailableStaff() {
  clearTimeout(searchTimeout);
  addError.value = '';

  if (addSearch.value.trim().length < 2) {
    availableStaff.value = [];
    return;
  }

  searchTimeout = setTimeout(async () => {
    isSearching.value = true;
    try {
      const { data } = await api.get('/users', {
        params: { search: addSearch.value.trim(), role: 'service_staff', per_page: 20 },
      });
      const currentIds = new Set(staff.value.map((s) => s.id));
      availableStaff.value = (Array.isArray(data.data) ? data.data : []).filter((u) => !currentIds.has(u.id));
    } catch {
      addError.value = 'Failed to search users.';
    } finally {
      isSearching.value = false;
    }
  }, 300);
}

async function addStaff(user) {
  if (!officeId.value) return;

  isAdding.value = user.id;
  addError.value = '';

  try {
    await api.post(`/offices/${officeId.value}/staff`, { user_id: user.id });
    availableStaff.value = availableStaff.value.filter((u) => u.id !== user.id);
    await fetchStaff();
  } catch (error) {
    addError.value = error.response?.data?.message || 'Failed to add staff member.';
  } finally {
    isAdding.value = null;
  }
}

function confirmRemove(member) {
  removingMember.value = member;
}

async function removeStaff(member) {
  if (!officeId.value) return;

  isRemoving.value = member.id;
  errorMessage.value = '';

  try {
    await api.delete(`/offices/${officeId.value}/staff/${member.id}`);
    removingMember.value = null;
    await fetchStaff();
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Failed to remove staff member.';
  } finally {
    isRemoving.value = null;
  }
}

function initials(name = '') {
  return name.split(' ').filter(Boolean).slice(0, 2).map((p) => p[0]).join('').toUpperCase() || 'ST';
}
</script>
