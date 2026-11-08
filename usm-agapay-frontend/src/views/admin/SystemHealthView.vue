<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('health.kicker')"
      :title="t('health.title')"
      :subtitle="t('health.subtitle')"
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost text-xs sm:text-sm px-2 sm:px-2.5 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          :disabled="loading"
          :aria-label="t('health.refreshNow')"
          :title="t('health.refreshNow')"
          @click="refreshNow"
        >
          <RefreshCcw :size="14" class="sm:size-[15px]" aria-hidden="true" :class="loading ? 'animate-spin' : ''" />
          <span class="hidden sm:inline ml-1 sm:ml-1.5">{{ t('health.refreshNow') }}</span>
        </button>
      </template>
    </AppPageHeader>

    <div v-if="error" class="error-strip mb-4" role="alert">
      <AlertCircle :size="18" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <div v-if="loading && !data" class="space-y-4" aria-busy="true" aria-live="polite">
      <SkeletonLoader type="card" />
      <SkeletonLoader type="card" />
      <SkeletonLoader type="card" />
    </div>

    <template v-else>
      <section
        class="panel mb-4"
        :aria-label="t('health.aggregateStatus')"
      >
        <div class="panel-header">
          <div>
            <SectionLabel>{{ t('health.aggregateStatus') }}</SectionLabel>
            <CardHeading class="mt-0.5">{{ statusLabel }}</CardHeading>
          </div>
          <span
            :class="[
              'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium',
              statusPillClass,
            ]"
            :aria-label="t('health.statusAria', { label: statusLabel })"
          >
            <span :class="['h-2 w-2 rounded-full', statusDotClass]" />
            {{ statusLabel }}
          </span>
        </div>
      </section>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <article
          v-for="check in checks"
          :key="check.key"
          class="editorial-card"
          :aria-label="t('health.checkStatusAria', { label: check.label })"
        >
          <header class="flex items-start justify-between gap-3 px-3.5 sm:px-5 py-3 sm:py-4 border-b border-border">
            <div class="flex items-center gap-2.5 min-w-0">
              <component :is="check.icon" :size="18" class="text-muted-foreground shrink-0" aria-hidden="true" />
              <div class="min-w-0">
                <CardHeading class="truncate">{{ check.label }}</CardHeading>
              </div>
            </div>
            <span
              :class="[
                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium shrink-0',
                check.ok ? 'text-emerald-700 dark:text-emerald-400 border-emerald-600/30' : 'text-red-700 dark:text-red-400 border-red-600/30',
              ]"
            >
              <span :class="['h-1.5 w-1.5 rounded-full', check.ok ? 'bg-emerald-500' : 'bg-red-500']" />
              {{ check.ok ? t('health.statusOk') : t('health.errors.unreachable') }}
            </span>
          </header>

          <div class="px-3.5 sm:px-5 py-3 sm:py-4">
            <p class="text-sm text-muted-foreground leading-relaxed">
              {{ check.description }}
            </p>
            <div class="mt-4 flex items-center gap-2 text-sm">
              <span class="text-muted-foreground">{{ t('health.latency') }}</span>
              <span class="tabular-nums font-semibold text-foreground">
                {{ check.latency_ms != null ? `${check.latency_ms}${t('health.milliseconds')}` : '—' }}
              </span>
            </div>
          </div>
        </article>
      </div>

      <p class="mt-4 text-[11px] text-muted-foreground flex items-center gap-1.5">
        <Activity :size="12" aria-hidden="true" />
        {{ t('health.lastUpdated') }}: {{ lastUpdated }}
        <span aria-hidden="true">·</span>
        {{ t('health.pollsEvery', { seconds: POLL_INTERVAL_SECONDS }) }}
      </p>
    </template>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from "vue";
import {
  Activity,
  AlertCircle,
  Database,
  HardDrive,
  Radio,
  RefreshCcw,
} from "lucide-vue-next";
import api from "@/services/api";
import AppPageHeader from "@/components/AppPageHeader.vue";
import SkeletonLoader from "@/components/animations/SkeletonLoader.vue";
import SectionLabel from "@/components/SectionLabel.vue";
import CardHeading from "@/components/CardHeading.vue";
import { useI18n } from "@/composables/useI18n";

const POLL_INTERVAL_SECONDS = 30;

const { t } = useI18n();

const data = ref(null);
const loading = ref(false);
const error = ref("");
const lastUpdated = ref("");

async function load() {
  loading.value = true;
  error.value = "";
  try {
    data.value = (await api.get("/admin/health/detailed")).data;
    lastUpdated.value = formatTime(data.value?.timestamp);
  } catch (err) {
    error.value = err?.response?.data?.message || t("health.error");
  } finally {
    loading.value = false;
  }
}

function refreshNow() {
  load();
}

function formatTime(timestamp) {
  if (!timestamp) return "—";
  return new Date(timestamp).toLocaleTimeString([], {
    hour: "2-digit",
    minute: "2-digit",
    second: "2-digit",
  });
}

const timer = setInterval(() => load().catch(() => {}), POLL_INTERVAL_SECONDS * 1000);
onBeforeUnmount(() => clearInterval(timer));

load();

const status = computed(() => data.value?.status ?? "unknown");
const statusLabel = computed(() => t(`health.status.${status.value}`));
const statusPillClass = computed(() => {
  if (status.value === "healthy") return "text-emerald-700 dark:text-emerald-400 border-emerald-600/30";
  if (status.value === "degraded") return "text-amber-700 dark:text-amber-400 border-amber-600/30";
  return "text-muted-foreground border-border";
});
const statusDotClass = computed(() => {
  if (status.value === "healthy") return "bg-emerald-500";
  if (status.value === "degraded") return "bg-amber-500";
  return "bg-muted-foreground";
});

const CHECKS = [
  { key: "database", icon: Database },
  { key: "storage", icon: HardDrive },
  { key: "reverb", icon: Radio },
];

const checks = computed(() =>
  CHECKS.map(({ key, icon }) => ({
    key,
    icon,
    ok: Boolean(data.value?.checks?.[key]?.ok),
    latency_ms: data.value?.checks?.[key]?.latency_ms ?? null,
    label: t(`health.checks.${key}.label`),
    description: t(`health.checks.${key}.description`),
  })),
);
</script>
