<template>
  <WidgetShell
    :loading="loading && !data"
    :error="error"
    :kicker="t('widgets.evaluationSummary.kicker')"
    :title="t('widgets.evaluationSummary.title')"
    @retry="retry"
  >
    <div class="p-5 space-y-2.5">
      <div
        v-for="row in rows"
        :key="row.key"
        class="flex items-center justify-between gap-3 text-sm"
      >
        <span class="text-muted-foreground min-w-0">{{ row.label }}</span>
        <strong :class="['font-mono-tabular shrink-0', row.color]">{{ row.value }}</strong>
      </div>
    </div>
  </WidgetShell>
</template>

<script setup>
import { computed, toRef } from "vue";
import api from "@/services/api";
import WidgetShell from "@/modules/dashboard/widgets/WidgetShell.vue";
import { useWidgetLoader } from "@/composables/useWidgetLoader";
import { useI18n } from "@/composables/useI18n";
import { useFormat } from "@/composables/useFormat";

const props = defineProps({
  refreshKey: { type: Number, default: 0 },
});

const { t } = useI18n();
const { formatNumber } = useFormat();

const { loading, error, data, retry } = useWidgetLoader(
  async () => {
    const res = await api.get("/reports/evaluations");
    return res.data.data ?? null;
  },
  { initialData: null, refreshSignal: toRef(props, "refreshKey") },
);

const rows = computed(() => [
  {
    key: "completion",
    label: t("widgets.evaluationSummary.completion"),
    value: `${data.value?.completion_rate ?? 0}%`,
    color: "text-primary",
  },
  {
    key: "total",
    label: t("widgets.evaluationSummary.total"),
    value: data.value?.total ?? 0,
    color: "text-foreground",
  },
  {
    key: "rating",
    label: t("widgets.evaluationSummary.rating"),
    value: data.value?.average_rating
      ? `${formatNumber(data.value.average_rating)} / 5`
      : "—",
    color: "text-amber-600",
  },
]);
</script>
