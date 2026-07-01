<template>
  <span :class="['status-pill', toneClass]">
    {{ label }}
  </span>
</template>

<script setup>
import { computed } from "vue";
import { artaLabel, priorityLabel, statusLabel } from "@/utils/format";

const props = defineProps({
  value: { type: String, default: "" },
  type: { type: String, default: "status" },
});

const label = computed(() => {
  if (props.type === "arta") return artaLabel(props.value);
  if (props.type === "priority") return priorityLabel(props.value);
  return statusLabel(props.value);
});

const toneClass = computed(() => {
  if (props.type === "priority") {
    return (
      {
        critical: "status-pill-red",
        high: "status-pill-amber",
        medium: "status-pill-blue",
        low: "status-pill-gray",
      }[props.value] ?? "status-pill-gray"
    );
  }

  if (props.type === "arta") {
    return (
      {
        simple: "status-pill-emerald",
        complex: "status-pill-amber",
        highly_technical: "status-pill-red",
      }[props.value] ?? "status-pill-gray"
    );
  }

  return (
    {
      submitted: "bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400",
      open: "bg-violet-100 text-violet-700 dark:bg-violet-500/20 dark:text-violet-400",
      in_progress: "bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400",
      pending: "bg-yellow-100 text-yellow-700 dark:bg-yellow-500/20 dark:text-yellow-400",
      resolved: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400",
      waiting_for_evaluation: "bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-400",
      closed: "bg-gray-100 text-gray-700 dark:bg-gray-500/20 dark:text-gray-400",
      transferred: "bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400",
      cancelled_by_client: "bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400",
      cancelled_by_office: "bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400",
      cancelled: "bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400",
    }[props.value] ?? "bg-gray-100 text-gray-700 dark:bg-gray-500/20 dark:text-gray-400"
  );
});
</script>
