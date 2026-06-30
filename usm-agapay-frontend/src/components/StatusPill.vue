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
      submitted: "bg-slate-100 text-slate-700",
      open: "bg-sky-100 text-sky-700",
      in_progress: "bg-teal-100 text-teal-700",
      resolved: "bg-emerald-100 text-emerald-700",
      waiting_for_evaluation: "bg-amber-100 text-amber-700",
      closed: "bg-slate-100 text-slate-700",
      transferred: "bg-violet-100 text-violet-700",
      cancelled_by_client: "bg-red-100 text-red-700",
      cancelled_by_office: "bg-red-100 text-red-700",
      cancelled: "bg-red-100 text-red-700",
    }[props.value] ?? "bg-slate-100 text-slate-700"
  );
});
</script>
