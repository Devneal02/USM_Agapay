<template>
  <li>
    <RouterLink
      :to="`/tickets/${ticket.id}`"
      class="group flex items-start gap-3 sm:gap-4 px-4 py-3.5 sm:px-5 sm:py-4 hover:bg-muted/30 transition-colors focus-visible:outline-none focus-visible:bg-muted/30 motion-reduce:transition-none"
    >
      <div class="flex-1 min-w-0">
        <!-- Row 1: Ticket Number & Date -->
        <div class="flex items-center justify-between gap-2 mb-1.5">
          <span class="font-mono-tabular text-xs font-semibold text-primary truncate">
            {{ ticket.ticket_number || ticket.id }}
          </span>
          <span class="text-[11px] text-muted-foreground whitespace-nowrap">
            {{ formatDateTime(ticket.created_at) }}
          </span>
        </div>

        <!-- Row 2: Title -->
        <p class="text-[15px] font-medium text-foreground truncate leading-snug mb-1.5">
          {{ ticket.title }}
        </p>

        <!-- Row 3: Status -->
        <div class="flex items-center gap-2 mb-1.5">
          <StatusBadge :status="ticket.status" size="sm" />
        </div>
      </div>

      <ArrowRight
        :size="16"
        class="text-muted-foreground shrink-0 self-center transition-transform group-hover:translate-x-1 motion-reduce:transition-none"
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
