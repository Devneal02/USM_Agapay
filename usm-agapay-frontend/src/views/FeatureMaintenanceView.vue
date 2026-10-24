<template>
  <div class="app-page max-w-3xl">
    <div class="rounded-xl border border-amber-200 bg-amber-50 dark:border-amber-500/30 dark:bg-amber-500/10 p-5 sm:p-8 md:p-10 text-center">
      <div
        class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400 shadow-sm"
        aria-hidden="true"
      >
        <Wrench :size="26" />
      </div>

      <h1 class="mt-4 sm:mt-5 text-xl sm:text-2xl font-bold tracking-tight text-foreground">
        {{ t("maintenance.title") }}
      </h1>

      <p class="mt-2 text-sm text-muted-foreground">
        {{ t("maintenance.subtitle") }}
      </p>

      <template v-if="feature">
        <span class="mt-6 inline-flex items-center gap-2 rounded-md bg-card border border-border px-3 py-1 text-xs font-medium text-muted-foreground shadow-xs">
          <span class="text-amber-600 dark:text-amber-400 font-semibold">{{ feature.name }}</span>
        </span>

        <template v-if="feature.status === 'disabled'">
          <p class="mt-4 text-base font-medium text-amber-700 dark:text-amber-300">
            {{ t("maintenance.disabledMessage") }}
          </p>
        </template>
        <template v-else>
          <p v-if="feature.maintenance_message" class="mt-4 text-base font-medium text-amber-700 dark:text-amber-300">
            {{ feature.maintenance_message }}
          </p>
          <p v-else class="mt-4 text-base text-muted-foreground">
            {{ t("maintenance.defaultMessage") }}
          </p>
        </template>
      </template>
      <p v-else class="mt-4 text-base text-muted-foreground">
        {{ t("maintenance.genericMessage") }}
      </p>

      <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
        <RouterLink :to="authStore.safeHome()" class="btn btn-primary text-xs sm:text-sm px-3.5 py-1.5 sm:py-2">
          <ArrowLeft :size="16" aria-hidden="true" />
          {{ t("maintenance.backToHome") }}
        </RouterLink>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from "vue";
import { ArrowLeft, Wrench } from "lucide-vue-next";
import { useFeaturesStore } from "@/stores/features";
import { useAuthStore } from "@/stores/auth";
import { useI18n } from "@/composables/useI18n";

const props = defineProps({
  featureKey: { type: String, required: true },
});

const { t } = useI18n();
const features = useFeaturesStore();
const authStore = useAuthStore();

const feature = computed(
  () => features.catalog.find((entry) => entry.key === props.featureKey) ?? null,
);

onMounted(() => {
  features.ensureCatalog();
});
</script>