<template>
  <RouterView v-slot="{ Component, route }">
    <component
      :is="layoutFor(route)"
      v-if="layoutFor(route)"
    >
      <Transition
        :enter-active-class="transitionClasses.enterActive"
        :leave-active-class="transitionClasses.leaveActive"
        :enter-from-class="transitionClasses.enterFrom"
        :leave-to-class="transitionClasses.leaveTo"
        :duration="300"
        mode="out-in"
      >
        <component :is="Component" :key="route.fullPath" />
      </Transition>
    </component>

    <Transition
      :enter-active-class="transitionClasses.enterActive"
      :leave-active-class="transitionClasses.leaveActive"
      :enter-from-class="transitionClasses.enterFrom"
      :leave-to-class="transitionClasses.leaveTo"
      :duration="300"
      mode="out-in"
      v-else
    >
      <component
        :is="Component"
        :key="route.fullPath"
      />
    </Transition>
  </RouterView>
  <ToastContainer />
  <LoadingOverlay />
  <CommandPalette />
</template>

<script setup>
import { RouterView } from 'vue-router';
import AppLayout from '@/layouts/AppLayout.vue';
import ClientLayout from '@/layouts/ClientLayout.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import ToastContainer from '@/components/ToastContainer.vue';
import LoadingOverlay from '@/components/LoadingOverlay.vue';
import CommandPalette from '@/components/CommandPalette.vue';
import { usePageTransition } from '@/composables/usePageTransition';

const layouts = {
    app: AppLayout,
    client: ClientLayout,
    staff: StaffLayout,
};

function layoutFor(route) {
    return layouts[route.meta?.layout] ?? null;
}

// Direction-aware transition class names. The composable returns
// 'slide-up' for the initial page load, 'slide-left' on forward
// navigation, 'slide-right' on back navigation, and 'none' for
// /login + other public routes.
const { transitionClasses } = usePageTransition();
</script>
