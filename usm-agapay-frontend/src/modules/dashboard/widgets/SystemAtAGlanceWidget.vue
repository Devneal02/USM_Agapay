<template>
  <WidgetShell
    :loading="loading && !data"
    :error="error"
    :kicker="t('widgets.systemAtAGlance.kicker')"
    :title="t('widgets.systemAtAGlance.title')"
    @retry="retry"
  >
    <div class="p-5 space-y-2.5">
      <div
        v-for="row in rows"
        :key="row.key"
        class="flex items-center justify-between text-sm"
      >
        <div class="flex items-center gap-2 text-muted-foreground">
          <component :is="row.icon" :size="14" aria-hidden="true" />
          <span>{{ row.label }}</span>
        </div>
        <strong class="tabular-nums font-semibold text-foreground">{{ row.value }}</strong>
      </div>
    </div>
  </WidgetShell>
</template>

<script setup>
import { computed, toRef } from "vue";
import { Building2, Clock, ShieldCheck, Star, UserCheck, Users } from "lucide-vue-next";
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
    const [summaryRes, artaRes, officesRes] = await Promise.allSettled([
      api.get("/reports/admin-summary"),
      api.get("/reports/arta"),
      api.get("/reports/offices"),
    ]);
    return {
      summary: summaryRes.status === "fulfilled" ? summaryRes.value.data.data : null,
      arta: artaRes.status === "fulfilled" ? artaRes.value.data.data : null,
      offices: officesRes.status === "fulfilled" ? officesRes.value.data.data ?? [] : [],
    };
  },
  { initialData: null, refreshSignal: toRef(props, "refreshKey") },
);

const rows = computed(() => {
  const summary = data.value?.summary ?? {};
  const arta = data.value?.arta ?? {};
  const offices = data.value?.offices ?? [];

  return [
    {
      key: "offices",
      label: t("widgets.systemAtAGlance.offices"),
      value: summary.total_offices ?? offices.length ?? 0,
      icon: Building2,
    },
    {
      key: "services",
      label: t("widgets.systemAtAGlance.services"),
      value: summary.total_services ?? 0,
      icon: Star,
    },
    {
      key: "compliance",
      label: t("widgets.systemAtAGlance.compliance"),
      value: `${formatNumber(arta.compliance_rate ?? 100)}%`,
      icon: ShieldCheck,
    },
    {
      key: "avgTime",
      label: t("widgets.systemAtAGlance.avgTime"),
      value: summary.avg_resolution_time ?? "—",
      icon: Clock,
    },
    {
      key: "users",
      label: t("widgets.systemAtAGlance.users"),
      value: summary.total_users ?? 0,
      icon: Users,
    },
    {
      key: "activeUsers",
      label: t("widgets.systemAtAGlance.activeUsers"),
      value: summary.active_users ?? 0,
      icon: UserCheck,
    },
  ];
});
</script>
