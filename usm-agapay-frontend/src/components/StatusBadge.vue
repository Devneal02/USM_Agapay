<template>
  <span
    v-if="status !== null && status !== undefined && status !== ''"
    role="status"
    :aria-label="`Status: ${config.label}`"
    :class="[
      'inline-flex items-center gap-1 border rounded-full font-medium whitespace-nowrap tabular-nums transition-colors duration-300 ease-out motion-reduce:transition-none motion-reduce:duration-0 max-w-full min-w-0 overflow-hidden shrink-0',
      config.className,
      size === 'sm' ? 'px-2 py-0.5 text-[11px] leading-tight' : 'px-2.5 py-1 text-xs leading-tight'
    ]"
  >
    <component
      v-if="config.Icon"
      :is="config.Icon"
      :size="iconSize"
      :class="['shrink-0', spinningClass]"
      aria-hidden="true"
    />
    <span>{{ config.label }}</span>
  </span>
</template>

<script setup>
import { computed } from 'vue';
import {
  Circle, Clock, Loader2, CheckCircle2, XCircle, ArrowRightCircle, Inbox,
  UserCheck2, MessageCircleQuestion, AlertTriangle, ShieldAlert,
  ShieldCheck, UserMinus, Ban, ArrowDown, ArrowUp, Archive,
  FileText, Layers, MinusCircle, Cpu, Wrench
} from 'lucide-vue-next';
import { artaLabel, priorityLabel, statusLabel } from '@/utils/format';

const props = defineProps({
  status: {
    type: [String, Boolean],
    default: null,
  },
  type: {
    type: String,
    default: 'status',
    validator: (v) => ['status', 'arta', 'priority'].includes(v),
  },
  size: {
    type: String,
    default: 'md',
    validator: (v) => ['sm', 'md'].includes(v),
  },
});

const status = computed(() => {
  if (props.status === true) return 'active';
  if (props.status === false) return 'inactive';
  return props.status;
});

const STATUS_CONFIG = {
  // Ticket lifecycle
  "submitted":              { className: "text-sky-700 bg-sky-100 border-sky-200 dark:text-sky-400 dark:bg-sky-500/15 dark:border-sky-500/30", Icon: Inbox },
  "open":                   { className: "text-blue-700 bg-blue-100 border-blue-200 dark:text-blue-400 dark:bg-blue-500/15 dark:border-blue-500/30", Icon: Circle },
  "in_progress":            { className: "text-amber-700 bg-amber-100 border-amber-200 dark:text-amber-400 dark:bg-amber-500/15 dark:border-amber-500/30", Icon: Loader2 },
  "in-progress":            { className: "text-amber-700 bg-amber-100 border-amber-200 dark:text-amber-400 dark:bg-amber-500/15 dark:border-amber-500/30", Icon: Loader2 },
  "pending":                { className: "text-yellow-700 bg-yellow-100 border-yellow-200 dark:text-yellow-400 dark:bg-yellow-500/15 dark:border-yellow-500/30", Icon: Clock },
  "pending_client_response":{ className: "text-yellow-700 bg-yellow-100 border-yellow-200 dark:text-yellow-400 dark:bg-yellow-500/15 dark:border-yellow-500/30", Icon: Clock },
  "pending-client":         { className: "text-yellow-700 bg-yellow-100 border-yellow-200 dark:text-yellow-400 dark:bg-yellow-500/15 dark:border-yellow-500/30", Icon: Clock },
  "waiting_for_claim":      { className: "text-blue-700 bg-blue-100 border-blue-200 dark:text-blue-400 dark:bg-blue-500/15 dark:border-blue-500/30", Icon: Inbox },
  "waiting-claim":          { className: "text-blue-700 bg-blue-100 border-blue-200 dark:text-blue-400 dark:bg-blue-500/15 dark:border-blue-500/30", Icon: Inbox },
  "waiting_for_assignment": { className: "text-blue-700 bg-blue-100 border-blue-200 dark:text-blue-400 dark:bg-blue-500/15 dark:border-blue-500/30", Icon: Inbox },
  "claimed":                { className: "text-blue-700 bg-blue-100 border-blue-200 dark:text-blue-400 dark:bg-blue-500/15 dark:border-blue-500/30", Icon: UserCheck2 },
  "assigned":               { className: "text-blue-700 bg-blue-100 border-blue-200 dark:text-blue-400 dark:bg-blue-500/15 dark:border-blue-500/30", Icon: UserCheck2 },
  "resolved":               { className: "text-emerald-700 bg-emerald-100 border-emerald-200 dark:text-emerald-400 dark:bg-emerald-500/15 dark:border-emerald-500/30", Icon: CheckCircle2 },
  "waiting_for_evaluation": { className: "text-violet-700 bg-violet-100 border-violet-200 dark:text-violet-400 dark:bg-violet-500/15 dark:border-violet-500/30", Icon: MessageCircleQuestion },
  "closed":                 { className: "text-zinc-600 bg-zinc-50 border-zinc-200 dark:text-zinc-200 dark:bg-zinc-800/80 dark:border-zinc-700/60", Icon: XCircle },
  "transferred":            { className: "text-blue-700 bg-blue-100 border-blue-200 dark:text-blue-400 dark:bg-blue-500/15 dark:border-blue-500/30", Icon: ArrowRightCircle },
  "cancelled_by_client":    { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-400 dark:bg-red-500/15 dark:border-red-500/30", Icon: XCircle },
  "cancelled_by_office":    { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-400 dark:bg-red-500/15 dark:border-red-500/30", Icon: XCircle },
  "cancelled-client":       { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-400 dark:bg-red-500/15 dark:border-red-500/30", Icon: XCircle },
  "cancelled-office":       { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-400 dark:bg-red-500/15 dark:border-red-500/30", Icon: XCircle },
  "cancelled":              { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-400 dark:bg-red-500/15 dark:border-red-500/30", Icon: XCircle },

  // ARTA status
  "on-track":               { className: "text-emerald-700 bg-emerald-100 border-emerald-200 dark:text-emerald-400 dark:bg-emerald-500/15 dark:border-emerald-500/30", Icon: ShieldCheck },
  "warning":                { className: "text-amber-700 bg-amber-100 border-amber-200 dark:text-amber-400 dark:bg-amber-500/15 dark:border-amber-500/30", Icon: AlertTriangle },
  "breached":               { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-400 dark:bg-red-500/15 dark:border-red-500/30", Icon: ShieldAlert },
  "compliant":              { className: "text-emerald-700 bg-emerald-100 border-emerald-200 dark:text-emerald-400 dark:bg-emerald-500/15 dark:border-emerald-500/30", Icon: ShieldCheck },
  "breach":                 { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-400 dark:bg-red-500/15 dark:border-red-500/30", Icon: ShieldAlert },

  // User / generic status
  "active":                 { className: "text-emerald-700 bg-emerald-100 border-emerald-200 dark:text-emerald-400 dark:bg-emerald-500/15 dark:border-emerald-500/30", Icon: null },
  "inactive":               { className: "text-slate-700 bg-slate-100 border-slate-200 dark:text-slate-400 dark:bg-slate-500/15 dark:border-slate-500/30", Icon: MinusCircle },
  "suspended":              { className: "text-amber-700 bg-amber-100 border-amber-200 dark:text-amber-400 dark:bg-amber-500/15 dark:border-amber-500/30", Icon: UserMinus },
  "disabled":               { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-400 dark:bg-red-500/15 dark:border-red-500/30", Icon: Ban },
  "maintenance":            { className: "text-amber-700 bg-amber-100 border-amber-200 dark:text-amber-400 dark:bg-amber-500/15 dark:border-amber-500/30", Icon: Wrench },

  // ARTA classification
  "simple":                 { className: "text-emerald-700 bg-emerald-100 border-emerald-200 dark:text-emerald-400 dark:bg-emerald-500/15 dark:border-emerald-500/30", Icon: CheckCircle2 },
  "complex":                { className: "text-amber-700 bg-amber-100 border-amber-200 dark:text-amber-400 dark:bg-amber-500/15 dark:border-amber-500/30", Icon: Layers },
  "highly_technical":       { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-400 dark:bg-red-500/15 dark:border-red-500/30", Icon: Cpu },

  // Priority
  "low":                    { className: "text-blue-700 bg-blue-100 border-blue-200 dark:text-blue-400 dark:bg-blue-500/15 dark:border-blue-500/30", Icon: ArrowDown },
  "medium":                 { className: "text-indigo-700 bg-indigo-100 border-indigo-200 dark:text-indigo-400 dark:bg-indigo-500/15 dark:border-indigo-500/30", Icon: Circle },
  "high":                   { className: "text-amber-700 bg-amber-100 border-amber-200 dark:text-amber-400 dark:bg-amber-500/15 dark:border-amber-500/30", Icon: ArrowUp },
  "critical":               { className: "text-red-700 bg-red-100 border-red-200 dark:text-red-400 dark:bg-red-500/15 dark:border-red-500/30", Icon: AlertTriangle },

  // Legal document status
  "draft":                  { className: "text-slate-700 bg-slate-100 border-slate-200 dark:text-slate-400 dark:bg-slate-500/15 dark:border-slate-500/30", Icon: FileText },
  "published":              { className: "text-emerald-700 bg-emerald-100 border-emerald-200 dark:text-emerald-400 dark:bg-emerald-500/15 dark:border-emerald-500/30", Icon: CheckCircle2 },
  "archived":               { className: "text-amber-700 bg-amber-100 border-amber-200 dark:text-amber-400 dark:bg-amber-500/15 dark:border-amber-500/30", Icon: Archive },
};

const label = computed(() => {
  if (props.type === 'priority') return priorityLabel(status.value);
  if (props.type === 'arta') return artaLabel(status.value);
  return statusLabel(status.value);
});

const config = computed(() => {
  const normalizedStatus = status.value ? String(status.value).toLowerCase() : '';
  const entry = STATUS_CONFIG[normalizedStatus];
  if (entry) {
    return { ...entry, label: label.value };
  }
  return {
    label: label.value,
    className: "bg-gray-100 text-gray-600 border-gray-200 dark:bg-gray-500/15 dark:text-gray-400 dark:border-gray-500/30",
    Icon: Circle,
  };
});

const iconSize = computed(() => props.size === 'sm' ? 12 : 14);
const spinningClass = computed(() => status.value === 'in-progress' || status.value === 'in_progress' ? 'animate-spin' : '');
</script>
