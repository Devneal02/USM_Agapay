<template>
  <WidgetShell
    :loading="loading && !data"
    :error="error"
    :empty="!loading && !!data && data.length === 0"
    :empty-message="t('widgets.assignedTickets.empty')"
    :kicker="t('widgets.assignedTickets.kicker')"
    :title="t('widgets.assignedTickets.title')"
    @retry="retry"
  >
    <template #actions>
      <RouterLink
        to="/tickets"
        class="text-xs text-muted-foreground hover:text-foreground transition-colors flex items-center gap-1 focus-visible:outline-none focus-visible:text-foreground motion-reduce:transition-none"
      >
        {{ t('widgets.assignedTickets.viewAll') }} <ArrowRight :size="12" />
      </RouterLink>
    </template>

    <TransitionGroup name="ticket-list" tag="ul" class="divide-y divide-border">
      <TicketListItem v-for="ticket in data" :key="ticket.id" :ticket="ticket" />
    </TransitionGroup>
  </WidgetShell>
</template>

<script setup>
import { toRef } from "vue";
import { RouterLink } from "vue-router";
import { ArrowRight } from "lucide-vue-next";
import api from "@/services/api";
import WidgetShell from "@/modules/dashboard/widgets/WidgetShell.vue";
import TicketListItem from "@/modules/dashboard/widgets/TicketListItem.vue";
import { useWidgetLoader } from "@/composables/useWidgetLoader";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
  refreshKey: { type: Number, default: 0 },
});

const { t } = useI18n();

const { loading, error, data, retry } = useWidgetLoader(
  async () => {
    const res = await api.get("/staff/tickets", {
      params: { per_page: 4, status: "open,in_progress" },
    });
    return res.data.data ?? [];
  },
  { initialData: null, refreshSignal: toRef(props, "refreshKey") },
);
</script>

<style scoped>
.ticket-list-enter-active,
.ticket-list-leave-active {
  transition: opacity 200ms ease-out, transform 200ms ease-out;
}
.ticket-list-enter-from {
  opacity: 0;
  transform: translateY(-6px);
}
.ticket-list-leave-to {
  opacity: 0;
  transform: translateX(8px);
}
.ticket-list-move {
  transition: transform 200ms ease-out;
}
</style>
