<template>
  <div class="app-page">
    <AppPageHeader
      kicker="Security"
      title="Audit Logs"
      subtitle="Immutable records for ticket actions, evaluations, user changes, restrictions, and administrative events."
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          :disabled="audit.loading"
          @click="load"
        >
          <RefreshCcw :size="16" aria-hidden="true" :class="audit.loading ? 'animate-spin' : ''" />
          Refresh
        </button>
      </template>
    </AppPageHeader>

    <div class="flex flex-col">
      <!-- â”€â”€ Filter Toolbar â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ -->
      <div class="toolbar" aria-label="Audit log filters">
        <div class="relative min-w-0 flex-1 w-full sm:w-auto">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
          <input
            v-model.trim="filters.action"
            type="search"
            class="input pl-9"
            placeholder="Search actionâ€¦"
            list="audit-action-suggestions"
          >
          <datalist id="audit-action-suggestions">
            <option v-for="action in actionSuggestions" :key="action" :value="action" />
          </datalist>
        </div>

        <div class="flex flex-wrap gap-1.5 sm:gap-2.5 w-full sm:w-auto">
          <select v-model="filters.module" class="select flex-1 basis-32 sm:max-w-[155px]" aria-label="Filter by module">
            <option value="">All modules</option>
            <option v-for="mod in moduleOptions" :key="mod" :value="mod">{{ mod }}</option>
          </select>

          <select v-model="filters.entity_type" class="select flex-1 basis-32 sm:max-w-[155px]" aria-label="Filter by entity type">
            <option value="">All entities</option>
            <option v-for="et in entityTypeOptions" :key="et" :value="et">{{ et }}</option>
          </select>

          <div class="flex flex-wrap items-center gap-1.5">
            <input v-model="filters.from_date" type="date" class="input flex-1 min-w-0 max-w-[150px]" aria-label="From date">
            <span class="text-xs text-muted-foreground">â€“</span>
            <input v-model="filters.to_date" type="date" class="input flex-1 min-w-0 max-w-[150px]" aria-label="To date">
          </div>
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
        <div v-if="audit.error" class="error-strip mb-4 mt-4" role="alert">
          <AlertCircle :size="18" aria-hidden="true" />
          <span>{{ audit.error }}</span>
        </div>

        <!-- Mobile audit log card list (under md) -->
        <div class="md:hidden space-y-3 mt-4">
          <div v-if="audit.loading" class="space-y-3" aria-busy="true" aria-live="polite">
            <SkeletonLoader
              v-for="n in 4"
              :key="`audit-mob-skel-${n}`"
              type="card"
            />
          </div>

          <article
            v-for="log in audit.items"
            v-else
            :key="`audit-mob-${log.id}`"
            class="rounded-lg border border-border bg-card p-4 space-y-2.5"
          >
            <div class="flex items-start justify-between gap-2">
              <p class="font-medium text-foreground truncate min-w-0">{{ log.actor?.name ?? 'System' }}</p>
              <span class="text-xs tabular-nums text-muted-foreground shrink-0">{{ formatDateTime(log.created_at) }}</span>
            </div>
            <div class="mt-2 mb-3">
              <span :class="['inline-flex items-center border rounded-full px-2 py-0.5 text-xs font-medium', getActionColor(log.action)]">{{ formatActionText(log.action) }}</span>
            </div>
            <dl class="text-xs space-y-1">
              <div class="flex items-center justify-between gap-2">
                <dt class="text-muted-foreground">Module</dt>
                <dd class="text-right text-foreground truncate max-w-[60%]">
                  {{ log.module }}
                </dd>
              </div>
              <div class="flex items-center justify-between gap-2">
                <dt class="text-muted-foreground">Description</dt>
                <dd class="text-right text-foreground">{{ formatDescription(log.description ?? log.action) }}</dd>
              </div>
              <div class="flex items-center justify-between gap-2">
                <dt class="text-muted-foreground">IP</dt>
                <dd class="text-right text-foreground">{{ log.ip_address ?? '-' }}</dd>
              </div>
            </dl>
            <div class="pt-1 border-t border-border/60">
              <button
                type="button"
                class="btn btn-ghost text-xs min-h-[44px] w-full"
                :aria-expanded="expanded[log.id] === true"
                :aria-controls="`audit-payload-mob-${log.id}`"
                @click="togglePayload(log.id)"
              >
                <ChevronRight
                  :size="14"
                  aria-hidden="true"
                  :class="['transition-transform', expanded[log.id] ? 'rotate-90' : '']"
                />
                {{ expanded[log.id] ? 'Hide' : 'View metadata' }}
              </button>
              <pre
                v-if="expanded[log.id]"
                :id="`audit-payload-mob-${log.id}`"
                class="mt-2 overflow-x-auto rounded bg-muted p-3 text-xs text-muted-foreground"
              >{{ formatPayload(log.payload) }}</pre>
            </div>
          </article>

          <EmptyState
            v-if="!audit.loading && !audit.items.length"
            variant="editorial"
            title="No audit logs found"
            description="Try changing the filters or perform an audited action."
          >
            <template #icon><FileClock :size="22" /></template>
          </EmptyState>
        </div>

        <!-- Desktop audit log table (md+) -->
        <div class="table-wrap hidden md:block">
          <table class="data-table">
            <thead>
              <tr>
                <th>Action</th>
                <th>Module</th>
                <th>Description</th>
                <th>User</th>
                <th>IP Address</th>
                <th>Created At</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <template v-if="audit.loading">
                <tr>
                  <td :colspan="7" class="p-0">
                    <SkeletonLoader type="table-row" :lines="5" />
                  </td>
                </tr>
              </template>
              <template v-else>
                <template v-for="log in audit.items" :key="log.id">
                  <tr class="row-hover">
                    <td>
                      <span :class="['inline-flex items-center border rounded-full px-2 py-0.5 text-xs font-medium', getActionColor(log.action)]">{{ formatActionText(log.action) }}</span>
                    </td>
                    <td class="font-medium text-foreground">
                      {{ log.module }}
                    </td>
                    <td class="text-sm text-foreground">
                      {{ formatDescription(log.description ?? log.action) }}
                    </td>
                    <td>
                      <p class="font-medium text-foreground">{{ log.actor?.name ?? 'System' }}</p>
                      <p class="text-xs text-muted-foreground">{{ log.actor?.email ?? '' }}</p>
                    </td>
                    <td class="text-xs text-muted-foreground">{{ log.ip_address ?? '-' }}</td>
                    <td class="text-xs tabular-nums text-muted-foreground">{{ formatDateTime(log.created_at) }}</td>
                    <td>
                      <button
                        type="button"
                        class="btn btn-ghost text-xs"
                        :aria-expanded="expanded[log.id] === true"
                        :aria-controls="`audit-payload-${log.id}`"
                        @click="togglePayload(log.id)"
                      >
                        <ChevronRight
                          :size="14"
                          aria-hidden="true"
                          :class="['transition-transform', expanded[log.id] ? 'rotate-90' : '']"
                        />
                        {{ expanded[log.id] ? 'Hide' : 'View' }}
                      </button>
                    </td>
                  </tr>
                  <tr v-if="expanded[log.id]">
                    <td colspan="7" class="bg-muted/40">
                      <div class="p-4 space-y-2">
                        <div class="flex items-center gap-3 text-xs text-muted-foreground">
                          <span class="font-medium">Action:</span>
                          <code class="rounded bg-muted px-1.5 py-0.5 font-mono">{{ log.action }}</code>
                          <span class="font-medium">Entity:</span>
                          <span>{{ log.entity_type }} <span class="font-mono">{{ log.entity_id }}</span></span>
                        </div>
                        <pre :id="`audit-payload-${log.id}`" class="overflow-x-auto rounded border border-border bg-card p-3 text-xs font-mono text-muted-foreground shadow-sm">{{ formatPayload(log.payload) }}</pre>
                      </div>
                    </td>
                  </tr>
                </template>
                <tr v-if="!audit.items.length">
                  <td colspan="7">
                    <EmptyState
                      variant="editorial"
                      title="No audit logs found"
                      description="Try changing the filters or perform an audited action."
                    >
                      <template #icon><FileClock :size="22" /></template>
                    </EmptyState>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>

        <nav v-if="audit.pagination.last_page > 1" class="mt-4 flex items-center justify-between text-xs text-muted-foreground" aria-label="Audit log pagination">
          <span>
            Page {{ audit.pagination.current_page }} of {{ audit.pagination.last_page }}
            Â· {{ audit.pagination.total }} entries
          </span>
          <div class="flex items-center gap-2">
            <button
              type="button"
              class="btn btn-ghost"
              :disabled="audit.pagination.current_page <= 1 || audit.loading"
              @click="gotoPage(audit.pagination.current_page - 1)"
            >
              <ChevronLeft :size="14" aria-hidden="true" />
              Previous
            </button>
            <button
              type="button"
              class="btn btn-ghost"
              :disabled="audit.pagination.current_page >= audit.pagination.last_page || audit.loading"
              @click="gotoPage(audit.pagination.current_page + 1)"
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
    FileClock,
    RefreshCcw,
    RotateCcw,
    Search,
} from 'lucide-vue-next';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { useAuditStore } from '@/stores/audit';
import { formatDateTime } from '@/utils/format';

const audit = useAuditStore();
const filters = reactive({
    action: '',
    module: '',
    entity_type: '',
    from_date: '',
    to_date: '',
});
const expanded = reactive({});
const page = ref(1);

const moduleOptions = [
    'Authentication',
    'User Management',
    'Office Management',
    'Tickets',
    'Services',
    'Evaluations',
    'Access Control',
    'ARTA Compliance',
    'FAQ Management',
];

const entityTypeOptions = [
    'User',
    'Ticket',
    'Office',
    'Service',
    'Role',
    'EvaluationTemplate',
    'TicketEvaluation',
    'ARTAMetric',
];

const actionSuggestions = [
    'auth.login',
    'auth.logout',
    'auth.login_failed',
    'user.created',
    'user.deleted',
    'user.status_changed',
    'user.role_changed',
    'user.updated',
    'ticket.status_changed',
    'ticket.claimed',
    'ticket.resolved',
    'ticket.transferred',
    'ticket.assigned',
    'ticket.deleted',
    'evaluation_template.created',
    'staff.added',
    'staff.removed',
    'role.permissions_changed',
];

const hasActiveFilters = computed(() =>
    filters.action || filters.module || filters.entity_type || filters.from_date || filters.to_date
);

const formatActionText = (action) => {
    if (!action) return 'Unknown';
    return action.split(/[._]/).map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
};

const formatDescription = (desc) => {
    if (!desc) return '';
    return desc.replace(/\b(system_admin|office_admin|service_staff)\b/g, (match) => {
        return match.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
    });
};

const getActionColor = (action) => {
    if (!action) return 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700';
    const lower = action.toLowerCase();
    if (lower.includes('create') || lower.includes('add')) return 'bg-green-50 text-green-700 border-green-200 dark:bg-green-900/30 dark:text-green-400 dark:border-green-800/50';
    if (lower.includes('update') || lower.includes('edit') || lower.includes('change')) return 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800/50';
    if (lower.includes('delete') || lower.includes('remove')) return 'bg-red-50 text-red-700 border-red-200 dark:bg-red-900/30 dark:text-red-400 dark:border-red-800/50';
    return 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-900/30 dark:text-purple-400 dark:border-purple-800/50';
};

let timer = null;

watch(filters, () => {
    window.clearTimeout(timer);
    page.value = 1;
    timer = window.setTimeout(load, 250);
}, { deep: true });

onMounted(load);

function load() {
    return audit.fetchAuditLogs({
        action: filters.action || undefined,
        module: filters.module || undefined,
        entity_type: filters.entity_type || undefined,
        from_date: filters.from_date || undefined,
        to_date: filters.to_date || undefined,
        page: page.value,
        per_page: 25,
    });
}

function reset() {
    filters.action = '';
    filters.module = '';
    filters.entity_type = '';
    filters.from_date = '';
    filters.to_date = '';
    page.value = 1;
    load();
}

function gotoPage(target) {
    page.value = target;
    load();
}

function togglePayload(id) {
    expanded[id] = ! expanded[id];
}

function formatPayload(payload) {
    return JSON.stringify(payload ?? {}, null, 2);
}
</script>
