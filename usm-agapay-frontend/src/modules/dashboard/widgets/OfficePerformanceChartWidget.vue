<template>
  <WidgetShell
    :loading="loading && !data"
    :error="error"
    :empty="!loading && !!data && data.length === 0"
    :empty-message="t('widgets.officePerformanceChart.empty')"
    :kicker="t('widgets.officePerformanceChart.kicker')"
    :title="t('widgets.officePerformanceChart.title')"
    @retry="retry"
  >
    <div class="p-5 space-y-4">
      <TransitionGroup name="office-row" tag="div" class="space-y-4">
        <div
          v-for="office in data.slice(0, 8)"
          :key="office.id"
          class="flex items-center gap-3"
        >
          <span class="text-sm text-foreground min-w-0 flex-1 truncate" :title="office.name">
            {{ office.name }}
          </span>
          <div class="flex-[2] h-3 bg-muted rounded-full overflow-hidden">
            <div
              :class="[
                'h-full rounded-full',
                (office.metrics?.arta_compliance_rate || 100) >= 95
                  ? 'bg-emerald-500'
                  : (office.metrics?.arta_compliance_rate || 100) >= 88
                    ? 'bg-amber-500'
                    : 'bg-red-500',
              ]"
              :style="{
                width: `${office.metrics?.arta_compliance_rate || 100}%`,
              }"
            />
          </div>
          <span class="font-mono-tabular text-xs font-medium w-24 shrink-0 text-right">
            {{
              t('widgets.officePerformanceChart.resolved', {
                count: office.metrics?.resolved_tickets || 0,
              })
            }}
          </span>
        </div>
      </TransitionGroup>
    </div>
  </WidgetShell>
</template>

<script setup>
import { toRef } from "vue";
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
    const res = await api.get("/reports/offices");
    return res.data.data ?? [];
  },
  { initialData: [], refreshSignal: toRef(props, "refreshKey") },
);
</script>

<style scoped>
.office-row-enter-active,
.office-row-leave-active {
  transition: opacity 200ms ease-out, transform 200ms ease-out;
}
.office-row-enter-from {
  opacity: 0;
  transform: translateY(-4px);
}
.office-row-leave-to {
  opacity: 0;
  transform: translateX(8px);
}
.office-row-move {
  transition: transform 200ms ease-out;
}
</style>
