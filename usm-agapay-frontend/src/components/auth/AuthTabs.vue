<template>
  <div class="flex items-center justify-center" role="tablist" :aria-label="t('login.authToggleLabel')">
    <div class="relative flex bg-muted rounded-lg p-1 w-full max-w-[280px]">
      <div
        class="absolute top-1 bottom-1 w-[calc(50%-4px)] bg-white rounded-md shadow-sm transition-transform duration-300 ease-out"
        :class="activeTab === 'signup' ? 'translate-x-full' : 'translate-x-0'"
        aria-hidden="true"
      />
      <button
        v-for="tab in tabs"
        :key="tab.value"
        @click="$emit('update:activeTab', tab.value)"
        :class="[
          'relative z-10 flex-1 px-4 py-2.5 text-sm font-medium rounded-md transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 focus-visible:ring-offset-muted',
          activeTab === tab.value
            ? 'text-foreground'
            : 'text-muted-foreground hover:text-foreground'
        ]"
        :aria-selected="activeTab === tab.value"
        :aria-controls="`auth-panel-${tab.value}`"
        role="tab"
        :id="`auth-tab-${tab.value}`"
      >
        {{ tab.label }}
      </button>
    </div>
  </div>
</template>

<script setup>
defineProps({
  activeTab: { type: String, required: true },
  tabs: { type: Array, required: true }
})

defineEmits(['update:activeTab'])

import { useI18n } from '@/composables/useI18n'
const { t } = useI18n()
</script>
