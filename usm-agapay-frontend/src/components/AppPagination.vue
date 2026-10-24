<template>
  <div
    v-if="totalPages > 0"
    :class="[
      'px-3.5 sm:px-5 py-2.5 sm:py-3 border-t border-border flex flex-wrap items-center justify-between gap-2',
      customClass
    ]"
  >
    <div class="text-[11px] sm:text-xs text-muted-foreground flex items-center gap-1.5">
      <span>Page {{ currentPage }} of {{ totalPages }}</span>
      <span v-if="totalItems !== null && totalItems !== undefined && itemLabel" class="text-muted-foreground/60">&middot;</span>
      <span v-if="totalItems !== null && totalItems !== undefined && itemLabel">
        {{ totalItems }} {{ itemLabel }}
      </span>
    </div>

    <div class="flex flex-wrap items-center gap-1">
      <button
        type="button"
        :disabled="currentPage <= 1 || disabled"
        class="p-1 sm:p-1.5 rounded-md border border-border disabled:opacity-30 hover:bg-muted transition-colors flex items-center justify-center cursor-pointer disabled:cursor-not-allowed text-foreground"
        @click="changePage(currentPage - 1)"
        aria-label="Previous page"
      >
        <ChevronLeft :size="14" class="sm:size-4" />
      </button>

      <button
        v-for="(p, index) in visiblePages"
        :key="`page-${p}-${index}`"
        type="button"
        :disabled="disabled || p === '...'"
        :class="[
          'px-2 sm:px-3 py-1 sm:py-1.5 text-xs rounded-md border transition-colors font-medium',
          p === currentPage
            ? 'bg-primary text-primary-foreground border-primary cursor-default'
            : p === '...'
            ? 'border-transparent text-muted-foreground cursor-default px-1 sm:px-1.5'
            : 'border-border hover:bg-muted text-foreground cursor-pointer'
        ]"
        @click="p !== '...' && changePage(p)"
      >
        {{ p }}
      </button>

      <button
        type="button"
        :disabled="currentPage >= totalPages || disabled"
        class="p-1 sm:p-1.5 rounded-md border border-border disabled:opacity-30 hover:bg-muted transition-colors flex items-center justify-center cursor-pointer disabled:cursor-not-allowed text-foreground"
        @click="changePage(currentPage + 1)"
        aria-label="Next page"
      >
        <ChevronRight :size="14" class="sm:size-4" />
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
  currentPage: {
    type: Number,
    required: true,
    default: 1
  },
  totalPages: {
    type: Number,
    required: true,
    default: 1
  },
  totalItems: {
    type: Number,
    default: null
  },
  itemLabel: {
    type: String,
    default: ''
  },
  disabled: {
    type: Boolean,
    default: false
  },
  customClass: {
    type: String,
    default: ''
  }
});

const emit = defineEmits(['change', 'update:currentPage']);

const visiblePages = computed(() => {
  const total = Number(props.totalPages) || 1;
  const current = Number(props.currentPage) || 1;

  if (total <= 7) {
    return Array.from({ length: total }, (_, i) => i + 1);
  }

  const pages = [];
  if (current <= 4) {
    pages.push(1, 2, 3, 4, 5, '...', total);
  } else if (current >= total - 3) {
    pages.push(1, '...', total - 4, total - 3, total - 2, total - 1, total);
  } else {
    pages.push(1, '...', current - 1, current, current + 1, '...', total);
  }
  return pages;
});

function changePage(page) {
  if (props.disabled || page < 1 || page > props.totalPages || page === props.currentPage) return;
  emit('change', page);
  emit('update:currentPage', page);
}
</script>
