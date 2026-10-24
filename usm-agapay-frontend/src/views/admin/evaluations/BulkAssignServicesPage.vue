<template>
  <div class="p-3.5 sm:p-6 max-w-[1000px] mx-auto">
    <AppPageHeader
      :title="t('admin.evaluations.services.bulkAssignTitle')"
      :subtitle="t('admin.evaluations.services.bulkAssignSubtitle')"
      show-back
    >
      <template #actions>
        <button type="button" @click="$router.push('/admin/evaluations')" class="px-2.5 sm:px-3 py-1.5 sm:py-2 border border-border rounded-lg text-xs sm:text-sm text-muted-foreground hover:bg-muted transition-colors">
          Cancel
        </button>
        <button type="button" @click="handleSave" :disabled="loading || saving" class="px-3 sm:px-4 py-1.5 sm:py-2 bg-primary text-white rounded-lg text-xs sm:text-sm font-medium hover:bg-emerald-700 transition-colors flex items-center gap-2">
          <Loader2 v-if="saving" :size="16" class="animate-spin" />
          {{ saving ? 'Saving...' : 'Save Assignments' }}
        </button>
      </template>
    </AppPageHeader>

    <div v-if="errorMessage" class="error-strip mb-6" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ errorMessage }}</span>
    </div>

    <div v-if="loading" class="py-12 flex justify-center">
      <Loader2 class="animate-spin text-muted-foreground" :size="24" />
    </div>

    <div v-else-if="template" class="bg-card border border-border rounded-xl shadow-sm overflow-hidden flex flex-col md:flex-row h-auto md:h-[600px] min-h-[450px]">
      
      <!-- Available Services -->
      <div class="flex-1 border-b md:border-b-0 md:border-r border-border flex flex-col">
        <div class="p-4 border-b border-border bg-muted/20">
          <h3 class="font-semibold text-foreground mb-1">Available Services</h3>
          <p class="text-xs text-muted-foreground mb-3">Services in this office without this template.</p>
          <div class="relative">
            <Search :size="14" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-muted-foreground" />
            <input v-model="searchAvailable" placeholder="Search available..." class="w-full pl-8 pr-3 py-1.5 text-sm border border-border rounded-md focus:outline-none focus:ring-1 focus:ring-primary/50" />
          </div>
        </div>
        <div class="flex-1 overflow-y-auto p-2">
          <button
            v-for="service in filteredAvailable"
            :key="service.id"
            @click="assignService(service)"
            class="w-full text-left p-3 rounded-lg hover:bg-muted group flex items-center justify-between transition-colors"
          >
            <div>
              <div class="text-sm font-medium text-foreground group-hover:text-primary transition-colors">{{ service.name }}</div>
              <div v-if="service.evaluation_template_id && service.evaluation_template_id !== template.id" class="text-xs text-yellow-600 dark:text-yellow-500 mt-0.5">
                Currently assigned to another template
              </div>
            </div>
            <ArrowRight :size="16" class="text-muted-foreground opacity-0 group-hover:opacity-100 group-hover:text-primary transition-all -translate-x-2 group-hover:translate-x-0" />
          </button>
          
          <div v-if="filteredAvailable.length === 0" class="text-center py-8 text-muted-foreground text-sm">
            No available services found.
          </div>
        </div>
      </div>

      <!-- Assigned Services -->
      <div class="flex-1 flex flex-col bg-emerald-50/30 dark:bg-emerald-900/10">
        <div class="p-4 border-b border-border bg-emerald-100/50 dark:bg-emerald-900/30">
          <h3 class="font-semibold text-emerald-900 dark:text-emerald-100 mb-1">Assigned Services</h3>
          <p class="text-xs text-emerald-700/70 dark:text-emerald-300/70 mb-3">Services that will use this template.</p>
          <div class="relative">
            <Search :size="14" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-emerald-600/50 dark:text-emerald-400/50" />
            <input v-model="searchAssigned" placeholder="Search assigned..." class="w-full pl-8 pr-3 py-1.5 text-sm border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-black/20 rounded-md focus:outline-none focus:ring-1 focus:ring-emerald-500/50 text-emerald-900 dark:text-emerald-100 placeholder:text-emerald-600/40 dark:placeholder:text-emerald-400/40" />
          </div>
        </div>
        <div class="flex-1 overflow-y-auto p-2">
          <button
            v-for="service in filteredAssigned"
            :key="service.id"
            @click="unassignService(service)"
            class="w-full text-left p-3 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 group flex items-center justify-between transition-colors"
          >
            <ArrowLeft :size="16" class="text-red-400 opacity-0 group-hover:opacity-100 transition-all translate-x-2 group-hover:translate-x-0" />
            <div class="text-right">
              <div class="text-sm font-medium text-emerald-900 dark:text-emerald-100 group-hover:text-red-700 dark:group-hover:text-red-400 transition-colors">{{ service.name }}</div>
            </div>
          </button>
          
          <div v-if="filteredAssigned.length === 0" class="text-center py-8 text-emerald-700/60 dark:text-emerald-300/60 text-sm">
            No services assigned yet.
          </div>
        </div>
      </div>
      
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Loader2, AlertCircle, Search, ArrowRight, ArrowLeft } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { useEvaluationTemplatesStore } from '@/stores/evaluationTemplates';
import { useServicesStore } from '@/stores/services';
import { useUiStore } from '@/stores/ui';
import { apiErrorMessage } from '@/utils/format';

const route = useRoute();
const router = useRouter();
const templatesStore = useEvaluationTemplatesStore();
const servicesStore = useServicesStore();
const ui = useUiStore();

const templateId = computed(() => route.params.id);
const template = ref(null);
const allServices = ref([]);
const assignedServiceIds = ref(new Set());
const initialAssignedServiceIds = ref(new Set());

const loading = ref(false);
const saving = ref(false);
const errorMessage = ref(null);

const searchAvailable = ref('');
const searchAssigned = ref('');

onMounted(async () => {
    loading.value = true;
    try {
        const [loadedTemplate, services] = await Promise.all([
            templatesStore.fetchTemplate(templateId.value),
            fetchAllManagedServices(),
        ]);

        template.value = loadedTemplate;
        allServices.value = template.value.office_id
            ? services.filter(s => s.office_id === template.value.office_id)
            : services;

        const currentIds = allServices.value
            .filter(service => Number(service.evaluation_template_id) === Number(templateId.value))
            .map(service => service.id);

        assignedServiceIds.value = new Set(currentIds);
        initialAssignedServiceIds.value = new Set(currentIds);
    } catch (err) {
        errorMessage.value = 'Failed to load data.';
    } finally {
        loading.value = false;
    }
});

const availableServicesList = computed(() => {
    return allServices.value.filter(s => !assignedServiceIds.value.has(s.id));
});

const assignedServicesList = computed(() => {
    return allServices.value.filter(s => assignedServiceIds.value.has(s.id));
});

const filteredAvailable = computed(() => {
    if (!searchAvailable.value) return availableServicesList.value;
    const s = searchAvailable.value.toLowerCase();
    return availableServicesList.value.filter(service => service.name.toLowerCase().includes(s));
});

const filteredAssigned = computed(() => {
    if (!searchAssigned.value) return assignedServicesList.value;
    const s = searchAssigned.value.toLowerCase();
    return assignedServicesList.value.filter(service => service.name.toLowerCase().includes(s));
});

const assignService = (service) => {
    assignedServiceIds.value.add(service.id);
};

const unassignService = (service) => {
    assignedServiceIds.value.delete(service.id);
};

const handleSave = async () => {
    errorMessage.value = null;
    saving.value = true;
    try {
        const initiallyAssigned = initialAssignedServiceIds.value;

        const toAssign = Array.from(assignedServiceIds.value).filter(id => !initiallyAssigned.has(id));
        const toUnassign = Array.from(initiallyAssigned).filter(id => !assignedServiceIds.value.has(id));

        const promises = [];
        
        toAssign.forEach(id => {
            promises.push(servicesStore.updateService(id, { evaluation_template_id: templateId.value }));
        });
        
        toUnassign.forEach(id => {
            promises.push(servicesStore.updateService(id, { evaluation_template_id: null }));
        });

        await Promise.all(promises);
        
        ui.toastSuccess("Services assigned successfully");
        router.push('/admin/evaluations');
    } catch (err) {
        const msg = apiErrorMessage(err, 'Failed to save assignments.');
        errorMessage.value = msg;
        ui.toastError(msg);
    } finally {
        saving.value = false;
    }
};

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
