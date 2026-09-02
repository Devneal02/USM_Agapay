<template>
  <span
    role="status"
    :aria-label="`Priority: ${config.label}`"
    :class="['inline-flex items-center gap-1 border rounded-full font-medium px-2 py-0.5 text-[11px] leading-tight shrink-0', config.className]"
  >
    <component :is="config.Icon" size="12" class="shrink-0" aria-hidden="true" />
    <span>{{ config.label }}</span>
  </span>
</template>

<script setup>
import { computed } from 'vue';
import { ShieldAlert, AlertTriangle, Circle } from 'lucide-vue-next';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();

const props = defineProps({
  priority: {
    type: String,
    required: true,
    validator: (v) => ['critical', 'high', 'medium', 'low'].includes(v)
  }
});

const PRIORITY_CONFIG = {
  critical: { className: "text-red-700 bg-red-50 dark:bg-red-500/10 border-red-200 dark:border-red-500/20",     Icon: ShieldAlert },
  high:     { className: "text-orange-700 bg-orange-50 border-orange-200", Icon: AlertTriangle },
  medium:   { className: "text-amber-700 bg-amber-50 dark:bg-amber-500/10 border-amber-200 dark:border-amber-500/20", Icon: Circle },
  low:      { className: "text-gray-700 bg-gray-100 border-gray-200",   Icon: Circle },
};

const config = computed(() => {
  const entry = PRIORITY_CONFIG[props.priority];
  if (entry) {
    return { ...entry, label: t('priority.' + props.priority) };
  }
  return {
    label: t('common.unknown', String(props.priority)),
    className: "text-gray-700 bg-gray-100 border-gray-200",
    Icon: Circle
  };
});
</script>
