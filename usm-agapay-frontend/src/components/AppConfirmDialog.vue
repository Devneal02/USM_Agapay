<template>
  <Teleport to="body">
    <Transition :name="reducedMotion ? 'confirm-fade' : 'confirm-pop'">
      <div
        v-if="open"
        class="fixed inset-0 z-[60] flex items-center justify-center px-4"
        role="dialog" aria-modal="true"
      >
        <div
          class="absolute inset-0 bg-foreground/40 backdrop-blur-sm motion-reduce:backdrop-blur-0"
          aria-hidden="true"
          @click="close"
        />
        <div
          ref="panelEl"
          role="alertdialog"
          aria-modal="true"
          :aria-labelledby="titleId"
          :aria-describedby="descriptionId"
          tabindex="-1"
          class="editorial-card relative w-full max-w-md rounded-xl shadow-2xl outline-none grain flex flex-col max-h-[90vh]"
        >
          <div class="p-6 overflow-y-auto custom-scrollbar flex-1">
            <h2 :id="titleId" class="text-xl font-semibold text-foreground">
              {{ title }}
            </h2>
            <div v-if="description || $slots.description" :id="descriptionId" class="text-sm text-muted-foreground mt-2 text-pretty">
              <slot name="description">{{ description }}</slot>
            </div>
          </div>
          <div class="px-6 pb-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 shrink-0">
            <button
              ref="cancelEl"
              type="button"
              class="btn btn-ghost focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
              @click="onCancel"
            >
              {{ cancelLabel }}
            </button>
            <button
              ref="confirmEl"
              type="button"
              :class="[
                'btn focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2',
                tone === 'destructive'
                  ? 'btn-danger focus-visible:ring-destructive'
                  : 'btn-primary focus-visible:ring-primary',
              ]"
              @click="onConfirm"
            >
              {{ confirmLabel }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, required: true },
  description: { type: String, default: '' },
  confirmLabel: { type: String, default: 'Confirm' },
  cancelLabel: { type: String, default: 'Cancel' },
  tone: {
    type: String,
    default: 'default',
    validator: (v) => ['default', 'destructive'].includes(v),
  },
});

const emit = defineEmits(['update:open', 'confirm', 'cancel']);

const uid = Math.random().toString(36).slice(2, 9);
const titleId = `confirm-title-${uid}`;
const descriptionId = `confirm-desc-${uid}`;

const panelEl = ref(null);
const confirmEl = ref(null);
const cancelEl = ref(null);

const reducedMotion = ref(false);
if (typeof window !== 'undefined') {
  const mql = window.matchMedia('(prefers-reduced-motion: reduce)');
  reducedMotion.value = mql.matches;
  const onChange = (e) => { reducedMotion.value = e.matches; };
  mql.addEventListener?.('change', onChange);
  onBeforeUnmount(() => mql.removeEventListener?.('change', onChange));
}

let previouslyFocused = null;
let backdropMouseDown = false;

function close() {
  emit('update:open', false);
}

function onConfirm() {
  emit('confirm');
  close();
}

function onCancel() {
  emit('cancel');
  close();
}

function onBackdropMouseDown(event) {
  if (event.target === event.currentTarget) {
    backdropMouseDown = true;
    close();
  }
}

function onKeydown(event) {
  if (event.key === 'Escape') {
    event.stopPropagation();
    close();
    return;
  }
  if (event.key !== 'Tab') return;
  const focusables = [cancelEl.value, confirmEl.value].filter(Boolean);
  if (!focusables.length) return;
  const first = focusables[0];
  const last = focusables[focusables.length - 1];
  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault();
    first.focus();
  }
}

function onWindowClick(event) {
  if (backdropMouseDown) {
    backdropMouseDown = false;
    return;
  }
  if (event.target.closest && event.target.closest('[data-confirm-anchor="true"]')) {
    return;
  }
}

watch(
  () => props.open,
  async (isOpen) => {
    if (isOpen) {
      previouslyFocused = document.activeElement;
      document.body.style.overflow = 'hidden';
      await nextTick();
      confirmEl.value?.focus();
      window.addEventListener('keydown', onKeydown, true);
    } else {
      document.body.style.overflow = '';
      window.removeEventListener('keydown', onKeydown, true);
      if (previouslyFocused && typeof previouslyFocused.focus === 'function') {
        previouslyFocused.focus();
      }
      previouslyFocused = null;
    }
  },
  { immediate: true },
);

onBeforeUnmount(() => {
  document.body.style.overflow = '';
  window.removeEventListener('keydown', onKeydown, true);
});
</script>

<style scoped>
.confirm-fade-enter-active,
.confirm-fade-leave-active {
  transition: opacity 100ms ease-out;
}
.confirm-fade-enter-from,
.confirm-fade-leave-to {
  opacity: 0;
}

.confirm-pop-enter-active {
  transition: opacity 180ms ease-out;
}
.confirm-pop-leave-active {
  transition: opacity 120ms ease-in;
}
.confirm-pop-enter-from,
.confirm-pop-leave-to {
  opacity: 0;
}
.confirm-pop-enter-active > :last-child,
.confirm-pop-leave-active > :last-child {
  transition: transform 180ms cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.confirm-pop-leave-active > :last-child {
  transition-timing-function: ease-in;
}
.confirm-pop-enter-from > :last-child,
.confirm-pop-leave-to > :last-child {
  transform: translateY(12px) scale(0.96);
}

@media (prefers-reduced-motion: reduce) {
  .confirm-pop-enter-active,
  .confirm-pop-leave-active,
  .confirm-pop-enter-active > :last-child,
  .confirm-pop-leave-active > :last-child {
    transition: none !important;
  }
}
</style>