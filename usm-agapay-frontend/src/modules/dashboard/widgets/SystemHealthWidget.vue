<template>
  <WidgetShell
    :loading="loading && !data"
    :error="error"
    :kicker="t('widgets.systemHealth.kicker')"
    :title="t('widgets.systemHealth.title')"
    @retry="retry"
  >
    <div class="p-5 space-y-4">
      <div class="flex items-center justify-between gap-2">
        <span class="text-sm text-muted-foreground">
          {{ t('health.aggregateStatus') }}
        </span>
        <span :class="['inline-flex items-center gap-1.5 text-sm font-semibold', statusTextClass]">
          <span :class="['h-2 w-2 rounded-full', statusDotClass]" />
          {{ statusLabel }}
        </span>
      </div>

      <div class="space-y-2.5">
        <div
          v-for="check in checks"
          :key="check.key"
          class="flex items-center justify-between gap-2 text-sm"
        >
          <span class="text-foreground flex items-center gap-2 min-w-0">
            <span
              :class="[
                'h-1.5 w-1.5 rounded-full shrink-0',
                check.ok ? 'bg-emerald-500' : 'bg-red-500',
              ]"
            />
            <span class="truncate">{{ check.label }}</span>
          </span>
          <span class="flex items-center gap-2 shrink-0">
            <span
              v-if="check.ok && check.latency_ms != null"
              class="tabular-nums text-xs font-medium text-muted-foreground"
            >
              {{ check.latency_ms }}{{ t('health.milliseconds') }}
            </span>
            <span
              :class="[
                'text-xs font-medium',
                check.ok
                  ? 'text-emerald-700 dark:text-emerald-400'
                  : 'text-red-700 dark:text-red-400',
              ]"
            >
              {{ check.ok ? t('health.statusOk') : t('health.errors.unreachable') }}
            </span>
          </span>
        </div>
      </div>

      <p class="text-[11px] text-muted-foreground flex items-center gap-1.5">
        <Activity :size="12" aria-hidden="true" />
        {{ t('health.lastUpdated') }}: {{ lastUpdated }}
        <span aria-hidden="true">·</span>
        {{ t('health.pollsEvery', { seconds: POLL_INTERVAL_SECONDS }) }}
      </p>
    </div>
  </WidgetShell>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, toRef } from "vue";
import { Activity } from "lucide-vue-next";
import api from "@/services/api";
import WidgetShell from "@/modules/dashboard/widgets/WidgetShell.vue";
import { useWidgetLoader } from "@/composables/useWidgetLoader";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
  refreshKey: { type: Number, default: 0 },
});

const POLL_INTERVAL_SECONDS = 30;

const { t } = useI18n();

const { loading, error, data, load, retry } = useWidgetLoader(
  async () => (await api.get("/admin/health/detailed")).data,
  { initialData: null, refreshSignal: toRef(props, "refreshKey") },
);

const lastUpdated = ref("");

async function poll() {
  try {
    await load();
    lastUpdated.value = formatTime(data.value?.timestamp);
  } catch {
    lastUpdated.value = formatTime(null);
  }
}

function formatTime(timestamp) {
  if (!timestamp) return "—";
  return new Date(timestamp).toLocaleTimeString([], {
    hour: "2-digit",
    minute: "2-digit",
    second: "2-digit",
  });
}

const timer = setInterval(() => poll().catch(() => {}), POLL_INTERVAL_SECONDS * 1000);
onBeforeUnmount(() => clearInterval(timer));

const status = computed(() => data.value?.status ?? "unknown");
const statusLabel = computed(() => t(`health.status.${status.value}`));
const statusTextClass = computed(() => {
  if (status.value === "healthy") return "text-emerald-700 dark:text-emerald-400";
  if (status.value === "degraded") return "text-amber-700 dark:text-amber-400";
  return "text-muted-foreground";
});
const statusDotClass = computed(() => {
  if (status.value === "healthy") return "bg-emerald-500";
  if (status.value === "degraded") return "bg-amber-500";
  return "bg-muted-foreground";
});

const CHECKS = ["database", "storage", "reverb"];
const checks = computed(() =>
  CHECKS.map((key) => ({
    key,
    ok: Boolean(data.value?.checks?.[key]?.ok),
    latency_ms: data.value?.checks?.[key]?.latency_ms ?? null,
    label: t(`health.checks.${key}.label`),
  })),
);
</script>
