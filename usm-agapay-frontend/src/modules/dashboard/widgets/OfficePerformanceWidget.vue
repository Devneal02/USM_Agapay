<template>
  <WidgetShell
    :loading="loading && !data"
    :error="error"
    :kicker="t('widgets.officePerformance.kicker')"
    :title="t('widgets.officePerformance.title')"
    @retry="retry"
  >
    <!-- Live score strip -->
    <div
      v-if="liveScore"
      class="border-b border-primary/10 bg-primary/5"
    >
      <div class="grid grid-cols-2 divide-x divide-primary/10 sm:grid-cols-3">
        <div class="px-5 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-foreground">
            {{ liveScore.resolution_rate_percentage }}%
          </p>
          <p class="mt-0.5 text-xs text-muted-foreground">
            {{ t('widgets.officePerformance.liveResolution') }}
          </p>
        </div>
        <div class="px-5 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-foreground">
            {{ liveScore.average_resolution_time_hours }}h
          </p>
          <p class="mt-0.5 text-xs text-muted-foreground">
            {{ t('widgets.officePerformance.liveAvgTime') }}
          </p>
        </div>
        <div class="px-5 py-4 text-center">
          <p class="text-2xl font-bold tabular-nums text-red-600">
            {{ liveScore.total_breaches }}
          </p>
          <p class="mt-0.5 text-xs text-muted-foreground">
            {{ t('widgets.officePerformance.liveBreaches') }}
          </p>
        </div>
      </div>
    </div>

    <!-- ARTA summary -->
    <div class="grid grid-cols-2 divide-x divide-border sm:grid-cols-4">
      <div class="px-5 py-4 text-center">
        <p class="text-2xl font-bold tabular-nums text-foreground">
          {{ data?.total_tracked ?? 0 }}
        </p>
        <p class="mt-0.5 text-xs text-muted-foreground">
          {{ t('widgets.officePerformance.tracked') }}
        </p>
      </div>
      <div class="px-5 py-4 text-center">
        <p class="text-2xl font-bold tabular-nums text-emerald-600">
          {{ data?.on_track ?? 0 }}
        </p>
        <p class="mt-0.5 text-xs text-muted-foreground">
          {{ t('widgets.officePerformance.onTrack') }}
        </p>
      </div>
      <div class="px-5 py-4 text-center">
        <p class="text-2xl font-bold tabular-nums text-amber-600">
          {{ data?.warning ?? 0 }}
        </p>
        <p class="mt-0.5 text-xs text-muted-foreground">
          {{ t('widgets.officePerformance.warning') }}
        </p>
      </div>
      <div class="px-5 py-4 text-center">
        <p class="text-2xl font-bold tabular-nums text-red-600">
          {{ data?.breached ?? 0 }}
        </p>
        <p class="mt-0.5 text-xs text-muted-foreground">
          {{ t('widgets.officePerformance.breached') }}
        </p>
      </div>
    </div>
  </WidgetShell>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, toRef } from "vue";
import api from "@/services/api";
import WidgetShell from "@/modules/dashboard/widgets/WidgetShell.vue";
import { usePageContext } from "@/composables/usePageContext";
import { useWidgetLoader } from "@/composables/useWidgetLoader";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
  refreshKey: { type: Number, default: 0 },
});

const { context } = usePageContext();
const { t } = useI18n();

const officeId = computed(() => context.value.officeIds[0] ?? null);
const liveScore = ref(null);

const { loading, error, data, retry } = useWidgetLoader(
  async () => {
    const res = await api.get("/reports/arta");
    return res.data.data ?? null;
  },
  { initialData: null, refreshSignal: toRef(props, "refreshKey") },
);

function subscribeToLiveScore() {
  if (!officeId.value || !window.Echo) return;
  window.Echo.private(`office.${officeId.value}`).listen("OfficeScoreUpdated", (e) => {
    if (e.stat) liveScore.value = e.stat;
  });
}

function unsubscribeFromLiveScore() {
  if (!officeId.value || !window.Echo) return;
  window.Echo.leave(`office.${officeId.value}`);
}

subscribeToLiveScore();
onBeforeUnmount(() => unsubscribeFromLiveScore());
</script>
