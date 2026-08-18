<template>
  <WidgetShell
    :loading="loading && !data"
    :error="error"
    :empty="!loading && !!data && data.length === 0"
    :empty-message="t('widgets.officeQueue.empty')"
    :kicker="t('widgets.officeQueue.kicker')"
    :title="t('widgets.officeQueue.title')"
    @retry="retry"
  >
    <template #actions>
      <RouterLink
        to="/tickets"
        class="text-xs text-primary hover:underline font-medium"
      >
        {{ t('widgets.officeQueue.viewAll') }} →
      </RouterLink>
    </template>

    <TransitionGroup name="ticket-list" tag="ul" class="divide-y divide-border">
      <TicketListItem v-for="ticket in data" :key="ticket.id" :ticket="ticket" />
    </TransitionGroup>
  </WidgetShell>
</template>

<script setup>
import { computed, toRef } from "vue";
import { RouterLink } from "vue-router";
import api from "@/services/api";
import WidgetShell from "@/modules/dashboard/widgets/WidgetShell.vue";
import TicketListItem from "@/modules/dashboard/widgets/TicketListItem.vue";
import { usePageContext } from "@/composables/usePageContext";
import { useWidgetLoader } from "@/composables/useWidgetLoader";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
  refreshKey: { type: Number, default: 0 },
});

const { context } = usePageContext();
const { t } = useI18n();

const officeId = computed(() => context.value.officeIds.at(-1) ?? null);

const { loading, error, data, retry } = useWidgetLoader(
  async () => {
    const res = await api.get("/tickets", {
      params: {
        status: "open,in_progress",
        office_id: officeId.value,
        per_page: 10,
      },
    });
    return res.data.data ?? [];
  },
  { initialData: [], refreshSignal: toRef(props, "refreshKey") },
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
