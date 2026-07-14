<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('admin.offices.kicker')"
      :title="t('admin.offices.title')"
      :subtitle="t('admin.offices.subtitle')"
    >
      <template #actions>
        <button
          v-can="'offices.edit'"
          type="button"
          class="btn btn-primary transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          @click="openCreate"
        >
          <Plus :size="16" aria-hidden="true" />
          {{ t('admin.offices.newOffice') }}
        </button>
      </template>
    </AppPageHeader>

    <div class="toolbar">
      <div class="relative min-w-[220px] flex-1">
        <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
        <input v-model.trim="search" type="search" class="input pl-9" :placeholder="t('admin.offices.searchPlaceholder')">
      </div>
      <button type="button" class="btn btn-ghost" :disabled="offices.loading" @click="load">
        <RefreshCcw :size="15" aria-hidden="true" :class="offices.loading ? 'animate-spin' : ''" />
        {{ t('common.refresh') }}
      </button>
    </div>

    <div v-if="offices.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ offices.error }}</span>
    </div>

    <!-- Mobile card list (under md) -->
    <div class="md:hidden space-y-3">
      <div v-if="offices.loading" class="space-y-3" aria-busy="true" aria-live="polite">
        <SkeletonLoader
          v-for="n in 4"
          :key="`office-mob-skel-${n}`"
          type="card"
        />
      </div>

      <article
        v-for="office in filteredOffices"
        v-else
        :key="`office-mob-${office.id}`"
        class="rounded-lg border border-border bg-card p-4 space-y-3"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-foreground truncate">{{ office.name }}</p>
            <p class="mt-0.5 text-xs text-muted-foreground line-clamp-2">{{ office.description || t('common.noDescription') }}</p>
          </div>
          <span :class="['status-pill shrink-0', office.active ? 'status-pill-emerald' : 'status-pill-gray']">
            {{ office.active ? t('status.active') : t('status.inactive') }}
          </span>
        </div>

        <dl class="grid grid-cols-3 gap-2 text-xs">
          <div>
            <dt class="text-muted-foreground">{{ t('admin.offices.table.code') }}</dt>
            <dd class="mt-0.5 font-mono tabular-nums text-foreground">{{ office.code }}</dd>
          </div>
          <div>
            <dt class="text-muted-foreground">{{ t('admin.offices.table.services') }}</dt>
            <dd class="mt-0.5 tabular-nums text-foreground">{{ office.services_count ?? '—' }}</dd>
          </div>
          <div>
            <dt class="text-muted-foreground">{{ t('admin.offices.table.staff') }}</dt>
            <dd class="mt-0.5 tabular-nums text-foreground">{{ office.staff_count ?? '—' }}</dd>
          </div>
        </dl>

        <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-border/60">
          <button
            v-can="'offices.edit'"
            type="button"
            class="btn btn-ghost min-h-[44px] flex-1 sm:flex-none"
            @click="openEdit(office)"
          >
            {{ t('common.edit') }}
          </button>
          <button
            v-can.remove="'offices.delete'"
            type="button"
            class="btn btn-ghost min-h-[44px] flex-1 sm:flex-none text-red-600 hover:text-red-700"
            @click="confirmDelete(office)"
          >
            {{ t('common.delete') }}
          </button>
        </div>
      </article>

      <EmptyState
        v-if="!offices.loading && !filteredOffices.length"
        variant="editorial"
        :title="t('admin.offices.empty.title')"
        :description="t('admin.offices.empty.description')"
        :action-label="t('admin.offices.newOffice')"
        @action="openCreate"
      >
        <template #icon><Building2 :size="22" /></template>
      </EmptyState>
    </div>

    <!-- Desktop table (md+) -->
    <div class="table-wrap hidden md:block">
      <table class="data-table">
        <thead>
          <tr>
            <th>{{ t('admin.offices.table.office') }}</th>
            <th>{{ t('admin.offices.table.code') }}</th>
            <th>{{ t('common.status') }}</th>
            <th>{{ t('admin.offices.table.services') }}</th>
            <th>{{ t('admin.offices.table.staff') }}</th>
            <th>{{ t('admin.offices.table.score') }}</th>
            <th class="text-right">{{ t('common.actions') }}</th>
          </tr>
        </thead>
        <tbody>
          <template v-if="offices.loading">
            <tr>
              <td :colspan="7" class="p-0">
                <SkeletonLoader type="table-row" :lines="5" />
              </td>
            </tr>
          </template>
          <template v-else>
            <tr v-for="office in filteredOffices" :key="office.id" class="row-hover">
              <td>
                <p class="font-semibold text-foreground">{{ office.name }}</p>
                <p class="max-w-[26rem] truncate text-xs text-muted-foreground">{{ office.description || t('common.noDescription') }}</p>
              </td>
              <td class="font-mono text-xs tabular-nums">{{ office.code }}</td>
              <td>
                <span :class="['status-pill', office.active ? 'status-pill-emerald' : 'status-pill-gray']">
                  {{ office.active ? t('status.active') : t('status.inactive') }}
                </span>
              </td>
              <td class="tabular-nums">{{ office.services_count ?? '—' }}</td>
              <td class="tabular-nums">{{ office.staff_count ?? '—' }}</td>
              <td class="tabular-nums">{{ office.performance_score ?? '—' }}</td>
              <td class="text-right">
                <TableActionMenu v-slot="{ close }">
                  <button v-can="'offices.edit'" type="button" @click="openEdit(office); close()">{{ t('common.edit') }}</button>
                  <button v-can.remove="'offices.delete'" type="button" class="text-red-600" @click="confirmDelete(office); close()">
                    {{ t('common.delete') }}
                  </button>
                </TableActionMenu>
              </td>
            </tr>
            <tr v-if="!filteredOffices.length">
              <td colspan="7">
                <EmptyState
                  variant="editorial"
                  :title="t('admin.offices.empty.title')"
                  :description="t('admin.offices.empty.description')"
                  :action-label="t('admin.offices.newOffice')"
                  @action="openCreate"
                >
                  <template #icon><Building2 :size="22" /></template>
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
          <h2 class="modal-title">{{ form.id ? t('admin.offices.editTitle') : t('admin.offices.newTitle') }}</h2>
          <button type="button" class="rounded p-1 text-muted-foreground hover:bg-muted" :aria-label="t('common.close')" @click="modalOpen = false">
            <X :size="18" aria-hidden="true" />
          </button>
        </div>
        <div class="modal-body space-y-4">
          <FeedbackInput
            :label="t('admin.offices.form.name')"
            input-id="office-name"
            required
            :state="(submitAttempted && !form.name) ? 'error' : 'idle'"
            :error="(submitAttempted && !form.name) ? t('admin.offices.form.nameError') : ''"
          >
            <template #default="{ inputId }">
              <input :id="inputId" v-model.trim="form.name" type="text" class="input" required>
            </template>
          </FeedbackInput>

          <FeedbackInput
            :label="t('admin.offices.form.code')"
            input-id="office-code"
            required
            :hint="t('admin.offices.form.codeHint')"
            :state="(submitAttempted && !form.code) ? 'error' : 'idle'"
            :error="(submitAttempted && !form.code) ? t('admin.offices.form.codeError') : ''"
          >
            <template #default="{ inputId }">
              <input :id="inputId" v-model.trim="form.code" type="text" class="input" required>
            </template>
          </FeedbackInput>

          <FeedbackInput
            :label="t('admin.offices.form.description')"
            input-id="office-description"
            :hint="t('admin.offices.form.descriptionHint')"
          >
            <template #default="{ inputId }">
              <textarea :id="inputId" v-model.trim="form.description" class="textarea" />
            </template>
          </FeedbackInput>
          <label class="flex items-center gap-2 text-sm font-medium text-muted-foreground">
            <input v-model="form.active" type="checkbox">
            {{ t('status.active') }}
          </label>
          <div v-if="saveError" class="error-strip" role="alert">
            <AlertCircle :size="18" aria-hidden="true" />
            <span>{{ saveError }}</span>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" @click="modalOpen = false">{{ t('common.cancel') }}</button>
          <button type="submit" class="btn btn-primary" :disabled="saving">
            <Loader2 v-if="saving" :size="14" class="animate-spin motion-reduce:animate-none" />
            {{ t('admin.offices.form.submit') }}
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
            <h2 class="modal-title">{{ t('admin.offices.deleteTitle', 'Delete Office') }}</h2>
            <button type="button" class="rounded p-1 text-muted-foreground hover:bg-muted" :aria-label="t('common.close')" @click="deleteModalOpen = false">
              <X :size="18" aria-hidden="true" />
            </button>
          </div>
          <div class="modal-body">
            <p class="text-sm text-muted-foreground">{{ t('admin.offices.deleteConfirm', 'Are you sure you want to delete this office? This action cannot be undone.') }}</p>
            <p class="mt-2 font-medium text-foreground">{{ deletingItem?.name }}</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" @click="deleteModalOpen = false">{{ t('common.cancel') }}</button>
            <button type="button" class="btn btn-danger" :disabled="saving" @click="doDelete">
              <Loader2 v-if="saving" :size="14" class="animate-spin motion-reduce:animate-none" />
              {{ t('common.delete') }}
            </button>
          </div>
        </div>
      </div>
    </AnimatedTransition>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import {
    AlertCircle,
    Building2,
    Loader2,
    Plus,
    RefreshCcw,
    Search,
    X,
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import { useOfficesStore } from '@/stores/offices';
import { useI18n } from '@/composables/useI18n';
import { apiErrorMessage } from '@/utils/format';

const { t } = useI18n();
const offices = useOfficesStore();
const search = ref('');
const modalOpen = ref(false);
const saving = ref(false);
const savingId = ref(null);
const saveError = ref(null);
const submitAttempted = ref(false);
const deleteModalOpen = ref(false);
const deletingItem = ref(null);
const form = reactive({
    id: null,
    name: '',
    code: '',
    description: '',
    active: true,
});

const filteredOffices = computed(() => {
    const q = search.value.toLowerCase();
    if (! q) return offices.items;
    return offices.items.filter((office) => (
        office.name.toLowerCase().includes(q)
        || office.code.toLowerCase().includes(q)
    ));
});

onMounted(load);

function load() {
    return offices.fetchOffices(true);
}

function openCreate() {
    Object.assign(form, {
        id: null,
        name: '',
        code: '',
        description: '',
        active: true,
    });
    saveError.value = null;
    submitAttempted.value = false;
    modalOpen.value = true;
}

function openEdit(office) {
    Object.assign(form, {
        id: office.id,
        name: office.name,
        code: office.code,
        description: office.description ?? '',
        active: office.active,
    });
    saveError.value = null;
    submitAttempted.value = false;
    modalOpen.value = true;
}

async function save() {
    submitAttempted.value = true;
    if (!form.name || !form.code) return;
    saveError.value = null;
    saving.value = true;
    try {
        const payload = {
            name: form.name,
            code: form.code,
            description: form.description || null,
            active: form.active,
        };
        if (form.id) {
            await offices.updateOffice(form.id, payload);
        } else {
            await offices.createOffice(payload);
        }
        modalOpen.value = false;
        await load();
    } catch (err) {
        saveError.value = apiErrorMessage(err, t('admin.offices.errors.save'));
    } finally {
        saving.value = false;
    }
}

function confirmDelete(office) {
    deletingItem.value = office;
    deleteModalOpen.value = true;
}

async function doDelete() {
    if (!deletingItem.value) return;
    saving.value = true;
    try {
        await offices.deleteOffice(deletingItem.value.id);
        deleteModalOpen.value = false;
        deletingItem.value = null;
        await load();
    } catch (err) {
        saveError.value = apiErrorMessage(err, t('admin.offices.errors.delete', 'Failed to delete office.'));
    } finally {
        saving.value = false;
    }
}
</script>
