<template>
  <div v-can="'reports.export'" class="relative" ref="dropdownRef">
    <button
      @click="open = !open"
      :disabled="exporting"
      class="btn btn-ghost text-sm px-3 py-2"
    >
      <Download :size="14" class="mr-1" />
      {{ exporting ? t('performance.export.exporting') : t('performance.export.export') }}
      <ChevronDown :size="12" class="ml-1" />
    </button>
    <Transition
      enter-active-class="transition ease-out duration-100"
      enter-from-class="transform opacity-0 scale-95"
      enter-to-class="transform opacity-100 scale-100"
      leave-active-class="transition ease-in duration-75"
      leave-from-class="transform opacity-100 scale-100"
      leave-to-class="transform opacity-0 scale-95"
    >
      <div
        v-if="open"
        class="absolute right-0 top-10 w-44 bg-popover border border-border rounded-lg shadow-lg py-1 z-50"
      >
        <button
          v-for="fmt in formats"
          :key="fmt.value"
          @click="handleExport(fmt.value)"
          class="w-full flex items-center gap-2 px-3 py-2 text-sm text-left transition-colors duration-150 text-foreground hover:bg-muted"
        >
          <component :is="fmt.icon" :size="14" />
          {{ fmt.label }}
        </button>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Download, ChevronDown, FileText, FileSpreadsheet, FileType } from 'lucide-vue-next';
import { useI18n } from '@/composables/useI18n';
import { useExport } from '@/composables/useExport';

const props = defineProps({
  scope: { type: String, default: 'own' },
  params: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const { exporting, exportError, exportReport } = useExport();

const open = ref(false);
const dropdownRef = ref(null);

const formats = [
  { value: 'csv', label: t('performance.export.csv'), icon: FileSpreadsheet },
  { value: 'json', label: t('performance.export.json'), icon: FileType },
];

async function handleExport(type) {
  open.value = false;
  await exportReport(type, { scope: props.scope, ...props.params });
}

function handleClickOutside(e) {
  if (dropdownRef.value && !dropdownRef.value.contains(e.target)) {
    open.value = false;
  }
}

onMounted(() => document.addEventListener('click', handleClickOutside));
onUnmounted(() => document.removeEventListener('click', handleClickOutside));
</script>
