<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('admin.services.kicker')"
      :title="t('admin.services.title')"
      :subtitle="t('admin.services.subtitle')"
    >
      <template #actions>
        <button
          v-can="'services.create'"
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

      <select v-if="availableOffices.length > 1" v-model="officeFilter" class="select max-w-[180px]" aria-label="Filter by office">
        <option value="">All Offices</option>
        <option v-for="off in availableOffices" :key="off.id" :value="off.id">
          {{ off.code || off.name }}
        </option>
      </select>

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

    <!-- Mobile card list (under md) -->
    <div class="md:hidden space-y-3">
      <div v-if="services.loading" class="space-y-3" aria-busy="true" aria-live="polite">
        <SkeletonLoader
          v-for="n in 4"
          :key="`service-mob-skel-${n}`"
          type="card"
        />
      </div>

      <article
        v-for="service in services.items"
        v-else
        :key="`service-mob-${service.id}`"
        class="rounded-lg border border-border bg-card p-4 space-y-3"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-foreground truncate">{{ service.name }}</p>
            <p class="mt-0.5 text-xs text-muted-foreground line-clamp-2">
              {{ service.description || t('common.noDescription') }}
            </p>
          </div>
          <span :class="['status-pill shrink-0', service.active ? 'status-pill-emerald' : 'status-pill-gray']">
            {{ service.active ? t('status.active') : t('status.inactive') }}
          </span>
        </div>

        <dl class="text-xs space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <dt class="text-muted-foreground">{{ t('admin.services.table.office') }}</dt>
            <dd class="text-right text-foreground truncate max-w-[60%]">
              {{ service.office?.name ?? officeName(service.office_id) }}
              <span v-if="service.office?.code" class="ml-1 text-muted-foreground">({{ service.office.code }})</span>
            </dd>
          </div>
          <div class="flex items-center justify-between gap-2">
            <dt class="text-muted-foreground">{{ t('admin.services.table.priority') }}</dt>
            <dd><StatusPill :value="service.priority_level" type="priority" /></dd>
          </div>
          <div class="flex items-center justify-between gap-2">
            <dt class="text-muted-foreground">{{ t('admin.services.table.arta') }}</dt>
            <dd><StatusPill :value="service.arta_classification" type="arta" /></dd>
          </div>
        </dl>

        <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-border/60">
          <button
            v-can="'services.edit'"
            type="button"
            class="btn btn-ghost min-h-[44px] flex-1 sm:flex-none"
            @click="openEdit(service)"
          >
            {{ t('common.edit') }}
          </button>
          <button
            v-can.remove="'services.delete'"
            type="button"
            class="btn btn-ghost min-h-[44px] flex-1 sm:flex-none text-red-600 hover:text-red-700"
            :disabled="services.saving"
            @click="confirmDelete(service)"
          >
            {{ t('common.delete') }}
          </button>
        </div>
      </article>

      <EmptyState
        v-if="!services.loading && !services.items.length"
        variant="editorial"
        :title="t('admin.services.empty.title')"
        :description="t('admin.services.empty.description')"
        :action-label="t('admin.services.newService')"
        @action="openCreate"
      >
        <template #icon><Wrench :size="22" /></template>
      </EmptyState>
    </div>

    <!-- Desktop table (md+) -->
    <div class="table-wrap hidden md:block">
      <table class="data-table">
        <thead>
          <tr>
            <th>{{ t('admin.services.table.service') }}</th>
            <th>{{ t('admin.services.table.office') }}</th>
            <th>{{ t('admin.services.table.priority') }}</th>
            <th>{{ t('admin.services.table.arta') }}</th>
            <th>{{ t('common.status') }}</th>
            <th class="text-right">{{ t('common.actions') }}</th>
          </tr>
        </thead>
        <tbody>
          <template v-if="services.loading">
            <tr>
              <td :colspan="6" class="p-0">
                <SkeletonLoader type="table-row" :lines="5" />
              </td>
            </tr>
          </template>

          <template v-else>
            <tr v-for="service in services.items" :key="service.id" class="row-hover">
              <td>
                <p class="font-semibold text-foreground">{{ service.name }}</p>
                <p class="mt-0.5 max-w-[26rem] truncate text-xs text-muted-foreground">
                  {{ service.description || t('common.noDescription') }}
                </p>
              </td>
              <td>
                <p class="font-medium text-foreground">{{ service.office?.name ?? officeName(service.office_id) }}</p>
                <p class="text-xs text-muted-foreground">{{ service.office?.code ?? '' }}</p>
              </td>
              <td><StatusPill :value="service.priority_level" type="priority" /></td>
              <td><StatusPill :value="service.arta_classification" type="arta" /></td>
              <td>
                <span :class="['status-pill', service.active ? 'status-pill-emerald' : 'status-pill-gray']">
                  {{ service.active ? t('status.active') : t('status.inactive') }}
                </span>
              </td>
              <td class="text-right">
                <TableActionMenu v-slot="{ close }">
                  <button v-can="'services.edit'" type="button" @click="openEdit(service); close()">{{ t('common.edit') }}</button>
                  <button
                    v-can.remove="'services.delete'"
                    type="button"
                    class="text-red-600"
                    :disabled="services.saving"
                    @click="confirmDelete(service); close()"
                  >
                    {{ t('common.delete') }}
                  </button>
                </TableActionMenu>
              </td>
            </tr>

            <tr v-if="!services.items.length">
              <td colspan="6">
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
        </tbody>
      </table>
    </div>

    <AnimatedTransition variant="scale">
      <div v-if="modalOpen" class="modal-backdrop" role="dialog" aria-modal="true">
        <form class="modal-panel" @submit.prevent="save">
          <div class="modal-header">
          <h2 class="modal-title">{{ form.id ? t('admin.services.editTitle') : t('admin.services.newTitle') }}</h2>
          <button type="button" class="rounded p-1 text-muted-foreground hover:bg-muted" :aria-label="t('common.close')" @click="closeModal">
            <X :size="18" aria-hidden="true" />
          </button>
        </div>

        <div class="modal-body space-y-4">
          <FeedbackInput
            :label="t('admin.services.form.office')"
            input-id="office-id"
            required
            :state="fieldErrors.office_id ? 'error' : 'idle'"
            :error="fieldErrors.office_id"
          >
            <template #default="{ inputId }">
              <select :id="inputId" v-model.number="form.office_id" class="select" required>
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
              <input :id="inputId" v-model.trim="form.name" type="text" class="input" required maxlength="255">
            </template>
          </FeedbackInput>

          <FeedbackInput
            :label="t('admin.services.form.description')"
            input-id="service-description"
            :hint="t('admin.services.form.descriptionHint')"
          >
            <template #default="{ inputId }">
              <textarea :id="inputId" v-model.trim="form.description" class="textarea" />
            </template>
          </FeedbackInput>

          <div class="two-col-grid">
            <FeedbackInput
              :label="t('admin.services.form.priority')"
              input-id="priority"
            >
              <template #default="{ inputId }">
                <select :id="inputId" v-model="form.priority_level" class="select">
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
                <select :id="inputId" v-model="form.arta_classification" class="select" required>
                  <option value="simple">{{ t('arta.simple') }}</option>
                  <option value="complex">{{ t('arta.complex') }}</option>
                  <option value="highly_technical">{{ t('arta.highly_technical') }}</option>
                </select>
              </template>
            </FeedbackInput>
          </div>





          <label class="flex items-center gap-2 text-sm font-medium text-muted-foreground">
            <input v-model="form.active" type="checkbox">
            {{ t('admin.services.form.activeAndVisible') }}
          </label>

          <div v-if="saveError" class="error-strip" role="alert">
            <AlertCircle :size="18" aria-hidden="true" />
            <span>{{ saveError }}</span>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" @click="closeModal">{{ t('common.cancel') }}</button>
          <button type="submit" class="btn btn-primary" :disabled="services.saving">
            <Loader2 v-if="services.saving" :size="14" class="animate-spin motion-reduce:animate-none" />
            {{ t('admin.services.form.submit') }}
          </button>
        </div>
        </form>
      </div>
    </AnimatedTransition>

    <!-- Delete confirmation modal -->
    <AnimatedTransition variant="scale">
      <div v-if="deleteModalOpen" class="modal-backdrop" role="dialog" aria-modal="true">
        <div class="modal-panel modal-panel--sm">
          <div class="modal-header">
            <h2 class="modal-title">{{ t('admin.services.deleteTitle', 'Delete Service') }}</h2>
            <button type="button" class="rounded p-1 text-muted-foreground hover:bg-muted" :aria-label="t('common.close')" @click="deleteModalOpen = false">
              <X :size="18" aria-hidden="true" />
            </button>
          </div>
          <div class="modal-body">
            <p class="text-sm text-muted-foreground">{{ t('admin.services.deleteConfirm', 'Are you sure you want to delete this service? This action cannot be undone.') }}</p>
            <p class="mt-2 font-medium text-foreground">{{ deletingItem?.name }}</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" @click="deleteModalOpen = false">{{ t('common.cancel') }}</button>
            <button type="button" class="btn btn-danger" :disabled="services.saving" @click="doDelete">
              <Loader2 v-if="services.saving" :size="14" class="animate-spin motion-reduce:animate-none" />
              {{ t('common.delete') }}
            </button>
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
    Loader2,
    Plus,
    RefreshCcw,
    Search,
    Wrench,
    X,
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import StatusPill from '@/components/StatusPill.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import { useAuthStore } from '@/stores/auth';
import { useOfficesStore } from '@/stores/offices';
import { useServicesStore } from '@/stores/services';

import { useI18n } from '@/composables/useI18n';
import { apiErrorMessage } from '@/utils/format';

const { t } = useI18n();
const auth = useAuthStore();
const offices = useOfficesStore();
const services = useServicesStore();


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
        if (form.id) {
            await services.updateService(form.id, payload());
        } else {
            await services.createService(payload());
        }

        closeModal();
        await loadServices();
    } catch (err) {
        saveError.value = apiErrorMessage(err, t('admin.services.errors.save'));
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
        deletingItem.value = null;
        await loadServices();
    } catch (err) {
        saveError.value = apiErrorMessage(err, t('admin.services.errors.delete', 'Failed to delete service.'));
    }
}
</script>
