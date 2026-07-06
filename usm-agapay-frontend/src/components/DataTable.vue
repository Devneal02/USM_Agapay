<template>
  <div class="w-full">
    <!-- Search Bar -->
    <div v-if="search" class="mb-3 flex items-center gap-2 bg-muted/60 rounded-lg px-3 py-2 max-w-sm transition-all duration-150 focus-within:ring-2 focus-within:ring-primary/30 focus-within:bg-background border border-border">
      <Search size="14" class="text-muted-foreground shrink-0" />
      <input
        v-model="q"
        :placeholder="searchPlaceholder"
        class="bg-transparent outline-none flex-1 text-sm placeholder:text-muted-foreground focus:ring-0"
      />
    </div>

    <!-- Mobile Cards (opt-in via `useMobileCards`) -->
    <div v-if="useMobileCards" class="md:hidden space-y-3">
      <!-- Loading Skeletons -->
      <template v-if="loading">
        <div
          v-for="i in skeletonRows"
          :key="`card-skel-${i}`"
          class="rounded-lg border border-border bg-card p-4 space-y-3"
          aria-hidden="true"
        >
          <div v-for="c in columns" :key="`card-skel-${i}-${c.key}`" class="space-y-1.5">
            <div class="h-2.5 w-16 rounded bg-muted animate-pulse motion-reduce:animate-none" />
            <div
              :class="[
                'h-3.5 rounded bg-muted animate-pulse motion-reduce:animate-none',
                c.skeletonClass || ''
              ]"
            />
          </div>
        </div>
      </template>

      <!-- Empty State -->
      <div
        v-else-if="paged.length === 0"
        class="rounded-lg border border-border bg-card p-8 text-center text-sm text-muted-foreground"
      >
        {{ emptyMessage }}
      </div>

      <!-- Cards -->
      <article
        v-else
        v-for="row in paged"
        :key="`card-${rowKey(row)}`"
        :class="[
          'rounded-lg border border-border bg-card p-4 transition-colors duration-200 hover:border-emerald-500/50 motion-reduce:transition-none',
          onRowClick ? 'cursor-pointer' : ''
        ]"
        @click="onRowClick ? onRowClick(row) : undefined"
      >
        <dl class="space-y-2.5">
          <div v-for="col in columns" :key="col.key" class="min-w-0">
            <dt class="text-[11px] font-medium uppercase tracking-wider text-muted-foreground">
              {{ col.header }}
            </dt>
            <dd
              :class="[
                'mt-0.5 text-sm text-foreground break-words',
                col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left',
                col.className || ''
              ]"
            >
              <slot :name="col.key" :row="row" :value="getAccessor(col, row)">
                {{ getAccessor(col, row) }}
              </slot>
            </dd>
          </div>
        </dl>
      </article>
    </div>

    <!-- Table -->
    <div :class="['overflow-x-auto border border-border rounded-xl bg-card shadow-sm', useMobileCards ? 'hidden md:block' : '']">
      <table class="w-full text-sm">
        <thead :class="['bg-muted/30', { 'sticky top-0 z-10': stickyHeader }]">
          <tr>
            <th
              v-for="col in columns"
              :key="col.key"
              :style="col.width ? { width: typeof col.width === 'number' ? col.width + 'px' : col.width } : undefined"
              :class="[
                'px-4 py-3 text-[11px] font-semibold text-muted-foreground uppercase tracking-wider border-b border-border',
                col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left',
                col.headerClassName || ''
              ]"
            >
              <button
                v-if="col.sortable"
                @click="toggleSort(col.key)"
                class="inline-flex items-center gap-1 hover:text-foreground transition-colors duration-150 active:scale-95 transform-gpu focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded"
              >
                {{ col.header }}
                <ChevronUp v-if="sortKey === col.key && sortDir === 'asc'" size="12" />
                <ChevronDown v-else-if="sortKey === col.key && sortDir === 'desc'" size="12" />
                <ChevronsUpDown v-else size="12" class="opacity-40" />
              </button>
              <span v-else>{{ col.header }}</span>
            </th>
          </tr>
        </thead>
        <tbody>
          <!-- Loading Skeletons -->
          <template v-if="loading">
            <tr
              v-for="i in skeletonRows"
              :key="`skel-${i}`"
              class="border-b border-border last:border-b-0"
            >
              <td
                v-for="c in columns"
                :key="c.key"
                :class="[
                  'px-4 py-3',
                  colWidthClass(c)
                ]"
              >
                  <div
                    :class="[
                      'h-3 rounded bg-muted animate-pulse motion-reduce:animate-none',
                      c.skeletonClass || ''
                    ]"
                />
              </td>
            </tr>
          </template>

          <!-- Empty State -->
          <tr v-else-if="paged.length === 0">
            <td :colspan="columns.length" class="px-4 py-10 text-center text-sm text-muted-foreground">
              {{ emptyMessage }}
            </td>
          </tr>

          <!-- Rows -->
          <template v-else>
            <tr
              v-for="row in paged"
              :key="rowKey(row)"
              @click="onRowClick ? onRowClick(row) : undefined"
              :class="[
                'border-b border-border last:border-b-0 hover:bg-muted/40 transition-colors duration-150',
                onRowClick ? 'cursor-pointer' : ''
              ]"
            >
              <td
                v-for="col in columns"
                :key="col.key"
                :class="[
                  'px-4 py-3 text-sm text-foreground',
                  col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left',
                  col.className || ''
                ]"
              >
                <slot :name="col.key" :row="row" :value="getAccessor(col, row)">
                  {{ getAccessor(col, row) }}
                </slot>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="pageCount > 1" class="flex items-center justify-between mt-4 text-xs text-muted-foreground">
      <span class="tabular-nums">
        Showing {{ page * pageSize + 1 }}–{{ Math.min((page + 1) * pageSize, sorted.length) }} of {{ sorted.length }}
      </span>
      <div class="flex items-center gap-1">
        <button
          :disabled="page === 0"
          @click="page = Math.max(0, page - 1)"
          class="p-1.5 rounded-lg hover:bg-muted/60 transition-colors duration-150 active:scale-90 transform-gpu disabled:opacity-30 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          aria-label="Previous page"
        >
          <ChevronLeft size="14" />
        </button>
        <div class="flex items-center gap-0.5 px-1">
          <span
            v-for="p in visiblePages"
            :key="p"
            @click="page = p - 1"
            :class="[
              'w-7 h-7 flex items-center justify-center rounded-md text-xs font-medium cursor-pointer transition-colors duration-150',
              p === page + 1
                ? 'bg-primary text-primary-foreground'
                : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground'
            ]"
          >{{ p }}</span>
        </div>
        <button
          :disabled="page >= pageCount - 1"
          @click="page = Math.min(pageCount - 1, page + 1)"
          class="p-1.5 rounded-lg hover:bg-muted/60 transition-colors duration-150 active:scale-90 transform-gpu disabled:opacity-30 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          aria-label="Next page"
        >
          <ChevronRight size="14" />
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { ChevronUp, ChevronDown, ChevronsUpDown, ChevronLeft, ChevronRight, Search } from 'lucide-vue-next';

const props = defineProps({
  columns: { type: Array, required: true },
  rows: { type: Array, required: true },
  rowKey: { type: Function, required: true },
  onRowClick: { type: Function, default: null },
  pageSize: { type: Number, default: 10 },
  search: { type: Boolean, default: false },
  searchPlaceholder: { type: String, default: 'Search…' },
  searchFn: { type: Function, default: null },
  emptyMessage: { type: String, default: 'No results' },
  loading: { type: Boolean, default: false },
  stickyHeader: { type: Boolean, default: false },
  skeletonRows: { type: Number, default: 5 },
  useMobileCards: { type: Boolean, default: false }
});

const sortKey = ref(null);
const sortDir = ref('asc');
const page = ref(0);
const q = ref('');

watch(q, () => {
  page.value = 0;
});

const getAccessor = (col, row) => {
  return col.accessor ? col.accessor(row) : row[col.key];
};

const colWidthClass = (col) => {
  if (!col.width) return '';
  if (typeof col.width === 'number') return `w-[${col.width}px]`;
  return '';
};

const filtered = computed(() => {
  if (!q.value.trim()) return props.rows;
  if (props.searchFn) return props.rows.filter(r => props.searchFn(r, q.value.toLowerCase()));
  return props.rows.filter(r => JSON.stringify(r).toLowerCase().includes(q.value.toLowerCase()));
});

const sorted = computed(() => {
  if (!sortKey.value) return filtered.value;
  const col = props.columns.find(c => c.key === sortKey.value);
  if (!col) return filtered.value;
  
  return [...filtered.value].sort((a, b) => {
    const av = getAccessor(col, a);
    const bv = getAccessor(col, b);
    if (av === bv) return 0;
    const cmp = av < bv ? -1 : 1;
    return sortDir.value === 'asc' ? cmp : -cmp;
  });
});

const pageCount = computed(() => Math.max(1, Math.ceil(sorted.value.length / props.pageSize)));

const paged = computed(() => {
  return sorted.value.slice(page.value * props.pageSize, page.value * props.pageSize + props.pageSize);
});

const visiblePages = computed(() => {
  const total = pageCount.value;
  const current = page.value + 1;
  const pages = [];
  let start = Math.max(1, current - 2);
  let end = Math.min(total, current + 2);
  if (end - start < 4) {
    if (start === 1) {
      end = Math.min(total, start + 4);
    } else {
      start = Math.max(1, end - 4);
    }
  }
  for (let i = start; i <= end; i++) {
    pages.push(i);
  }
  return pages;
});

const toggleSort = (key) => {
  if (sortKey.value === key) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortKey.value = key;
    sortDir.value = 'asc';
  }
};
</script>
