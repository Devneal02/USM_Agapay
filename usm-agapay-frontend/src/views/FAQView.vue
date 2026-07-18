<template>
  <div class="app-page">
    <AppPageHeader
      :kicker="t('help.faq.kicker')"
      :title="t('help.faq.title')"
      :subtitle="t('help.faq.subtitle')"
    />

    <div class="toolbar">
      <div class="relative min-w-[220px] flex-1">
        <Search
          :size="16"
          class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground"
          aria-hidden="true"
        />
        <input
          v-model.trim="search"
          type="search"
          class="input pl-9"
          :placeholder="t('help.faq.searchPlaceholder')"
          :aria-label="t('help.faq.searchPlaceholder')"
        >
      </div>
      <select v-model="categoryFilter" class="select max-w-[180px]" :aria-label="t('help.faq.filterCategory')">
        <option value="">{{ t('help.faq.allCategories') }}</option>
        <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
      </select>
    </div>

    <div v-if="faq.loading" class="space-y-3" aria-busy="true" aria-live="polite">
      <div v-for="n in 4" :key="`faq-skel-${n}`" class="panel animate-pulse">
        <div class="panel-body flex items-center justify-between">
          <div class="space-y-2 flex-1">
            <div class="h-4 bg-muted rounded w-3/4"></div>
            <div class="h-3 bg-muted rounded w-1/4"></div>
          </div>
          <ChevronDown :size="18" class="text-muted-foreground" />
        </div>
      </div>
    </div>

    <div v-else-if="!filteredItems.length" class="panel">
      <div class="panel-body">
        <EmptyState
          variant="editorial"
          :title="t('help.faq.empty.title')"
          :description="t('help.faq.empty.description')"
        >
          <template #icon><HelpCircle :size="22" /></template>
        </EmptyState>
      </div>
    </div>

    <div v-else class="space-y-2">
      <div
        v-for="(items, cat) in groupedItems"
        :key="cat"
      >
        <h3 v-if="cat" class="text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-2 pl-1">
          {{ cat }}
        </h3>
        <div
          v-for="item in items"
          :key="item.id"
          class="panel overflow-hidden"
        >
          <button
            type="button"
            class="w-full flex items-center justify-between gap-3 px-5 py-4 text-left hover:bg-muted/40 transition-colors"
            @click="toggle(item.id)"
          >
            <span class="font-medium text-foreground">{{ item.question }}</span>
            <ChevronDown
              :size="18"
              class="shrink-0 text-muted-foreground transition-transform duration-200"
              :class="{ 'rotate-180': openIds.has(item.id) }"
            />
          </button>
          <div
            v-show="openIds.has(item.id)"
            class="px-5 pb-4 text-sm text-muted-foreground leading-relaxed whitespace-pre-wrap border-t border-border/60 pt-3"
          >
            {{ item.answer }}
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
