<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('office.schedules.kicker')"
      :title="pageTitle"
      :subtitle="pageSubtitle"
    >
      <template #actions>
        <button
          type="button"
          class="btn btn-ghost text-xs sm:text-sm px-2 sm:px-2.5 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto"
          :disabled="loading"
          :aria-label="t('common.refresh')"
          :title="t('common.refresh')"
          @click="load()"
        >
          <RefreshCcw :size="14" aria-hidden="true" :class="loading ? 'animate-spin' : ''" />
          <span class="hidden sm:inline ml-1 sm:ml-1.5">{{ t('common.refresh') }}</span>
        </button>
        <button
          v-can="'offices.schedule.edit'"
          type="button"
          class="btn btn-primary text-xs sm:text-sm px-2.5 sm:px-3.5 py-1 sm:py-1.5 min-h-[30px] sm:min-h-[34px] h-auto"
          :disabled="saving || loading || !resolvedOfficeId"
          @click="save"
        >
          <Save v-if="!saving" :size="14" aria-hidden="true" />
          <Loader2 v-else :size="14" class="animate-spin motion-reduce:animate-none" />
          <span>{{ t('office.schedules.saveButton') }}</span>
        </button>
      </template>
    </AppPageHeader>

    <OfficeAssignmentNotice />

    <fieldset :disabled="!resolvedOfficeId || !auth.hasPermission('offices.schedule.edit')">
    <!-- Info note -->
    <div class="border border-border bg-muted/30 text-foreground p-3 sm:p-4 rounded-xl mb-3 sm:mb-4 flex gap-2.5 sm:gap-3">
      <AlertCircle class="shrink-0 mt-0.5 text-blue-500" :size="16" />
      <div>
        <h4 class="font-medium text-xs sm:text-sm text-foreground">About ARTA schedules</h4>
        <p class="text-[11px] sm:text-xs mt-0.5 sm:mt-1 text-muted-foreground leading-relaxed">Office schedules determine how ARTA deadlines are calculated. Only working days (non-closed days) count toward the processing time limit.</p>
      </div>
    </div>

    <div v-if="error" class="error-strip mb-3 sm:mb-4 text-xs sm:text-sm" role="alert">
      <AlertCircle :size="16" aria-hidden="true" />
      <span>{{ error }}</span>
    </div>

    <section class="panel rounded-xl overflow-hidden">
      <div class="panel-header px-3.5 py-3 sm:px-5 sm:py-4">
        <div>
          <h2 class="panel-title text-base sm:text-lg font-semibold">{{ t('office.schedules.sectionTitle') }}</h2>
          <p class="text-[11px] sm:text-xs text-muted-foreground mt-0.5">{{ t('office.schedules.formatHint') }}</p>
        </div>
        <div class="flex items-center gap-2 sm:gap-3">
          <span class="text-xs text-muted-foreground tabular-nums px-2 py-0.5 rounded-full bg-muted/60">
            {{ t('office.schedules.openClosedCount', { open: openDaysCount, closed: closedDaysCount }) }}
          </span>
        </div>
      </div>

      <!-- Quick Preset Bar -->
      <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 sm:py-2.5 border-b border-border bg-muted/30">
        <span class="text-[11px] sm:text-xs font-medium text-muted-foreground mr-0.5 sm:mr-1">
          <Zap :size="11" class="inline -mt-0.5 mr-0.5 text-primary" />Quick Set:
        </span>
        <button
          v-for="preset in presets"
          :key="preset.label"
          type="button"
          class="inline-flex items-center gap-1 px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-medium border transition-colors cursor-pointer"
          :class="isPresetActive(preset)
            ? 'bg-primary/10 border-primary/30 text-primary dark:bg-primary/20 dark:text-emerald-400'
            : 'bg-card border-border text-muted-foreground hover:bg-muted hover:text-foreground'"
          @click="applyPreset(preset)"
        >
          <Clock :size="11" class="opacity-60" />
          {{ preset.label }}
        </button>
        <span class="hidden xs:inline text-muted-foreground/30 mx-0.5">|</span>
        <button
          type="button"
          class="inline-flex items-center gap-1 px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-medium border border-border text-muted-foreground bg-card hover:bg-muted hover:text-foreground transition-colors cursor-pointer"
          @click="applyWeekdayDefaults"
        >
          <CalendarDays :size="11" class="opacity-60" />
          Mon–Fri Open
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1 px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-medium border border-border text-muted-foreground bg-card hover:bg-muted hover:text-foreground transition-colors cursor-pointer"
          @click="closeAllDays"
        >
          <XCircle :size="11" class="opacity-60" />
          Close All
        </button>
      </div>

      <div class="p-3 sm:p-4 space-y-2">
        <template v-if="loading">
          <SkeletonLoader v-for="i in 7" :key="i" type="table-row" class="h-16 sm:h-20 rounded-xl" />
        </template>
        <template v-else>
          <!-- Day Row -->
          <div
            v-for="(row, i) in rows"
            :key="row.day_of_week"
            class="schedule-day-row group"
            :class="{
              'schedule-day-row--today': isToday(i),
              'schedule-day-row--closed': row.is_closed,
              'schedule-day-row--open': !row.is_closed,
            }"
          >
            <!-- Day header on mobile / Left label on desktop -->
            <div class="schedule-day-label">
              <div class="flex items-center gap-2">
                <span
                  v-if="isToday(i)"
                  class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-primary animate-pulse"
                  aria-hidden="true"
                />
                <span class="font-semibold text-xs sm:text-sm text-foreground">{{ dayLabels[i] }}</span>
                <span
                  v-if="isToday(i)"
                  class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[9px] sm:text-[10px] font-bold uppercase tracking-wide bg-primary/10 text-primary dark:bg-primary/20 dark:text-emerald-400"
                >
                  Today
                </span>
              </div>

              <!-- Mobile-only Toggle Switch in the row header for instant accessibility -->
              <div class="schedule-toggle-area-mobile flex sm:hidden items-center gap-2">
                <span class="text-[11px] font-medium" :class="row.is_closed ? 'text-red-500 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'">
                  {{ row.is_closed ? 'Closed' : 'Open' }}
                </span>
                <button
                  type="button"
                  role="switch"
                  :aria-checked="!row.is_closed"
                  :aria-label="t('office.schedules.aria.closedAllDayOn', { day: dayLabels[i] })"
                  class="schedule-toggle"
                  :class="row.is_closed ? 'schedule-toggle--off' : 'schedule-toggle--on'"
                  @click="toggleDay(row)"
                >
                  <span class="schedule-toggle-thumb" :class="row.is_closed ? 'translate-x-0.5' : 'translate-x-[22px]'" />
                </button>
              </div>
            </div>

            <!-- Center: Time controls -->
            <div class="schedule-time-controls">
              <template v-if="!row.is_closed">
                <div class="w-full flex flex-col xs:flex-row sm:flex-row items-stretch sm:items-center gap-2 sm:gap-3">
                  <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 sm:flex sm:items-center sm:gap-2.5 flex-1 min-w-0">
                    <!-- Opens At -->
                    <div class="schedule-time-field min-w-0 flex-1 sm:flex-initial">
                      <label :for="`open-${i}`" class="schedule-time-label">
                        <Sunrise :size="12" class="opacity-60" />
                        Opens
                      </label>
                      <div class="schedule-time-input-wrap">
                        <input
                          type="time"
                          :id="`open-${i}`"
                          v-model="row.open_time"
                          class="schedule-time-input cursor-pointer"
                          :aria-label="t('office.schedules.aria.opensAtFor', { day: dayLabels[i] })"
                          :disabled="row.is_closed || loading"
                          @change="markDirty"
                        />
                      </div>
                    </div>

                    <!-- Divider Arrow -->
                    <div class="schedule-arrow">
                      <ArrowRight :size="13" class="text-muted-foreground/40" />
                    </div>

                    <!-- Closes At -->
                    <div class="schedule-time-field min-w-0 flex-1 sm:flex-initial">
                      <label :for="`close-${i}`" class="schedule-time-label">
                        <Sunset :size="12" class="opacity-60" />
                        Closes
                      </label>
                      <div class="schedule-time-input-wrap">
                        <input
                          type="time"
                          :id="`close-${i}`"
                          v-model="row.close_time"
                          class="schedule-time-input cursor-pointer"
                          :aria-label="t('office.schedules.aria.closesAtFor', { day: dayLabels[i] })"
                          :disabled="row.is_closed || loading"
                          @change="markDirty"
                        />
                      </div>
                    </div>
                  </div>

                  <!-- Duration chip & Apply to all -->
                  <div class="flex items-center gap-2 pt-0.5 sm:pt-3.5 shrink-0 justify-between xs:justify-start">
                    <span
                      v-if="row.open_time && row.close_time"
                      class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400 tabular-nums"
                    >
                      {{ computeDuration(row.open_time, row.close_time) }}
                    </span>

                    <button
                      type="button"
                      class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium text-muted-foreground border border-border/70 hover:border-border hover:bg-muted transition-colors cursor-pointer sm:opacity-0 sm:group-hover:opacity-100"
                      title="Apply this time to all open days"
                      @click="copyTimeToAllOpen(row)"
                    >
                      <Copy :size="10" />
                      <span>Apply to all</span>
                    </button>
                  </div>
                </div>
              </template>

              <!-- Closed state -->
              <template v-else>
                <div class="flex items-center gap-2 text-xs sm:text-sm text-muted-foreground italic py-0.5 sm:py-0">
                  <Ban :size="13" class="opacity-40 text-red-500/70" />
                  <span>Closed all day</span>
                </div>
              </template>
            </div>

            <!-- Right: Desktop Toggle (hidden on mobile, shown on sm+) -->
            <div class="schedule-toggle-area hidden sm:flex">
              <span class="text-xs font-medium" :class="row.is_closed ? 'text-red-500 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'">
                {{ row.is_closed ? 'Closed' : 'Open' }}
              </span>
              <button
                type="button"
                role="switch"
                :aria-checked="!row.is_closed"
                :aria-label="t('office.schedules.aria.closedAllDayOn', { day: dayLabels[i] })"
                class="schedule-toggle"
                :class="row.is_closed ? 'schedule-toggle--off' : 'schedule-toggle--on'"
                @click="toggleDay(row)"
              >
                <span class="schedule-toggle-thumb" :class="row.is_closed ? 'translate-x-0.5' : 'translate-x-[22px]'" />
              </button>
            </div>
          </div>
        </template>
      </div>

    </section>
    </fieldset>
  </div>
</template>



<script setup>
import OfficeAssignmentNotice from "@/components/OfficeAssignmentNotice.vue";
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import {
  AlertCircle, ArrowRight, Ban, CalendarDays, Clock,
  Copy, Loader2, RefreshCcw, Save, Sunrise, Sunset,
  XCircle, Zap, ChevronDown,
} from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import SkeletonLoader from '@/components/animations/SkeletonLoader.vue';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import { useDirtyStore } from '@/stores/dirty';
import { useUiStore } from '@/stores/ui';
import { useI18n } from '@/composables/useI18n';
import { apiErrorMessage } from '@/utils/format';

const { t } = useI18n();

const dayLabels = computed(() => [
  t('office.schedules.days.sunday'),
  t('office.schedules.days.monday'),
  t('office.schedules.days.tuesday'),
  t('office.schedules.days.wednesday'),
  t('office.schedules.days.thursday'),
  t('office.schedules.days.friday'),
  t('office.schedules.days.saturday'),
]);





const auth = useAuthStore();
const dirtyStore = useDirtyStore();
const ui = useUiStore();

const rows = reactive(
  Array.from({ length: 7 }, (_, day) => ({
    day_of_week: day,
    open_time: '',
    close_time: '',
    is_closed: true,
  })),
);

const loading = ref(true);
const saving = ref(false);
const error = ref(null);
const saved = ref(true);
let snapshot = serializeRows();
let snapshotData = null;

function serializeRows() {
  return JSON.stringify(rows.map((r) => ({
    open_time: r.open_time,
    close_time: r.close_time,
    is_closed: r.is_closed,
  })));
}

watch(rows, () => {
  if (loading.value) return;
  const dirty = snapshot !== serializeRows();
  saved.value = !dirty;
  dirtyStore.setScheduleDirty(dirty);
}, { deep: true });

const resolvedOfficeId = computed(() => Number(auth.user?.offices?.[0]?.id) || null);



const pageTitle = computed(() => {
  return t('office.schedules.title');
});
const pageSubtitle = computed(
  () => t('office.schedules.subtitle'),
);

const openDaysCount = computed(() => rows.filter((r) => ! r.is_closed).length);
const closedDaysCount = computed(() => rows.filter((r) => r.is_closed).length);

/* ── Presets ─────────────────────────────────────────────── */
const presets = [
  { label: '8 AM – 5 PM', open: '08:00', close: '17:00' },
  { label: '9 AM – 6 PM', open: '09:00', close: '18:00' },
  { label: '7 AM – 4 PM', open: '07:00', close: '16:00' },
  { label: '8 AM – 12 PM', open: '08:00', close: '12:00' },
];

function isPresetActive(preset) {
  const openRows = rows.filter((r) => !r.is_closed);
  if (openRows.length === 0) return false;
  return openRows.every((r) => r.open_time === preset.open && r.close_time === preset.close);
}

function applyPreset(preset) {
  rows.forEach((r) => {
    if (!r.is_closed) {
      r.open_time = preset.open;
      r.close_time = preset.close;
    }
  });
}

function applyWeekdayDefaults() {
  rows.forEach((r, i) => {
    // Mon=1..Fri=5 open, Sat=6 + Sun=0 closed
    if (i >= 1 && i <= 5) {
      r.is_closed = false;
      if (!r.open_time) r.open_time = '08:00';
      if (!r.close_time) r.close_time = '17:00';
    } else {
      r.is_closed = true;
      r.open_time = '';
      r.close_time = '';
    }
  });
}

function closeAllDays() {
  rows.forEach((r) => {
    r.is_closed = true;
    r.open_time = '';
    r.close_time = '';
  });
}

function toggleDay(row) {
  row.is_closed = !row.is_closed;
  if (row.is_closed) {
    row.open_time = '';
    row.close_time = '';
  } else {
    const orig = snapshotData?.[row.day_of_week];
    row.open_time = orig?.open_time || '08:00';
    row.close_time = orig?.close_time || '17:00';
  }
}

function copyTimeToAllOpen(sourceRow) {
  rows.forEach((r) => {
    if (!r.is_closed) {
      r.open_time = sourceRow.open_time;
      r.close_time = sourceRow.close_time;
    }
  });
}

/* ── Helpers ─────────────────────────────────────────────── */
function isToday(dayIndex) {
  return new Date().getDay() === dayIndex;
}

function computeDuration(open, close) {
  if (!open || !close) return '';
  const [oh, om] = (open || '00:00').split(':').map(Number);
  const [ch, cm] = (close || '00:00').split(':').map(Number);
  let diff = (ch * 60 + cm) - (oh * 60 + om);
  if (diff <= 0) return '';
  const hours = Math.floor(diff / 60);
  const mins = diff % 60;
  if (mins === 0) return `${hours}h`;
  return `${hours}h ${mins}m`;
}

/* ── Data ────────────────────────────────────────────────── */
onMounted(async () => {
  await load();
});

// Skip the initial value — onMounted already calls load().
watch(resolvedOfficeId, () => load());

onUnmounted(() => {
  dirtyStore.setScheduleDirty(false);
});

function applySchedule(incoming) {
  incoming.forEach((row, idx) => {
    if (! rows[idx]) return;
    rows[idx].day_of_week = row.day_of_week;
    rows[idx].open_time = row.open_time ? row.open_time.slice(0, 5) : '';
    rows[idx].close_time = row.close_time ? row.close_time.slice(0, 5) : '';
    rows[idx].is_closed = Boolean(row.is_closed);
  });
  snapshot = serializeRows();
  snapshotData = rows.map(r => ({ open_time: r.open_time, close_time: r.close_time }));
  saved.value = true;
  dirtyStore.setScheduleDirty(false);
}

let loadSequence = 0;
async function load() {
  const requestId = ++loadSequence;
  applySchedule(Array.from({ length: 7 }, (_, day_of_week) => ({ day_of_week, is_closed: true })));
  if (! resolvedOfficeId.value) {
    error.value = null;
    loading.value = false;
    return;
  }
  loading.value = true;
  error.value = null;
  try {
    const { data } = await api.get(`/offices/${resolvedOfficeId.value}/schedules`);
    if (requestId !== loadSequence) return;
    const incoming = data.data ?? [];
    applySchedule(incoming);
  } catch (err) {
    if (requestId !== loadSequence) return;
    error.value = apiErrorMessage(err, t('office.schedules.errors.loadFailed', 'Failed to load schedule.'));
  } finally {
    if (requestId === loadSequence) loading.value = false;
  }
}

async function save() {
  if (! resolvedOfficeId.value) return;
  saving.value = true;
  error.value = null;

  const payload = {
    schedules: rows.map((r) => ({
      day_of_week: r.day_of_week,
      open_time: r.is_closed ? null : r.open_time || null,
      close_time: r.is_closed ? null : r.close_time || null,
      is_closed: r.is_closed,
    })),
  };

  try {
    await api.put(`/offices/${resolvedOfficeId.value}/schedules`, payload);
    ui.toastSuccess(t('office.schedules.toast.saved'));
    saved.value = true;
    dirtyStore.setScheduleDirty(false);
    await load();
  } catch (err) {
    error.value = apiErrorMessage(err, t('office.schedules.errors.saveFailed', 'Failed to save schedule.'));
  } finally {
    saving.value = false;
  }
}
</script>

<style scoped>
/* ── Schedule Day Row ────────────────────────────────────── */
.schedule-day-row {
  display: flex;
  flex-direction: column;
  gap: 0.625rem;
  padding: 0.75rem 0.875rem;
  border-radius: 0.75rem;
  border: 1.5px solid var(--color-border);
  background: var(--color-card);
  transition: border-color 200ms, background-color 200ms, box-shadow 200ms;
}

@media (min-width: 640px) {
  .schedule-day-row {
    flex-direction: row;
    align-items: center;
    gap: 1rem;
    padding: 0.875rem 1rem;
  }
}

.schedule-day-row:hover {
  border-color: color-mix(in srgb, var(--color-foreground) 15%, transparent);
}

.schedule-day-row--today {
  border-color: var(--color-primary);
  background: color-mix(in srgb, var(--color-primary) 4%, var(--color-card));
  box-shadow: 0 0 0 1px color-mix(in srgb, var(--color-primary) 12%, transparent);
}

.schedule-day-row--closed {
  opacity: 0.65;
}
.schedule-day-row--closed:hover {
  opacity: 0.85;
}

/* ── Day Label ───────────────────────────────────────────── */
.schedule-day-label {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  width: 100%;
  min-width: 0;
}

@media (min-width: 640px) {
  .schedule-day-label {
    width: 8.5rem;
    flex-shrink: 0;
    flex-direction: column;
    align-items: flex-start;
    justify-content: center;
    gap: 0.25rem;
  }
}

/* ── Time Controls ───────────────────────────────────────── */
.schedule-time-controls {
  display: flex;
  align-items: center;
  flex: 1;
  min-width: 0;
}

/* ── Time Field ──────────────────────────────────────────── */
.schedule-time-field {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.schedule-time-label {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.625rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--color-muted-foreground);
  cursor: default;
}

.schedule-time-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
  width: 100%;
}

.schedule-time-input {
  width: 100%;
  height: 2.125rem;
  padding: 0 0.5rem;
  border: 1.5px solid var(--color-border);
  border-radius: 0.5rem;
  font-size: 0.8125rem;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  background: var(--color-input-background);
  color: var(--color-foreground);
  outline: none;
  transition: border-color 150ms, box-shadow 150ms;
}
.schedule-time-input::-webkit-calendar-picker-indicator {
  display: none;
}
.schedule-time-input:focus {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-primary) 14%, transparent);
}

@media (min-width: 640px) {
  .schedule-time-input {
    width: 7.5rem;
    height: 2.25rem;
    padding: 0 0.625rem;
    font-size: 0.875rem;
  }
}

/* ── Arrow ───────────────────────────────────────────────── */
.schedule-arrow {
  display: flex;
  align-items: center;
  justify-content: center;
  padding-top: 1rem;
}

/* ── Toggle Area ─────────────────────────────────────────── */
.schedule-toggle-area {
  display: flex;
  align-items: center;
  gap: 0.625rem;
  flex-shrink: 0;
  margin-left: auto;
}

.schedule-toggle {
  position: relative;
  width: 2.75rem;
  height: 1.5rem;
  border-radius: 9999px;
  border: none;
  cursor: pointer;
  transition: background-color 200ms;
  outline: none;
}
.schedule-toggle:focus-visible {
  box-shadow: 0 0 0 2px var(--color-background), 0 0 0 4px var(--color-primary);
}

.schedule-toggle--on {
  background-color: var(--color-primary);
}
.schedule-toggle--off {
  background-color: #94a3b8;
}

:where(.dark) .schedule-toggle--off {
  background-color: #475569;
}

.schedule-toggle-thumb {
  display: block;
  width: 1.25rem;
  height: 1.25rem;
  border-radius: 9999px;
  background: #fff;
  box-shadow: 0 1px 3px rgb(0 0 0 / 0.15);
  transition: transform 200ms cubic-bezier(0.4, 0, 0.2, 1);
}
</style>
