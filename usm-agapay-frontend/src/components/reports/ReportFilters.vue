<template>
  <div class="panel mb-6">
    <div class="flex flex-wrap items-end gap-3 md:gap-4 p-4 md:p-5">
      <div v-if="showOffice" class="filter-group w-[calc(50%-6px)] sm:w-[180px]">
        <label class="filter-label">{{ t('performance.filters.office') }}</label>
        <select
          :value="filters.office_id"
          @change="updateFilter('office_id', $event.target.value)"
          class="filter-select w-full"
        >
          <option value="">{{ t('performance.filters.all') }}</option>
          <option v-for="o in officesStore.items" :key="o.id" :value="o.id">{{ o.name }}</option>
        </select>
      </div>
      <div v-if="showStatus" class="filter-group w-[calc(50%-6px)] sm:w-[180px]">
        <label class="filter-label">{{ t('performance.filters.status') }}</label>
        <select
          :value="filters.status"
          @change="updateFilter('status', $event.target.value)"
          class="filter-select w-full"
        >
          <option value="">{{ t('performance.filters.all') }}</option>
          <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
        </select>
      </div>
      <div v-if="showCategory" class="filter-group w-[calc(50%-6px)] sm:w-[180px]">
        <label class="filter-label">{{ t('performance.filters.category') }}</label>
        <select
          :value="filters.category"
          @change="updateFilter('category', $event.target.value)"
          class="filter-select w-full"
        >
          <option value="">{{ t('performance.filters.all') }}</option>
          <option v-for="c in categoryOptions" :key="c.value" :value="c.value">{{ c.label }}</option>
        </select>
      </div>
      <div v-if="showPriority" class="filter-group w-[calc(50%-6px)] sm:w-[180px]">
        <label class="filter-label">{{ t('performance.filters.priority') }}</label>
        <select
          :value="filters.priority"
          @change="updateFilter('priority', $event.target.value)"
          class="filter-select w-full"
        >
          <option value="">{{ t('performance.filters.all') }}</option>
          <option v-for="p in priorities" :key="p.value" :value="p.value">{{ p.label }}</option>
        </select>
      </div>
      <div v-if="showDateRange" class="filter-group w-[calc(50%-6px)] sm:w-[180px]">
        <label class="filter-label">{{ t('performance.filters.dateFrom') }}</label>
        <input
          type="date"
          :value="filters.date_from"
          @input="updateFilter('date_from', $event.target.value)"
          class="filter-input w-full"
        />
      </div>
      <div v-if="showDateRange" class="filter-group w-[calc(50%-6px)] sm:w-[180px]">
        <label class="filter-label">{{ t('performance.filters.dateTo') }}</label>
        <input
          type="date"
          :value="filters.date_to"
          @input="updateFilter('date_to', $event.target.value)"
          class="filter-input w-full"
        />
      </div>
      <div v-if="showStaff" class="filter-group w-[calc(50%-6px)] sm:w-[180px]">
        <label class="filter-label">{{ t('performance.filters.staff') }}</label>
        <select
          :value="filters.staff_id"
          @change="updateFilter('staff_id', $event.target.value)"
          class="filter-select w-full"
        >
          <option value="">{{ t('performance.filters.all') }}</option>
          <option v-for="s in staffList" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>
      </div>
      <button
        @click="applyFilters"
        class="btn btn-primary text-sm px-4 h-[38px] flex items-center justify-center gap-1.5 rounded-lg w-full sm:w-auto"
      >
        <Filter :size="14" />
        {{ t('performance.filters.apply') }}
      </button>
    </div>
  </div>
</template>

<script setup>
import { reactive, computed } from 'vue';
import { Filter } from 'lucide-vue-next';
import { useI18n } from '@/composables/useI18n';
import { useAuthStore } from '@/stores/auth';
import { useOfficesStore } from '@/stores/offices';

const props = defineProps({
  showDateRange: { type: Boolean, default: true },
  showStatus: { type: Boolean, default: true },
  showCategory: { type: Boolean, default: true },
  showPriority: { type: Boolean, default: false },
  showOffice: { type: Boolean, default: false },
  showStaff: { type: Boolean, default: false },
  statuses: { type: Array, default: () => [] },
  categories: { type: Array, default: () => [] },
  priorities: { type: Array, default: () => [] },
  staffList: { type: Array, default: () => [] },
});

const emit = defineEmits(['apply', 'office-change']);

const { t } = useI18n();
const officesStore = useOfficesStore();

const categoryOptions = computed(() =>
  props.categories.map(c => typeof c === 'string' ? { value: c, label: c } : c)
);


const filters = reactive({
  date_from: '',
  date_to: '',
  status: '',
  category: '',
  priority: '',
  office_id: '',
  staff_id: '',
});

function updateFilter(key, value) {
  filters[key] = value;
  if (key === 'office_id') {
    filters.category = '';
    emit('office-change', value || null);
  }
}

function applyFilters() {
  const active = {};
  Object.entries(filters).forEach(([k, v]) => {
    if (v === null || v === undefined) return;
    const str = typeof v === 'string' ? v.trim() : v;
    if (str === '' || str === 'null' || str === 'undefined') return;
    active[k] = v;
  });
  emit('apply', active);
}

function resetFilters() {
  Object.keys(filters).forEach(k => { filters[k] = ''; });
  emit('office-change', null);
  emit('apply', {});
}
</script>
