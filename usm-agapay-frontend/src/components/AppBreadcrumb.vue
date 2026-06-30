<template>
  <nav v-if="items.length > 1" aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 min-w-0 text-sm text-muted-foreground mb-3">
    <template v-for="(item, i) in items" :key="i">
      <RouterLink v-if="item.to && i < items.length - 1" :to="item.to" class="min-w-0 break-words hover:text-foreground transition-colors">
        {{ item.label }}
      </RouterLink>
      <span v-else class="min-w-0 break-words text-foreground font-medium">{{ item.label }}</span>
      <span v-if="i < items.length - 1" aria-hidden="true" class="text-muted-foreground/50">/</span>
    </template>
  </nav>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
const route = useRoute();
const items = computed(() => {
  const meta = route.meta?.breadcrumb || [];
  return Array.isArray(meta) ? meta : [];
});
</script>
