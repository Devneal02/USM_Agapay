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

    <div class="grid grid-cols-1 lg:grid-cols-[260px_1fr] gap-4">
      <aside class="editorial-card p-4 space-y-4 h-fit" aria-label="Audit log filters">
        <div>
          <SectionLabel>Filter</SectionLabel>
          <CardHeading class="mt-0.5 text-base">Narrow the log</CardHeading>
        </div>

        <FeedbackInput label="Action" input-id="audit-action">
          <template #default="{ inputId }">
            <input
              :id="inputId"
              v-model.trim="filters.action"
              type="search"
              class="input"
              placeholder="e.g. user.status_changed"
              list="audit-action-suggestions"
            >
            <datalist id="audit-action-suggestions">
              <option v-for="action in actionSuggestions" :key="action" :value="action" />
            </datalist>
          </template>
        </FeedbackInput>

        <FeedbackInput label="Entity type" input-id="audit-entity-type">
          <template #default="{ inputId }">
            <input
              :id="inputId"
              v-model.trim="filters.entity_type"
              type="search"
              class="input"
              placeholder="e.g. User, Ticket"
            >
          </template>
        </FeedbackInput>

        <FeedbackInput label="Actor user ID" input-id="audit-actor-id" hint="Numeric user ID">
          <template #default="{ inputId }">
            <input
              :id="inputId"
              v-model.number="filters.actor_id"
              type="number"
              min="1"
              class="input"
              placeholder="e.g. 42"
            >
          </template>
        </FeedbackInput>

        <div class="grid grid-cols-2 gap-2">
          <FeedbackInput label="From" input-id="audit-from">
            <template #default="{ inputId }">
              <input :id="inputId" v-model="filters.from_date" type="date" class="input">
            </template>
          </FeedbackInput>
          <FeedbackInput label="To" input-id="audit-to">
            <template #default="{ inputId }">
              <input :id="inputId" v-model="filters.to_date" type="date" class="input">
            </template>
          </FeedbackInput>
        </div>

        <button type="button" class="btn btn-ghost w-full" @click="reset">Reset filters</button>
      </aside>

      <div>
        <div v-if="audit.error" class="error-strip mb-4" role="alert">
          <AlertCircle :size="18" aria-hidden="true" />
          <span>{{ audit.error }}</span>
        </div>

        <!-- Mobile audit log card list (under md) -->
        <div class="md:hidden space-y-3">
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
              <p class="font-medium text-foreground truncate">{{ log.actor?.name ?? 'System' }}</p>
              <span class="text-xs tabular-nums text-muted-foreground shrink-0">{{ formatDateTime(log.created_at) }}</span>
            </div>
            <SectionLabel tag="span" font="mono" mb="0">{{ log.action }}</SectionLabel>
            <dl class="text-xs space-y-1">
              <div class="flex items-center justify-between gap-2">
                <dt class="text-muted-foreground">Entity</dt>
                <dd class="text-right text-foreground truncate max-w-[60%]">
                  {{ log.entity_type }} · <span class="font-mono tabular-nums">{{ log.entity_id }}</span>
                </dd>
              </div>
              <div class="flex items-center justify-between gap-2">
                <dt class="text-muted-foreground">IP</dt>
                <dd class="text-right text-foreground">{{ log.ip_address ?? '—' }}</dd>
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
                <th>Time</th>
                <th>Action</th>
                <th>Actor</th>
                <th>Entity</th>
                <th>IP</th>
                <th>Metadata</th>
              </tr>
            </thead>
            <tbody>
              <template v-if="audit.loading">
                <tr>
                  <td :colspan="6" class="p-0">
                    <SkeletonLoader type="table-row" :lines="5" />
                  </td>
                </tr>
              </template>
              <template v-else>
                <template v-for="log in audit.items" :key="log.id">
                  <tr class="row-hover">
                    <td class="text-xs tabular-nums text-muted-foreground">{{ formatDateTime(log.created_at) }}</td>
                    <td>
                      <SectionLabel tag="span" font="mono" mb="0">{{ log.action }}</SectionLabel>
                    </td>
                    <td>
                      <p class="font-medium text-foreground">{{ log.actor?.name ?? 'System' }}</p>
                      <p class="text-xs text-muted-foreground">{{ log.actor?.email ?? '' }}</p>
                    </td>
                    <td class="text-xs text-muted-foreground">
                      {{ log.entity_type }}<br>
                      <span class="font-mono tabular-nums">{{ log.entity_id }}</span>
                    </td>
                    <td class="text-xs text-muted-foreground">{{ log.ip_address ?? '—' }}</td>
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
                        {{ expanded[log.id] ? 'Hide' : 'View metadata' }}
                      </button>
                    </td>
                  </tr>
                  <tr v-if="expanded[log.id]">
                    <td colspan="6" class="bg-muted/40">
                      <pre :id="`audit-payload-${log.id}`" class="overflow-x-auto rounded bg-muted p-3 text-xs text-muted-foreground">{{ formatPayload(log.payload) }}</pre>
                    </td>
                  </tr>
                </template>
                <tr v-if="!audit.items.length">
                  <td colspan="6">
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
            · {{ audit.pagination.total }} entries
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
import { onMounted, reactive, ref, watch } from 'vue';
import {
    AlertCircle,
    ChevronLeft,
    ChevronRight,
    FileClock,
    RefreshCcw,
} from 'lucide-vue-next';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import EmptyState from '@/components/EmptyState.vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import SectionLabel from '@/components/SectionLabel.vue';
import CardHeading from '@/components/CardHeading.vue';
import FeedbackInput from '@/components/animations/FeedbackInput.vue';
import { useAuditStore } from '@/stores/audit';
import { formatDateTime } from '@/utils/format';

const audit = useAuditStore();
const filters = reactive({
    action: '',
    entity_type: '',
    actor_id: null,
    from_date: '',
    to_date: '',
});
const expanded = reactive({});
const page = ref(1);

const actionSuggestions = [
    'user.status_changed',
    'user.updated',
    'ticket.claimed',
    'ticket.resolved',
    'office.staff_assigned',
    'office.staff_removed',
    'spam.ticket_flagged',
];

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
        entity_type: filters.entity_type || undefined,
        actor_id: filters.actor_id || undefined,
        from_date: filters.from_date || undefined,
        to_date: filters.to_date || undefined,
        page: page.value,
        per_page: 25,
    });
}

function reset() {
    filters.action = '';
    filters.entity_type = '';
    filters.actor_id = null;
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
