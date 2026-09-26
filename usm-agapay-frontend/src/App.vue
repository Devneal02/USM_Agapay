<template>
  <RouteProgressBar />
  <AppLayout v-if="currentLayout === 'app'">
    <RouterView />
  </AppLayout>
  <ClientLayout v-else-if="currentLayout === 'client'">
    <RouterView />
  </ClientLayout>
  <StaffLayout v-else-if="currentLayout === 'staff'">
    <RouterView />
  </StaffLayout>
  <RouterView v-else />
  <ToastContainer />
  <LoadingOverlay />
  <CommandPalette />
  <CookieConsentBanner />
</template>

<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import AppLayout from '@/layouts/AppLayout.vue';
import ClientLayout from '@/layouts/ClientLayout.vue';
import StaffLayout from '@/layouts/StaffLayout.vue';
import ToastContainer from '@/components/ToastContainer.vue';
import LoadingOverlay from '@/components/LoadingOverlay.vue';
import CommandPalette from '@/components/CommandPalette.vue';
import RouteProgressBar from '@/components/RouteProgressBar.vue';
import CookieConsentBanner from '@/components/CookieConsentBanner.vue';

const route = useRoute();
const currentLayout = ref(null);

watch(() => route.meta?.layout, (layout) => {
  currentLayout.value = layout ?? null;
}, { immediate: true });
</script>

