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
          class="btn btn-primary text-xs sm:text-sm px-2.5 sm:px-3 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          @click="openCreate"
        >
          <Plus :size="14" class="sm:size-[15px]" aria-hidden="true" />
          <span>{{ t('admin.offices.newOffice') }}</span>
        </button>
      </template>
    </AppPageHeader>

    <div class="toolbar">
      <div class="relative flex-1 min-w-0">
        <Search :size="15" class="absolute left-2.5 sm:left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
        <input v-model.trim="search" type="search" class="input pl-8 sm:pl-9 w-full text-xs sm:text-sm h-8.5 sm:h-9" :placeholder="t('admin.offices.searchPlaceholder')">
      </div>
      <button type="button" class="btn btn-ghost shrink-0 text-xs sm:text-sm px-2.5 sm:px-3 py-1.5 sm:py-2" :disabled="offices.loading" @click="load">
        <RefreshCcw :size="15" aria-hidden="true" :class="offices.loading ? 'animate-spin' : ''" />
        {{ t('common.refresh') }}
      </button>
    </div>

    <div v-if="offices.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ offices.error }}</span>
    </div>

    <!-- Responsive Data Table -->
    <div class="overflow-x-auto overflow-y-auto max-h-[70vh] rounded-lg border border-border bg-card">
      <table class="w-full text-xs sm:text-sm">
        <thead>
          <tr class="sticky top-0 z-10 border-b border-border bg-muted">
            <th class="px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t('admin.offices.table.office') }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell">{{ t('admin.offices.table.code') }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground md:table-cell">{{ t('common.status') }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">{{ t('admin.offices.table.services') }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">{{ t('admin.offices.table.staff') }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground xl:table-cell">{{ t('common.dateCreated') }}</th>
            <th class="px-3 sm:px-4 py-2 sm:py-2.5 text-right text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t('common.actions') }}</th>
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
          <template v-else-if="offices.items.length === 0">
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
            <tr v-for="office in offices.items" :key="office.id" class="transition-colors hover:bg-muted/20">
              <td class="px-3 sm:px-4 py-2 sm:py-2.5">
                <p class="font-medium text-foreground">{{ office.name }}</p>
                <p class="max-w-[14rem] sm:max-w-[26rem] truncate text-xs text-muted-foreground">{{ office.description || t('common.noDescription') }}</p>
                <!-- Mobile details -->
                <div class="mt-1 flex flex-wrap gap-1.5 sm:hidden">
                  <span class="rounded bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">{{ office.code }}</span>
                  <StatusBadge :status="office.active" size="sm" />
                </div>
              </td>
              <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-sm tabular-nums text-muted-foreground sm:table-cell">{{ office.code }}</td>
              <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 md:table-cell">
                <StatusBadge :status="office.active" />
              </td>
              <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 tabular-nums lg:table-cell">{{ office.services_count ?? '—' }}</td>
              <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 tabular-nums lg:table-cell">{{ office.staff_count ?? '—' }}</td>
              <td class="hidden px-3 sm:px-4 py-2 sm:py-2.5 xl:table-cell text-muted-foreground whitespace-nowrap">
                {{ formatDate(office.created_at) }}
              </td>
              <td class="px-3 sm:px-4 py-2 sm:py-2.5 text-right">
                <TableActionMenu v-slot="{ close, trigger }">
                  <button v-can.remove="'offices.view.details'" type="button" @click="detailsTarget = { id: office.id, trigger }; close()">
                    <Eye :size="14" /> View details
                  </button>
                  <button v-can="'offices.edit'" type="button" @click="openStatusModal(office); close()">
                    <ToggleLeft :size="14" />
                    Change Status
                  </button>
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

    <!-- Pagination -->
    <AppPagination
      v-if="offices.pagination.last_page > 1"
      :current-page="offices.pagination.current_page"
      :total-pages="offices.pagination.last_page"
      :total-items="offices.pagination.total"
      item-label="offices"
      :disabled="offices.loading"
      custom-class="mt-4 border-t-0 p-0"
      @change="gotoPage"
    />

    <AnimatedTransition variant="scale">
      <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4" @click.self="modalOpen = false" role="dialog" aria-modal="true">
        <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-xl border border-border bg-background shadow-xl">
          <header class="flex items-center justify-between border-b border-border px-3.5 sm:px-5 py-3 sm:py-4">
            <div>
              <h2 class="text-base sm:text-lg font-semibold text-foreground">{{ form.id ? t('admin.offices.editTitle') : t('admin.offices.newTitle') }}</h2>
            </div>
            <button type="button" class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground" :aria-label="t('common.close')" @click="modalOpen = false">
              <X :size="18" aria-hidden="true" />
            </button>
          </header>

          <form class="flex min-h-0 flex-1 flex-col overflow-y-auto" @submit.prevent="save">
            <main class="space-y-3 sm:space-y-4 px-3.5 sm:px-5 py-3 sm:py-4">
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



              <div v-if="saveError" class="flex items-center gap-2 rounded-md bg-destructive/10 p-3 text-sm text-destructive" role="alert">
                <AlertCircle :size="18" aria-hidden="true" />
                <span>{{ saveError }}</span>
              </div>
            </main>

            <footer class="flex items-center justify-end gap-2 border-t border-border px-3.5 sm:px-5 py-3 sm:py-4">
              <button type="button" class="btn btn-ghost" @click="modalOpen = false">
                {{ t('common.cancel') }}
              </button>
              <button type="submit" class="btn btn-primary" :disabled="saving">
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
    <EntityDetailsModal kind="office" :target="detailsTarget" @close="detailsTarget = null" />
    <StatusToggleModal
      v-model:is-open="statusModalOpen"
      v-model:status="statusModalValue"
      :saving="statusSaving"
      @save="saveStatus"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import {
    Eye,
    AlertCircle,
    Building2,
    Loader2,
    Plus,
    RefreshCcw,
    Search,
    X,
    Pencil,
    Trash2,
    ToggleLeft
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import EntityDetailsModal from '@/components/EntityDetailsModal.vue';
import AppConfirmDialog from '@/components/AppConfirmDialog.vue';
import AppPagination from '@/components/AppPagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import StatusToggleModal from '@/components/StatusToggleModal.vue';
import { useOfficesStore } from '@/stores/offices';
import { useUiStore } from '@/stores/ui';
import { useI18n } from '@/composables/useI18n';
import { apiErrorMessage, formatDate } from '@/utils/format';

const { t } = useI18n();
const offices = useOfficesStore();
const ui = useUiStore();
const search = ref('');
const detailsTarget = ref(null);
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

const page = ref(1);
let timer = null;

watch(search, () => {
    window.clearTimeout(timer);
    page.value = 1;
    timer = window.setTimeout(load, 250);
});

onMounted(load);

function load() {
    return offices.fetchOffices({
        search: search.value || undefined,
        page: page.value,
        per_page: 15,
    });
}

function gotoPage(target) {
    page.value = target;
    load();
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

const statusModalOpen = ref(false);
const statusModalOffice = ref(null);
const statusModalValue = ref(false);
const statusSaving = ref(false);

function openStatusModal(office) {
    statusModalOffice.value = office;
    statusModalValue.value = !!office.active;
    statusModalOpen.value = true;
}

async function saveStatus() {
    if (!statusModalOffice.value) return;
    statusSaving.value = true;
    try {
        await offices.updateOffice(statusModalOffice.value.id, { 
            name: statusModalOffice.value.name,
            code: statusModalOffice.value.code,
            description: statusModalOffice.value.description || null,
            active: statusModalValue.value
        });
        statusModalOpen.value = false;
        ui.toastSuccess(`Office ${statusModalValue.value ? 'activated' : 'deactivated'} successfully`);
        await load();
    } catch (error) {
        ui.toastError(apiErrorMessage(error, 'Failed to update status'));
    } finally {
        statusSaving.value = false;
    }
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
