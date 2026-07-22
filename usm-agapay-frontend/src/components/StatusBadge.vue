<template>
    <span
        role="status"
        :aria-label="`Status: ${config.label}`"
        :class="[
            'inline-flex items-center gap-1 border rounded-full font-medium whitespace-nowrap tabular-nums transition-colors duration-300 ease-out motion-reduce:transition-none motion-reduce:duration-0',
            config.className,
            size === 'sm' ? 'px-1.5 py-0.5' : 'px-2 py-0.5'
        ]"
        :style="{ fontSize: size === 'sm' ? '11px' : '12px' }"
    >
    <component
      :is="config.Icon"
      :size="iconSize"
      :class="['shrink-0', spinningClass]"
      aria-hidden="true"
    />
    {{ config.label }}
  </span>
</template>

<script setup>
import { computed } from 'vue';
import {
  Circle, Clock, Loader2, CheckCircle2, XCircle, ArrowRightCircle, Inbox,
  Hand, UserCheck2, MessageCircleQuestion, AlertTriangle, ShieldAlert,
  ShieldCheck, UserCheck, UserMinus, Ban
} from 'lucide-vue-next';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();

const props = defineProps({
  status: {
    type: String,
    required: true
  },
  size: {
    type: String,
    default: 'md',
    validator: (v) => ['sm', 'md'].includes(v)
  }
});

const STATUS_CONFIG = {
  // Ticket lifecycle
  "submitted":         { className: "text-sky-700 bg-sky-100 border-sky-200 dark:text-sky-900 dark:bg-sky-200 dark:border-sky-300", Icon: Inbox },
  "open":              { className: "text-blue-700 bg-blue-100 border-blue-200 dark:text-blue-900 dark:bg-blue-200 dark:border-blue-300", Icon: Circle },
  "in_progress":       { className: "text-amber-700 bg-amber-100 border-amber-200 dark:text-amber-900 dark:bg-amber-200 dark:border-amber-300", Icon: Loader2 },
  "pending":           { className: "text-yellow-700 bg-yellow-100 border-yellow-200 dark:text-yellow-900 dark:bg-yellow-200 dark:border-yellow-300", Icon: Clock },
  "resolved":          { className: "text-emerald-700 bg-emerald-100 border-emerald-200 dark:text-emerald-900 dark:bg-emerald-200 dark:border-emerald-300", Icon: CheckCircle2 },
  "waiting_for_evaluation": { className: "text-violet-700 bg-violet-100 border-violet-200 dark:text-violet-900 dark:bg-violet-200 dark:border-violet-300", Icon: MessageCircleQuestion },
  "closed":            { className: "text-slate-700 bg-slate-100 border-slate-200 dark:text-slate-900 dark:bg-slate-200 dark:border-slate-300", Icon: XCircle },
  "transferred":       { className: "text-blue-700 bg-blue-100 border-blue-200 dark:text-blue-900 dark:bg-blue-200 dark:border-blue-300", Icon: ArrowRightCircle },
  "cancelled_by_client": { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-900 dark:bg-red-200 dark:border-red-300", Icon: XCircle },
  "cancelled_by_office": { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-900 dark:bg-red-200 dark:border-red-300", Icon: XCircle },
  "cancelled":         { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-900 dark:bg-red-200 dark:border-red-300", Icon: XCircle },
  
  // ARTA Status
  "on-track":          { className: "text-emerald-700 bg-emerald-100 border-emerald-200 dark:text-emerald-900 dark:bg-emerald-200 dark:border-emerald-300", Icon: ShieldCheck },
  "warning":           { className: "text-amber-700 bg-amber-100 border-amber-200 dark:text-amber-900 dark:bg-amber-100 dark:border-amber-200", Icon: AlertTriangle },
  "breached":          { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-900 dark:bg-red-200 dark:border-red-300", Icon: ShieldAlert },
  "compliant":         { className: "text-emerald-700 bg-emerald-100 border-emerald-200 dark:text-emerald-900 dark:bg-emerald-200 dark:border-emerald-300", Icon: ShieldCheck },
  "breach":            { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-900 dark:bg-red-200 dark:border-red-300", Icon: ShieldAlert },
  
  // User Status
  "active":            { className: "text-emerald-700 bg-emerald-100 border-emerald-200 dark:text-emerald-900 dark:bg-emerald-200 dark:border-emerald-300", Icon: UserCheck },
  "warning-user":      { className: "text-amber-700 bg-amber-100 border-amber-200 dark:text-amber-900 dark:bg-amber-200 dark:border-amber-300", Icon: AlertTriangle },
  "suspended":         { className: "text-amber-700 bg-amber-100 border-amber-200 dark:text-amber-900 dark:bg-amber-200 dark:border-amber-300", Icon: UserMinus },
  "disabled":          { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-900 dark:bg-red-200 dark:border-red-300", Icon: Ban },
};

const config = computed(() => {
  const entry = STATUS_CONFIG[props.status];
  if (entry) {
    return { ...entry, label: t('status.' + props.status) };
  }
  return {
    label: t('common.unknown', String(props.status)),
    className: "bg-gray-100 text-gray-600 border-gray-200",
    Icon: Circle
  };
});

const iconSize = computed(() => props.size === 'sm' ? 10 : 12);
const spinningClass = computed(() => props.status === 'in-progress' || props.status === 'in_progress' ? 'animate-spin' : '');
</script>
