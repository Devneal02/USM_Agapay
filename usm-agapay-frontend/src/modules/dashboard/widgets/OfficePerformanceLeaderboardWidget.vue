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
    <div class="p-5 space-y-3.5">
      <TransitionGroup name="office-row" tag="div" class="space-y-3.5">
        <div
          v-for="(office, index) in ranked"
          :key="office.id"
          class="flex items-center gap-3"
        >
          <span
            class="w-5 shrink-0 font-mono-tabular text-xs font-semibold text-muted-foreground"
            :class="{ 'text-red-600 dark:text-red-400': index < 3 }"
          >
            {{ index + 1 }}
          </span>
          <span
            class="text-sm text-foreground w-36 shrink-0 truncate"
            :title="office.name"
          >
            {{ office.name }}
          </span>
          <div class="flex-1 h-2.5 bg-muted rounded-full overflow-hidden">
            <div
              :class="['h-full rounded-full', barClass(office.performance_score)]"
              :style="{
                width: `${Math.min(Math.max(office.performance_score || 0, 0), 100)}%`,
              }"
            />
          </div>
          <span class="font-mono-tabular text-xs text-muted-foreground w-14 shrink-0 text-right">
            {{ t('widgets.officePerformanceChart.open', { count: office.open_tickets_count || 0 }) }}
          </span>
        </div>
      </TransitionGroup>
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
    const res = await api.get("/reports/offices");
    return res.data.data ?? [];
  },
  { initialData: [], refreshSignal: toRef(props, "refreshKey") },
);

function barClass(score) {
  const value = Number(score) || 0;
  if (value >= 95) return "bg-emerald-500";
  if (value >= 88) return "bg-amber-500";
  return "bg-red-500";
}

// Worst-performing offices surface first so at-risk compliance work is the
// first thing the System Administrator sees.
const ranked = computed(() =>
  [...(data.value ?? [])]
    .filter((office) => office.active)
    .sort((a, b) => (Number(a.performance_score) || 0) - (Number(b.performance_score) || 0))
    .slice(0, 8),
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
