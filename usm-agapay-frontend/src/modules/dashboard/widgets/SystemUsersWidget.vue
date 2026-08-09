<template>
  <WidgetShell
    :loading="loading && !data"
    :error="error"
    :kicker="t('widgets.systemUsers.kicker')"
    :title="t('widgets.systemUsers.title')"
    @retry="retry"
  >
    <div class="grid grid-cols-2 gap-3 md:gap-4 p-5">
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
import { Users, UserCheck } from "lucide-vue-next";
import api from "@/services/api";
import StatCard from "@/components/StatCard.vue";
import WidgetShell from "@/modules/dashboard/widgets/WidgetShell.vue";
import { useWidgetLoader } from "@/composables/useWidgetLoader";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
  refreshKey: { type: Number, default: 0 },
});

const { t } = useI18n();

const { loading, error, data, retry } = useWidgetLoader(
  async () => (await api.get("/reports/admin-summary")).data.data,
  { initialData: null, refreshSignal: toRef(props, "refreshKey") },
);

const cards = computed(() => [
  {
    key: "total",
    label: t("widgets.systemUsers.stats.total"),
    value: data.value?.total_users ?? 0,
    caption: t("widgets.systemUsers.captions.total"),
    icon: Users,
    accent: "blue",
  },
  {
    key: "active",
    label: t("widgets.systemUsers.stats.active"),
    value: data.value?.active_users ?? 0,
    caption: t("widgets.systemUsers.captions.active"),
    icon: UserCheck,
    accent: "emerald",
  },
]);
</script>
