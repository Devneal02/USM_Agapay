<!--
  components/LanguageSwitcher.vue

  USM Agapay — Header language switcher.

  Surfaces the locales exposed by the i18n Pinia store
  (`useI18n().availableLocales`) as a dropdown anchored to a globe
  icon in the app header. Selection writes back through
  `useI18n().setLocale(code)` which:
    - swaps `locale` (reactive, so every {{ t('...') }} rerenders)
    - persists the choice to `localStorage('agapay_locale')`
    - mirrors the choice onto the shared axios `Accept-Language` header

  No third-party i18n packages — the list and labels come straight
  from the frozen `availableLocales` array in `stores/i18n.js`.

  Styling matches the existing header dropdowns
  (see `AppNotificationBell.vue`, `AppLayout.vue` profile menu) so
  the three popovers feel like one system.
-->
<template>
  <div class="relative" v-click-outside="() => (open = false)">
    <button
      type="button"
      :aria-label="ariaLabel"
      :aria-expanded="open"
      :aria-haspopup="true"
      :title="ariaLabel"
      :class="[
        'relative w-8 h-8 flex items-center justify-center rounded-md transition-colors duration-150 active:scale-95 transform-gpu focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary',
        open
          ? 'bg-muted text-foreground'
          : 'text-muted-foreground hover:bg-muted hover:text-foreground',
      ]"
      @click="toggle"
    >
      <Globe :size="16" />
      <!-- Tiny active-locale pip — visible whenever a non-default
           locale is active, so users always know which language
           is in effect without opening the menu. -->
      <span
        v-if="showActivePip"
        aria-hidden="true"
        class="absolute top-1 right-1 w-1.5 h-1.5 rounded-full bg-primary ring-2 ring-background"
      />
    </button>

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
        role="menu"
        :aria-label="ariaLabel"
        class="absolute right-0 top-10 w-48 max-w-[calc(100vw-1.5rem)] z-50 bg-popover border border-border rounded-lg shadow-lg py-1 origin-top-right text-popover-foreground"
      >
        <header class="px-3 pt-1.5 pb-2 border-b border-border">
          <p
            class="text-[10px] uppercase tracking-[0.14em] text-muted-foreground font-medium"
          >
            {{ ariaLabel }}
          </p>
          <p class="mt-0.5 text-xs text-popover-foreground">
            {{ activeLocaleLabel }}
          </p>
        </header>

        <ul class="py-1" role="none">
          <li
            v-for="entry in availableLocales"
            :key="entry.code"
            role="none"
          >
            <button
              type="button"
              role="menuitemradio"
              :aria-checked="entry.code === locale"
              :class="[
                'w-full flex items-center gap-2.5 px-3 py-1.5 text-sm text-left transition-colors duration-150 focus-visible:outline-none focus-visible:bg-muted focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary',
                entry.code === locale
                  ? 'bg-primary/10 text-primary font-medium'
                  : 'text-foreground hover:bg-muted active:scale-[0.99] transform-gpu',
              ]"
              @click="select(entry.code)"
            >
              <span class="flex-1 truncate">{{ entry.label }}</span>
              <Check
                v-if="entry.code === locale"
                :size="14"
                class="shrink-0 text-primary"
                aria-hidden="true"
              />
            </button>
          </li>
        </ul>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Globe, Check } from 'lucide-vue-next';
import { useI18n } from '@/composables/useI18n';

const { locale, availableLocales, setLocale, t } = useI18n();
const open = ref(false);

// ── Derived state ───────────────────────────────────────────────

const activeLocaleLabel = computed(
  () =>
    availableLocales.find((entry) => entry.code === locale.value)
      ?.label ?? locale.value,
);

// Pip is shown when a non-default locale is in effect, signalling
// to the user that strings around them are localized. Default
// (English) needs no marker — the UI is already in that language.
const showActivePip = computed(() => locale.value !== 'en');

const ariaLabel = computed(() => t('nav.header.selectLanguage'));

// ── Behaviour ───────────────────────────────────────────────────

function toggle() {
  open.value = !open.value;
}

async function select(code) {
  // setLocale persists, swaps reactive state, and dynamically
  // imports the new locale's JSON chunk. We close the menu
  // immediately so the UI doesn't block on the import — the
  // store reverts to English on load failure, so the UI
  // always has a coherent locale to render against.
  if (code === locale.value) {
    open.value = false;
    return;
  }
  open.value = false;
  await setLocale(code);
}

// Click-outside directive — kept in-file so the component is
// self-contained. Mirrors the pattern used in
// `AppNotificationBell.vue` and `AppLayout.vue`.
const vClickOutside = {
  mounted(el, binding) {
    el._clickOutside = (event) => {
      if (!(el === event.target || el.contains(event.target))) {
        binding.value(event);
      }
    };
    document.addEventListener('click', el._clickOutside);
  },
  unmounted(el) {
    document.removeEventListener('click', el._clickOutside);
  },
};
</script>
