<template>
  <WidgetShell
    :loading="loading && !data"
    :error="error"
    :empty="!loading && !!data && data.length === 0"
    :empty-message="t('widgets.staffWorkload.empty')"
    :kicker="t('widgets.staffWorkload.kicker')"
    :title="t('widgets.staffWorkload.title')"
    @retry="retry"
  >
    <template #actions>
      <span class="text-xs text-muted-foreground tabular-nums font-medium">
        {{ data?.length ?? 0 }} {{ t('widgets.staffWorkload.count') }}
      </span>
    </template>

    <div class="divide-y divide-border">
      <div
        v-for="staff in data"
        :key="staff.id"
        class="flex items-center gap-3 px-5 py-3"
      >
        <img
          v-if="staff.avatar_url && failedAvatars[staff.id] !== staff.avatar_url"
          :src="staff.avatar_url"
          :alt="`${staff.name}'s profile photo`"
          class="h-9 w-9 shrink-0 rounded-full object-cover"
          loading="lazy"
          referrerpolicy="no-referrer"
          @error="failedAvatars[staff.id] = staff.avatar_url"
        />
        <span
          v-else
          class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold text-muted-foreground"
        >
          {{ initials(staff.name) }}
        </span>
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-medium text-foreground">
            {{ staff.name }}
          </p>
          <p class="truncate text-xs text-muted-foreground">
            {{ staff.email }}
          </p>
        </div>
        <div class="shrink-0">
          <span
            v-if="staff.active_ticket_count === 0"
            class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] uppercase tracking-wider font-semibold border"
            :class="ticketCountClass(staff.active_ticket_count)"
          >
            {{ t('widgets.staffWorkload.available') }}
          </span>
          <span
            v-else
            class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium border"
            :class="ticketCountClass(staff.active_ticket_count)"
          >
            {{ staff.active_ticket_count }} {{ t('widgets.staffWorkload.active') }}
          </span>
        </div>
      </div>
    </div>
  </WidgetShell>
</template>

<script setup>
import { ref, toRef } from "vue";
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
const failedAvatars = ref({});



const { loading, error, data, retry } = useWidgetLoader(
  async () => {
    const responses = await Promise.all(context.value.officeIds.map(id =>
      api.get(`/offices/${id}/staff`, { params: { context: "assign" } })
    ));
    const members = responses.flatMap(res => Array.isArray(res.data.data) ? res.data.data : []);
    return [...new Map(members.map(member => [member.id, member])).values()];
  },
  { initialData: null, refreshSignal: toRef(props, "refreshKey") },
);

function initials(name = "") {
  return (
    name
      .split(" ")
      .filter(Boolean)
      .slice(0, 2)
      .map((p) => p[0])
      .join("")
      .toUpperCase() || "ST"
  );
}

function ticketCountClass(count) {
  if (count === 0)
    return "border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-400";
  if (count >= 5)
    return "border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-400";
  return "border-border bg-muted text-muted-foreground";
}
</script>
