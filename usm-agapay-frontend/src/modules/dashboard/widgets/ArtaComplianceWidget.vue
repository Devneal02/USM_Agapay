<template>
  <WidgetShell
    :loading="loading && !data"
    :error="error"
    :kicker="t('widgets.artaCompliance.kicker')"
    :title="t('widgets.artaCompliance.title')"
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

const props = defineProps({
  refreshKey: { type: Number, default: 0 },
});

const { t } = useI18n();

const { loading, error, data, retry } = useWidgetLoader(
  async () => {
    const res = await api.get("/reports/arta");
    return res.data.data ?? null;
  },
  { initialData: null, refreshSignal: toRef(props, "refreshKey") },
);

const rows = computed(() => [
  {
    key: "tracked",
    label: t("widgets.artaCompliance.tracked"),
    value: data.value?.total_tracked ?? 0,
    color: "text-foreground",
  },
  {
    key: "onTrack",
    label: t("widgets.artaCompliance.onTrack"),
    value: data.value?.on_track ?? 0,
    color: "text-primary",
  },
  {
    key: "warning",
    label: t("widgets.artaCompliance.warning"),
    value: data.value?.warning ?? 0,
    color: "text-amber-700",
  },
  {
    key: "breached",
    label: t("widgets.artaCompliance.breached"),
    value: data.value?.breached ?? 0,
    color: "text-red-700",
  },
]);
</script>
