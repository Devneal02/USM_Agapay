<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('admin.offices.kicker')"
      :title="t('admin.offices.title')"
      :subtitle="t('admin.offices.subtitle')"
    >
      <template #actions>
        <button
          v-can="'offices.create'"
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
      <div class="relative min-w-0 flex-1 w-full sm:w-auto">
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

    <!-- Responsive Data Table -->
    <div class="overflow-x-auto rounded-lg border border-border bg-card">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-border bg-muted/30">
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t('admin.offices.table.office') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell">{{ t('admin.offices.table.code') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground md:table-cell">{{ t('common.status') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">{{ t('admin.offices.table.services') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">{{ t('admin.offices.table.staff') }}</th>
            <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground xl:table-cell">{{ t('common.dateCreated') }}</th>
            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t('common.actions') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <template v-if="offices.loading">
            <tr>
              <td :colspan="7" class="p-0">
                <SkeletonLoader type="table-row" :lines="5" />
              </td>
            </tr>
          </template>
          <template v-else-if="filteredOffices.length === 0">
            <tr>
              <td :colspan="7">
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
          <template v-else>
            <tr v-for="office in filteredOffices" :key="office.id" class="transition-colors hover:bg-muted/20">
              <td class="px-4 py-3">
                <p class="font-medium text-foreground">{{ office.name }}</p>
                <p class="max-w-[26rem] truncate text-xs text-muted-foreground">{{ office.description || t('common.noDescription') }}</p>
                <!-- Mobile details -->
                <div class="mt-1 flex flex-wrap gap-1.5 sm:hidden">
                  <span class="rounded bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">{{ office.code }}</span>
                  <span :class="['rounded px-1.5 py-0.5 text-[10px] font-medium', office.active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-500/20 dark:text-gray-400']">
                    {{ office.active ? t('status.active') : t('status.inactive') }}
                  </span>
                </div>
              </td>
              <td class="hidden px-4 py-3 font-mono text-xs tabular-nums sm:table-cell">{{ office.code }}</td>
              <td class="hidden px-4 py-3 md:table-cell">
                <span :class="['inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium', office.active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-500/20 dark:text-gray-400']">
                  {{ office.active ? t('status.active') : t('status.inactive') }}
                </span>
              </td>
              <td class="hidden px-4 py-3 tabular-nums lg:table-cell">{{ office.services_count ?? 'â€”' }}</td>
              <td class="hidden px-4 py-3 tabular-nums lg:table-cell">{{ office.staff_count ?? 'â€”' }}</td>
              <td class="hidden px-4 py-3 xl:table-cell text-muted-foreground whitespace-nowrap">
                {{ formatDate(office.created_at) }}
              </td>
              <td class="px-4 py-3 text-right">
                <TableActionMenu v-slot="{ close }">
                  <button v-can="'offices.edit'" type="button" @click="openEdit(office); close()">
                    <Pencil :size="14" />
                    {{ t('common.edit') }}
                  </button>
                  <button v-can.remove="'offices.delete'" type="button" class="text-danger" @click="confirmDelete(office); close()">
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
      <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="modalOpen = false" role="dialog" aria-modal="true">
        <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
          <header class="flex items-center justify-between border-b border-border px-5 py-4">
            <div>
              <h2 class="text-lg font-semibold text-foreground">{{ form.id ? t('admin.offices.editTitle') : t('admin.offices.newTitle') }}</h2>
            </div>
            <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" :aria-label="t('common.close')" @click="modalOpen = false">
              <X :size="18" aria-hidden="true" />
            </button>
          </header>

          <form class="flex min-h-0 flex-1 flex-col overflow-y-auto" @submit.prevent="save">
            <main class="space-y-4 px-5 py-4">
              <FeedbackInput
                :label="t('admin.offices.form.name')"
                input-id="office-name"
                required
                :state="(submitAttempted && !form.name) ? 'error' : 'idle'"
                :error="(submitAttempted && !form.name) ? t('admin.offices.form.nameError') : ''"
              >
                <template #default="{ inputId }">
                  <input :id="inputId" v-model.trim="form.name" type="text" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring" required>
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
                  <input :id="inputId" v-model.trim="form.code" type="text" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring" required>
                </template>
              </FeedbackInput>

              <FeedbackInput
                :label="t('admin.offices.form.description')"
                input-id="office-description"
                :hint="t('admin.offices.form.descriptionHint')"
              >
                <template #default="{ inputId }">
                  <textarea :id="inputId" v-model.trim="form.description" rows="3" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none resize-none focus-visible:ring-1 focus-visible:ring-ring" />
                </template>
              </FeedbackInput>

              <div class="flex items-center gap-3 rounded-lg border border-border bg-muted/20 px-4 py-3">
                <label for="office-active" class="flex-1 text-sm font-medium text-foreground">{{ t('status.active') }}</label>
                <button
                  id="office-active"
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
              <button type="button" class="rounded-md border border-input px-4 py-2 text-sm font-medium hover:bg-accent" @click="modalOpen = false">
                {{ t('common.cancel') }}
              </button>
              <button type="submit" class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50" :disabled="saving">
                <Loader2 v-if="saving" :size="14" class="animate-spin motion-reduce:animate-none" />
                {{ t('admin.offices.form.submit') }}
              </button>
            </footer>
          </form>
        </div>
      </div>
    </AnimatedTransition>

    <!-- Delete confirmation modal -->
    <AppConfirmDialog
      v-model:open="deleteModalOpen"
      :title="t('admin.offices.deleteTitle', 'Delete Office')"
      :confirm-label="t('common.delete')"
      :cancel-label="t('common.cancel')"
      tone="destructive"
      @confirm="doDelete"
      @cancel="deleteModalOpen = false"
    >
      <template #description>
        {{ t('admin.offices.deleteConfirm', 'Are you sure you want to delete this office? This action cannot be undone.') }}
        <p class="mt-2 font-medium text-foreground">{{ deletingItem?.name }}</p>
      </template>
    </AppConfirmDialog>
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
    Pencil,
    Trash2
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import AppConfirmDialog from '@/components/AppConfirmDialog.vue';
import { useOfficesStore } from '@/stores/offices';
import { useUiStore } from '@/stores/ui';
import { useI18n } from '@/composables/useI18n';
import { apiErrorMessage, formatDate } from '@/utils/format';

const { t } = useI18n();
const offices = useOfficesStore();
const ui = useUiStore();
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
        const isUpdate = !!form.id;
        if (isUpdate) {
            await offices.updateOffice(form.id, payload);
        } else {
            await offices.createOffice(payload);
        }
        modalOpen.value = false;
        ui.toastSuccess(t(isUpdate ? 'admin.offices.toast.updated' : 'admin.offices.toast.created', isUpdate ? 'Office updated successfully' : 'Office created successfully'));
        await load();
    } catch (err) {
        saveError.value = apiErrorMessage(err, t('admin.offices.errors.save'));
        ui.toastError(saveError.value);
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
        ui.toastSuccess(t('admin.offices.toast.deleted', 'Office deleted successfully'));
        deletingItem.value = null;
        await load();
    } catch (err) {
        saveError.value = apiErrorMessage(err, t('admin.offices.errors.delete', 'Failed to delete office.'));
        ui.toastError(saveError.value);
    } finally {
        saving.value = false;
    }
}
</script>
