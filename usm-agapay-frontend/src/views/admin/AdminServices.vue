<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('admin.services.kicker')"
      :title="t('admin.services.title')"
      :subtitle="t('admin.services.subtitle')"
    >
      <template #actions>
        <button
          v-can="'office.services.create'"
          type="button"
          class="btn btn-primary transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          @click="openCreate"
        >
          <Plus :size="16" aria-hidden="true" />
          {{ t('admin.services.newService') }}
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
          v-model.trim="search"
          type="search"
          class="input pl-9"
          :placeholder="t('admin.services.searchPlaceholder')"
          :aria-label="t('admin.services.searchAria')"
        >
      </div>

      <SearchableSelect
        v-if="availableOffices.length > 1"
        v-model="officeFilter"
        :options="officeOptions"
        option-value="id"
        option-label="label"
        placeholder="All Offices"
        clearable
        searchable
        :search-threshold="8"
        :search-placeholder="t('admin.services.searchOfficePlaceholder', 'Search offices...')"
        :aria-label="t('admin.services.filterOfficeAria', 'Filter by office')"
        class="w-full max-w-[180px]"
      />

      <select v-model="activeFilter" class="select max-w-[180px]" :aria-label="t('admin.services.filterAria')">
        <option value="">{{ t('admin.services.allServices') }}</option>
        <option value="1">{{ t('status.active') }}</option>
        <option value="0">{{ t('status.inactive') }}</option>
      </select>

      <button type="button" class="btn btn-ghost" :disabled="services.loading" @click="loadServices">
        <RefreshCcw :size="15" aria-hidden="true" :class="services.loading ? 'animate-spin' : ''" />
        {{ t('common.refresh') }}
      </button>
    </div>

    <div v-if="services.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ services.error }}</span>
    </div>

    <!-- Responsive Data Table -->
    <div class="overflow-hidden rounded-lg border border-border bg-card">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-border bg-muted/30">
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t('admin.services.table.service') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell">{{ t('admin.services.table.office') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground md:table-cell">{{ t('admin.services.table.priority') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">{{ t('admin.services.table.arta') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">{{ t('common.status') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground xl:table-cell">{{ t('common.dateCreated') }}</th>
            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t('common.actions') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <template v-if="services.loading">
            <tr>
              <td :colspan="7" class="p-0">
                <SkeletonLoader type="table-row" :lines="5" />
              </td>
            </tr>
          </template>
          <template v-else-if="services.items.length === 0">
            <tr>
              <td :colspan="7">
                <EmptyState
                  variant="editorial"
                  :title="t('admin.services.empty.title')"
                  :description="t('admin.services.empty.description')"
                  :action-label="t('admin.services.newService')"
                  @action="openCreate"
                >
                  <template #icon><Wrench :size="22" /></template>
                </EmptyState>
              </td>
            </tr>
          </template>
          <template v-else>
            <tr v-for="service in services.items" :key="service.id" class="transition-colors hover:bg-muted/20">
              <td class="px-4 py-3">
                <p class="font-medium text-foreground">{{ service.name }}</p>
                <p class="max-w-[26rem] truncate text-xs text-muted-foreground">{{ service.description || t('common.noDescription') }}</p>
                <!-- Mobile details -->
                <div class="mt-1 flex flex-wrap gap-1.5 sm:hidden">
                  <span class="rounded bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">{{ service.office?.name ?? officeName(service.office_id) }}</span>
                  <span :class="['rounded px-1.5 py-0.5 text-[10px] font-medium', service.active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-500/20 dark:text-gray-400']">
                    {{ service.active ? t('status.active') : t('status.inactive') }}
                  </span>
                </div>
              </td>
              <td class="hidden px-4 py-3 sm:table-cell">
                <p class="font-medium text-foreground">{{ service.office?.name ?? officeName(service.office_id) }}</p>
                <p class="text-xs text-muted-foreground">{{ service.office?.code ?? '' }}</p>
              </td>
              <td class="hidden px-4 py-3 md:table-cell"><StatusPill :value="service.priority_level" type="priority" /></td>
              <td class="hidden px-4 py-3 lg:table-cell"><StatusPill :value="service.arta_classification" type="arta" /></td>
              <td class="hidden px-4 py-3 lg:table-cell">
                <span :class="['inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium', service.active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-500/20 dark:text-gray-400']">
                  {{ service.active ? t('status.active') : t('status.inactive') }}
                </span>
              </td>
              <td class="hidden px-4 py-3 xl:table-cell text-muted-foreground whitespace-nowrap">
                {{ formatDate(service.created_at) }}
              </td>
              <td class="px-4 py-3 text-right">
                <TableActionMenu v-slot="{ close }">
                  <button v-can="'office.services.edit'" type="button" @click="openEdit(service); close()">
                    <Pencil :size="14" />
                    {{ t('common.edit') }}
                  </button>
                  <button
                    v-can.remove="'office.services.delete'"
                    type="button"
                    class="text-danger"
                    :disabled="services.saving"
                    @click="confirmDelete(service); close()"
                  >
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
      <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="closeModal" role="dialog" aria-modal="true">
        <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
          <header class="flex items-center justify-between border-b border-border px-5 py-4">
            <div>
              <h2 class="text-lg font-semibold text-foreground">{{ form.id ? t('admin.services.editTitle') : t('admin.services.newTitle') }}</h2>
            </div>
            <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" :aria-label="t('common.close')" @click="closeModal">
              <X :size="18" aria-hidden="true" />
            </button>
          </header>

          <form class="flex min-h-0 flex-1 flex-col overflow-y-auto" @submit.prevent="save">
            <main class="space-y-4 px-5 py-4">
              <FeedbackInput
                :label="t('admin.services.form.office')"
                input-id="office-id"
                required
                :state="fieldErrors.office_id ? 'error' : 'idle'"
                :error="fieldErrors.office_id"
              >
                <template #default="{ inputId }">
                  <select :id="inputId" v-model.number="form.office_id" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring" required>
                    <option value="">{{ t('admin.services.form.selectOffice') }}</option>
                    <option v-for="office in availableOffices" :key="office.id" :value="office.id">
                      {{ office.name }}
                    </option>
                  </select>
                </template>
              </FeedbackInput>

              <FeedbackInput
                :label="t('admin.services.form.name')"
                input-id="service-name"
                required
                :state="fieldErrors.name ? 'error' : 'idle'"
                :error="fieldErrors.name"
              >
                <template #default="{ inputId }">
                  <input :id="inputId" v-model.trim="form.name" type="text" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring" required maxlength="255">
                </template>
              </FeedbackInput>

              <FeedbackInput
                :label="t('admin.services.form.description')"
                input-id="service-description"
                :hint="t('admin.services.form.descriptionHint')"
              >
                <template #default="{ inputId }">
                  <textarea :id="inputId" v-model.trim="form.description" rows="3" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none resize-none focus-visible:ring-1 focus-visible:ring-ring" />
                </template>
              </FeedbackInput>

              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <FeedbackInput
                  :label="t('admin.services.form.priority')"
                  input-id="priority"
                >
                  <template #default="{ inputId }">
                    <select :id="inputId" v-model="form.priority_level" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring">
                      <option value="low">{{ t('priority.low') }}</option>
                      <option value="medium">{{ t('priority.medium') }}</option>
                      <option value="high">{{ t('priority.high') }}</option>
                      <option value="critical">{{ t('priority.critical') }}</option>
                    </select>
                  </template>
                </FeedbackInput>

                <FeedbackInput
                  :label="t('admin.services.form.arta')"
                  input-id="arta"
                  required
                >
                  <template #default="{ inputId }">
                    <select :id="inputId" v-model="form.arta_classification" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring" required>
                      <option value="simple">{{ t('arta.simple') }}</option>
                      <option value="complex">{{ t('arta.complex') }}</option>
                      <option value="highly_technical">{{ t('arta.highly_technical') }}</option>
                    </select>
                  </template>
                </FeedbackInput>
              </div>

              <div class="flex items-center gap-3 rounded-lg border border-border bg-muted/20 px-4 py-3">
                <label for="service-active" class="flex-1 text-sm font-medium text-foreground">{{ t('admin.services.form.activeAndVisible') }}</label>
                <button
                  id="service-active"
                  type="button"
                  role="switch"
                  :aria-checked="form.active"
                  class="relative h-6 w-11 rounded-full transition-colors"
                  :class="form.active ? 'bg-primary' : 'bg-slate-300 dark:bg-slate-700'"
                  @click="form.active = !form.active"
                >
                  <span
                    class="block h-5 w-5 rounded-full bg-white shadow-sm transition-transform"
                    :class="form.active ? 'translate-x-[22px]' : 'translate-x-[2px]'"
                  />
                </button>
              </div>

              <div v-if="saveError" class="flex items-center gap-2 rounded-md bg-destructive/10 p-3 text-sm text-destructive" role="alert">
                <AlertCircle :size="18" aria-hidden="true" />
                <span>{{ saveError }}</span>
              </div>
            </main>

            <footer class="flex items-center justify-end gap-2 border-t border-border px-5 py-4">
              <button type="button" class="rounded-md border border-input px-4 py-2 text-sm font-medium hover:bg-accent" @click="closeModal">
                {{ t('common.cancel') }}
              </button>
              <button type="submit" class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50" :disabled="services.saving">
                <Loader2 v-if="services.saving" :size="14" class="animate-spin motion-reduce:animate-none" />
                {{ t('admin.services.form.submit') }}
              </button>
            </footer>
          </form>
        </div>
      </div>
    </AnimatedTransition>

    <!-- Delete confirmation modal -->
    <AppConfirmDialog
      v-model:open="deleteModalOpen"
      :title="t('admin.services.deleteTitle', 'Delete Service')"
      :confirm-label="t('common.delete')"
      :cancel-label="t('common.cancel')"
      tone="destructive"
      @confirm="doDelete"
      @cancel="deleteModalOpen = false"
    >
      <template #description>
        Are you sure you want to delete <strong class="text-foreground">{{ deletingItem?.name }}</strong>? This action cannot be undone.
      </template>
    </AppConfirmDialog>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import {
    AlertCircle,
    Loader2,
    Plus,
    RefreshCcw,
    Search,
    Wrench,
    X,
    Pencil,
    Trash2,
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import StatusPill from '@/components/StatusPill.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import AppConfirmDialog from '@/components/AppConfirmDialog.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { useAuthStore } from '@/stores/auth';
import { useOfficesStore } from '@/stores/offices';
import { useServicesStore } from '@/stores/services';
import { useUiStore } from '@/stores/ui';

import { useI18n } from '@/composables/useI18n';
import { apiErrorMessage, formatDate } from '@/utils/format';

const { t } = useI18n();
const auth = useAuthStore();
const offices = useOfficesStore();
const services = useServicesStore();
const ui = useUiStore();


const search = ref('');
const activeFilter = ref('');
const officeFilter = ref('');
const modalOpen = ref(false);
const saveError = ref(null);
const togglingId = ref(null);
const deleteModalOpen = ref(false);
const deletingItem = ref(null);
const fieldErrors = reactive({});

const form = reactive({
    id: null,
    office_id: '',
    name: '',
    description: '',
    arta_classification: 'simple',
    priority_level: 'medium',
    required_documents_text: '',

    active: true,
});

let timer = null;

const availableOffices = computed(() => {
    if (auth.isSystemAdmin) return offices.items;
    return auth.user?.offices?.length ? auth.user.offices : offices.items;
});

const officeOptions = computed(() =>
    availableOffices.value.map((office) => ({ id: office.id, label: office.code || office.name })),
);



watch([search, activeFilter, officeFilter], () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(loadServices, 250);
});

onMounted(async () => {
    await Promise.allSettled([
        offices.fetchOffices(),

        loadServices(),
    ]);
});

function loadServices() {
    return services.fetchServices({
        manage: 1,
        q: search.value || undefined,
        active: activeFilter.value || undefined,
        office_id: officeFilter.value || undefined,
        per_page: 100,
    });
}

function officeName(id) {
    return offices.findById(id)?.name ?? '—';
}

function openCreate() {
    Object.assign(form, {
        id: null,
        office_id: availableOffices.value[0]?.id ?? '',
        name: '',
        description: '',
        arta_classification: 'simple',
        priority_level: 'medium',


        active: true,
    });
    clearErrors();
    modalOpen.value = true;
}

function openEdit(service) {
    Object.assign(form, {
        id: service.id,
        office_id: service.office_id,
        name: service.name,
        description: service.description ?? '',
        arta_classification: service.arta_classification,
        priority_level: service.priority_level,


        active: service.active,
    });
    clearErrors();
    modalOpen.value = true;
}

function closeModal() {
    modalOpen.value = false;
}

function clearErrors() {
    saveError.value = null;
    Object.keys(fieldErrors).forEach((key) => delete fieldErrors[key]);
}

function payload() {
    return {
        office_id: Number(form.office_id),
        name: form.name,
        description: form.description || null,
        arta_classification: form.arta_classification,
        priority_level: form.priority_level,


        active: form.active,
    };
}

async function save() {
    clearErrors();

    try {
        const isUpdate = !!form.id;
        if (isUpdate) {
            await services.updateService(form.id, payload());
        } else {
            await services.createService(payload());
        }

        closeModal();
        ui.toastSuccess(t(isUpdate ? 'admin.services.toast.updated' : 'admin.services.toast.created', isUpdate ? 'Service updated successfully' : 'Service created successfully'));
        await loadServices();
    } catch (err) {
        saveError.value = apiErrorMessage(err, t('admin.services.errors.save'));
        ui.toastError(saveError.value);
        Object.entries(err.response?.data?.errors ?? {}).forEach(([field, messages]) => {
            fieldErrors[field] = Array.isArray(messages) ? messages[0] : String(messages);
        });
    }
}

function confirmDelete(service) {
    deletingItem.value = service;
    deleteModalOpen.value = true;
}

async function doDelete() {
    if (!deletingItem.value) return;
    try {
        await services.deleteService(deletingItem.value.id);
        deleteModalOpen.value = false;
        ui.toastSuccess(t('admin.services.toast.deleted', 'Service deleted successfully'));
        deletingItem.value = null;
        await loadServices();
    } catch (err) {
        const errMessage = apiErrorMessage(err, t('admin.services.errors.delete', 'Failed to delete service.'));
        saveError.value = errMessage;
        ui.toastError(errMessage);
    }
}
</script>
