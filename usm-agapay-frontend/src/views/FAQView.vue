<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('help.faq.kicker')"
      :title="t('help.faq.title')"
      :subtitle="t('help.faq.subtitle')"
    />

    <!-- Toolbar with Search and Pills -->
    <div class="flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between mb-6">
      <div class="relative w-full max-w-md group">
        <Search
          :size="16"
          class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground transition-colors group-focus-within:text-primary"
          aria-hidden="true"
        />
        <input
          v-model.trim="search"
          type="search"
          class="input pl-9 w-full"
          :placeholder="t('help.faq.searchPlaceholder')"
          :aria-label="t('help.faq.searchPlaceholder')"
        >
      </div>
      
      <div class="flex flex-nowrap overflow-x-auto pb-1 sm:pb-0 gap-2 w-full sm:w-auto scrollbar-hide">
        <button
          type="button"
          class="shrink-0 px-3 py-1.5 rounded-full text-sm font-medium transition-colors"
          :class="categoryFilter === '' ? 'bg-primary text-primary-foreground shadow-sm' : 'bg-muted text-muted-foreground hover:bg-muted/80 hover:text-foreground'"
          @click="categoryFilter = ''"
        >
          {{ t('help.faq.allCategories', 'All') }}
        </button>
        <button
          v-for="cat in categories"
          :key="cat"
          type="button"
          class="shrink-0 px-3 py-1.5 rounded-full text-sm font-medium transition-colors"
          :class="categoryFilter === cat ? 'bg-primary text-primary-foreground shadow-sm' : 'bg-muted text-muted-foreground hover:bg-muted/80 hover:text-foreground'"
          @click="categoryFilter = cat"
        >
          {{ cat }}
        </button>
      </div>
    </div>

    <!-- Skeletons -->
    <div v-if="faq.loading && !faq.items.length" class="space-y-4" aria-busy="true" aria-live="polite">
      <div v-for="n in 4" :key="`faq-skel-${n}`" class="panel animate-pulse p-4">
        <div class="flex items-center justify-between">
          <div class="space-y-2 flex-1">
            <div class="h-4 bg-muted rounded w-3/4"></div>
            <div class="h-3 bg-muted rounded w-1/4"></div>
          </div>
          <ChevronDown :size="18" class="text-muted-foreground" />
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else-if="!filteredItems.length" class="panel p-8 text-center border-dashed">
      <EmptyState
        variant="editorial"
        :title="t('help.faq.empty.title')"
        :description="t('help.faq.empty.description')"
      >
        <template #icon><HelpCircle :size="32" class="text-muted-foreground/40" /></template>
      </EmptyState>
    </div>

    <!-- FAQ Cards -->
    <div v-else class="space-y-6">
      <div
        v-for="(items, cat) in groupedItems"
        :key="cat"
      >
        <h3 v-if="cat" class="text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-3 pl-1">
          {{ cat }}
        </h3>
        
        <div class="panel overflow-hidden divide-y divide-border/60">
          <div
            v-for="item in items"
            :key="item.id"
            class="group"
          >
            <button
              type="button"
              class="w-full flex items-center justify-between gap-3 px-5 py-4 text-left transition-colors hover:bg-muted/40 focus:outline-none"
              @click="toggle(item.id)"
              :aria-expanded="openIds.has(item.id)"
            >
              <span class="font-medium text-foreground">{{ item.question }}</span>
              <ChevronDown
                :size="18"
                class="shrink-0 text-muted-foreground transition-transform duration-200"
                :class="{ 'rotate-180 text-primary': openIds.has(item.id) }"
              />
            </button>
            <div
              class="grid transition-all duration-300 ease-in-out"
              :class="openIds.has(item.id) ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
            >
              <div class="overflow-hidden">
                <div class="px-5 pb-4 pt-1 text-sm text-muted-foreground leading-relaxed whitespace-pre-wrap">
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
import { computed, onMounted, reactive, ref } from 'vue';
import { ChevronDown, HelpCircle, Search } from 'lucide-vue-next';
import AppPageHeader from '@/components/AppPageHeader.vue';
import EmptyState from '@/components/EmptyState.vue';
import { useFaqStore } from '@/stores/faq';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();
const faq = useFaqStore();

const search = ref('');
const categoryFilter = ref('');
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
            (i) => i.question.toLowerCase().includes(q) || i.answer.toLowerCase().includes(q),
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
        const key = item.category || '';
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
