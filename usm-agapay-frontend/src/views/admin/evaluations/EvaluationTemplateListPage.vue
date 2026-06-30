<template>
  <div class="app-page">
    <AppPageHeader
      kicker="Admin"
      title="Evaluation Templates"
      subtitle="Manage templates used for client evaluations"
    >
      <template #actions>
        <router-link
          to="/admin/evaluations/create"
          class="btn btn-primary transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
        >
          <Plus :size="16" aria-hidden="true" />
          New Template
        </router-link>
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
          v-model.trim="search"
          type="search"
          class="input pl-9"
          placeholder="Search templates..."
          aria-label="Search templates"
        >
      </div>

      <button type="button" class="btn btn-ghost" :disabled="store.loading" @click="load">
        <RefreshCcw :size="15" aria-hidden="true" :class="store.loading ? 'animate-spin' : ''" />
        Refresh
      </button>
    </div>

    <div v-if="store.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ store.error }}</span>
    </div>

    <!-- Desktop table (md+) -->
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Template Name</th>
            <th>Description</th>
            <th>Questions</th>
            <th>Assigned Services</th>
            <th>Status</th>
            <th class="text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <template v-if="store.loading">
            <tr>
              <td :colspan="6" class="p-0">
                <SkeletonLoader type="table-row" :lines="5" />
              </td>
            </tr>
          </template>

          <template v-else>
            <tr v-for="template in store.items" :key="template.id" class="row-hover">
              <td>
                <p class="font-semibold text-foreground">{{ template.name }}</p>
              </td>
              <td>
                <p class="max-w-[20rem] truncate text-xs text-muted-foreground">
                  {{ template.description || 'No description' }}
                </p>
              </td>
              <td class="tabular-nums text-muted-foreground">
                {{ template.questions?.length ?? 0 }}
              </td>
              <td>
                <button
                  type="button"
                  class="inline-flex items-center justify-center rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-medium text-primary hover:bg-primary/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                  @click="openServicesPanel(template)"
                >
                  {{ template.services_count ?? 0 }} assigned
                </button>
              </td>
              <td>
                <span :class="['status-pill', template.active ? 'status-pill-emerald' : 'status-pill-gray']">
                  {{ template.active ? 'Active' : 'Inactive' }}
                </span>
              </td>
              <td class="text-right">
                <div class="flex justify-end gap-2">
                  <router-link :to="`/admin/evaluations/${template.id}/assign-services`" class="btn btn-ghost">Assign</router-link>
                  <router-link :to="`/admin/evaluations/${template.id}/edit`" class="btn btn-ghost">Edit</router-link>
                  <button type="button" class="btn btn-ghost text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10" @click="confirmDelete(template)">
                    Delete
                  </button>
                </div>
              </td>
            </tr>

            <tr v-if="!store.items.length">
              <td colspan="6">
                <EmptyState
                  variant="editorial"
                  title="No Templates Found"
                  description="You haven't created any evaluation templates yet."
                  action-label="Create Template"
                  @action="$router.push('/admin/evaluations/create')"
                >
                  <template #icon><Star :size="22" /></template>
                </EmptyState>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
    <!-- Slide-over for assigned services -->
    <AnimatedTransition variant="slide-left">
      <div v-if="panelOpen" class="modal-backdrop justify-end items-stretch p-0" role="dialog" aria-modal="true" @click.self="closePanel">
        <div class="bg-card w-full max-w-md h-full flex flex-col shadow-2xl border-l border-border">
          <div class="px-6 py-4 border-b border-border flex items-center justify-between">
            <div>
              <h2 class="text-lg font-semibold text-foreground">Assigned Services</h2>
              <p class="text-sm text-muted-foreground">{{ selectedTemplate?.name }}</p>
            </div>
            <button type="button" class="rounded p-1 text-muted-foreground hover:bg-muted" @click="closePanel">
              <X :size="18" aria-hidden="true" />
            </button>
          </div>
          
          <div class="flex-1 overflow-y-auto p-6">
            <ul v-if="selectedTemplate?.services?.length" class="space-y-3">
              <li v-for="service in selectedTemplate.services" :key="service.id" class="p-3 rounded-md border border-border bg-muted/30">
                <p class="font-medium text-sm text-foreground">{{ service.name }}</p>
                <div class="flex items-center gap-2 mt-1 text-xs">
                  <span :class="['status-pill', service.active ? 'status-pill-emerald' : 'status-pill-gray']">
                    {{ service.active ? 'Active' : 'Inactive' }}
                  </span>
                </div>
              </li>
            </ul>
            <EmptyState
              v-else
              variant="editorial"
              title="No services assigned"
              description="This template is not used by any services yet."
              action-label="Assign Services"
              @action="$router.push(`/admin/evaluations/${selectedTemplate?.id}/assign-services`)"
            />
          </div>
        </div>
      </div>
    </AnimatedTransition>
  </div>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue';
import {
    AlertCircle,
    Plus,
    RefreshCcw,
    Search,
    Star,
    X,
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { useEvaluationTemplatesStore } from '@/stores/evaluationTemplates';

const store = useEvaluationTemplatesStore();
const search = ref('');
const panelOpen = ref(false);
const selectedTemplate = ref(null);

let timer = null;

watch(search, () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(load, 250);
});

onMounted(() => {
    load();
});

function load() {
    return store.fetchTemplates({
        q: search.value || undefined,
        per_page: 100,
    });
}

async function confirmDelete(template) {
    if (!confirm(`Are you sure you want to delete template "${template.name}"?`)) return;
    await store.deleteTemplate(template.id);
}

function openServicesPanel(template) {
    selectedTemplate.value = template;
    panelOpen.value = true;
    
    // We should ensure services are loaded on the template. If not, we might need to fetch them.
    // The backend find() endpoint includes services. We can fetch it if services aren't present.
    if (!template.services) {
        store.fetchTemplate(template.id).then(full => {
            selectedTemplate.value = full;
            // Also update the item in the list
            const idx = store.items.findIndex(t => t.id === template.id);
            if (idx !== -1) {
                store.items[idx] = full;
            }
        });
    }
}

function closePanel() {
    panelOpen.value = false;
    setTimeout(() => { selectedTemplate.value = null; }, 300);
}
</script>
