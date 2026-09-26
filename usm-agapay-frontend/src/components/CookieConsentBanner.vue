<template>
  <Transition
    enter-active-class="transition ease-out duration-300"
    enter-from-class="translate-y-4 opacity-0"
    enter-to-class="translate-y-0 opacity-100"
    leave-active-class="transition ease-in duration-200"
    leave-from-class="translate-y-0 opacity-100"
    leave-to-class="translate-y-4 opacity-0"
  >
    <div
      v-if="visible"
      class="fixed bottom-0 inset-x-0 z-[80] p-0"
      role="region"
      aria-label="Cookie notice"
    >
      <div class="max-w-4xl mx-auto px-4 pb-4">
        <div class="rounded-xl border bg-emerald-50/90 border-emerald-200/50 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/20 dark:text-emerald-400 shadow-xl backdrop-blur-md p-5 sm:p-6">
          <div class="flex flex-col sm:flex-row sm:items-center gap-4">
            <div class="flex-1 min-w-0 space-y-2">
              <div class="flex items-center gap-2">
                <Cookie :size="16" class="shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                <p class="text-sm font-semibold text-emerald-900 dark:text-emerald-50">
                  {{ t("cookieBanner.title") }}
                </p>
              </div>
              <p class="text-sm text-emerald-800/90 dark:text-emerald-400/90 leading-relaxed">
                {{ t("cookieBanner.description") }}
              </p>

            </div>
            <div class="flex items-center gap-2 shrink-0">
              <button
                type="button"
                @click="reject"
                class="rounded-full border border-emerald-200 dark:border-emerald-500/30 bg-transparent px-4 py-1.5 text-sm font-medium text-emerald-700/70 dark:text-emerald-400/70 hover:text-emerald-700 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors focus:outline-none focus:ring-2 focus:ring-emerald-500"
              >
                {{ t("cookieBanner.reject", "Reject") }}
              </button>
              <button
                type="button"
                @click="accept"
                class="rounded-full border border-emerald-600 dark:border-emerald-500 bg-transparent px-4 py-1.5 text-sm font-medium text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors focus:outline-none focus:ring-2 focus:ring-emerald-500"
              >
                {{ t("cookieBanner.accept") }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Transition>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { Cookie } from 'lucide-vue-next';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();

const STORAGE_KEY = 'agapay_cookie_consent';
const REJECT_REPROMPT_MS = 30 * 24 * 60 * 60 * 1000; // 30 days
const visible = ref(false);

onMounted(() => {
    try {
        const stored = localStorage.getItem(STORAGE_KEY);
        if (stored === 'accepted') {
            visible.value = false;
        } else if (stored === 'rejected') {
            // Legacy value — suppress so existing users aren't nagged.
            visible.value = false;
        } else if (typeof stored === 'string') {
            try {
                const parsed = JSON.parse(stored);
                if (parsed?.status === 'accepted') {
                    visible.value = false;
                } else if (parsed?.status === 'rejected') {
                    visible.value = Date.now() - (parsed.suppressedAt ?? 0) > REJECT_REPROMPT_MS;
                } else {
                    visible.value = true;
                }
            } catch {
                visible.value = true;
            }
        } else {
            visible.value = true;
        }

        if (stored === null) {
            localStorage.setItem(STORAGE_KEY, 'pending');
        }
    } catch {
        visible.value = true;
    }
});

function accept() {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify({ status: 'accepted' }));
    } catch {
        // localStorage unavailable — just hide for the session
    }
    visible.value = false;
}

function reject() {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify({ status: 'rejected', suppressedAt: Date.now() }));
    } catch {
        // localStorage unavailable — just hide for the session
    }
    visible.value = false;
}
</script>
