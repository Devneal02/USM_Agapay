<template>
  <div class="app-page">
    <AppPageHeader
      kicker="Admin"
      title="Evaluation Templates"
      subtitle="Create, manage, and assign evaluation templates to services"
    >
      <template #actions>
        <router-link
          v-can="'evaluations.template.create'"
          to="/admin/evaluations/create"
          class="btn btn-primary text-xs sm:text-sm px-2.5 sm:px-3 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
        >
          <Plus :size="14" class="sm:size-[15px]" aria-hidden="true" />
          <span>New Template</span>
        </router-link>
      </template>
    </AppPageHeader>

    <!-- Toolbar -->
    <div class="toolbar">
      <div class="relative flex-1 min-w-0">
        <Search
          :size="16"
          class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"
          aria-hidden="true"
        />
        <input
          v-model.trim="search"
          type="search"
          class="input pl-8 sm:pl-9 w-full text-xs sm:text-sm h-8.5 sm:h-9"
          placeholder="Search templates..."
          aria-label="Search templates"
        >
      </div>

      <div class="flex gap-2 w-full sm:w-auto">
        <select v-model="statusFilter" class="select w-full sm:w-auto sm:max-w-[180px] text-xs sm:text-sm h-8.5 sm:h-9" aria-label="Filter by status">
          <option value="">All Templates</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>

        <button type="button" class="btn btn-ghost shrink-0 text-xs sm:text-sm px-2.5 sm:px-3 py-1.5 sm:py-2" :disabled="store.loading" @click="load">
          <RefreshCcw :size="15" aria-hidden="true" :class="store.loading ? 'animate-spin' : ''" />
          Refresh
        </button>
      </div>
    </div>

    <!-- Error -->
    <div v-if="store.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ store.error }}</span>
    </div>

    <!-- Responsive Data Table -->
    <div class="overflow-x-auto overflow-y-auto max-h-[70vh] rounded-lg border border-border bg-card">
      <table class="w-full text-xs sm:text-sm">
        <thead>
          <tr class="sticky top-0 z-10 border-b border-border bg-muted">
            <th scope="col" class="px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground">Template Name</th>
            <th scope="col" class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell">Status</th>
            <th scope="col" class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground md:table-cell">Questions</th>
            <th scope="col" class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground md:table-cell">Services</th>
            <th scope="col" class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">Date Created</th>
            <th scope="col" class="px-3 sm:px-4 py-2 sm:py-2.5 text-right text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <template v-if="store.loading">
            <tr>
              <td :colspan="6" class="p-0">
                <SkeletonLoader type="table-row" :lines="6" />
              </td>
            </tr>
          </template>
          <template v-else-if="filteredTemplates.length === 0">
            <tr>
              <td :colspan="6">
                <EmptyState
                  variant="editorial"
                  title="No Templates Found"
                  :description="search ? 'No templates match your search.' : 'You haven\'t created any evaluation templates yet.'"
                >
                  <template #icon><ClipboardList :size="22" /></template>
                </EmptyState>
              </td>
            </tr>
          </template>
          <template v-else>
            <tr v-for="template in filteredTemplates" :key="template.id" class="transition-colors hover:bg-muted/20">
              <td class="px-3 sm:px-4 py-2 sm:py-2.5 align-middle">
                <div class="font-medium text-foreground">{{ template.name }}</div>
                <div class="text-xs text-muted-foreground mt-0.5 max-w-[300px] truncate">{{ template.description || 'No description provided' }}</div>
                <!-- Mobile details -->
                <div class="mt-1.5 flex flex-wrap items-center gap-1.5 sm:hidden">
                  <StatusBadge :status="template.active" size="sm" />
                  <span class="inline-flex items-center gap-1 text-[10px] text-muted-foreground bg-muted px-1.5 py-0.5 rounded">
                    <ClipboardList :size="10" />
                    <span class="font-mono">{{ template.questions?.length ?? 0 }}</span>
                  </span>
                  <span class="inline-flex items-center gap-1 text-[10px] text-muted-foreground bg-muted px-1.5 py-0.5 rounded">
                    <Layers :size="10" />
                    <span class="font-mono">{{ template.services_count ?? 0 }}</span>
                  </span>
                </div>
              </td>
              <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 align-middle sm:table-cell">
                <StatusBadge :status="template.active" />
              </td>
              <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-muted-foreground align-middle md:table-cell">
                <div class="flex items-center gap-1.5">
                  <ClipboardList :size="14" class="text-primary/70" />
                  <span class="font-mono-tabular tabular-nums">{{ template.questions?.length ?? 0 }}</span>
                </div>
              </td>
              <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-muted-foreground align-middle md:table-cell">
                <div class="flex items-center gap-1.5">
                  <Layers :size="14" class="text-primary/70" />
                  <span class="font-mono-tabular tabular-nums">{{ template.services_count ?? 0 }}</span>
                </div>
              </td>
              <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-sm text-muted-foreground align-middle lg:table-cell">
                {{ formatDate(template.created_at) }}
              </td>
              <td class="px-3 sm:px-4 py-2 sm:py-2.5 text-right align-middle">
                <TableActionMenu v-slot="{ close }">
                  <button type="button" @click="openStatusModal(template); close()">
                    <ToggleLeft :size="14" />
                    Change Status
                  </button>
                  <button
                    type="button"
                    @click="openPreview(template); close()"
                  >
                    <Eye :size="14" />
                    Preview
                  </button>
                  <button
                    v-can="'evaluations.template.assign'"
                    type="button"
                    @click="openAssignPanel(template); close()"
                  >
                    <Link2 :size="14" />
                    Assign
                  </button>
                  <router-link
                    v-can="'evaluations.template.edit'"
                    :to="`/admin/evaluations/${template.id}/edit`"
                    @click="close"
                  >
                    <Pencil :size="14" />
                    Edit
                  </router-link>
                  <button
                    v-can="'evaluations.template.delete'"
                    type="button"
                    class="text-danger"
                    @click="confirmDelete(template); close()"
                  >
                    <Trash2 :size="14" />
                    Delete
                  </button>
                </TableActionMenu>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <AppPagination
      v-if="meta.last_page > 1"
      :current-page="meta.current_page"
      :total-pages="meta.last_page"
      :total-items="meta.total"
      item-label="templates"
      :disabled="store.loading"
      @change="(p) => page = p"
    />

    <!-- ─── Assign Services Slide-over ─── -->
    <AnimatedTransition variant="slide-left">
      <div v-if="panelOpen" class="modal-backdrop justify-end items-stretch p-0" role="dialog" aria-modal="true" @click.self="closePanel">
        <div class="bg-card w-full max-w-md h-full flex flex-col shadow-2xl border-l border-border">
          <!-- Panel Header -->
          <div class="px-6 py-4 border-b border-border">
            <div class="flex items-center justify-between">
              <div class="min-w-0 flex-1">
                <h2 class="text-lg font-semibold text-foreground">Assign to Services</h2>
                <p class="text-sm text-muted-foreground truncate mt-0.5">
                  {{ selectedTemplate?.name }}
                </p>
              </div>
              <button type="button" class="rounded p-1.5 text-muted-foreground hover:bg-muted transition-colors" @click="closePanel">
                <X :size="18" aria-hidden="true" />
              </button>
            </div>

            <!-- Panel Search -->
            <div class="relative mt-3">
              <Search :size="14" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-muted-foreground" />
              <input
                v-model.trim="serviceSearch"
                type="search"
                class="input pl-8 text-sm h-9"
                placeholder="Filter services..."
                aria-label="Filter services"
              >
            </div>

            <!-- Selection Summary -->
            <div class="flex items-center justify-between mt-3 text-xs text-muted-foreground">
              <span>{{ assignedServiceIds.length }} of {{ servicesStore.items.length }} selected</span>
              <div class="flex gap-2">
                <button type="button" class="text-primary hover:underline disabled:opacity-50" :disabled="isLoadingAssignments" @click="selectAllServices">Select All</button>
                <button type="button" class="hover:underline disabled:opacity-50" :disabled="isLoadingAssignments" @click="clearAllServices">Clear</button>
              </div>
            </div>
          </div>

          <!-- Panel Body -->
          <div class="flex-1 overflow-y-auto">
            <div v-if="isLoadingAssignments" class="flex items-center justify-center py-12">
              <RefreshCcw class="animate-spin text-muted-foreground" :size="24" />
            </div>

            <ul v-else-if="panelFilteredServices.length" class="divide-y divide-border/60">
              <li
                v-for="service in panelFilteredServices"
                :key="service.id"
                class="flex items-center gap-3 px-6 py-3 hover:bg-muted/30 transition-colors cursor-pointer"
                @click="toggleServiceAssignment(service.id)"
              >
                <div
                  :class="[
                    'w-5 h-5 rounded border-2 flex items-center justify-center transition-all shrink-0',
                    assignedServiceIds.includes(service.id)
                      ? 'bg-primary border-primary text-white'
                      : 'border-border bg-background'
                  ]"
                >
                  <Check v-if="assignedServiceIds.includes(service.id)" :size="12" />
                </div>
                <div class="flex-1 min-w-0">
                  <p class="text-sm font-medium text-foreground truncate">{{ service.name }}</p>
                  <p class="text-xs text-muted-foreground truncate">{{ service.office?.name || 'No office' }}</p>
                </div>
                <StatusBadge :status="service.active" />
              </li>
            </ul>

            <div v-else class="flex flex-col items-center justify-center py-12 text-center px-6">
              <Search :size="24" class="text-muted-foreground/40 mb-2" />
              <p class="text-sm text-muted-foreground">No services match your filter.</p>
            </div>
          </div>

          <!-- Panel Footer -->
          <div class="px-6 py-4 border-t border-border bg-card flex items-center gap-3">
            <button
              type="button"
              class="btn btn-ghost flex-1"
              @click="closePanel"
            >
              Cancel
            </button>
            <button
              type="button"
              class="btn btn-primary flex-1 flex items-center justify-center gap-2"
              :disabled="isSavingAssignments || isLoadingAssignments"
              @click="saveAssignments"
            >
              <RefreshCcw v-if="isSavingAssignments || isLoadingAssignments" class="animate-spin" :size="14" />
              {{ isSavingAssignments ? 'Saving...' : (isLoadingAssignments ? 'Loading...' : 'Save Changes') }}
            </button>
          </div>
        </div>
      </div>
    </AnimatedTransition>

    <!-- Template Preview Modal -->
    <TemplatePreviewModal
      v-if="previewOpen"
      :template="previewTemplate"
      @close="previewOpen = false"
    />

    <!-- Confirm Delete Modal -->
    <AppConfirmDialog
      v-model:open="deleteModalOpen"
      title="Delete Template"
      confirm-label="Delete"
      tone="destructive"
      @confirm="executeDelete"
    >
      <template #description>
        Are you sure you want to delete template <strong class="text-foreground">{{ templateToDelete?.name }}</strong>? This action cannot be undone.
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
import { computed, onMounted, ref, watch } from 'vue';
import {
    AlertCircle,
    Check,
    ClipboardList,
    Eye,
    Layers,
    Link2,
    Pencil,
    Plus,
    RefreshCcw,
    Search,
    Star,
    Trash2,
    X,
    ToggleLeft
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import AppPagination from '@/components/AppPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import AppConfirmDialog from '@/components/AppConfirmDialog.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import StatusToggleModal from '@/components/StatusToggleModal.vue';
import TemplatePreviewModal from './TemplatePreviewModal.vue';
import { useEvaluationTemplatesStore } from '@/stores/evaluationTemplates';
import { useServicesStore } from '@/stores/services';
import { useUiStore } from '@/stores/ui';
import { apiErrorMessage, formatDate } from '@/utils/format';
import api from '@/services/api';

const store = useEvaluationTemplatesStore();
const servicesStore = useServicesStore();
const ui = useUiStore();

const search = ref('');
const statusFilter = ref('');
const panelOpen = ref(false);
const selectedTemplate = ref(null);
const assignedServiceIds = ref([]);
const originalAssignedServiceIds = ref([]);
const isLoadingAssignments = ref(false);
const isSavingAssignments = ref(false);
const serviceSearch = ref('');
const toggling = ref(null);

const deleteModalOpen = ref(false);
const templates = computed(() => store.items || []);
const meta = ref({ current_page: 1, last_page: 1, per_page: 15, total: 0 });
const page = ref(1);

const previewTemplate = ref(null);

const previewOpen = ref(false);

let timer = null;
let assignmentLoadToken = 0;

// ── Computed ──

const filteredTemplates = computed(() => {
    let list = store.items;
    if (statusFilter.value === 'active') list = list.filter(t => t.active);
    if (statusFilter.value === 'inactive') list = list.filter(t => !t.active);
    return list;
});

const panelFilteredServices = computed(() => {
    if (!serviceSearch.value) return servicesStore.items;
    const q = serviceSearch.value.toLowerCase();
    return servicesStore.items.filter(s =>
        s.name.toLowerCase().includes(q) ||
        (s.office?.name || '').toLowerCase().includes(q)
    );
});

// ── Watchers ──

watch(search, () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(load, 250);
});

watch(page, () => {
  load();
});

// ── Lifecycle ──

onMounted(() => {
  load();
  servicesStore.fetchServices();
});

// ── Actions ──

async function load() {
  const result = await store.fetchTemplates({ page: page.value, search: search.value || undefined });
  if (result?.meta) {
    meta.value = result.meta;
  }
}

function confirmDelete(template) {
    templateToDelete.value = template;
    deleteModalOpen.value = true;
}

function openPreview(template) {
    previewTemplate.value = template;
    previewOpen.value = true;
}

async function executeDelete() {
    if (!templateToDelete.value) return;
    try {
        await store.deleteTemplate(templateToDelete.value.id);
        ui.toastSuccess('Template deleted successfully');
    } catch (e) {
        console.error('Failed to delete template', e);
        ui.toastError('Failed to delete template');
    } finally {
        templateToDelete.value = null;
    }
}

const statusModalOpen = ref(false);
const statusModalItem = ref(null);
const statusModalValue = ref(false);
const statusSaving = ref(false);
const templateToDelete = ref(null);

function openStatusModal(template) {
    statusModalItem.value = template;
    statusModalValue.value = !!template.active;
    statusModalOpen.value = true;
}

async function saveStatus() {
    if (!statusModalItem.value) return;
    statusSaving.value = true;
    try {
        const template = statusModalItem.value;
        await api.patch(`/evaluation-templates/${template.id}`, {
            active: statusModalValue.value,
        });
        ui.toastSuccess(`Template ${statusModalValue.value ? 'activated' : 'deactivated'} successfully`);
        statusModalOpen.value = false;
        await load();
    } catch (e) {
        ui.toastError(apiErrorMessage(e, 'Failed to update status'));
    } finally {
        statusSaving.value = false;
    }
}

// ── Assign Panel ──

async function openAssignPanel(template) {
    const token = ++assignmentLoadToken;
    selectedTemplate.value = template;
    assignedServiceIds.value = [];
    originalAssignedServiceIds.value = [];
    serviceSearch.value = '';
    isLoadingAssignments.value = true;
    panelOpen.value = true;

    try {
        const [services, full] = await Promise.all([
            fetchAllManagedServices(),
            store.fetchTemplate(template.id),
        ]);

        if (token !== assignmentLoadToken) return;

        selectedTemplate.value = full;
        const idx = store.items.findIndex(t => t.id === template.id);
        if (idx !== -1) store.items[idx] = full;

        const templateId = Number(template.id);
        const currentIds = services
            .filter(service => Number(service.evaluation_template_id) === templateId)
            .map(service => service.id);

        assignedServiceIds.value = currentIds;
        originalAssignedServiceIds.value = [...currentIds];
    } catch (e) {
        console.error('Failed to load assignment data', e);
        ui.toastError(apiErrorMessage(e, 'Failed to load service assignments.'));
    } finally {
        if (token === assignmentLoadToken) {
            isLoadingAssignments.value = false;
        }
    }
}

function toggleServiceAssignment(serviceId) {
    const idx = assignedServiceIds.value.indexOf(serviceId);
    if (idx === -1) {
        assignedServiceIds.value.push(serviceId);
    } else {
        assignedServiceIds.value.splice(idx, 1);
    }
}

function selectAllServices() {
    assignedServiceIds.value = servicesStore.items.map(s => s.id);
}

function clearAllServices() {
    assignedServiceIds.value = [];
}

async function saveAssignments() {
    if (!selectedTemplate.value || isLoadingAssignments.value) return;

    isSavingAssignments.value = true;

    try {
        await api.patch(`/evaluation-templates/${selectedTemplate.value.id}/services`, {
            service_ids: [...new Set(assignedServiceIds.value)],
        });

        ui.toastSuccess('Service assignments updated successfully.');

        await load();
        closePanel();
    } catch (error) {
        console.error('Failed to update service assignments', error);
        ui.toastError('Failed to save assignments. Please try again.');
    } finally {
        isSavingAssignments.value = false;
    }
}

function closePanel() {
    assignmentLoadToken += 1;
    isLoadingAssignments.value = false;
    panelOpen.value = false;
    setTimeout(() => {
        selectedTemplate.value = null;
        assignedServiceIds.value = [];
        originalAssignedServiceIds.value = [];
        serviceSearch.value = '';
    }, 300);
}

async function fetchAllManagedServices() {
    const all = [];
    let page = 1;
    let lastPage = 1;

    do {
        const pageItems = await servicesStore.fetchServices({
            manage: 1,
            per_page: 100,
            page,
        });

        all.push(...pageItems);
        lastPage = servicesStore.pagination.last_page || 1;
        page += 1;
    } while (page <= lastPage);

    servicesStore.items = all;

    return all;
}
</script>
