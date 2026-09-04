<script setup>
import { X, Loader2, Save } from 'lucide-vue-next'
import AnimatedTransition from '@/components/animations/AnimatedTransition.vue'
import { useI18n } from '@/composables/useI18n'

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true
  },
  title: {
    type: String,
    default: 'Change Status'
  },

  status: {
    type: Boolean,
    required: true
  },
  saving: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['update:isOpen', 'update:status', 'save'])
const { t } = useI18n()

function close() {
  emit('update:isOpen', false)
}

function save() {
  emit('save')
}
</script>

<template>
  <AnimatedTransition variant="scale">
    <div
      v-if="isOpen"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
      role="dialog"
      aria-modal="true"
      @click.self="close"
    >
      <div class="flex max-h-[90vh] w-full max-w-sm flex-col overflow-hidden rounded-lg border border-border bg-background shadow-xl">
        <header class="flex items-center justify-between border-b border-border px-5 py-4">
          <div>
            <h2 class="text-lg font-semibold text-foreground">{{ title }}</h2>
          </div>
          <button
            type="button"
            class="rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground"
            @click="close"
          >
            <X :size="18" />
          </button>
        </header>

        <form class="flex min-h-0 flex-1 flex-col overflow-y-auto" @submit.prevent="save">
          <main class="space-y-4 px-5 py-6">
            <div class="flex items-center justify-between rounded-lg border border-border p-4">
              <div class="space-y-0.5">
                <h3 class="text-base font-medium">Active</h3>
              </div>
              <div
                role="switch"
                :aria-checked="status"
                class="relative h-6 w-11 cursor-pointer rounded-full transition-colors shrink-0"
                :class="status ? 'bg-primary' : 'bg-slate-300 dark:bg-slate-700'"
                @click="emit('update:status', !status)"
              >
                <span
                  class="block h-5 w-5 rounded-full bg-white shadow-sm transition-transform mt-0.5"
                  :class="status ? 'translate-x-[22px]' : 'translate-x-[2px]'"
                />
              </div>
            </div>
          </main>

          <footer class="flex items-center justify-end gap-2 border-t border-border px-5 py-4">
            <button type="button" class="btn btn-ghost" @click="close">
              {{ t('common.cancel') }}
            </button>
            <button type="submit" class="btn btn-primary flex items-center gap-2" :disabled="saving">
              <Loader2 v-if="saving" :size="14" class="animate-spin motion-reduce:animate-none" />
              <Save v-else :size="14" />
              Save Changes
            </button>
          </footer>
        </form>
      </div>
    </div>
  </AnimatedTransition>
</template>
