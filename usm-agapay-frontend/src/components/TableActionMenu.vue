<template>
  <div class="relative inline-block" ref="dropdownRef">
    <button
      type="button"
      @click="open = !open"
      class="inline-flex items-center justify-center w-8 h-8 rounded-full text-muted-foreground hover:text-foreground hover:bg-muted transition-colors"
      aria-label="Actions"
    >
      <MoreVertical :size="16" />
    </button>
    <Teleport to="body">
      <Transition
        enter-active-class="transition ease-out duration-100"
        enter-from-class="transform opacity-0 scale-95"
        enter-to-class="transform opacity-100 scale-100"
        leave-active-class="transition ease-in duration-75"
        leave-from-class="transform opacity-100 scale-100"
        leave-to-class="transform opacity-0 scale-95"
      >
        <div
          v-if="open"
          ref="menuRef"
          :style="{ top: position.top, right: position.right }"
          class="fixed min-w-[140px] max-w-[calc(100vw-1rem)] max-h-[min(80vh,24rem)] overflow-y-auto bg-popover border border-border rounded-lg shadow-lg py-1 z-[60] text-popover-foreground flex flex-col"
          @click.stop
        >
          <slot :close="closeDropdown" :trigger="dropdownRef"></slot>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, watch, nextTick } from 'vue';
import { MoreVertical } from 'lucide-vue-next';

const open = ref(false);
const dropdownRef = ref(null);
const menuRef = ref(null);
const position = ref({ top: '0px', right: '0px' });

function closeDropdown() {
  open.value = false;
}

function updatePosition() {
  if (open.value && dropdownRef.value) {
    const rect = dropdownRef.value.getBoundingClientRect();
    const menuRect = menuRef.value?.getBoundingClientRect();
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const margin = 8;
    const menuW = menuRect?.width || 140;
    const menuH = menuRect?.height || 0;

    let top = rect.bottom + 4;
    if (menuH && top + menuH + margin > vh) {
      top = Math.max(margin, rect.top - menuH - 4);
    }

    let right = vw - rect.right;
    const maxRight = vw - menuW - margin;
    if (right > maxRight) right = Math.max(margin, maxRight);

    position.value = { top: `${top}px`, right: `${right}px` };
  }
}

function handleClickOutside(e) {
  if (open.value) {
    if (dropdownRef.value && dropdownRef.value.contains(e.target)) return;
    if (menuRef.value && menuRef.value.contains(e.target)) return;
    open.value = false;
  }
}

watch(open, async (val) => {
  if (val) {
    await nextTick();
    updatePosition();
    window.addEventListener('scroll', updatePosition, true);
    window.addEventListener('resize', updatePosition);
  } else {
    window.removeEventListener('scroll', updatePosition, true);
    window.removeEventListener('resize', updatePosition);
  }
});

onMounted(() => document.addEventListener('click', handleClickOutside));
onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
  window.removeEventListener('scroll', updatePosition, true);
  window.removeEventListener('resize', updatePosition);
});
</script>

<style scoped>
@reference "@/styles/app.css";

/* Scoped styles to ensure slot elements look uniform */
:deep(button),
:deep(a) {
  @apply w-full flex items-center gap-2 px-3 py-2 text-sm text-left transition-colors duration-150 text-foreground hover:bg-muted outline-none focus-visible:bg-muted;
}
:deep(button:disabled),
:deep(a.disabled) {
  @apply opacity-50 cursor-not-allowed hover:bg-transparent;
}
:deep(.text-danger) {
  @apply text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20;
}
</style>
