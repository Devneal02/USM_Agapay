<template>
  <main class="min-h-screen bg-background">
    <div class="mx-auto max-w-3xl px-4 sm:px-6 py-6 sm:py-10 lg:py-14">
      <RouterLink :to="auth.isAuthenticated ? auth.safeHome() : '/login'" class="text-sm text-primary hover:underline">
        &larr; {{ auth.isAuthenticated ? 'Back to Dashboard' : 'Back to Login' }}
      </RouterLink>
      <nav aria-label="Legal documents" class="flex flex-wrap gap-5 border-b border-border py-5 mb-8 text-sm">
        <RouterLink v-for="link in links" :key="link.name" :to="{ name: link.name }" :aria-current="route.name === link.name ? 'page' : undefined" :class="route.name === link.name ? 'font-semibold text-primary underline underline-offset-8' : 'text-muted-foreground hover:text-foreground'">{{ link.label }}</RouterLink>
      </nav>
      <h1 class="text-2xl sm:text-3xl font-bold text-foreground">{{ doc?.title || typeLabel }}</h1>
      <BrowserStorageNotice v-if="type === 'cookie'" />
      <div v-if="loading" class="flex items-center gap-3 py-12 text-muted-foreground" role="status">
        <Loader2 :size="24" class="animate-spin" aria-hidden="true" /> Loading document...
      </div>
      <div v-else-if="error" class="my-8 space-y-3" role="alert">
        <p>{{ error }}</p>
        <button class="btn btn-secondary" type="button" @click="reloadKey++">Try again</button>
      </div>
      <article v-else-if="doc" class="mt-6">
        <p class="text-sm text-muted-foreground mb-8">Version {{ doc.version }}<span v-if="doc.published_at"> &middot; Published {{ formatDate(doc.published_at) }}</span></p>
        <div class="legal-content text-foreground" v-html="renderedContent" />
      </article>
      <p v-else class="py-8 text-muted-foreground">No published {{ typeLabel.toLowerCase() }} is available yet. Contact the university through Help &amp; Support for assistance.</p>
    </div>
  </main>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { Loader2 } from 'lucide-vue-next';
import { useAuthStore } from '@/stores/auth';
import BrowserStorageNotice from '@/components/BrowserStorageNotice.vue';
import api from '@/services/api';
import { formatDate } from '@/utils/format';
import { renderLegalMarkdown } from '@/utils/legalMarkdown';

const route = useRoute();
const auth = useAuthStore();
const links = [
  { name: 'terms', label: 'Terms & Conditions' },
  { name: 'privacy', label: 'Privacy Policy' },
  { name: 'cookies', label: 'Cookie Policy' },
];
const type = computed(() => route.name === 'cookies' ? 'cookie' : route.name);
const typeLabel = computed(() => links.find(link => link.name === route.name)?.label || 'Legal Document');
const doc = ref(null), error = ref(null), loading = ref(false), reloadKey = ref(0);
const renderedContent = computed(() => renderLegalMarkdown(doc.value?.content));

// Vue reuses this component on navigation. Ignore responses for previous routes.
watch([type, reloadKey], async ([documentType], _, onCleanup) => {
  const controller = new AbortController();
  onCleanup(() => controller.abort());
  doc.value = null;
  error.value = null;
  loading.value = true;
  try {
    const { data } = await api.get(`/legal/${documentType}`, { signal: controller.signal });
    if (!controller.signal.aborted) doc.value = data.data ?? data;
  } catch (err) {
    if (!controller.signal.aborted && err.response?.status !== 404) {
      error.value = 'This document could not be loaded. Please try again.';
    }
  } finally {
    if (!controller.signal.aborted) loading.value = false;
  }
}, { immediate: true });
</script>

<style scoped>
.legal-content { line-height: 1.8; overflow-wrap: anywhere; }
.legal-content :deep(h2), .legal-content :deep(h3), .legal-content :deep(h4) { font-weight: 600; margin: 1.75rem 0 .75rem; line-height: 1.4; }
.legal-content :deep(h2) { font-size: 1.35rem; }
.legal-content :deep(h3) { font-size: 1.15rem; }
.legal-content :deep(p) { margin: .85rem 0; }
.legal-content :deep(ul) { list-style: disc; padding-left: 1.5rem; }
.legal-content :deep(ol) { list-style: decimal; padding-left: 1.5rem; }
.legal-content :deep(a) { color: var(--color-primary); text-decoration: underline; }
.legal-content :deep(a:focus-visible) { outline: 2px solid currentColor; outline-offset: 3px; }
</style>
