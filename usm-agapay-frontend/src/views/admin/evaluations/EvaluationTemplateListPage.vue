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
          class="btn btn-primary transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
        >
          <Plus :size="16" aria-hidden="true" />
          New Template
        </router-link>
      </template>
    </AppPageHeader>

    <!-- Toolbar -->
    <div class="toolbar">
      <div class="relative min-w-[220px] flex-1">
        <Search
          :size="16"
          class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"
          aria-hidden="true"
        />
        <input
          v-model.trim="search"
          type="search"
          class="input pl-9"
          placeholder="Search templates..."
          aria-label="Search templates"
        >
      </div>

      <select v-model="statusFilter" class="select max-w-[180px]" aria-label="Filter by status">
        <option value="">All Templates</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>

      <button type="button" class="btn btn-ghost" :disabled="store.loading" @click="load">
        <RefreshCcw :size="15" aria-hidden="true" :class="store.loading ? 'animate-spin' : ''" />
        Refresh
      </button>
    </div>

    <!-- Error -->
    <div v-if="store.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ store.error }}</span>
    </div>

    <!-- Loading skeletons -->
    <div v-if="store.loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-busy="true" aria-live="polite">
      <SkeletonLoader v-for="n in 6" :key="`skel-${n}`" type="card" />
    </div>

    <!-- Template Cards Grid -->
    <div v-else-if="filteredTemplates.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <article
        v-for="template in filteredTemplates"
        :key="template.id"
        class="group rounded-xl border border-border bg-card overflow-hidden transition-all duration-200 hover:shadow-lg hover:border-primary/30 hover:-translate-y-0.5 flex flex-col"
      >
        <!-- Card Header -->
        <div class="p-5 pb-3 flex-1 flex flex-col">
          <div class="flex items-start justify-between gap-3 mb-3">
            <div class="min-w-0 flex-1">
              <h3 class="font-semibold text-foreground truncate text-base">{{ template.name }}</h3>
              <p class="mt-1 text-xs text-muted-foreground line-clamp-2">
                {{ template.description || 'No description provided' }}
              </p>
            </div>
            <span :class="['status-pill shrink-0', template.active ? 'status-pill-emerald' : 'status-pill-gray']">
              {{ template.active ? 'Active' : 'Inactive' }}
            </span>
          </div>

          <!-- Stats Row -->
          <div class="flex items-center gap-4 text-xs text-muted-foreground mt-auto pt-2">
            <div class="flex items-center gap-1.5">
              <ClipboardList :size="13" class="text-primary/70" />
              <span class="tabular-nums">{{ template.questions?.length ?? 0 }} questions</span>
            </div>
            <div class="flex items-center gap-1.5">
              <Layers :size="13" class="text-primary/70" />
              <span class="tabular-nums">{{ template.services_count ?? 0 }} services</span>
            </div>
          </div>
        </div>

        <!-- Card Actions -->
        <div class="flex items-center border-t border-border/60 divide-x divide-border/60">
          <button
            v-can="'evaluations.template.assign'"
            type="button"
            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2.5 text-xs font-medium text-muted-foreground hover:text-primary hover:bg-primary/5 transition-colors min-h-[44px]"
            @click="openAssignPanel(template)"
          >
            <Link2 :size="13" />
            Assign
          </button>
          <router-link
            v-can="'evaluations.template.edit'"
            :to="`/admin/evaluations/${template.id}/edit`"
            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2.5 text-xs font-medium text-muted-foreground hover:text-foreground hover:bg-muted/50 transition-colors min-h-[44px]"
          >
            <Pencil :size="13" />
            Edit
          </router-link>
          <button
            v-can.remove="'evaluations.template.delete'"
            type="button"
            class="flex-1 inline-flex items-center justify-center gap-1.5 py-2.5 text-xs font-medium text-red-400 hover:text-red-500 hover:bg-red-500/5 transition-colors min-h-[44px]"
            @click="confirmDelete(template)"
          >
            <Trash2 :size="13" />
            Delete
          </button>
        </div>
      </article>
    </div>

    <!-- Empty State -->
    <EmptyState
      v-else
      variant="editorial"
      title="No Templates Found"
      :description="search ? 'No templates match your search.' : 'You haven\'t created any evaluation templates yet.'"
      action-label="Create Template"
      @action="$router.push('/admin/evaluations/create')"
    >
      <template #icon><Star :size="22" /></template>
    </EmptyState>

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
                <span
                  :class="['status-pill shrink-0', service.active ? 'status-pill-emerald' : 'status-pill-gray']"
                >
                  {{ service.active ? 'Active' : 'Inactive' }}
                </span>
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

    <!-- Confirm Delete Modal -->
    <AppConfirmDialog
      v-model:open="deleteModalOpen"
      title="Delete Template"
      :description="`Are you sure you want to delete template &quot;${templateToDelete?.name}&quot;? This action cannot be undone.`"
      confirm-label="Delete"
      tone="destructive"
      @confirm="executeDelete"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import {
    AlertCircle,
    Check,
    ClipboardList,
    Layers,
    Link2,
    Pencil,
    Plus,
    RefreshCcw,
    Search,
    Star,
    Trash2,
    X,
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import AppConfirmDialog from '@/components/AppConfirmDialog.vue';
import { useEvaluationTemplatesStore } from '@/stores/evaluationTemplates';
import { useServicesStore } from '@/stores/services';
import { useUiStore } from '@/stores/ui';
import { apiErrorMessage } from '@/utils/format';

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

const deleteModalOpen = ref(false);
const templateToDelete = ref(null);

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

// ── Lifecycle ──

onMounted(() => {
    load();
});

// ── Actions ──

function load() {
    return store.fetchTemplates({
        search: search.value || undefined,
        per_page: 100,
    });
}

function confirmDelete(template) {
    templateToDelete.value = template;
    deleteModalOpen.value = true;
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

    const originalIds = originalAssignedServiceIds.value;
    const currentIds = [...new Set(assignedServiceIds.value)];

    const addedIds = currentIds.filter(id => !originalIds.includes(id));
    const removedIds = originalIds.filter(id => !currentIds.includes(id));

    try {
        const promises = [];

        for (const id of addedIds) {
            promises.push(servicesStore.updateService(id, { evaluation_template_id: selectedTemplate.value.id }));
        }

        for (const id of removedIds) {
            promises.push(servicesStore.updateService(id, { evaluation_template_id: null }));
        }

        await Promise.all(promises);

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
