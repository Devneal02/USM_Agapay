<template>
  <div class="space-y-5">
    <!-- Page Header -->
    <AppPageHeader
      title="Office Schedule"
      subtitle="Set your office's operating hours for each day of the week."
    >
      <template #actions>
        <button
          type="button"
          class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 disabled:opacity-50"
          :disabled="isSaving"
          @click="saveSchedule"
        >
          <Loader2 v-if="isSaving" :size="16" class="animate-spin" />
          <Save v-else :size="16" />
          Save Schedule
        </button>
      </template>
    </AppPageHeader>

    <!-- Success Banner -->
    <div v-if="successMessage" class="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-400">
      <CheckCircle :size="16" class="shrink-0" />
      <span>{{ successMessage }}</span>
    </div>

    <!-- Error -->
    <div v-if="errorMessage" class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400" role="alert">
      <AlertCircle :size="16" class="shrink-0" />
      <span>{{ errorMessage }}</span>
    </div>

    <!-- Info strip -->
    <div class="flex items-start gap-2 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700 dark:border-blue-800 dark:bg-blue-900/20 dark:text-blue-400">
      <Info :size="16" class="mt-0.5 shrink-0" />
      <div>
        <p class="font-medium">About ARTA schedules</p>
        <p class="mt-0.5 text-xs opacity-80">Office schedules determine how ARTA deadlines are calculated. Only working days (non-closed days) count toward the processing time limit.</p>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="flex justify-center rounded-lg border border-dashed border-border py-16">
      <Loader2 :size="28" class="animate-spin text-muted-foreground" />
    </div>


    <!-- Schedule Grid -->
    <div v-else class="space-y-2">
      <div
        v-for="day in schedule"
        :key="day.day_of_week"
        class="flex flex-col gap-3 rounded-lg border bg-card p-4 transition-colors sm:flex-row sm:items-center"
        :class="[
          isCurrentDay(day.day_of_week) ? 'border-primary/40 bg-primary/5' : 'border-border',
          day.is_closed ? 'opacity-60' : ''
        ]"
      >
        <!-- Day Name -->
        <div class="flex w-full items-center justify-between sm:w-32 sm:flex-shrink-0 sm:justify-start">
          <div class="flex items-center gap-2">
            <span
              v-if="isCurrentDay(day.day_of_week)"
              class="h-2 w-2 rounded-full bg-primary"
              title="Today"
            />
            <span class="text-sm font-semibold text-foreground">{{ dayNames[day.day_of_week] }}</span>
          </div>
          <span v-if="isCurrentDay(day.day_of_week)" class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary sm:hidden">
            Today
          </span>
        </div>

        <!-- Time Controls -->
        <div class="flex flex-1 flex-wrap items-center gap-3 sm:gap-4">
          <div class="flex items-center gap-2">
            <label :for="`open-${day.day_of_week}`" class="text-xs font-medium text-muted-foreground">Open</label>
            <input
              :id="`open-${day.day_of_week}`"
              v-model="day.open_time"
              type="time"
              :disabled="day.is_closed"
              class="h-9 rounded-md border border-input bg-background px-2 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:bg-muted disabled:text-muted-foreground"
            />
          </div>

          <span class="hidden text-xs text-muted-foreground sm:inline">to</span>

          <div class="flex items-center gap-2">
            <label :for="`close-${day.day_of_week}`" class="text-xs font-medium text-muted-foreground">Close</label>
            <input
              :id="`close-${day.day_of_week}`"
              v-model="day.close_time"
              type="time"
              :disabled="day.is_closed"
              class="h-9 rounded-md border border-input bg-background px-2 text-sm outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:bg-muted disabled:text-muted-foreground"
            />
          </div>

          <!-- Closed Toggle -->
          <div class="flex items-center gap-2 sm:ml-auto">
            <label :for="`closed-${day.day_of_week}`" class="text-xs font-medium text-muted-foreground">Closed</label>
            <button
              :id="`closed-${day.day_of_week}`"
              type="button"
              role="switch"
              :aria-checked="day.is_closed"
              class="relative h-6 w-11 rounded-full transition-colors"
              :class="day.is_closed ? 'bg-red-500' : 'bg-slate-300 dark:bg-slate-700'"
              @click="() => {
                day.is_closed = !day.is_closed;
                if (!day.is_closed) {
                  if (!day.open_time) day.open_time = '08:00';
                  if (!day.close_time) day.close_time = '17:00';
                }
              }"
            >
              <span
                class="block h-5 w-5 rounded-full bg-white shadow-sm transition-transform"
                :class="day.is_closed ? 'translate-x-[22px]' : 'translate-x-[2px]'"
              />
            </button>
          </div>
        </div>

        <!-- Today Badge (desktop only) -->
        <span v-if="isCurrentDay(day.day_of_week)" class="hidden rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-medium text-primary sm:inline-flex">
          Today
        </span>
      </div>
    </div>


  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import {
  AlertCircle,
  CheckCircle,
  Info,
  Loader2,
  Save,
} from 'lucide-vue-next';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import AppPageHeader from '@/components/AppPageHeader.vue';

const auth = useAuthStore();

const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

const schedule = ref([]);
const isLoading = ref(false);
const isSaving = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

const officeId = computed(() => auth.user?.offices?.[0]?.id || null);

function defaultSchedule() {
  return Array.from({ length: 7 }, (_, i) => ({
    day_of_week: i,
    open_time: i === 0 || i === 6 ? '' : '08:00',
    close_time: i === 0 || i === 6 ? '' : '17:00',
    is_closed: i === 0 || i === 6,
  }));
}

function isCurrentDay(dayOfWeek) {
  return new Date().getDay() === dayOfWeek;
}

async function fetchSchedule() {
  if (!officeId.value) {
    errorMessage.value = 'No office is attached to your account.';
    return;
  }

  isLoading.value = true;
  errorMessage.value = '';

  try {
    const { data } = await api.get(`/offices/${officeId.value}/schedules`);
    const fetched = Array.isArray(data.data) ? data.data : [];

    if (fetched.length > 0) {
      // Merge fetched with defaults to ensure all 7 days exist
      const defaults = defaultSchedule();
      const mapped = defaults.map((d) => {
        const found = fetched.find((s) => s.day_of_week === d.day_of_week);
        return found
          ? {
              day_of_week: found.day_of_week,
              open_time: found.open_time ? found.open_time.substring(0, 5) : '',
              close_time: found.close_time ? found.close_time.substring(0, 5) : '',
              is_closed: !!found.is_closed,
            }
          : d;
      });
      schedule.value = mapped;
    } else {
      schedule.value = defaultSchedule();
    }
  } catch {
    // Fallback to defaults if endpoint not ready or office has no schedules
    schedule.value = defaultSchedule();
  } finally {
    isLoading.value = false;
  }
}

async function saveSchedule() {
  if (!officeId.value) return;

  isSaving.value = true;
  errorMessage.value = '';
  successMessage.value = '';

  try {
    await api.put(`/offices/${officeId.value}/schedules`, {
      schedules: schedule.value.map((day) => ({
        day_of_week: day.day_of_week,
        open_time: day.is_closed ? null : (day.open_time ? day.open_time.substring(0, 5) : null),
        close_time: day.is_closed ? null : (day.close_time ? day.close_time.substring(0, 5) : null),
        is_closed: day.is_closed,
      })),
    });
    successMessage.value = 'Office schedule saved successfully.';
    setTimeout(() => { successMessage.value = ''; }, 4000);
  } catch (err) {
    const messages = err.response?.data?.errors;
    if (messages) {
      errorMessage.value = Object.values(messages).flat().join(', ');
    } else {
      errorMessage.value = err.response?.data?.message || 'Failed to save schedule.';
    }
  } finally {
    isSaving.value = false;
  }
}

onMounted(fetchSchedule);
</script>
