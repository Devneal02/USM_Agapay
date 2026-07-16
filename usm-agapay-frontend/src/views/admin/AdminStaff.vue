<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('admin.staff.kicker')"
      :title="t('admin.staff.title')"
      :subtitle="t('admin.staff.subtitle')"
    >
      <template #actions>
        <button
          v-can="'staff.add'"
          type="button"
          class="btn btn-primary transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          @click="openAddModal"
        >
          <Plus :size="16" aria-hidden="true" />
          {{ t('admin.staff.addStaff', 'Add Staff') }}
        </button>
      </template>
    </AppPageHeader>

    <div class="toolbar">
      <div class="relative min-w-[220px] flex-1">
        <Search
          :size="16"
          class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"
          aria-hidden="true"
        />
        <input
          v-model.trim="tableSearch"
          type="search"
          class="input pl-9"
          :placeholder="t('admin.staff.searchPlaceholder', 'Search staff')"
          :aria-label="t('admin.staff.searchAria', 'Search staff')"
        >
      </div>

      <button type="button" class="btn btn-ghost" :disabled="loading" @click="loadStaff">
        <RefreshCcw :size="15" aria-hidden="true" :class="loading ? 'animate-spin' : ''" />
        {{ t('admin.staff.refresh') }}
      </button>
    </div>

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <!-- Mobile card list (under md) -->
    <div class="md:hidden space-y-3">
      <div v-if="loading" class="space-y-3" aria-busy="true" aria-live="polite">
        <SkeletonLoader
          v-for="n in 3"
          :key="`staff-mob-skel-${n}`"
          type="card"
        />
      </div>

      <article
        v-for="staff in filteredStaff"
        v-else
        :key="`staff-mob-${staff.id}`"
        class="rounded-lg border border-border bg-card p-4 space-y-3"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-foreground truncate">{{ staff.name }}</p>
            <p class="mt-0.5 text-xs text-muted-foreground truncate">{{ staff.email }}</p>
          </div>
          <span :class="['status-pill shrink-0', staff.status === 'active' ? 'status-pill-emerald' : 'status-pill-red']">
            {{ titleCase(staff.status) }}
          </span>
        </div>

        <dl class="text-xs space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <dt class="text-muted-foreground">{{ t('admin.staff.columnAssignedOffices') }}</dt>
            <dd class="text-right text-foreground max-w-[60%] truncate">
              {{ (staff.offices ?? []).map((o) => o.code).join(', ') || '—' }}
            </dd>
          </div>
        </dl>
        <div class="flex items-center justify-end pt-2 border-t border-border mt-3">
          <button v-can.remove="'staff.remove'" type="button" class="btn btn-danger py-1 px-3 text-xs" :disabled="loading" @click="removeStaff(staff)">
            <Loader2 v-if="removingId === staff.id" :size="14" class="animate-spin motion-reduce:animate-none" />
            {{ t('admin.staff.remove') }}
          </button>
        </div>
      </article>

      <div v-if="!loading && !filteredStaff.length" class="rounded-lg border border-border bg-card p-6 text-center">
        <Users :size="24" class="mx-auto text-muted-foreground mb-2" />
        <p class="font-medium text-foreground">{{ t('admin.staff.emptyTitle') }}</p>
        <p class="text-sm text-muted-foreground mt-1">{{ t('admin.staff.emptyDescription') }}</p>
      </div>
    </div>

    <!-- Desktop table (md and up) -->
    <div class="table-wrap hidden md:block">
      <table class="data-table" aria-label="Staff List">
        <thead>
          <tr>
            <th>{{ t('admin.staff.columnName') }}</th>
            <th>{{ t('admin.staff.columnEmail') }}</th>
            <th>{{ t('admin.staff.columnStatus') }}</th>
            <th>{{ t('admin.staff.columnAssignedOffices') }}</th>
            <th class="text-right">{{ t('common.actions') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <tr v-if="loading" v-for="n in 3" :key="`staff-skel-${n}`">
            <td v-for="c in 5" :key="`staff-skel-col-${c}`">
              <SkeletonLoader type="text" class="max-w-[120px]" />
            </td>
          </tr>
          <template v-else>
            <tr v-for="staff in filteredStaff" :key="staff.id" class="row-hover">
              <td class="font-semibold text-foreground">{{ staff.name }}</td>
              <td class="text-muted-foreground">{{ staff.email }}</td>
              <td>
                <span :class="['status-pill', staff.status === 'active' ? 'status-pill-emerald' : 'status-pill-red']">
                  {{ titleCase(staff.status) }}
                </span>
              </td>
              <td class="text-xs text-muted-foreground">{{ (staff.offices ?? []).map((office) => office.code).join(', ') || '—' }}</td>
              <td class="text-right">
                <TableActionMenu v-slot="{ close }">
                  <button v-can.remove="'staff.remove'" type="button" class="text-danger" :disabled="loading" @click="removeStaff(staff); close()">
                    <Loader2 v-if="removingId === staff.id" :size="14" class="animate-spin motion-reduce:animate-none" />
                    {{ t('admin.staff.remove') }}
                  </button>
                </TableActionMenu>
              </td>
            </tr>
            <tr v-if="!filteredStaff.length">
              <td colspan="5">
                <EmptyState
                  variant="editorial"
                  :title="t('admin.staff.emptyTitle')"
                  :description="t('admin.staff.emptyDescription')"
                >
                  <template #icon><Users :size="22" /></template>
                </EmptyState>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <!-- Add Staff Modal -->
    <div v-if="isAddModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="closeAddModal">
      <div class="w-full max-w-lg rounded-lg border border-border bg-background p-5 shadow-xl flex flex-col max-h-[90vh]">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-lg font-semibold text-foreground">{{ t('admin.staff.addStaffTitle', 'Add Staff to Office') }}</h2>
          <button type="button" class="rounded-sm opacity-70 hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-primary" @click="closeAddModal">
            <X :size="20" />
            <span class="sr-only">Close</span>
          </button>
        </div>

        <p class="text-sm text-muted-foreground mb-4">
          {{ t('office.staff.addSection.subtitle', 'Search for existing service staff and assign them to an office.') }}
        </p>

        <div class="mb-4">
          <label class="form-label">{{ t('admin.staff.selectOffice') }}</label>
          <select v-model="selectedOfficeId" class="select w-full" :aria-label="t('admin.staff.selectOffice')">
            <option value="" disabled>{{ t('admin.staff.selectOffice') }}</option>
            <option v-for="office in availableOffices" :key="office.id" :value="office.id">
              {{ office.name }}
            </option>
          </select>
        </div>

        <div class="relative mb-4 shrink-0">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground pointer-events-none" />
          <input
            v-model="addSearch"
            type="text"
            class="input pl-9"
            :placeholder="t('office.staff.addSection.searchPlaceholder', 'Enter name or email')"
            @input="onAddSearchInput"
            :disabled="!selectedOfficeId"
          >
        </div>

        <div class="flex-1 overflow-y-auto border border-border rounded-md divide-y divide-border bg-card">
          <div v-if="!selectedOfficeId" class="px-3 py-8 text-center text-sm text-muted-foreground">
            Please select an office first.
          </div>
          <div v-else-if="searching" class="px-3 py-4 text-center text-sm text-muted-foreground flex flex-col items-center">
            <Loader2 :size="24" class="animate-spin mb-2" />
            {{ t('office.staff.addSection.searching', 'Searching...') }}
          </div>
          <div v-else-if="addSearch.trim() && !searchResults.length && !searching" class="px-3 py-8 text-center text-sm text-muted-foreground">
            {{ t('office.staff.addSection.noResults', 'No staff found.') }}
          </div>
          <div v-else-if="!addSearch.trim()" class="px-3 py-8 text-center text-sm text-muted-foreground">
            Type at least 2 characters to search for staff.
          </div>
          <button
            v-for="candidate in searchResults"
            :key="candidate.id"
            type="button"
            class="w-full flex items-center gap-3 px-3 py-3 text-left hover:bg-muted/50 transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
            :disabled="addingId === candidate.id"
            @click="addStaff(candidate)"
          >
            <UserPlus :size="16" class="text-muted-foreground shrink-0" />
            <div class="flex-1 min-w-0">
              <p class="font-medium text-foreground truncate">{{ candidate.name }}</p>
              <p class="text-xs text-muted-foreground truncate">{{ candidate.email }}</p>
            </div>
            <span v-if="addingId === candidate.id" class="text-xs font-medium text-muted-foreground flex items-center gap-1">
              <Loader2 :size="14" class="animate-spin" /> {{ t('office.staff.addSection.adding', 'Adding...') }}
            </span>
            <span v-else class="text-xs font-medium text-primary">{{ t('office.staff.addSection.add', 'Add') }}</span>
          </button>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import {
    AlertCircle,
    Loader2,
    RefreshCcw,
    Search,
    UserPlus,
    Users,
    Plus,
    X,
} from 'lucide-vue-next';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import { useOfficesStore } from '@/stores/offices';
import { apiErrorMessage, titleCase } from '@/utils/format';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();
const auth = useAuthStore();
const offices = useOfficesStore();
const staffItems = ref([]);
const loading = ref(false);
const addingId = ref(null);
const removingId = ref(null);
const error = ref(null);

const tableSearch = ref('');
const filteredStaff = computed(() => {
    if (!tableSearch.value) return staffItems.value;
    const q = tableSearch.value.toLowerCase();
    return staffItems.value.filter(s => 
        (s.name && s.name.toLowerCase().includes(q)) || 
        (s.email && s.email.toLowerCase().includes(q))
    );
});

const isAddModalOpen = ref(false);
const selectedOfficeId = ref('');
const addSearch = ref('');
const searchResults = ref([]);
const searching = ref(false);
let searchDebounce = null;

const availableOffices = computed(() => {
    if (auth.isSystemAdmin) return offices.items;
    return auth.user?.offices ?? [];
});

watch(selectedOfficeId, () => {
    addSearch.value = '';
    searchResults.value = [];
});

onMounted(async () => {
    await offices.fetchOffices();
    loadStaff();
});

async function loadStaff() {
    loading.value = true;
    error.value = null;
    try {
        if (auth.isSystemAdmin) {
            const { data } = await api.get(`/users`, {
                params: { role: 'service_staff', per_page: 100 }
            });
            staffItems.value = data.data ?? [];
        } else {
            const myOffices = auth.user?.offices ?? [];
            const staffMap = new Map();
            for (const office of myOffices) {
                const { data } = await api.get(`/offices/${office.id}/staff`);
                const staffList = data.data ?? [];
                for (const staff of staffList) {
                    if (!staffMap.has(staff.id)) {
                        staffMap.set(staff.id, staff);
                    }
                }
            }
            staffItems.value = Array.from(staffMap.values());
        }
    } catch (err) {
        error.value = apiErrorMessage(err, t('admin.staff.errors.load'));
    } finally {
        loading.value = false;
    }
}

function openAddModal() {
    isAddModalOpen.value = true;
    selectedOfficeId.value = '';
    addSearch.value = '';
    searchResults.value = [];
}

function closeAddModal() {
    isAddModalOpen.value = false;
    selectedOfficeId.value = '';
    addSearch.value = '';
    searchResults.value = [];
}

function onAddSearchInput() {
    if (searchDebounce) clearTimeout(searchDebounce);
    searchResults.value = [];
    if (addSearch.value.trim().length < 2) return;
    searchDebounce = setTimeout(() => runSearch(addSearch.value), 300);
}

async function runSearch(q) {
    if (!selectedOfficeId.value) return;
    searching.value = true;
    try {
        const { data } = await api.get(`/offices/${selectedOfficeId.value}/staff/search`, {
            params: { q: q },
        });
        searchResults.value = data.data ?? [];
    } catch (err) {
        searchResults.value = [];
    } finally {
        searching.value = false;
    }
}

async function addStaff(candidate) {
    if (!selectedOfficeId.value) return;
    addingId.value = candidate.id;
    error.value = null;
    try {
        await api.post(`/offices/${selectedOfficeId.value}/staff`, { user_id: candidate.id });
        searchResults.value = searchResults.value.filter((c) => c.id !== candidate.id);
        await loadStaff();
        if (searchResults.value.length === 0) {
            closeAddModal();
        }
    } catch (err) {
        error.value = apiErrorMessage(err, t('admin.staff.errors.add'));
    } finally {
        addingId.value = null;
    }
}

async function removeStaff(staff) {
    const manageableOffices = (staff.offices || []).filter(o => 
        auth.isSystemAdmin || (auth.user?.offices || []).some(myOffice => myOffice.id === o.id)
    );

    if (manageableOffices.length === 0) {
        alert("You don't have permission to remove this staff from any of their offices.");
        return;
    }

    let officeToRemove = manageableOffices[0];
    if (manageableOffices.length > 1) {
        const officeCodes = manageableOffices.map(o => o.code).join(', ');
        const code = window.prompt(`This staff is in multiple offices you manage (${officeCodes}). Enter the code of the office to remove them from:`);
        if (!code) return;
        officeToRemove = manageableOffices.find(o => o.code.toLowerCase() === code.toLowerCase());
        if (!officeToRemove) {
            alert("Invalid office code.");
            return;
        }
    }

    if (!confirm(`Are you sure you want to remove ${staff.name} from ${officeToRemove.name}?`)) return;

    removingId.value = staff.id;
    error.value = null;
    try {
        await api.delete(`/offices/${officeToRemove.id}/staff/${staff.id}`);
        await loadStaff();
    } catch (err) {
        error.value = apiErrorMessage(err, t('admin.staff.errors.remove'));
    } finally {
        removingId.value = null;
    }
}
</script>
