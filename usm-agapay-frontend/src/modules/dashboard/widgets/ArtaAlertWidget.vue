<template>
  <WidgetShell
    v-if="breachedCount > 0 || error"
    :error="error"
    @retry="retry"
    :kicker="t('widgets.artaAlert.kicker')"
    :title="t('widgets.artaAlert.title')"
    class="!border-red-200 dark:!border-red-500/20 !bg-red-50 dark:!bg-red-500/10"
  >
    <div v-if="breachedCount > 0" class="px-5 py-4 flex items-start sm:items-center gap-3 flex-col sm:flex-row">
      <AlertTriangle size="16" class="text-red-500 shrink-0 hidden sm:block" />
      <div class="flex-1">
        <p class="text-sm text-red-700 dark:text-red-300">
          {{
            t('widgets.artaAlert.message', {
              count: breachedCount,
            })
          }}
        </p>
        <p class="text-xs text-muted-foreground mt-1">Among the latest 50 active assignments. Open your queue for the complete list.</p>
      </div>
      <RouterLink
        to="/tickets"
        class="text-xs text-red-600 dark:text-red-400 border border-red-300 px-3 py-1.5 rounded-md hover:bg-red-100 transition-colors shrink-0 text-center w-full sm:w-auto motion-reduce:transition-none"
      >
        {{ t('widgets.artaAlert.viewQueue') }}
      </RouterLink>
    </div>
  </WidgetShell>
</template>

<script setup>
import { computed, toRef } from "vue";
import { RouterLink } from "vue-router";
import { AlertTriangle } from "lucide-vue-next";
import api from "@/services/api";
import WidgetShell from "@/modules/dashboard/widgets/WidgetShell.vue";
import { useWidgetLoader } from "@/composables/useWidgetLoader";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
  refreshKey: { type: Number, default: 0 },
});

const { t } = useI18n();

const { data, error, retry } = useWidgetLoader(
  async () => {
    const res = await api.get("/staff/tickets", {
      params: { status: "open,in_progress", per_page: 50 },
    });
    return res.data.data ?? [];
  },
  { initialData: [], refreshSignal: toRef(props, "refreshKey") },
);

const breachedCount = computed(
  () => (data.value ?? []).filter((ticket) => ticket.arta_metric?.breached).length,
);
</script>
