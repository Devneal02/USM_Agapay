<template>
  <div class="app-page">
    <AppPageHeader
      kicker="Admin"
      title="Feedback"
      subtitle="View feedback and ratings submitted by clients"
    />

    <!-- Toolbar -->
    <div class="toolbar">
      <div class="relative flex-1 min-w-0">
        <Search
          :size="16"
          class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"
          aria-hidden="true"
        />
        <input
          v-model.trim="search"
          type="search"
          class="input pl-9 w-full"
          placeholder="Search by ticket or client..."
          aria-label="Search results"
        >
      </div>

      <button type="button" class="btn btn-ghost shrink-0" :disabled="store.loading" @click="load">
        <RefreshCcw :size="15" aria-hidden="true" :class="store.loading ? 'animate-spin' : ''" />
        Refresh
      </button>
    </div>

    <!-- Error -->
    <div v-if="store.error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ store.error }}</span>
    </div>

    <!-- Responsive Data Table -->
    <div class="overflow-x-auto overflow-y-auto max-h-[70vh] rounded-lg border border-border bg-card">
      <table class="w-full text-sm">
        <thead>
          <tr class="sticky top-0 z-10 border-b border-border bg-muted">
            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">Ticket ID</th>
            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">Client</th>
            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">Template</th>
            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">Service</th>
            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">Date Created</th>
            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted-foreground">Date Submitted</th>
            <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-muted-foreground">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <template v-if="store.loading && !evaluations.length">
            <tr>
              <td :colspan="7" class="p-0">
                <SkeletonLoader type="table-row" :lines="6" />
              </td>
            </tr>
          </template>
          <template v-else-if="!filteredEvaluations.length">
            <tr>
              <td :colspan="7">
                <EmptyState
                  variant="editorial"
                  title="No feedback found"
                  description="There is no feedback matching your current filters."
                >
                  <template #icon><MessageSquare :size="22" /></template>
                </EmptyState>
              </td>
            </tr>
          </template>
          <template v-else>
            <tr v-for="evaluation in filteredEvaluations" :key="evaluation.id" class="transition-colors hover:bg-muted/20">
              <td class="px-4 py-3 align-middle font-medium text-foreground font-mono-tabular">
                <router-link :to="`/tickets/${evaluation.ticket_id}`" class="hover:text-primary hover:underline">
                  #{{ evaluation.ticket_id.split('-')[0] }}
                </router-link>
              </td>
              <td class="px-4 py-3 align-middle">
                <div class="flex items-center gap-2">
                  <img
                    v-if="evaluation.client?.avatar_url"
                    :src="evaluation.client.avatar_url"
                    :alt="evaluation.client.name"
                    class="w-6 h-6 shrink-0 rounded-full object-cover"
                    referrerpolicy="no-referrer"
                  />
                  <div
                    v-else
                    class="w-6 h-6 rounded-full bg-primary flex items-center justify-center text-primary-foreground text-[10px] font-semibold shrink-0"
                  >
                    {{ getAvatarInitials(evaluation.client?.name, evaluation.client?.email) }}
                  </div>
                  <span class="text-foreground truncate max-w-[150px]">{{ evaluation.client?.name || 'Unknown' }}</span>
                </div>
              </td>
              <td class="px-4 py-3 align-middle text-muted-foreground">
                {{ evaluation.template?.name || 'N/A' }}
              </td>
              <td class="px-4 py-3 align-middle text-muted-foreground truncate max-w-[150px]">
                {{ evaluation.ticket?.service?.name || 'N/A' }}
              </td>
              <td class="px-4 py-3 align-middle text-muted-foreground whitespace-nowrap">
                {{ formatDate(evaluation.created_at) }}
              </td>
              <td class="px-4 py-3 align-middle text-muted-foreground whitespace-nowrap">
                {{ formatDate(evaluation.submitted_at) }}
              </td>
              <td class="px-4 py-3 align-middle text-right">
                <TableActionMenu v-slot="{ close }">
                  <router-link
                    :to="`/admin/evaluations/results/${evaluation.id}`"
                    @click="close"
                  >
                    <Eye :size="14" />
                    View
                  </router-link>
                  <button
                    type="button"
                    class="text-danger"
                    @click="confirmDelete(evaluation); close()"
                  >
                    <Trash2 :size="14" />
                    Delete
                  </button>
                </TableActionMenu>
              </td>
            </tr>
          </template>
        </tbody>
      </table>

      <!-- Pagination -->
      <div v-if="meta.last_page > 1" class="border-t border-border px-4 py-3 flex items-center justify-between bg-card shrink-0">
        <div class="text-xs text-muted-foreground">
          Showing <span class="font-medium text-foreground font-mono-tabular">{{ (meta.current_page - 1) * meta.per_page + 1 }}</span> to <span class="font-medium text-foreground font-mono-tabular">{{ Math.min(meta.current_page * meta.per_page, meta.total) }}</span> of <span class="font-medium text-foreground font-mono-tabular">{{ meta.total }}</span> results
        </div>
        <div class="flex items-center gap-1">
          <button
            class="btn btn-ghost p-1.5 h-8 w-8"
            :disabled="meta.current_page === 1"
            @click="page = meta.current_page - 1"
            aria-label="Previous page"
          >
            <ChevronLeft :size="14" />
          </button>
          <span class="text-xs font-medium px-2 font-mono-tabular">{{ meta.current_page }} / {{ meta.last_page }}</span>
          <button
            class="btn btn-ghost p-1.5 h-8 w-8"
            :disabled="meta.current_page === meta.last_page"
            @click="page = meta.current_page + 1"
            aria-label="Next page"
          >
            <ChevronRight :size="14" />
          </button>
        </div>
      </div>
    </div>

    <!-- Confirm Delete Modal -->
    <AppConfirmDialog
      v-model:open="deleteModalOpen"
      title="Delete Evaluation Result"
      confirm-label="Delete"
      tone="destructive"
      @confirm="executeDelete"
    >
      <template #description>
        Are you sure you want to delete this evaluation result for ticket <strong class="text-foreground">#{{ evaluationToDelete?.ticket_id?.split('-')[0] }}</strong>? This action cannot be undone.
      </template>
    </AppConfirmDialog>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { 
  Search, RefreshCcw, AlertCircle, Loader2, Eye, Trash2,
  ChevronLeft, ChevronRight, MessageSquare
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import TableActionMenu from '@/components/TableActionMenu.vue';
import AppConfirmDialog from '@/components/AppConfirmDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import { useEvaluationsStore } from '@/stores/evaluations';
import { useUiStore } from '@/stores/ui';

const store = useEvaluationsStore();
const ui = useUiStore();
const search = ref('');
const evaluations = ref([]);
const meta = ref({ current_page: 1, last_page: 1, per_page: 15, total: 0 });
const page = ref(1);
const deleteModalOpen = ref(false);
const evaluationToDelete = ref(null);

const filteredEvaluations = computed(() => {
  if (!search.value) return evaluations.value;
  const q = search.value.toLowerCase();
  return evaluations.value.filter(e => 
    e.ticket_id?.toLowerCase().includes(q) ||
    e.client?.name?.toLowerCase().includes(q)
  );
});

async function load() {
  const result = await store.fetchEvaluations({ page: page.value });
  if (result) {
    evaluations.value = result.data || [];
    if (result.meta) {
      meta.value = result.meta;
    }
  }
}

watch(page, () => {
  load();
});

onMounted(() => {
  load();
});

import { formatDate, getAvatarInitials } from '@/utils/format';

function confirmDelete(evaluation) {
  evaluationToDelete.value = evaluation;
  deleteModalOpen.value = true;
}

async function executeDelete() {
  if (!evaluationToDelete.value) return;
  try {
    await store.deleteEvaluation(evaluationToDelete.value.id);
    ui.toastSuccess('Evaluation result deleted successfully');
    load();
  } catch (e) {
    console.error('Failed to delete evaluation result', e);
    ui.toastError('Failed to delete evaluation result');
  } finally {
    evaluationToDelete.value = null;
  }
}
</script>
