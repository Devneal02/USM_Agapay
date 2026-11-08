<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('admin.faq.kicker')"
      :title="t('admin.faq.title')"
      :subtitle="t('admin.faq.subtitle')"
    >
      <template #actions>
        <button
          v-can="'faq.create'"
          type="button"
          class="btn btn-primary text-xs sm:text-sm px-2.5 sm:px-3 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          @click="openCreate"
        >
          <Plus :size="14" class="sm:size-[15px]" aria-hidden="true" />
          <span>{{ t("admin.faq.newFaq") }}</span>
        </button>
      </template>
    </AppPageHeader>

    <div class="toolbar p-2 sm:p-2.5 gap-2 sm:gap-2.5 mb-3 sm:mb-4">
      <div class="relative flex-1 min-w-0">
        <Search
          :size="15"
          class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"
          aria-hidden="true"
        />
        <input
          v-model.trim="search"
          type="search"
          class="input pl-8.5 sm:pl-9 w-full text-xs sm:text-sm h-8.5 sm:h-9"
          :placeholder="t('admin.faq.searchPlaceholder')"
          :aria-label="t('admin.faq.searchAria')"
        />
      </div>

      <div class="flex items-center gap-2 w-full sm:w-auto">
        <select
          v-model="categoryFilter"
          class="select w-full sm:w-auto sm:max-w-[180px] text-xs sm:text-sm h-8.5 sm:h-9"
          :aria-label="t('admin.faq.filterCategoryAria')"
        >
          <option value="">{{ t("admin.faq.allCategories") }}</option>
          <option v-for="cat in categories" :key="cat" :value="cat">
            {{ cat }}
          </option>
        </select>

        <button
          type="button"
          class="btn btn-ghost shrink-0 text-xs sm:text-sm px-2.5 py-1.5 h-8.5 sm:h-9"
          :disabled="faq.loading"
          @click="loadFaqs"
        >
          <RefreshCcw
            :size="14"
            aria-hidden="true"
            :class="faq.loading ? 'animate-spin' : ''"
          />
          <span class="hidden xs:inline sm:inline">{{ t("common.refresh") }}</span>
        </button>
      </div>
    </div>

    <div v-if="faq.error" class="error-strip mb-3 sm:mb-4 text-xs sm:text-sm" role="alert">
      <AlertCircle :size="16" aria-hidden="true" />
      <span>{{ faq.error }}</span>
    </div>

    <!-- Responsive Data Table -->
    <div class="overflow-x-auto overflow-y-auto max-h-[70vh] rounded-xl border border-border bg-card shadow-sm">
      <table class="w-full text-xs sm:text-sm">
        <thead>
          <tr class="sticky top-0 z-10 border-b border-border bg-muted/90 backdrop-blur-sm">
            <th class="px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t("admin.faq.table.question") }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell w-16">{{ t("admin.faq.table.order") }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:table-cell">{{ t("admin.faq.table.category") }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground md:table-cell">{{ t("common.status") }}</th>
            <th class="hidden px-3 sm:px-4 py-2 sm:py-2.5 text-left text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground lg:table-cell">{{ t("common.dateCreated") }}</th>
            <th class="px-3 sm:px-4 py-2 sm:py-2.5 text-right text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ t("common.actions") }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <template v-if="faq.loading">
            <tr>
              <td :colspan="6" class="p-0">
                <SkeletonLoader type="table-row" :lines="5" />
              </td>
            </tr>
          </template>
          <template v-else-if="!faq.items.length">
            <tr>
              <td :colspan="6">
                <EmptyState
                  variant="editorial"
                  :title="t('admin.faq.empty.title')"
                  :description="t('admin.faq.empty.description')"
                  :action-label="t('admin.faq.newFaq')"
                  @action="openCreate"
                >
                  <template #icon><HelpCircle :size="20" /></template>
                </EmptyState>
              </td>
            </tr>
          </template>
          <template v-else>
            <tr v-for="item in faq.items" :key="item.id" class="transition-colors hover:bg-muted/20">
              <td class="px-3 sm:px-4 py-2.5 sm:py-3">
                <p class="font-medium text-xs sm:text-sm text-foreground">{{ item.question }}</p>
                <p class="mt-0.5 text-[11px] sm:text-xs text-muted-foreground line-clamp-2 leading-relaxed">{{ item.answer }}</p>
                <!-- Mobile details -->
                <div class="mt-1.5 flex flex-wrap items-center gap-1.5 sm:hidden">
                  <span v-if="item.category" class="rounded bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">{{ item.category }}</span>
                  <StatusBadge :status="item.active" size="sm" />
                </div>
              </td>
              <td class="hidden px-3 sm:px-4 py-2.5 sm:py-3 font-mono text-[11px] sm:text-xs tabular-nums text-muted-foreground sm:table-cell">
                {{ item.sort_order }}
              </td>
              <td class="hidden px-3 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm text-muted-foreground sm:table-cell">
                {{ item.category || "—" }}
              </td>
              <td class="hidden px-3 sm:px-4 py-2.5 sm:py-3 md:table-cell">
                <StatusBadge :status="item.active" />
              </td>
              <td class="hidden px-3 sm:px-4 py-2.5 sm:py-3 text-xs text-muted-foreground lg:table-cell whitespace-nowrap">
                {{ formatDate(item.created_at) }}
              </td>
              <td class="px-3 sm:px-4 py-2.5 sm:py-3 text-right">
                <TableActionMenu v-slot="{ close }">
                  <button v-can="'faq.create'" type="button" @click="openStatusModal(item); close()">
                    <ToggleLeft :size="14" />
                    Change Status
                  </button>
                  <button
                    v-can="'faq.create'"
                    type="button"
                    @click="
                      openEdit(item);
                      close();
                    "
                  >
                    <Pencil :size="14" />
                    {{ t("common.edit") }}
                  </button>
                  <button
                    v-can.remove="'faq.delete'"
                    type="button"
                    class="text-danger"
                    :disabled="faq.saving"
                    @click="
                      confirmDelete(item);
                      close();
                    "
                  >
                    <Trash2 :size="14" />
                    {{ t("common.delete") }}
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
      v-if="faq.pagination.last_page > 1"
      :current-page="faq.pagination.current_page"
      :total-pages="faq.pagination.last_page"
      :total-items="faq.pagination.total"
      item-label="FAQs"
      :disabled="faq.loading"
      custom-class="mt-4 border-t-0 p-0"
      @change="gotoPage"
    />

    <!-- Create / Edit Modal -->
    <AnimatedTransition variant="scale">
      <div
        v-if="modalOpen"
        class="modal-backdrop"
        role="dialog"
        aria-modal="true"
      >
        <form class="modal-panel modal-panel--lg" @submit.prevent="save">
          <div class="modal-header">
            <h2 class="modal-title">
              {{ form.id ? t("admin.faq.editTitle") : t("admin.faq.newTitle") }}
            </h2>
            <button
              type="button"
              class="rounded p-1 text-muted-foreground hover:bg-muted"
              :aria-label="t('common.close')"
              @click="closeModal"
            >
              <X :size="18" aria-hidden="true" />
            </button>
          </div>

          <div class="modal-body space-y-4">
            <FeedbackInput
              :label="t('admin.faq.form.question')"
              input-id="faq-question"
              required
              :state="fieldErrors.question ? 'error' : 'idle'"
              :error="fieldErrors.question"
            >
              <template #default="{ inputId }">
                <input
                  :id="inputId"
                  v-model.trim="form.question"
                  type="text"
                  class="input"
                  required
                  maxlength="500"
                />
              </template>
            </FeedbackInput>

            <FeedbackInput
              :label="t('admin.faq.form.answer')"
              input-id="faq-answer"
              required
              :state="fieldErrors.answer ? 'error' : 'idle'"
              :error="fieldErrors.answer"
            >
              <template #default="{ inputId }">
                <textarea
                  :id="inputId"
                  v-model.trim="form.answer"
                  class="textarea min-h-[120px]"
                  required
                />
              </template>
            </FeedbackInput>

            <div class="two-col-grid">
              <FeedbackInput
                :label="t('admin.faq.form.category')"
                input-id="faq-category"
              >
                <template #default="{ inputId }">
                  <input
                    :id="inputId"
                    v-model.trim="form.category"
                    type="text"
                    class="input"
                    maxlength="100"
                    :placeholder="t('admin.faq.form.categoryPlaceholder')"
                  />
                </template>
              </FeedbackInput>

              <FeedbackInput
                :label="t('admin.faq.form.sortOrder')"
                input-id="faq-sort"
              >
                <template #default="{ inputId }">
                  <input
                    :id="inputId"
                    v-model.number="form.sort_order"
                    type="number"
                    class="input"
                    min="0"
                    max="32767"
                  />
                </template>
              </FeedbackInput>
            </div>



            <div v-if="saveError" class="error-strip" role="alert">
              <AlertCircle :size="18" aria-hidden="true" />
              <span>{{ saveError }}</span>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" @click="closeModal">
              {{ t("common.cancel") }}
            </button>
            <button
              type="submit"
              class="btn btn-primary"
              :disabled="faq.saving"
            >
              <Loader2
                v-if="faq.saving"
                :size="14"
                class="animate-spin motion-reduce:animate-none"
              />
              {{ form.id ? t("common.save") : t("admin.faq.form.submit") }}
            </button>
          </div>
        </form>
      </div>
    </AnimatedTransition>

    <!-- Delete confirmation modal -->
    <AppConfirmDialog
      v-model:open="deleteModalOpen"
      :title="t('admin.faq.deleteTitle')"
      :confirm-label="t('common.delete')"
      :cancel-label="t('common.cancel')"
      tone="destructive"
      @confirm="doDelete"
      @cancel="deleteModalOpen = false"
    >
      <template #description>
        Are you sure you want to delete
        <strong class="text-foreground">{{ deletingItem?.question }}</strong
        >?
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
import { computed, onMounted, reactive, ref, watch } from "vue";
import {
  AlertCircle,
  HelpCircle,
  Loader2,
  Plus,
  RefreshCcw,
  Search,
  X,
  Pencil,
  Trash2,
  ToggleLeft
} from "lucide-vue-next";
import AnimatedTransition from "@/components/animations/AnimatedTransition.vue";
import SkeletonLoader from "@/components/animations/SkeletonLoader.vue";
import EmptyState from "@/components/EmptyState.vue";
import AppPageHeader from "@/components/AppPageHeader.vue";
import FeedbackInput from "@/components/animations/FeedbackInput.vue";
import TableActionMenu from "@/components/TableActionMenu.vue";
import AppConfirmDialog from "@/components/AppConfirmDialog.vue";
import StatusBadge from "@/components/StatusBadge.vue";
import StatusToggleModal from "@/components/StatusToggleModal.vue";
import AppPagination from "@/components/AppPagination.vue";
import { useFaqStore } from "@/stores/faq";
import { useUiStore } from "@/stores/ui";
import { useI18n } from "@/composables/useI18n";
import { apiErrorMessage, formatDate } from "@/utils/format";

const { t } = useI18n();
const faq = useFaqStore();
const ui = useUiStore();

const search = ref("");
const categoryFilter = ref("");
const modalOpen = ref(false);
const deleteModalOpen = ref(false);
const deletingItem = ref(null);
const saveError = ref(null);
const fieldErrors = reactive({});

const form = reactive({
  id: null,
  question: "",
  answer: "",
  category: "",
  sort_order: 0,
  active: true,
});

const categories = computed(() => {
  const seen = new Set();
  const cats = [];
  for (const item of faq.items) {
    if (item.category && !seen.has(item.category)) {
      seen.add(item.category);
      cats.push(item.category);
    }
  }
  return cats.sort();
});

const page = ref(1);

let timer = null;

watch([search, categoryFilter], () => {
  window.clearTimeout(timer);
  page.value = 1;
  timer = window.setTimeout(loadFaqs, 250);
});

onMounted(loadFaqs);

function loadFaqs() {
  return faq.fetchFaqs({
    q: search.value || undefined,
    category: categoryFilter.value || undefined,
    page: page.value,
    per_page: 15,
  });
}

function gotoPage(target) {
  page.value = target;
  loadFaqs();
}

function openCreate() {
  Object.assign(form, {
    id: null,
    question: "",
    answer: "",
    category: "",
    sort_order: 0,
    active: true,
  });
  clearErrors();
  modalOpen.value = true;
}

function openEdit(item) {
  Object.assign(form, {
    id: item.id,
    question: item.question,
    answer: item.answer,
    category: item.category ?? "",
    sort_order: item.sort_order,
    active: item.active,
  });
  clearErrors();
  modalOpen.value = true;
}

function closeModal() {
  modalOpen.value = false;
}

const statusModalOpen = ref(false);
const statusModalItem = ref(null);
const statusModalValue = ref(false);
const statusSaving = ref(false);

function openStatusModal(item) {
  statusModalItem.value = item;
  statusModalValue.value = !!item.active;
  statusModalOpen.value = true;
}

async function saveStatus() {
  if (!statusModalItem.value) return;
  statusSaving.value = true;
  try {
    const p = {
      question: statusModalItem.value.question,
      answer: statusModalItem.value.answer,
      category: statusModalItem.value.category || null,
      sort_order: Number(statusModalItem.value.sort_order),
      active: statusModalValue.value,
    };
    await faq.updateFaq(statusModalItem.value.id, p);
    statusModalOpen.value = false;
    ui.toastSuccess(`FAQ ${statusModalValue.value ? 'activated' : 'deactivated'} successfully`);
    await loadFaqs();
  } catch (err) {
    ui.toastError(apiErrorMessage(err, 'Failed to update status'));
  } finally {
    statusSaving.value = false;
  }
}

function clearErrors() {
  saveError.value = null;
  Object.keys(fieldErrors).forEach((key) => delete fieldErrors[key]);
}

function payload() {
  return {
    question: form.question,
    answer: form.answer,
    category: form.category || null,
    sort_order: Number(form.sort_order),
    active: form.active,
  };
}

async function save() {
  clearErrors();

  try {
    const isUpdate = !!form.id;
    if (isUpdate) {
      await faq.updateFaq(form.id, payload());
    } else {
      await faq.createFaq(payload());
    }

    closeModal();
    ui.toastSuccess(
      t(
        isUpdate ? "admin.faq.toast.updated" : "admin.faq.toast.created",
        isUpdate ? "FAQ updated successfully" : "FAQ created successfully",
      ),
    );
    await loadFaqs();
  } catch (err) {
    saveError.value = apiErrorMessage(err, t("admin.faq.errors.save"));
    ui.toastError(saveError.value);
    Object.entries(err.response?.data?.errors ?? {}).forEach(
      ([field, messages]) => {
        fieldErrors[field] = Array.isArray(messages)
          ? messages[0]
          : String(messages);
      },
    );
  }
}

function confirmDelete(item) {
  deletingItem.value = item;
  deleteModalOpen.value = true;
}

async function doDelete() {
  if (!deletingItem.value) return;

  try {
    await faq.deleteFaq(deletingItem.value.id);
    deleteModalOpen.value = false;
    ui.toastSuccess(t("admin.faq.toast.deleted", "FAQ deleted successfully"));
    deletingItem.value = null;
    await loadFaqs();
  } catch (err) {
    ui.toastError(apiErrorMessage(err, t("admin.faq.errors.delete")));
  }
}
</script>
