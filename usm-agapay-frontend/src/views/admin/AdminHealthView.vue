<script setup>
/**
 * AdminHealthView — V6 §25
 *
 * Polls GET /api/health/detailed every 30 seconds and renders per-dependency
 * status badges (database, storage, reverb) plus the aggregate status banner.
 * Public endpoint is unauthenticated by design so monitoring agents can
 * probe it without a Sanctum token.
 */
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Activity, CheckCircle2, AlertTriangle, RefreshCcw, Clock } from 'lucide-vue-next'
import AppPageHeader from '@/components/AppPageHeader.vue'
import SectionLabel from '@/components/SectionLabel.vue'
import CardHeading from '@/components/CardHeading.vue'
import { useFormat } from '@/composables/useFormat'
import { useI18n } from '@/composables/useI18n'
import api from '@/services/api'

const POLL_INTERVAL_MS = 30_000

const { t } = useI18n()
const { formatDateTime, formatNumber } = useFormat()

const loading = ref(false)
const lastUpdated = ref(null)
const status = ref('unknown') // 'healthy' | 'degraded' | 'unknown'
const checks = ref({
  database: { ok: null, latency_ms: null, error: null },
  storage: { ok: null, latency_ms: null, error: null },
  reverb: { ok: null, latency_ms: null, error: null },
})

let pollHandle = null

const statusConfig = computed(() => {
  if (status.value === 'healthy') {
    return {
      label: t('health.status.healthy'),
      bar: 'bg-emerald-500',
      text: 'text-emerald-700',
      bg: 'bg-emerald-50 dark:bg-emerald-500/10',
      border: 'border-emerald-200',
      Icon: CheckCircle2,
    }
  }
  if (status.value === 'degraded') {
    return {
      label: t('health.status.degraded'),
      bar: 'bg-amber-500',
      text: 'text-amber-700',
      bg: 'bg-amber-50 dark:bg-amber-500/10',
      border: 'border-amber-200',
      Icon: AlertTriangle,
    }
  }
  return {
    label: t('health.status.unknown'),
    bar: 'bg-slate-400',
    text: 'text-slate-700',
    bg: 'bg-slate-50 dark:bg-slate-500/10',
    border: 'border-slate-200',
    Icon: Clock,
  }
})

const lastUpdatedLabel = computed(() => {
  if (!lastUpdated.value) return '—'
  return formatDateTime(lastUpdated.value)
})

const CHECK_KEYS = ['database', 'storage', 'reverb']

function checkMeta(key) {
  return {
    key,
    keyLabel: t(`health.checks.${key}.key`),
    label: t(`health.checks.${key}.label`),
    description: t(`health.checks.${key}.description`),
    ...(checks.value[key] ?? {}),
  }
}

const checkList = computed(() => CHECK_KEYS.map(checkMeta))

async function load() {
  loading.value = true
  try {
    const { data } = await api.get('/health/detailed')
    status.value = data.status ?? 'unknown'
    checks.value = {
      database: data.checks?.database ?? { ok: null },
      storage: data.checks?.storage ?? { ok: null },
      reverb: data.checks?.reverb ?? { ok: null },
    }
    lastUpdated.value = new Date()
  } catch (err) {
    status.value = 'degraded'
    const fallback = t('health.errors.unreachable')
    checks.value = {
      database: { ok: false, error: fallback },
      storage: { ok: false, error: fallback },
      reverb: { ok: false, error: fallback },
    }
    lastUpdated.value = new Date()
  } finally {
    loading.value = false
  }
}

function startPolling() {
  stopPolling()
  pollHandle = setInterval(load, POLL_INTERVAL_MS)
}

function stopPolling() {
  if (pollHandle !== null) {
    clearInterval(pollHandle)
    pollHandle = null
  }
}

onMounted(() => {
  load()
  startPolling()
})

onBeforeUnmount(stopPolling)

function checkToneClass(ok) {
  if (ok === true) return { dot: 'bg-emerald-500', text: 'text-emerald-700', bg: 'bg-emerald-50 dark:bg-emerald-500/10', border: 'border-emerald-200' }
  if (ok === false) return { dot: 'bg-red-500', text: 'text-red-700', bg: 'bg-red-50 dark:bg-red-500/10', border: 'border-red-200' }
  return { dot: 'bg-slate-400', text: 'text-slate-600', bg: 'bg-slate-50 dark:bg-slate-500/10', border: 'border-slate-200' }
}
</script>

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
          class="btn btn-ghost transition-transform duration-150 hover:scale-105 active:scale-95 motion-reduce:transition-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
          :disabled="loading"
          @click="load"
        >
          <RefreshCcw :size="16" aria-hidden="true" :class="loading ? 'animate-spin' : ''" />
          {{ t('health.refreshNow') }}
        </button>
      </template>
    </AppPageHeader>

    <!-- Aggregate status banner -->
    <section
      :class="['editorial-card p-5 flex items-start gap-4', statusConfig.border, statusConfig.bg]"
      role="status"
      :aria-label="t('health.statusAria', { label: statusConfig.label })"
    >
      <div
        :class="['w-10 h-10 rounded-lg flex items-center justify-center shrink-0', statusConfig.bg, statusConfig.border, 'border']"
      >
        <component :is="statusConfig.Icon" :size="22" :class="statusConfig.text" aria-hidden="true" />
      </div>
      <div class="min-w-0 flex-1">
        <SectionLabel>{{ t('health.aggregateStatus') }}</SectionLabel>
        <h2 :class="['mt-1 text-lg font-semibold', statusConfig.text]">
          {{ statusConfig.label }}
        </h2>
        <p class="mt-1 text-xs text-muted-foreground inline-flex items-center gap-1.5">
          <Activity :size="13" aria-hidden="true" />
          {{ t('health.lastUpdated') }}
          <span class="font-medium text-foreground tabular-nums">{{ lastUpdatedLabel }}</span>
          &middot; {{ t('health.pollsEvery', { seconds: 30 }) }}
        </p>
      </div>
    </section>

    <!-- Per-check cards -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-3 md:gap-4 mt-4">
      <article
        v-for="check in checkList"
        :key="check.key"
        :class="['editorial-card p-5 border', checkToneClass(check.ok).border, checkToneClass(check.ok).bg]"
        :aria-label="t('health.checkStatusAria', { label: check.label })"
      >
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0 flex-1">
            <SectionLabel>{{ check.keyLabel }}</SectionLabel>
            <CardHeading class="mt-0.5 text-base">{{ check.label }}</CardHeading>
          </div>
          <span
            :class="['inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium border', checkToneClass(check.ok).border, checkToneClass(check.ok).bg, checkToneClass(check.ok).text]"
          >
            <span :class="['w-1.5 h-1.5 rounded-full', checkToneClass(check.ok).dot]" aria-hidden="true" />
            <span v-if="check.ok === true">{{ t('health.statusOk') }}</span>
            <span v-else-if="check.ok === false">{{ t('health.statusDown') }}</span>
            <span v-else>{{ t('health.statusUnknown') }}</span>
          </span>
        </div>
        <p class="mt-2 text-xs text-muted-foreground leading-relaxed">
          {{ check.description }}
        </p>
        <dl class="mt-3 text-xs grid grid-cols-2 gap-y-1">
          <dt class="text-muted-foreground">{{ t('health.latency') }}</dt>
          <dd class="text-right font-medium tabular-nums">
            <span v-if="check.latency_ms !== null && check.latency_ms !== undefined">{{ formatNumber(check.latency_ms) }} {{ t('health.milliseconds') }}</span>
            <span v-else class="text-muted-foreground">—</span>
          </dd>
          <dt class="text-muted-foreground">{{ t('health.error') }}</dt>
          <dd class="text-right font-medium">
            <span v-if="check.error" :class="checkToneClass(check.ok).text">{{ check.error }}</span>
            <span v-else class="text-muted-foreground">{{ t('health.errorNone') }}</span>
          </dd>
        </dl>
      </article>
    </section>
  </div>
</template>
