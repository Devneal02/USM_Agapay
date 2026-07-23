<template>
  <div class="space-y-5">
    <AppPageHeader
      title="Schedule Management"
      subtitle="View and manage weekly operating hours for all offices."
    />

    <div v-if="loading && !offices.length" class="flex justify-center rounded-lg border border-dashed border-border py-16">
      <Loader2 :size="28" class="animate-spin text-muted-foreground" />
    </div>

    <div v-else-if="!offices.length" class="flex flex-col items-center justify-center rounded-lg border border-dashed border-border bg-muted/20 py-16 text-center">
      <Building2 :size="28" class="text-muted-foreground" />
      <h2 class="mt-3 text-base font-semibold text-foreground">No offices found</h2>
      <p class="mt-1 max-w-md text-sm text-muted-foreground">Create offices before managing their schedules.</p>
    </div>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <div v-for="office in offices" :key="office.id" class="group rounded-lg border border-border bg-card p-5 transition-shadow hover:shadow-md">
        <div class="flex items-start justify-between mb-3">
          <div>
            <h3 class="text-base font-semibold text-foreground">{{ office.name }}</h3>
            <p class="text-xs text-muted-foreground mt-0.5">{{ office.code }}</p>
          </div>
          <router-link
            v-can="'offices.schedule.edit'"
            :to="`/office/${office.id}/schedules`"
            class="inline-flex items-center gap-1.5 rounded-md border border-input px-3 py-1.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
          >
            <Pencil :size="14" />
            Edit
          </router-link>
        </div>
        <div class="space-y-1.5">
          <div v-for="day in daySummary" :key="day.label" class="flex items-center justify-between text-sm">
            <span class="text-muted-foreground">{{ day.label }}</span>
            <span v-if="day.closed" class="text-xs font-medium text-red-600 dark:text-red-400">Closed</span>
            <span v-else class="font-mono-tabular text-xs text-foreground">{{ day.open }} – {{ day.close }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { Building2, Loader2, Pencil } from 'lucide-vue-next';
import { useOfficesStore } from '@/stores/offices';
import AppPageHeader from '@/components/AppPageHeader.vue';

const officesStore = useOfficesStore();
const loading = computed(() => officesStore.loading);
const offices = computed(() => officesStore.items);

const daySummary = computed(() => {
  const first = offices.value[0];
  if (!first?.schedules?.length) return [];
  const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  return first.schedules.map((s) => ({
    label: days[s.day_of_week] ?? `Day ${s.day_of_week}`,
    open: s.open_time?.slice(0, 5) ?? '--:--',
    close: s.close_time?.slice(0, 5) ?? '--:--',
    closed: !!s.is_closed,
  }));
});

onMounted(() => officesStore.fetchOffices());
</script>
