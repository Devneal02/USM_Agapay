<template>
  <main class="min-h-screen bg-background text-foreground">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 py-6 sm:py-10 lg:py-12 space-y-6">
      <!-- Back Navigation -->
      <div>
        <RouterLink
          :to="auth.isAuthenticated ? auth.safeHome() : '/login'"
          class="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground hover:text-foreground transition-colors group cursor-pointer"
        >
          <ArrowLeft :size="16" class="transition-transform group-hover:-translate-x-0.5" aria-hidden="true" />
          <span>{{ auth.isAuthenticated ? 'Back to Dashboard' : 'Back to Login' }}</span>
        </RouterLink>
      </div>

      <!-- Navigation Tabs -->
      <nav
        aria-label="Legal documents"
        class="flex flex-wrap gap-2 border-b border-border pb-4 text-sm"
        role="tablist"
      >
        <RouterLink
          v-for="link in links"
          :key="link.name"
          :to="{ name: link.name }"
          role="tab"
          :aria-selected="route.name === link.name"
          :aria-current="route.name === link.name ? 'page' : undefined"
          class="px-4 py-2 rounded-lg font-medium transition-colors cursor-pointer"
          :class="
            route.name === link.name
              ? 'bg-primary/10 text-primary font-semibold ring-1 ring-primary/25'
              : 'text-muted-foreground hover:text-foreground hover:bg-muted/50'
          "
        >
          {{ link.label }}
        </RouterLink>
      </nav>

      <!-- Standardized Legal Document Card -->
      <div class="rounded-2xl border border-border bg-card shadow-sm p-6 sm:p-8 md:p-10 transition-all">
        <!-- Loading State Skeleton -->
        <div v-if="loading" class="space-y-6 py-4" role="status" aria-label="Loading document">
          <div class="space-y-3">
            <div class="h-5 w-28 rounded-full bg-muted animate-pulse" />
            <div class="h-8 w-64 rounded-lg bg-muted animate-pulse" />
            <div class="h-4 w-44 rounded bg-muted animate-pulse" />
          </div>
          <hr class="border-border" />
          <div class="space-y-4">
            <div class="h-4 w-full rounded bg-muted/70 animate-pulse" />
            <div class="h-4 w-5/6 rounded bg-muted/70 animate-pulse" />
            <div class="h-4 w-4/6 rounded bg-muted/70 animate-pulse" />
            <div class="h-6 w-48 rounded bg-muted animate-pulse mt-6" />
            <div class="h-4 w-full rounded bg-muted/70 animate-pulse" />
            <div class="h-4 w-3/4 rounded bg-muted/70 animate-pulse" />
          </div>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="py-10 text-center space-y-4" role="alert">
          <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-destructive/10 text-destructive mb-1">
            <AlertCircle :size="24" aria-hidden="true" />
          </div>
          <p class="text-sm font-medium text-foreground">{{ error }}</p>
          <div>
            <button class="btn btn-secondary inline-flex items-center gap-2 cursor-pointer" type="button" @click="reloadKey++">
              <RotateCcw :size="16" aria-hidden="true" />
              <span>Try again</span>
            </button>
          </div>
        </div>

        <!-- Published Document Article -->
        <article v-else-if="doc" class="space-y-6">
          <header class="space-y-3 border-b border-border pb-6">
            <div class="flex flex-wrap items-center gap-2">
              <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary/10 text-primary">
                <FileText :size="12" aria-hidden="true" />
                Legal Document
              </span>
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-muted text-muted-foreground">
                v{{ doc.version }}
              </span>
            </div>

            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-foreground">
              {{ doc.title || typeLabel }}
            </h1>

            <div class="flex flex-wrap items-center gap-4 text-xs sm:text-sm text-muted-foreground">
              <span v-if="doc.published_at" class="inline-flex items-center gap-1.5">
                <Calendar :size="14" aria-hidden="true" />
                Published {{ formatDate(doc.published_at) }}
              </span>
              <span class="inline-flex items-center gap-1.5">
                <ShieldCheck :size="14" aria-hidden="true" />
                Official USM Policy
              </span>
            </div>
          </header>

          <div class="legal-content text-foreground text-sm sm:text-base" v-html="renderedContent" />
        </article>

        <!-- Fallback if document is unavailable in database -->
        <div v-else class="space-y-6">
          <!-- If cookie document is not seeded yet, fallback to local storage notice -->
          <BrowserStorageNotice v-if="type === 'cookie'" />
          <div v-else class="py-12 text-center text-muted-foreground space-y-2">
            <p class="text-sm font-medium text-foreground">No published {{ typeLabel.toLowerCase() }} is available yet.</p>
            <p class="text-xs text-muted-foreground">Contact the university through Help &amp; Support for assistance.</p>
          </div>
        </div>
      </div>
    </div>
  </main>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import {
  ArrowLeft,
  FileText,
  Calendar,
  ShieldCheck,
  AlertCircle,
  RotateCcw,
} from 'lucide-vue-next';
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
const type = computed(() => (route.name === 'cookies' ? 'cookie' : route.name));
const typeLabel = computed(() => links.find((link) => link.name === route.name)?.label || 'Legal Document');
const doc = ref(null), error = ref(null), loading = ref(false), reloadKey = ref(0);

// Remove duplicate top-level title line from markdown content if present (e.g., "# Terms and Conditions")
// to prevent redundant double titles since the document header already displays doc.title.
const cleanContent = computed(() => {
  if (!doc.value?.content) return '';
  return doc.value.content.replace(/^\s*#\s+[^\n]+\n+/, '');
});

const renderedContent = computed(() => renderLegalMarkdown(cleanContent.value));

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
.legal-content :deep(h2), .legal-content :deep(h3), .legal-content :deep(h4) { font-weight: 600; margin: 1.75rem 0 .75rem; line-height: 1.4; color: var(--color-foreground); }
.legal-content :deep(h2) { font-size: 1.25rem; border-bottom: 1px solid var(--color-border); padding-bottom: 0.35rem; }
.legal-content :deep(h3) { font-size: 1.1rem; }
.legal-content :deep(p) { margin: .85rem 0; color: var(--color-foreground); opacity: 0.95; }
.legal-content :deep(ul) { list-style: disc; padding-left: 1.5rem; margin: .75rem 0; }
.legal-content :deep(ol) { list-style: decimal; padding-left: 1.5rem; margin: .75rem 0; }
.legal-content :deep(li) { margin: 0.35rem 0; }
.legal-content :deep(a) { color: var(--color-primary); text-decoration: underline; text-underline-offset: 3px; font-weight: 500; }
.legal-content :deep(a:hover) { opacity: 0.85; }
.legal-content :deep(a:focus-visible) { outline: 2px solid currentColor; outline-offset: 3px; }
.legal-content :deep(code) { font-size: 0.875em; padding: 0.15rem 0.35rem; border-radius: 0.25rem; background-color: var(--color-muted); color: var(--color-foreground); }
</style>
