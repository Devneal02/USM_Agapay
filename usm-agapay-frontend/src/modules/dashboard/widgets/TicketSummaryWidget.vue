<template>
  <WidgetShell
    :loading="loading && !data"
    :error="error"
    :kicker="t('widgets.ticketSummary.kicker')"
    :title="t('widgets.ticketSummary.title')"
    @retry="retry"
  >

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 md:gap-4 p-5">
      <StatCard
        v-for="(card, i) in cards"
        :key="card.key"
        :label="card.label"
        :value="card.value"
        :sublabel="card.caption"
        :icon="card.icon"
        :accent="card.accent"
        class="motion-reduce:[animation:none!important] animate-slide-up"
        :style="{ animationDelay: `${i * 80}ms` }"
      />
    </div>

  </WidgetShell>
</template>

<script setup>
import { computed, toRef } from "vue";
import { RouterLink } from 'vue-router';
import { usePageContext } from '@/composables/usePageContext';
import { Ticket, Clock, CheckCircle2, Archive, XCircle } from "lucide-vue-next";
import api from "@/services/api";
import StatCard from "@/components/StatCard.vue";
import WidgetShell from "@/modules/dashboard/widgets/WidgetShell.vue";
import { useWidgetLoader } from "@/composables/useWidgetLoader";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
  refreshKey: { type: Number, default: 0 },
});

const { t } = useI18n();
const { can } = usePageContext();

const { loading, error, data, retry } = useWidgetLoader(
  async () => (await api.get("/dashboard/ticket-summary")).data.data,
  { initialData: null, refreshSignal: toRef(props, "refreshKey") },
);

const cards = computed(() => [
  {
    key: "total",
    label: t("widgets.ticketSummary.stats.total"),
    value: data.value?.total ?? 0,
    caption: t("widgets.ticketSummary.captions.total"),
    icon: Ticket,
    accent: "blue",
  },
  {
    key: "open",
    label: 'Active',
    value: data.value?.open ?? 0,
    caption: t("widgets.ticketSummary.captions.open"),
    icon: Clock,
    accent: "amber",
  },
  {
    key: "resolved",
    label: t("widgets.ticketSummary.stats.resolved"),
    value: data.value?.resolved ?? 0,
    caption: t("widgets.ticketSummary.captions.resolved"),
    icon: CheckCircle2,
    accent: "emerald",
  },
  {
    key: "closed",
    label: t("widgets.ticketSummary.stats.closed"),
    value: data.value?.closed ?? 0,
    caption: t("widgets.ticketSummary.captions.closed"),
    icon: Archive,
    accent: "purple",
  },
  {
    key: "cancelled",
    label: t("widgets.ticketSummary.stats.cancelled"),
    value: data.value?.cancelled ?? 0,
    caption: t("widgets.ticketSummary.captions.cancelled"),
    icon: XCircle,
    accent: "red",
  },
]);
</script>
