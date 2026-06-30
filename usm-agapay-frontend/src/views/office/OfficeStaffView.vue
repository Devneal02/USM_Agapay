<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('office.staff.kicker')"
      :title="pageTitle"
      :subtitle="pageSubtitle"
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost"
          :disabled="loading"
          @click="loadStaff"
        >
          <RefreshCcw :size="15" aria-hidden="true" :class="loading ? 'animate-spin' : ''" />
          {{ t('common.refresh') }}
        </button>
      </template>
    </AppPageHeader>

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <div v-if="!officeMeta && !loading" class="warning-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ t('office.staff.missingOfficeWarning') }}</span>
    </div>

    <section class="panel mb-4">
      <div class="panel-header">
        <h2 class="panel-title">{{ t('office.staff.addSection.title') }}</h2>
        <span class="text-xs text-muted-foreground">{{ t('office.staff.addSection.subtitle') }}</span>
      </div>
      <div class="panel-body space-y-4">
        <div class="flex flex-wrap items-end gap-3">
          <div class="flex-1 min-w-[220px]">
            <label for="staff-search" class="form-label">{{ t('office.staff.addSection.searchLabel') }}</label>
            <div class="relative">
              <Search :size="14" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-muted-foreground pointer-events-none" />
              <input
                id="staff-search"
                v-model="search"
                type="text"
                class="input pl-8"
                :placeholder="t('office.staff.addSection.searchPlaceholder')"
                @input="onSearchInput"
              >
            </div>
          </div>
        </div>

        <div v-if="searchResults.length || searching" class="border border-border rounded-md divide-y divide-border">
          <div v-if="searching" class="px-3 py-2 text-sm text-muted-foreground">{{ t('office.staff.addSection.searching') }}</div>
          <div v-else-if="!searchResults.length" class="px-3 py-2 text-sm text-muted-foreground">{{ t('office.staff.addSection.noResults') }}</div>
          <button
            v-for="candidate in searchResults"
            :key="candidate.id"
            type="button"
            class="w-full flex items-center gap-3 px-3 py-2 text-left hover:bg-muted/50 transition-colors motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
            :disabled="addingId === candidate.id"
            @click="addStaff(candidate)"
          >
            <UserPlus :size="14" class="text-muted-foreground shrink-0" />
            <div class="flex-1 min-w-0">
              <p class="font-medium text-foreground truncate">{{ candidate.name }}</p>
              <p class="text-xs text-muted-foreground truncate">{{ candidate.email }}<span v-if="candidate.employee_id"> · {{ candidate.employee_id }}</span></p>
            </div>
            <span v-if="addingId === candidate.id" class="text-xs text-muted-foreground inline-flex items-center gap-1">
              <Loader2 :size="12" class="animate-spin motion-reduce:animate-none" /> {{ t('office.staff.addSection.adding') }}
            </span>
            <span v-else class="text-xs font-medium text-primary">{{ t('office.staff.addSection.add') }}</span>
          </button>
        </div>
      </div>
    </section>

    <section class="panel">
      <div class="panel-header">
        <h2 class="panel-title">{{ t('office.staff.currentSection.title') }}</h2>
        <span class="text-xs text-muted-foreground tabular-nums">{{ t('office.staff.currentSection.assignedCount', { count: staffItems.length }) }}</span>
      </div>

      <div class="table-wrap border-0 rounded-none">
        <table class="data-table">
          <thead>
            <tr>
              <th>{{ t('office.staff.table.name') }}</th>
              <th>{{ t('office.staff.table.email') }}</th>
              <th>{{ t('office.staff.table.status') }}</th>
              <th>{{ t('office.staff.table.otherOffices') }}</th>
              <th class="text-right">{{ t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td :colspan="5" class="p-0">
                <SkeletonLoader type="table-row" :lines="4" />
              </td>
            </tr>
            <tr v-else v-for="staff in staffItems" :key="staff.id" class="row-hover">
              <td>
                <p class="font-semibold text-foreground">{{ staff.name }}</p>
                <p class="text-xs text-muted-foreground font-mono-tabular">#{{ staff.id }}</p>
              </td>
              <td class="text-muted-foreground">{{ staff.email }}</td>
              <td>
                <span :class="['status-pill', staff.status === 'active' ? 'status-pill-emerald' : 'status-pill-red']">
                  {{ statusLabel(staff.status) }}
                </span>
              </td>
              <td class="text-xs text-muted-foreground">{{ otherOfficesLabel(staff) }}</td>
              <td class="text-right">
                <button
                  type="button"
                  class="btn btn-danger"
                  :disabled="removingId === staff.id"
                  @click="removeStaff(staff.id)"
                >
                  <Loader2 v-if="removingId === staff.id" :size="14" class="animate-spin motion-reduce:animate-none" />
                  {{ t('office.staff.remove') }}
                </button>
              </td>
            </tr>
            <tr v-if="!loading && !staffItems.length">
              <td colspan="5">
                <EmptyState
                  variant="editorial"
                  :title="t('office.staff.empty.title')"
                  :description="t('office.staff.empty.description')"
                >
                  <template #icon><Users :size="22" /></template>
                </EmptyState>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { AlertCircle, Loader2, RefreshCcw, Search, UserPlus, Users } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import EmptyState from '@/components/EmptyState.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import { useOfficesStore } from '@/stores/offices';
import { useUiStore } from '@/stores/ui';
import { useI18n } from '@/composables/useI18n';
import { apiErrorMessage, statusLabel } from '@/utils/format';

const props = defineProps({
  officeId: { type: String, default: null },
});

const route = useRoute();
const auth = useAuthStore();
const offices = useOfficesStore();
const ui = useUiStore();
const { t } = useI18n();

const search = ref('');
const searchResults = ref([]);
const searching = ref(false);
const addingId = ref(null);
const removingId = ref(null);
const staffItems = ref([]);
const loading = ref(false);
const error = ref(null);

let searchDebounce = null;

const resolvedOfficeId = computed(() => {
  if (props.officeId) return Number(props.officeId);
  if (route.params.officeId) return Number(route.params.officeId);
  return auth.user?.office?.id ?? auth.user?.offices?.[0]?.id ?? null;
});

const officeMeta = computed(() => {
  if (! resolvedOfficeId.value) return null;
  return offices.items.find((o) => o.id === resolvedOfficeId.value)
      ?? auth.user?.offices?.find((o) => o.id === resolvedOfficeId.value)
      ?? null;
});

const pageTitle = computed(() => officeMeta.value
  ? t('office.staff.titleWithOffice', { name: officeMeta.value.name })
  : t('office.staff.title'));
const pageSubtitle = computed(
  () => t('office.staff.subtitle'),
);

onMounted(async () => {
  if (! offices.items.length) await offices.fetchOffices();
  await Promise.all([loadStaff(), runSearch('')] );
});

async function loadStaff() {
  if (! resolvedOfficeId.value) return;
  loading.value = true;
  error.value = null;
  try {
    const { data } = await api.get(`/offices/${resolvedOfficeId.value}/staff`);
    staffItems.value = data.data ?? [];
  } catch (err) {
    error.value = apiErrorMessage(err, t('office.staff.errors.loadFailed', 'Failed to load office staff.'));
  } finally {
    loading.value = false;
  }
}

function onSearchInput() {
  if (searchDebounce) clearTimeout(searchDebounce);
  searchDebounce = setTimeout(() => runSearch(search.value), 250);
}

async function runSearch(q) {
  if (! resolvedOfficeId.value) return;
  searching.value = true;
  try {
    const { data } = await api.get(`/offices/${resolvedOfficeId.value}/staff/search`, {
      params: { q },
    });
    searchResults.value = data.data ?? [];
  } catch (err) {
    searchResults.value = [];
  } finally {
    searching.value = false;
  }
}

async function addStaff(candidate) {
  if (! resolvedOfficeId.value) return;
  addingId.value = candidate.id;
  try {
    await api.post(`/offices/${resolvedOfficeId.value}/staff`, { user_id: candidate.id });
    ui.toastSuccess(
      t('office.staff.toast.added', { name: candidate.name }),
      { title: t('office.staff.toastTitle') },
    );
    searchResults.value = searchResults.value.filter((c) => c.id !== candidate.id);
    await loadStaff();
  } catch (err) {
    error.value = apiErrorMessage(err, t('office.staff.errors.addFailed', 'Failed to add staff.'));
  } finally {
    addingId.value = null;
  }
}

async function removeStaff(userId) {
  if (! resolvedOfficeId.value) return;
  removingId.value = userId;
  try {
    await api.delete(`/offices/${resolvedOfficeId.value}/staff/${userId}`);
    ui.toastSuccess(
      t('office.staff.toast.removed'),
      { title: t('office.staff.toastTitle') },
    );
    await loadStaff();
  } catch (err) {
    error.value = apiErrorMessage(err, t('office.staff.errors.removeFailed', 'Failed to remove staff.'));
  } finally {
    removingId.value = null;
  }
}

function otherOfficesLabel(staff) {
  if (! staff.offices?.length) return '—';
  const codes = staff.offices
    .filter((o) => o.id !== resolvedOfficeId.value)
    .map((o) => o.code)
    .filter(Boolean);
  return codes.length ? codes.join(', ') : '—';
}
</script>
