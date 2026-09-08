<template>
  <Teleport to="body">
    <Transition :name="reducedMotion ? 'confirm-fade' : 'confirm-pop'">
      <div
        v-if="show"
        class="fixed inset-0 z-[70] flex items-center justify-center px-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="session-timeout-title"
        aria-describedby="session-timeout-desc"
      >
        <div
          class="absolute inset-0 bg-foreground/40 backdrop-blur-sm motion-reduce:backdrop-blur-0"
          aria-hidden="true"
        />
        <div class="editorial-card relative w-full max-w-md rounded-xl shadow-2xl outline-none grain flex flex-col max-h-[90vh]">
          <div class="p-6 overflow-y-auto custom-scrollbar flex-1 text-center">
            <div
              class="mx-auto w-14 h-14 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4"
            >
              <Timer :size="26" />
            </div>
            <h2 id="session-timeout-title" class="text-xl font-semibold text-foreground">
              {{ t('session.timeout.title') }}
            </h2>
            <p id="session-timeout-desc" class="text-sm text-muted-foreground mt-2 text-pretty">
              {{ t('session.timeout.message') }}
            </p>

            <div
              class="mt-4 inline-flex items-baseline gap-1 rounded-lg border border-border bg-muted px-4 py-2 tabular-nums"
              role="timer"
              :aria-label="t('session.timeout.countdownLabel')"
            >
              <span class="text-3xl font-bold text-foreground">{{ formattedSeconds }}</span>
              <span class="text-xs font-medium text-muted-foreground uppercase tracking-wider">
                {{ t('session.timeout.seconds') }}
              </span>
            </div>
          </div>

          <div class="px-6 pb-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 shrink-0">
            <span class="text-[11px] text-muted-foreground text-center sm:text-left sm:self-center py-1 sm:py-0">
              {{ t('session.timeout.hint') }}
            </span>
            <button
              ref="stayEl"
              type="button"
              class="btn btn-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
              @click="onStay"
            >
              {{ t('session.timeout.staySignedIn') }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { Timer } from 'lucide-vue-next';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
  show: { type: Boolean, default: false },
  seconds: { type: Number, default: 0 },
});

const emit = defineEmits(['update:show', 'stay']);

const { t } = useI18n();

const stayEl = ref(null);

const reducedMotion = ref(false);
if (typeof window !== 'undefined') {
  const mql = window.matchMedia('(prefers-reduced-motion: reduce)');
  reducedMotion.value = mql.matches;
  const onChange = (e) => { reducedMotion.value = e.matches; };
  mql.addEventListener?.('change', onChange);
  onBeforeUnmount(() => mql.removeEventListener?.('change', onChange));
}

const formattedSeconds = computed(() => {
  const seconds = Math.max(0, Math.round(props.seconds));
  const mm = String(Math.floor(seconds / 60)).padStart(2, '0');
  const ss = String(seconds % 60).padStart(2, '0');
  return `${mm}:${ss}`;
});

function onStay() {
  emit('stay');
  emit('update:show', false);
}

function onKeydown(event) {
  // The countdown is authoritative — don't allow Esc to dismiss.
  if (event.key === 'Escape') {
    event.stopPropagation();
  }
}

watch(
  () => props.show,
  async (isOpen) => {
    if (isOpen) {
      document.body.style.overflow = 'hidden';
      await nextTick();
      stayEl.value?.focus();
      window.addEventListener('keydown', onKeydown, true);
    } else {
      document.body.style.overflow = '';
      window.removeEventListener('keydown', onKeydown, true);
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