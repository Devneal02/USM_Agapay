<template>
  <div class="app-page">
    <AppPageHeader
      kicker="Compliance"
      title="Legal Documents"
      subtitle="Manage Terms &amp; Conditions, Privacy Policy, and Cookie Policy documents."
    >
      <template #actions>
        <button
          v-if="canCreate"
          type="button"
          class="btn btn-primary transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          @click="openCreate"
        >
          <Plus :size="16" aria-hidden="true" />
          New Document
        </button>
      </template>
    </AppPageHeader>

    <div class="toolbar">
      <select v-model="filters.type" class="select max-w-[180px]" aria-label="Filter by type">
        <option value="">All types</option>
        <option value="terms">Terms &amp; Conditions</option>
        <option value="privacy">Privacy Policy</option>
        <option value="cookies">Cookie Policy</option>
      </select>

      <select v-model="filters.status" class="select max-w-[180px]" aria-label="Filter by status">
        <option value="">All statuses</option>
        <option value="draft">Draft</option>
        <option value="published">Published</option>
        <option value="archived">Archived</option>
      </select>

      <button type="button" class="btn btn-ghost" :disabled="legal.loading" @click="loadDocuments({ force: true })">
        <RefreshCcw :size="15" aria-hidden="true" :class="legal.loading ? 'animate-spin' : ''" />
        Refresh
      </button>
    </div>

    <div v-if="legal.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ legal.error }}</span>
    </div>

    <!-- Mobile card list -->
    <div class="md:hidden space-y-3">
      <div v-if="legal.loading && !legal.documents.length" class="space-y-3" aria-busy="true" aria-live="polite">
        <SkeletonLoader v-for="n in 3" :key="`legal-skel-${n}`" type="card" />
      </div>

      <article
        v-for="doc in legal.documents"
        v-else
        :key="`legal-mob-${doc.id}`"
        class="rounded-lg border border-border bg-card p-4 space-y-3"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-foreground">{{ doc.title }}</p>
            <p class="text-xs text-muted-foreground mt-0.5">{{ typeLabel(doc.type) }} &middot; v{{ doc.version }}</p>
          </div>
          <span :class="['status-pill shrink-0', statusClass(doc.status)]">
            {{ doc.status }}
          </span>
        </div>

        <p class="text-xs text-muted-foreground">
          Created {{ formatDate(doc.created_at) }}<span v-if="doc.published_at"> &middot; Published {{ formatDate(doc.published_at) }}</span>
        </p>

        <div class="flex items-center gap-2 pt-1 border-t border-border/60">
          <button
            v-if="canEdit && doc.status === 'draft'"
            type="button"
            class="btn btn-ghost min-h-[44px] flex-1 sm:flex-none"
            @click="openEdit(doc)"
          >
            Edit
          </button>
          <button
            v-if="canPublish && doc.status === 'draft'"
            type="button"
            class="btn btn-primary min-h-[44px] flex-1 sm:flex-none"
            :disabled="legal.saving"
            @click="confirmPublish(doc)"
          >
            Publish
          </button>
          <button
            v-if="canPublish && doc.status === 'published'"
            type="button"
            class="btn btn-ghost min-h-[44px] flex-1 sm:flex-none text-red-600 hover:text-red-700"
            :disabled="legal.saving"
            @click="confirmArchive(doc)"
          >
            Archive
          </button>
          <button
            type="button"
            class="btn btn-ghost min-h-[44px] flex-1 sm:flex-none"
            @click="openHistory(doc)"
          >
            History
          </button>
        </div>
      </article>

      <EmptyState
        v-if="!legal.loading && !legal.documents.length"
        variant="editorial"
        title="No legal documents found"
        description="Create your first legal document to get started."
      >
        <template #icon><Scale :size="22" /></template>
      </EmptyState>
    </div>

    <!-- Desktop table -->
    <div class="table-wrap hidden md:block">
      <table class="data-table">
        <thead>
          <tr>
            <th>Type</th>
            <th>Title</th>
            <th class="w-20">Version</th>
            <th class="w-28">Status</th>
            <th class="w-36">Date Created</th>
            <th class="w-36">Published At</th>
            <th class="w-40 text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <template v-if="legal.loading && !legal.documents.length">
            <tr>
              <td :colspan="7" class="p-0">
                <SkeletonLoader type="table-row" :lines="5" />
              </td>
            </tr>
          </template>

          <template v-else>
            <tr v-for="doc in legal.documents" :key="`legal-${doc.id}`" class="row-hover">
              <td>
                <span class="text-sm text-muted-foreground">{{ typeLabel(doc.type) }}</span>
              </td>
              <td>
                <p class="font-medium text-foreground truncate max-w-md">{{ doc.title }}</p>
              </td>
              <td class="font-mono-tabular text-muted-foreground text-xs">v{{ doc.version }}</td>
              <td>
                <span :class="['status-pill', statusClass(doc.status)]">
                  {{ doc.status }}
                </span>
              </td>
              <td class="text-xs text-muted-foreground">
                {{ formatDate(doc.created_at) }}
              </td>
              <td class="text-xs text-muted-foreground">
                {{ doc.published_at ? formatDate(doc.published_at) : '—' }}
              </td>
              <td class="text-right">
                <TableActionMenu v-slot="{ close }">
                  <button
                    v-if="canEdit && doc.status === 'draft'"
                    type="button"
                    @click="openEdit(doc); close()"
                  >
                    <Pencil :size="14" />
                    Edit
                  </button>
                  <button
                    v-if="canPublish && doc.status === 'draft'"
                    type="button"
                    :disabled="legal.saving"
                    @click="confirmPublish(doc); close()"
                  >
                    <Send :size="14" />
                    Publish
                  </button>
                  <button
                    v-if="canPublish && doc.status === 'published'"
                    type="button"
                    class="text-danger"
                    :disabled="legal.saving"
                    @click="confirmArchive(doc); close()"
                  >
                    <Archive :size="14" />
                    Archive
                  </button>
                  <button
                    type="button"
                    @click="openHistory(doc); close()"
                  >
                    <History :size="14" />
                    History
                  </button>
                </TableActionMenu>
              </td>
            </tr>

            <tr v-if="!legal.documents.length">
              <td colspan="6">
                <EmptyState
                  variant="editorial"
                  title="No legal documents found"
                  description="Create your first legal document to get started."
                >
                  <template #icon><Scale :size="22" /></template>
                </EmptyState>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <nav v-if="legal.pagination.last_page > 1" class="mt-4 flex items-center justify-between text-xs text-muted-foreground" aria-label="Legal documents pagination">
      <span>
        Page {{ legal.pagination.current_page }} of {{ legal.pagination.last_page }}
        &middot; {{ legal.pagination.total }} documents
      </span>
      <div class="flex items-center gap-2">
        <button
          type="button"
          class="btn btn-ghost"
          :disabled="legal.pagination.current_page <= 1 || legal.loading"
          @click="gotoPage(legal.pagination.current_page - 1)"
        >
          <ChevronLeft :size="14" aria-hidden="true" />
          Previous
        </button>
        <button
          type="button"
          class="btn btn-ghost"
          :disabled="legal.pagination.current_page >= legal.pagination.last_page || legal.loading"
          @click="gotoPage(legal.pagination.current_page + 1)"
        >
          Next
          <ChevronRight :size="14" aria-hidden="true" />
        </button>
      </div>
    </nav>

    <!-- Create / Edit Modal -->
    <AnimatedTransition variant="scale">
      <div v-if="modalOpen" class="modal-backdrop" role="dialog" aria-modal="true">
        <form class="modal-panel modal-panel--lg" @submit.prevent="save">
          <div class="modal-header">
            <h2 class="modal-title">{{ form.id ? 'Edit Document' : 'New Document' }}</h2>
            <button type="button" class="rounded p-1 text-muted-foreground hover:bg-muted" aria-label="Close" @click="closeModal">
              <X :size="18" aria-hidden="true" />
            </button>
          </div>

          <div class="modal-body space-y-4">
            <div v-if="!form.id">
              <label class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium mb-1 block">Type</label>
              <select v-model="form.type" class="select w-full" required>
                <option value="" disabled>Select type...</option>
                <option value="terms">Terms &amp; Conditions</option>
                <option value="privacy">Privacy Policy</option>
                <option value="cookies">Cookie Policy</option>
              </select>
            </div>

            <div>
              <label class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium mb-1 block">Title</label>
              <input v-model.trim="form.title" type="text" class="input w-full" required maxlength="255" placeholder="Document title..." />
            </div>

            <div>
              <label class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium mb-1 block">Content</label>
              <textarea
                v-model.trim="form.content"
                class="textarea w-full min-h-[320px] font-mono text-sm"
                required
                placeholder="Write document content here. Markdown is supported."
              />
            </div>

            <div v-if="saveError" class="error-strip" role="alert">
              <AlertCircle :size="18" aria-hidden="true" />
              <span>{{ saveError }}</span>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" @click="closeModal">Cancel</button>
            <button type="submit" class="btn btn-primary" :disabled="legal.saving">
              <Loader2 v-if="legal.saving" :size="14" class="animate-spin motion-reduce:animate-none" />
              {{ form.id ? 'Save Changes' : 'Create Document' }}
            </button>
          </div>
        </form>
      </div>
    </AnimatedTransition>

    <!-- Publish confirmation -->
    <AppConfirmDialog
      v-model:open="publishModalOpen"
      title="Publish Document"
      confirm-label="Publish"
      tone="default"
      @confirm="doPublish"
    >
      <template #description>
        Are you sure you want to publish <strong class="text-foreground">{{ publishingDoc?.title }}</strong>?
        This will make it the current active version for all users.
      </template>
    </AppConfirmDialog>

    <!-- Archive confirmation -->
    <AppConfirmDialog
      v-model:open="archiveModalOpen"
      title="Archive Document"
      confirm-label="Archive"
      tone="destructive"
      @confirm="doArchive"
    >
      <template #description>
        Are you sure you want to archive <strong class="text-foreground">{{ archivingDoc?.title }}</strong>?
        Users will no longer see this document.
      </template>
    </AppConfirmDialog>

    <!-- Version History Dialog -->
    <AnimatedTransition variant="scale">
      <div v-if="historyModalOpen" class="modal-backdrop" role="dialog" aria-modal="true">
        <div class="modal-panel modal-panel--lg">
          <div class="modal-header">
            <h2 class="modal-title">Version History &mdash; {{ typeLabel(historyType) }}</h2>
            <button type="button" class="rounded p-1 text-muted-foreground hover:bg-muted" aria-label="Close" @click="historyModalOpen = false">
              <X :size="18" aria-hidden="true" />
            </button>
          </div>

          <div class="modal-body">
            <div v-if="historyLoading" class="flex justify-center py-8">
              <Loader2 :size="24" class="animate-spin text-muted-foreground" />
            </div>

            <div v-else-if="!historyItems.length" class="text-center py-8 text-muted-foreground text-sm">
              No version history available.
            </div>

            <div v-else class="space-y-3">
              <div
                v-for="item in historyItems"
                :key="`hist-${item.id}`"
                class="flex items-center justify-between p-3 rounded-lg border border-border bg-muted/30"
              >
                <div class="min-w-0 flex-1">
                  <p class="font-medium text-foreground">{{ item.title }}</p>
                  <p class="text-xs text-muted-foreground mt-0.5">
                    Version {{ item.version }} &middot; {{ formatDate(item.created_at) }}
                  </p>
                  <p v-if="item.published_at" class="text-xs text-muted-foreground">
                    Published {{ formatDate(item.published_at) }}
                  </p>
                </div>
                <span :class="['status-pill shrink-0', statusClass(item.status)]">
                  {{ item.status }}
                </span>
              </div>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-ghost" @click="historyModalOpen = false">Close</button>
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
    Archive,
    ChevronLeft,
    ChevronRight,
    History,
    Loader2,
    Pencil,
    Plus,
    RefreshCcw,
    Scale,
    Send,
    X,
} from 'lucide-vue-next';
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import AppConfirmDialog from '@/components/AppConfirmDialog.vue';
import { useLegalStore } from '@/stores/legal';
import { useUiStore } from '@/stores/ui';
import { useAuthStore } from '@/stores/auth';
import { apiErrorMessage } from '@/utils/format';
import { formatDate } from '@/utils/format';

const legal = useLegalStore();
const ui = useUiStore();
const authStore = useAuthStore();

const canCreate = computed(
    () => authStore.isSystemAdmin || authStore.hasPermission('legal.create'),
);
const canEdit = computed(
    () => authStore.isSystemAdmin || authStore.hasPermission('legal.edit'),
);
const canPublish = computed(
    () => authStore.isSystemAdmin || authStore.hasPermission('legal.publish'),
);

const page = ref(1);
const filters = reactive({ type: '', status: '' });

const modalOpen = ref(false);
const publishModalOpen = ref(false);
const archiveModalOpen = ref(false);
const historyModalOpen = ref(false);
const historyLoading = ref(false);
const historyItems = ref([]);
const historyType = ref('');

const publishingDoc = ref(null);
const archivingDoc = ref(null);
const saveError = ref(null);

const form = reactive({
    id: null,
    type: '',
    title: '',
    content: '',
});

const typeLabels = {
    terms: 'Terms & Conditions',
    privacy: 'Privacy Policy',
    cookies: 'Cookie Policy',
};

function typeLabel(type) {
    return typeLabels[type] || type;
}

function statusClass(status) {
    const map = {
        draft: 'status-pill-gray',
        published: 'status-pill-emerald',
        archived: 'status-pill-amber',
    };
    return map[status] || 'status-pill-gray';
}

let timer = null;

watch([() => filters.type, () => filters.status], () => {
    window.clearTimeout(timer);
    page.value = 1;
    timer = window.setTimeout(loadDocuments, 250);
});

onMounted(loadDocuments);

function loadDocuments({ force = false } = {}) {
    return legal.fetchDocuments({
        type: filters.type || undefined,
        status: filters.status || undefined,
        page: page.value,
        per_page: 15,
    }, { force });
}

function gotoPage(target) {
    page.value = target;
    loadDocuments();
}

function openCreate() {
    Object.assign(form, { id: null, type: '', title: '', content: '' });
    saveError.value = null;
    modalOpen.value = true;
}

function openEdit(doc) {
    Object.assign(form, { id: doc.id, type: doc.type, title: doc.title, content: doc.content });
    saveError.value = null;
    modalOpen.value = true;
}

function closeModal() {
    modalOpen.value = false;
}

async function save() {
    saveError.value = null;
    try {
        const payload = {
            type: form.type,
            title: form.title,
            content: form.content,
        };
        if (form.id) {
            await legal.updateDocument(form.id, payload);
        } else {
            await legal.createDocument(payload);
        }
        closeModal();
        ui.toastSuccess(form.id ? 'Document updated successfully' : 'Document created successfully');
        await loadDocuments({ force: true });
    } catch (err) {
        saveError.value = apiErrorMessage(err, 'Failed to save document.');
        ui.toastError(saveError.value);
    }
}

function confirmPublish(doc) {
    publishingDoc.value = doc;
    publishModalOpen.value = true;
}

async function doPublish() {
    if (!publishingDoc.value) return;
    try {
        await legal.publishDocument(publishingDoc.value.id);
        ui.toastSuccess('Document published successfully');
        await loadDocuments({ force: true });
    } catch (err) {
        ui.toastError(apiErrorMessage(err, 'Failed to publish document.'));
    } finally {
        publishingDoc.value = null;
    }
}

function confirmArchive(doc) {
    archivingDoc.value = doc;
    archiveModalOpen.value = true;
}

async function doArchive() {
    if (!archivingDoc.value) return;
    try {
        await legal.archiveDocument(archivingDoc.value.id);
        ui.toastSuccess('Document archived successfully');
        await loadDocuments({ force: true });
    } catch (err) {
        ui.toastError(apiErrorMessage(err, 'Failed to archive document.'));
    } finally {
        archivingDoc.value = null;
    }
}

async function openHistory(doc) {
    historyType.value = doc.type;
    historyModalOpen.value = true;
    historyLoading.value = true;
    historyItems.value = [];
    try {
        const result = await legal.fetchHistory(doc.type);
        historyItems.value = Array.isArray(result) ? result : (result?.data ?? []);
    } catch {
        historyItems.value = [];
    } finally {
        historyLoading.value = false;
    }
}
</script>
