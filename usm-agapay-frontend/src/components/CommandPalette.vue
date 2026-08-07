<template>
  <Teleport to="body">
    <Transition name="fade">
      <div v-if="isOpen" class="fixed inset-0 z-50 flex items-start justify-center pt-[15vh] px-4" @click.self="close" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-foreground/30 backdrop-blur-sm" aria-hidden="true" />
        <div class="relative w-full max-w-xl bg-card border border-border rounded-xl shadow-2xl overflow-hidden" role="dialog" aria-modal="true" aria-label="Search">
          <div class="flex items-center gap-3 px-4 py-3 border-b border-border">
            <Search :size="16" class="text-muted-foreground" aria-hidden="true" />
            <input
              ref="inputEl"
              v-model="query"
              @input="onQueryChange"
              type="search"
              class="flex-1 bg-transparent outline-none text-foreground placeholder:text-muted-foreground"
              placeholder="Search tickets, offices, services..."
              autocomplete="off"
            />
            <kbd class="hidden sm:inline-flex items-center px-1.5 py-0.5 text-[10px] font-mono text-muted-foreground border border-border rounded">ESC</kbd>
          </div>
          <div class="max-h-[50vh] overflow-y-auto">
            <div v-if="loading" class="p-8 text-center text-sm text-muted-foreground">Searching...</div>
            <div v-else-if="!query || query.length < 2" class="p-8 text-center text-sm text-muted-foreground">Type at least 2 characters</div>
            <div v-else class="py-2">
              <template v-for="(items, key) in results" :key="key">
                <div v-if="items.length">
                  <p class="px-4 py-1.5 text-[10px] uppercase tracking-[0.14em] text-muted-foreground font-medium">{{ key }}</p>
                  <RouterLink
                    v-for="item in items.slice(0, 5)"
                    :key="item.id"
                    :to="resultTo(key, item)"
                    class="flex items-center gap-3 px-4 py-2 hover:bg-muted/50 transition-colors"
                    @click="close"
                  >
                    <span class="flex-1 truncate text-sm text-foreground">{{ resultLabel(key, item) }}</span>
                    <ArrowRight :size="14" class="text-muted-foreground" aria-hidden="true" />
                  </RouterLink>
                </div>
              </template>
              <div v-if="!Object.values(results).flat().length" class="p-8 text-center text-sm text-muted-foreground">No results</div>
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, watch, nextTick, onMounted, onUnmounted } from 'vue';
import { useGlobalSearch } from '@/composables/useGlobalSearch';
import { Search, ArrowRight } from 'lucide-vue-next';
const { isOpen, query, results, loading, close, onQueryChange, handleKey } = useGlobalSearch();
const inputEl = ref(null);
watch(isOpen, async (v) => {
  if (v) {
    await nextTick();
    inputEl.value?.focus();
  }
  document.body.style.overflow = v ? 'hidden' : '';
});
function resultTo(key, item) {
  if (key === 'tickets') return `/tickets/${item.id}`;
  if (key === 'offices') return `/admin/offices/${item.id}`;
  if (key === 'users') return `/admin/users/${item.id}`;
  if (key === 'services') return `/tickets/new?service=${item.id}`;
  return '/';
}
function resultLabel(key, item) {
  if (key === 'tickets') return `${item.ticket_number || item.id} - ${item.title}`;
  if (key === 'offices') return item.name;
  if (key === 'users') return `${item.name} (${item.email})`;
  if (key === 'services') return item.name;
  return '';
}
onMounted(() => document.addEventListener('keydown', handleKey));
onUnmounted(() => document.removeEventListener('keydown', handleKey));
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 150ms ease-out; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
