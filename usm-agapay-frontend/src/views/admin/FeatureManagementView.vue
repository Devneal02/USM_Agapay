<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('admin.features.kicker')"
      :title="t('admin.features.title')"
      :subtitle="t('admin.features.subtitle')"
    />

    <p class="mb-4 rounded-lg border border-border bg-muted p-3 text-sm text-muted-foreground" role="note">
      Maintenance and disabled statuses restrict non-system-admin users. System administrators retain access for recovery. Feature Management and consent remain accessible. To verify restrictions, use a non-system-admin account.
    </p>

    <div class="toolbar">
      <div class="relative flex-1 min-w-0">
        <Search :size="15" class="absolute left-2.5 sm:left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
        <input v-model.trim="search" type="search" class="input pl-8 sm:pl-9 w-full text-xs sm:text-sm h-8.5 sm:h-9" :placeholder="t('admin.features.searchPlaceholder')">
      </div>
      <select v-model="groupFilter" class="input w-auto max-w-xs text-xs sm:text-sm h-8.5 sm:h-9" :aria-label="t('admin.features.filterGroupAria')">
        <option value="">{{ t('admin.features.allGroups') }}</option>
        <option v-for="g in groups" :key="g" :value="g">{{ g }}</option>
      </select>
      <button type="button" class="btn btn-ghost shrink-0 text-xs sm:text-sm px-2.5 sm:px-3 py-1.5 sm:py-2" :disabled="features.loading" @click="load">
        <RefreshCcw :size="15" aria-hidden="true" :class="features.loading ? 'animate-spin' : ''" />
        {{ t('common.refresh') }}
      </button>
    </div>

    <div v-if="features.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ features.error }}</span>
    </div>

    <!-- Responsive Data Table -->
    <div class="overflow-x-auto overflow-y-auto max-h-[70vh] rounded-lg border border-border bg-card">
      <table class="w-full text-xs sm:text-sm">
        <thead>
          <tr class="sticky top-0 z-10 border-b border-border bg-muted">
            <th class="px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t('admin.features.table.feature') }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell">{{ t('admin.features.table.group') }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">{{ t('admin.features.table.module') }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground md:table-cell">{{ t('common.status') }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">{{ t('admin.features.table.lastChanged') }}</th>
            <th class="px-3 sm:px-4 py-2 sm:py-2.5 text-right text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t('common.actions') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <template v-if="features.loading">
            <tr>
              <td :colspan="6" class="p-0">
                <SkeletonLoader type="table-row" :lines="5" />
              </td>
            </tr>
          </template>
          <template v-else-if="filtered.length === 0">
            <tr>
              <td :colspan="6">
                <EmptyState
                  variant="editorial"
                  :title="t('admin.features.empty.title')"
                  :description="t('admin.features.empty.description')"
                >
                  <template #icon><Cpu :size="22" /></template>
                </EmptyState>
              </td>
            </tr>
          </template>
          <template v-else>
            <template v-for="section in grouped" :key="'g-' + section.group">
              <tr class="sticky top-10 z-[5] border-b border-border bg-muted/80 backdrop-blur">
                <td :colspan="6" class="px-3 sm:px-4 py-1.5 sm:py-2">
                  <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <span class="text-xs font-semibold uppercase tracking-wide text-foreground">{{ section.group }}</span>
                    <span class="text-xs text-muted-foreground">
                      {{ t('admin.features.summary', {
                        count: section.count,
                        issueCount: section.issueCount,
                      }) }}
                    </span>
                  </div>
                </td>
              </tr>
              <tr
                v-for="feature in section.features"
                :key="feature.key"
                class="transition-colors hover:bg-muted/20"
                :class="feature.status === 'disabled' ? 'text-muted-foreground/70' : ''"
              >
                <td class="px-3 sm:px-4 py-2 sm:py-2.5">
                  <span class="inline-flex items-center gap-2">
                    <span class="font-medium text-foreground">{{ feature.name }}</span>
                  </span>
                  <p class="max-w-[14rem] sm:max-w-[26rem] truncate text-xs text-muted-foreground">{{ feature.description || '—' }}</p>
                  <div class="mt-1 flex flex-wrap gap-1.5 sm:hidden">
                    <span class="rounded bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">{{ feature.module }}</span>
                    <StatusBadge :status="feature.status" size="sm" />
                  </div>
                </td>
                <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-muted-foreground sm:table-cell">{{ feature.group }}</td>
                <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-muted-foreground lg:table-cell">{{ feature.module || '—' }}</td>
                <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 md:table-cell">
                  <StatusBadge :status="feature.status" />
                </td>
                <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-muted-foreground whitespace-nowrap lg:table-cell">
                  <template v-if="feature.latest_history">
                    <span class="text-foreground">{{ feature.latest_history.actor?.name || t('admin.features.history.unknownActor') }}</span>
                    <span class="ml-1.5 text-xs">{{ formatDateTime(feature.latest_history.created_at) }}</span>
                  </template>
                  <span v-else class="text-xs">—</span>
                </td>
                <td class="px-3 sm:px-4 py-2 sm:py-2.5 text-right">
                  <TableActionMenu v-slot="{ close }">
                    <button type="button" v-can="'features.status'" @click="openStatusModal(feature); close()">
                      <SlidersHorizontal :size="14" />
                      {{ t('admin.features.changeStatus') }}
                    </button>
                    <button type="button" v-can="'features.history'" @click="openHistory(feature); close()">
                      <Clock :size="14" />
                      {{ t('admin.features.viewHistory') }}
                    </button>
                  </TableActionMenu>
                </td>
              </tr>
            </template>
          </template>
        </tbody>
      </table>
    </div>

    <!-- Status change modal -->
    <AnimatedTransition variant="scale">
      <div v-if="statusModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="statusModalOpen = false" role="dialog" aria-modal="true">
        <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
          <header class="flex items-center justify-between border-b border-border px-5 py-4">
            <h2 class="text-lg font-semibold text-foreground">{{ t('admin.features.statusModal.title') }}</h2>
            <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" :aria-label="t('common.close')" @click="statusModalOpen = false">
              <X :size="18" aria-hidden="true" />
            </button>
          </header>

          <form class="flex min-h-0 flex-1 flex-col overflow-y-auto" @submit.prevent="saveStatus">
            <main class="space-y-4 px-5 py-4">
              <p class="text-sm font-medium text-foreground">{{ editingFeature?.name }}</p>

              <FeedbackInput :label="t('admin.features.statusModal.statusLabel')" input-id="feature-status" required>
                <template #default="{ inputId }">
                  <select :id="inputId" v-model="statusForm.status" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring">
                    <option value="active">{{ t('admin.features.statusModal.statusOptions.active') }}</option>
                    <option value="disabled">{{ t('admin.features.statusModal.statusOptions.disabled') }}</option>
                    <option value="maintenance">{{ t('admin.features.statusModal.statusOptions.maintenance') }}</option>
                  </select>
                </template>
              </FeedbackInput>

              <FeedbackInput
                v-if="statusForm.status === 'maintenance'"
                :label="t('admin.features.statusModal.maintenanceMessageLabel')"
                input-id="feature-maintenance-msg"
                :hint="t('admin.features.statusModal.maintenanceMessageHint')"
              >
                <template #default="{ inputId }">
                  <textarea :id="inputId" v-model.trim="statusForm.maintenance_message" rows="3" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none resize-none focus-visible:ring-1 focus-visible:ring-ring" :placeholder="t('admin.features.statusModal.maintenanceMessagePlaceholder')" />
                </template>
              </FeedbackInput>

              <div v-if="statusForm.status === 'disabled'" class="flex items-start gap-2 rounded-md bg-amber-50 border border-amber-200 p-3 text-sm text-amber-700 dark:bg-amber-500/10 dark:border-amber-500/30 dark:text-amber-300" role="alert">
                <AlertTriangle :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />
                <span>{{ t('admin.features.statusModal.disabledWarning') }}</span>
              </div>

              <FeedbackInput
                :label="t('admin.features.statusModal.noteLabel')"
                input-id="feature-note"
                :hint="t('admin.features.statusModal.noteHint')"
              >
                <template #default="{ inputId }">
                  <input :id="inputId" v-model.trim="statusForm.note" type="text" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring" :placeholder="t('admin.features.statusModal.notePlaceholder')">
                </template>
              </FeedbackInput>

              <div v-if="saveError" class="flex items-center gap-2 rounded-md bg-destructive/10 p-3 text-sm text-destructive" role="alert">
                <AlertCircle :size="18" aria-hidden="true" />
                <span>{{ saveError }}</span>
              </div>
            </main>

            <footer class="flex items-center justify-end gap-2 border-t border-border px-5 py-4">
              <button type="button" class="btn btn-ghost" @click="statusModalOpen = false">{{ t('common.cancel') }}</button>
              <button type="submit" class="btn btn-primary" :disabled="features.saving">
                <Loader2 v-if="features.saving" :size="14" class="animate-spin motion-reduce:animate-none" />
                {{ t('common.save') }}
              </button>
            </footer>
          </form>
        </div>
      </div>
    </AnimatedTransition>

    <!-- History modal -->
    <AnimatedTransition variant="scale">
      <div v-if="historyModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="historyModalOpen = false" role="dialog" aria-modal="true">
        <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
          <header class="flex items-center justify-between border-b border-border px-5 py-4">
            <h2 class="text-lg font-semibold text-foreground">{{ t('admin.features.history.title', { feature: historyFeature?.name }) }}</h2>
            <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" :aria-label="t('common.close')" @click="historyModalOpen = false">
              <X :size="18" aria-hidden="true" />
            </button>
          </header>

          <div class="flex min-h-0 flex-1 flex-col overflow-y-auto px-5 py-4">
            <template v-if="features.historyLoading">
              <SkeletonLoader type="table-row" :lines="4" />
            </template>
            <div v-else-if="features.historyError" role="alert" class="error-strip">
              <span>{{ features.historyError }}</span>
              <button type="button" class="btn btn-ghost" @click="gotoHistoryPage(1)">{{ t('common.refresh') }}</button>
            </div>
            <template v-else-if="features.history.length === 0">
              <EmptyState
                variant="editorial"
                :title="t('admin.features.history.empty.title')"
                :description="t('admin.features.history.empty.description')"
              >
                <template #icon><Clock :size="22" /></template>
              </EmptyState>
            </template>
            <template v-else>
              <ul class="space-y-3">
                <li v-for="entry in features.history" :key="entry.id" class="flex items-start gap-3 rounded-lg border border-border bg-muted/20 px-4 py-3">
                  <StatusBadge :status="entry.status" size="sm" />
                  <div class="min-w-0 flex-1">
                    <p v-if="entry.note" class="text-sm text-foreground">{{ entry.note }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                      {{ t('admin.features.history.byActor', { actor: entry.actor?.name || t('admin.features.history.unknownActor') }) }}
                      <span class="mx-1">·</span>
                      {{ formatDateTime(entry.created_at) }}
                    </p>
                  </div>
                </li>
              </ul>
              <AppPagination
                v-if="features.pagination.last_page > 1"
                :current-page="features.pagination.current_page"
                :total-pages="features.pagination.last_page"
                :total-items="features.pagination.total"
                item-label="entries"
                :disabled="features.historyLoading"
                custom-class="mt-4 border-t-0 p-0"
                @change="gotoHistoryPage"
              />
            </template>
          </div>
        </div>
      </div>
    </AnimatedTransition>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import {
  AlertCircle,
  AlertTriangle,
  Clock,
  Cpu,
  Loader2,
  RefreshCcw,
  Search,
  SlidersHorizontal,
  X,
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import EmptyState from '@/components/EmptyState.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import AppPagination from '@/components/AppPagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { useFeaturesStore } from '@/stores/features';
import { useUiStore } from '@/stores/ui';
import { useI18n } from '@/composables/useI18n';
import { formatDateTime } from '@/utils/format';

const { t } = useI18n();
const features = useFeaturesStore();
const ui = useUiStore();

const search = ref('');
const groupFilter = ref('');
const statusModalOpen = ref(false);
const historyModalOpen = ref(false);
const editingFeature = ref(null);
const historyFeature = ref(null);
const saveError = ref(null);

const statusForm = reactive({
  status: 'active',
  note: '',
  maintenance_message: '',
});

const groups = computed(() => {
  const set = new Set(features.adminCatalog.map((f) => f.group).filter(Boolean));
  return [...set].sort();
});

const filtered = computed(() => {
  let list = features.adminCatalog;
  if (groupFilter.value) {
    list = list.filter((f) => f.group === groupFilter.value);
  }
  if (search.value) {
    const q = search.value.toLowerCase();
    list = list.filter(
      (f) =>
        f.name.toLowerCase().includes(q) ||
        f.key.toLowerCase().includes(q) ||
        (f.description || '').toLowerCase().includes(q),
    );
  }
  return list;
});

const groupOrder = ['Main', 'Operations', 'Management', 'System'];

const grouped = computed(() => {
  const sections = new Map();
  for (const feature of filtered.value) {
    const group = feature.group || 'Other';
    if (!sections.has(group)) {
      sections.set(group, {
        group,
        features: [],
        count: 0,
        issueCount: 0,
      });
    }
    const section = sections.get(group);
    section.features.push(feature);
  }

  return [...sections.values()]
    .map((section) => {
      section.count = section.features.length;
      section.issueCount = section.features.filter(
        (f) => f.status === 'disabled' || f.status === 'maintenance',
      ).length;
      return section;
    })
    .sort(
      (a, b) =>
        (groupOrder.indexOf(a.group) === -1 ? Infinity : groupOrder.indexOf(a.group)) -
        (groupOrder.indexOf(b.group) === -1 ? Infinity : groupOrder.indexOf(b.group)),
    );
});

onMounted(load);

async function load() {
  try { await features.fetchAdminCatalog(); }
  catch { /* The catalog error is displayed above the table. */ }
}

function openStatusModal(feature) {
  editingFeature.value = feature;
  Object.assign(statusForm, {
    status: feature.status,
    note: '',
    maintenance_message: feature.maintenance_message || '',
  });
  saveError.value = null;
  statusModalOpen.value = true;
}

async function saveStatus() {
  saveError.value = null;
  try {
    await features.setStatus(editingFeature.value.key, {
      status: statusForm.status,
      note: statusForm.note || undefined,
      maintenance_message: statusForm.status === 'maintenance' ? (statusForm.maintenance_message || undefined) : undefined,
    });
    statusModalOpen.value = false;
    ui.toastSuccess(t('admin.features.toast.statusUpdated'));
    await load();
  } catch (err) {
    saveError.value = err?.response?.data?.message || t('admin.features.errors.save');
    ui.toastError(saveError.value);
  }
}

function openHistory(feature) {
  historyFeature.value = feature;
  historyModalOpen.value = true;
  gotoHistoryPage(1);
}

async function gotoHistoryPage(page) {
  try { await features.fetchHistory(historyFeature.value.key, { page }); }
  catch { /* Show the error inside the history dialog. */ }
}
</script>
