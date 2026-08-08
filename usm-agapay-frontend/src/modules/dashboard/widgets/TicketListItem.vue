<template>
  <li>
    <RouterLink
      :to="`/tickets/${ticket.id}`"
      class="group flex items-center gap-4 px-5 py-4 hover:bg-muted/30 transition-colors focus-visible:outline-none focus-visible:bg-muted/30 motion-reduce:transition-none"
    >
      <div class="font-mono-tabular text-xs text-muted-foreground shrink-0 w-24 truncate">
        {{ ticket.ticket_number || ticket.id }}
      </div>
      <div class="flex-1 min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 mb-1.5">
          <div class="flex items-center gap-2 min-w-0">
            <StatusBadge :status="ticket.status" size="sm" class="shrink-0" />
            <span class="text-xs text-muted-foreground font-medium truncate min-w-0">
              {{ ticket.service?.name || t("common.serviceFallback") }}
            </span>
          </div>
          <span class="text-[11px] text-muted-foreground whitespace-nowrap shrink-0">
            {{ formatDateTime(ticket.created_at) }}
          </span>
        </div>
        <p class="text-[15px] font-medium text-foreground truncate leading-snug">
          {{ ticket.title }}
        </p>
        <p
          v-if="ticket.description"
          class="mt-1 text-[13px] text-muted-foreground line-clamp-2 leading-relaxed"
        >
          {{ ticket.description }}
        </p>
      </div>
      <ArrowRight
        :size="16"
        class="text-muted-foreground shrink-0 transition-transform group-hover:translate-x-1 motion-reduce:transition-none"
      />
    </RouterLink>
  </li>
</template>

<script setup>
import { RouterLink } from "vue-router";
import { ArrowRight } from "lucide-vue-next";
import StatusBadge from "@/components/StatusBadge.vue";
import { useI18n } from "@/composables/useI18n";
import { useFormat } from "@/composables/useFormat";

defineProps({
  ticket: { type: Object, required: true },
});

const { t } = useI18n();
const { formatDateTime } = useFormat();
</script>
