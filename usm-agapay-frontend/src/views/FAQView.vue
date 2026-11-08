<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('help.faq.kicker')"
      :title="t('help.faq.title')"
      :subtitle="t('help.faq.subtitle')"
    />

    <!-- Toolbar with Search and Filter -->
    <div
      class="flex flex-col sm:flex-row gap-2 sm:gap-3 items-stretch sm:items-center justify-between mt-1.5 sm:mt-2 mb-3.5 sm:mb-5"
    >
      <div class="relative w-full max-w-md group">
        <Search
          :size="15"
          class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground transition-colors group-focus-within:text-primary"
          aria-hidden="true"
        />
        <input
          v-model.trim="search"
          type="search"
          class="input pl-8.5 sm:pl-9 w-full text-xs sm:text-sm h-9 sm:h-10"
          :placeholder="t('help.faq.searchPlaceholder')"
          :aria-label="t('help.faq.searchPlaceholder')"
        />
      </div>

      <div class="w-full sm:w-auto sm:min-w-[180px] shrink-0">
        <select
          v-model="categoryFilter"
          class="select w-full text-xs sm:text-sm h-9 sm:h-10"
          aria-label="Filter by category"
        >
          <option value="">
            {{ t("help.faq.allCategories", "All categories") }}
          </option>
          <option v-for="cat in categories" :key="cat" :value="cat">
            {{ cat }}
          </option>
        </select>
      </div>
    </div>

    <!-- Skeletons -->
    <div
      v-if="faq.loading && !faq.items.length"
      class="space-y-3 sm:space-y-4"
      aria-busy="true"
      aria-live="polite"
    >
      <div
        v-for="n in 4"
        :key="`faq-skel-${n}`"
        class="panel animate-pulse p-3.5 sm:p-4 rounded-xl"
      >
        <div class="flex items-center justify-between">
          <div class="space-y-1.5 sm:space-y-2 flex-1">
            <div class="h-3.5 sm:h-4 bg-muted rounded w-3/4"></div>
            <div class="h-2.5 sm:h-3 bg-muted rounded w-1/4"></div>
          </div>
          <ChevronDown :size="16" class="text-muted-foreground" />
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div
      v-else-if="!filteredItems.length"
      class="panel p-6 sm:p-8 text-center border-dashed rounded-xl"
    >
      <EmptyState
        variant="editorial"
        :title="t('help.faq.empty.title')"
        :description="t('help.faq.empty.description')"
      >
        <template #icon
          ><HelpCircle :size="28" class="text-muted-foreground/40"
        /></template>
      </EmptyState>
    </div>

    <!-- FAQ Cards -->
    <div v-else class="space-y-4 sm:space-y-6">
      <div v-for="(items, cat) in groupedItems" :key="cat">
        <h3
          v-if="cat"
          class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-2 sm:mb-2.5 pl-1"
        >
          {{ cat }}
        </h3>

        <div class="panel overflow-hidden divide-y divide-border/60 rounded-xl">
          <div v-for="item in items" :key="item.id" class="group">
            <button
              type="button"
              class="w-full flex items-center justify-between gap-2.5 sm:gap-3 px-3.5 sm:px-5 py-3 sm:py-3.5 text-left transition-colors hover:bg-muted/40 focus:outline-none focus-visible:bg-muted/50"
              @click="toggle(item.id)"
              :aria-expanded="openIds.has(item.id)"
            >
              <span
                class="font-medium text-xs sm:text-sm text-foreground leading-snug"
                >{{ item.question }}</span
              >
              <ChevronDown
                :size="16"
                class="shrink-0 text-muted-foreground transition-transform duration-200"
                :class="{ 'rotate-180 text-primary': openIds.has(item.id) }"
              />
            </button>
            <div
              class="grid transition-all duration-300 ease-in-out"
              :class="
                openIds.has(item.id)
                  ? 'grid-rows-[1fr] opacity-100'
                  : 'grid-rows-[0fr] opacity-0'
              "
            >
              <div class="overflow-hidden">
                <div
                  class="px-3.5 sm:px-5 pb-3 sm:pb-4 pt-0.5 sm:pt-1 text-xs sm:text-sm text-muted-foreground leading-relaxed whitespace-pre-wrap"
                >
                  {{ item.answer }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { ChevronDown, HelpCircle, Search } from "lucide-vue-next";
import AppPageHeader from "@/components/AppPageHeader.vue";
import EmptyState from "@/components/EmptyState.vue";
import { useFaqStore } from "@/stores/faq";
import { useI18n } from "@/composables/useI18n";

const { t } = useI18n();
const faq = useFaqStore();

const search = ref("");
const categoryFilter = ref("");
const openIds = reactive(new Set());

onMounted(() => {
  faq.fetchFaqs({ per_page: 100 });
});

const categories = computed(() => {
  const seen = new Set();
  const cats = [];
  for (const item of faq.items) {
    if (item.active && item.category && !seen.has(item.category)) {
      seen.add(item.category);
      cats.push(item.category);
    }
  }
  return cats.sort();
});

const filteredItems = computed(() => {
  let items = faq.items.filter((i) => i.active);
  if (search.value) {
    const q = search.value.toLowerCase();
    items = items.filter(
      (i) =>
        i.question.toLowerCase().includes(q) ||
        i.answer.toLowerCase().includes(q),
    );
  }
  if (categoryFilter.value) {
    items = items.filter((i) => i.category === categoryFilter.value);
  }
  return items;
});

const groupedItems = computed(() => {
  const groups = {};
  for (const item of filteredItems.value) {
    const key = item.category || "";
    if (!groups[key]) groups[key] = [];
    groups[key].push(item);
  }
  return groups;
});

function toggle(id) {
  if (openIds.has(id)) {
    openIds.delete(id);
  } else {
    openIds.add(id);
  }
}
</script>
