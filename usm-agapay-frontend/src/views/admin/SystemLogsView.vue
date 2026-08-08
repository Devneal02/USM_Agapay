<template>
  <div class="app-page">
    <AppPageHeader
      kicker="System"
      title="System Logs"
      subtitle="Read-only view of backend application logs (storage/logs/laravel.log)."
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          :disabled="logs.loading"
          @click="load"
        >
          <RefreshCcw :size="16" aria-hidden="true" :class="logs.loading ? 'animate-spin' : ''" />
          Refresh
        </button>
      </template>
    </AppPageHeader>

    <div class="flex flex-col">
      <!-- â”€â”€ Filter Toolbar â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ -->
      <div class="toolbar" aria-label="System log filters">
        <div class="relative min-w-0 flex-1 w-full sm:w-auto">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
          <input
            v-model.trim="filters.search"
            type="search"
            class="input pl-9"
            placeholder="Search messagesâ€¦"
          >
        </div>

        <div class="flex flex-wrap gap-1.5 sm:gap-2.5 w-full sm:w-auto">
          <select v-model="filters.level" class="select flex-1 basis-32 sm:max-w-[155px]" aria-label="Filter by level">
            <option value="">All levels</option>
            <option v-for="lvl in levels" :key="lvl" :value="lvl">{{ lvl }}</option>
          </select>
        </div>

        <button
          v-if="hasActiveFilters"
          type="button"
          class="text-xs text-muted-foreground hover:text-foreground self-center px-2"
          @click="reset"
        >
          <RotateCcw :size="14" class="mr-1 inline-block" aria-hidden="true" />
          Reset
        </button>
      </div>

      <div class="w-full">
        <div v-if="logs.error" class="error-strip mb-4 mt-4" role="alert">
          <AlertCircle :size="18" aria-hidden="true" />
          <span>{{ logs.error }}</span>
        </div>

        <!-- Mobile log card list (under md) -->
        <div class="md:hidden space-y-3 mt-4">
          <div v-if="logs.loading" class="space-y-3" aria-busy="true" aria-live="polite">
            <SkeletonLoader
              v-for="n in 4"
              :key="`log-mob-skel-${n}`"
              type="card"
            />
          </div>

          <article
            v-for="(log, index) in logs.items"
            v-else
            :key="`log-mob-${index}-${log.timestamp}`"
            class="rounded-lg border border-border bg-card p-4 space-y-2.5"
          >
            <div class="flex items-start justify-between gap-2">
              <span :class="['inline-flex items-center border rounded-full px-2 py-0.5 text-xs font-medium', getLevelColor(log.level)]">{{ log.level }}</span>
              <span class="text-xs tabular-nums text-muted-foreground shrink-0">{{ formatDateTime(log.timestamp) }}</span>
            </div>
            <p class="font-mono text-xs text-foreground break-words">{{ log.message }}</p>
            <div v-if="log.context" class="pt-1 border-t border-border/60">
              <button
                type="button"
                class="btn btn-ghost text-xs min-h-[44px] w-full"
                :aria-expanded="expanded[`mob-${index}`] === true"
                :aria-controls="`log-context-mob-${index}`"
                @click="toggle(index, 'mob')"
              >
                <ChevronRight
                  :size="14"
                  aria-hidden="true"
                  :class="['transition-transform', expanded[`mob-${index}`] ? 'rotate-90' : '']"
                />
                {{ expanded[`mob-${index}`] ? 'Hide' : 'View stack trace' }}
              </button>
              <pre
                v-if="expanded[`mob-${index}`]"
                :id="`log-context-mob-${index}`"
                class="mt-2 overflow-x-auto rounded bg-muted p-3 text-xs text-muted-foreground"
              >{{ log.context }}</pre>
            </div>
          </article>

          <EmptyState
            v-if="!logs.loading && !logs.items.length"
            variant="editorial"
            title="No log entries found"
            description="The application log is empty or nothing matches the current filters."
          >
            <template #icon><FileWarning :size="22" /></template>
          </EmptyState>
        </div>

        <!-- Desktop log table (md+) -->
        <div class="table-wrap hidden md:block">
          <table class="data-table">
            <thead>
              <tr>
                <th>Timestamp</th>
                <th>Level</th>
                <th>Message</th>
                <th>Stack Trace</th>
              </tr>
            </thead>
            <tbody>
              <template v-if="logs.loading">
                <tr>
                  <td :colspan="4" class="p-0">
                    <SkeletonLoader type="table-row" :lines="5" />
                  </td>
                </tr>
              </template>
              <template v-else>
                <template v-for="(log, index) in logs.items" :key="`log-${index}-${log.timestamp}`">
                  <tr class="row-hover">
                    <td class="text-xs tabular-nums text-muted-foreground whitespace-nowrap">{{ formatDateTime(log.timestamp) }}</td>
                    <td>
                      <span :class="['inline-flex items-center border rounded-full px-2 py-0.5 text-xs font-medium', getLevelColor(log.level)]">{{ log.level }}</span>
                    </td>
                    <td class="text-xs text-foreground break-words max-w-[600px]">
                      <code class="font-mono">{{ log.message }}</code>
                    </td>
                    <td>
                      <button
                        v-if="log.context"
                        type="button"
                        class="btn btn-ghost text-xs"
                        :aria-expanded="expanded[index] === true"
                        :aria-controls="`log-context-${index}`"
                        @click="toggle(index, 'desk')"
                      >
                        <ChevronRight
                          :size="14"
                          aria-hidden="true"
                          :class="['transition-transform', expanded[index] ? 'rotate-90' : '']"
                        />
                        {{ expanded[index] ? 'Hide' : 'View' }}
                      </button>
                      <span v-else class="text-xs text-muted-foreground">â€”</span>
                    </td>
                  </tr>
                  <tr v-if="expanded[index]">
                    <td colspan="4" class="bg-muted/40">
                      <pre
                        :id="`log-context-${index}`"
                        class="overflow-x-auto rounded border border-border bg-card p-3 text-xs font-mono text-muted-foreground shadow-sm"
                      >{{ log.context }}</pre>
                    </td>
                  </tr>
                </template>
                <tr v-if="!logs.items.length">
                  <td colspan="4">
                    <EmptyState
                      variant="editorial"
                      title="No log entries found"
                      description="The application log is empty or nothing matches the current filters."
                    >
                      <template #icon><FileWarning :size="22" /></template>
                    </EmptyState>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>

        <nav v-if="logs.pagination.last_page > 1" class="mt-4 flex items-center justify-between text-xs text-muted-foreground" aria-label="System log pagination">
          <span>
            Page {{ logs.pagination.current_page }} of {{ logs.pagination.last_page }}
            Â· {{ logs.pagination.total }} entries
          </span>
          <div class="flex items-center gap-2">
            <button
              type="button"
              class="btn btn-ghost"
              :disabled="logs.pagination.current_page <= 1 || logs.loading"
              @click="gotoPage(logs.pagination.current_page - 1)"
            >
              <ChevronLeft :size="14" aria-hidden="true" />
              Previous
            </button>
            <button
              type="button"
              class="btn btn-ghost"
              :disabled="logs.pagination.current_page >= logs.pagination.last_page || logs.loading"
              @click="gotoPage(logs.pagination.current_page + 1)"
            >
              Next
              <ChevronRight :size="14" aria-hidden="true" />
            </button>
          </div>
        </nav>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import {
    AlertCircle,
    ChevronLeft,
    ChevronRight,
    FileWarning,
    RefreshCcw,
    RotateCcw,
    Search,
} from 'lucide-vue-next';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { useSystemLogsStore } from '@/stores/systemLogs';
import { formatDateTime } from '@/utils/format';

const logs = useSystemLogsStore();
const filters = reactive({
    level: '',
    search: '',
});
const expanded = reactive({});
const page = ref(1);

const levels = ['DEBUG', 'INFO', 'NOTICE', 'WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'];

const hasActiveFilters = computed(() => filters.level || filters.search);

const getLevelColor = (level) => {
    if (level === 'ERROR' || level === 'CRITICAL' || level === 'ALERT' || level === 'EMERGENCY') {
        return 'bg-red-50 text-red-700 border-red-200 dark:bg-red-900/30 dark:text-red-400 dark:border-red-800/50';
    }
    if (level === 'WARNING' || level === 'NOTICE') {
        return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800/50';
    }
    if (level === 'DEBUG') {
        return 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700';
    }
    return 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800/50';
};

let timer = null;

watch(filters, () => {
    window.clearTimeout(timer);
    page.value = 1;
    timer = window.setTimeout(load, 250);
}, { deep: true });

onMounted(load);

function load() {
    return logs.fetchLogs({
        level: filters.level || undefined,
        search: filters.search || undefined,
        page: page.value,
        per_page: 25,
    });
}

function reset() {
    filters.level = '';
    filters.search = '';
    page.value = 1;
    load();
}

function gotoPage(target) {
    page.value = target;
    load();
}

function toggle(index, scope) {
    const key = scope === 'mob' ? `mob-${index}` : index;
    expanded[key] = !expanded[key];
}
</script>
