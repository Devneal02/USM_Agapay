<template>
  <div class="min-h-screen bg-background">
    <div class="mx-auto max-w-3xl px-6 py-12 lg:py-16">
      <div v-if="legalStore.loading" class="flex justify-center py-20">
        <Loader2 :size="28" class="animate-spin text-muted-foreground" />
      </div>

      <div v-else-if="legalStore.error" class="error-strip" role="alert">
        <AlertCircle :size="18" aria-hidden="true" />
        <span>{{ legalStore.error }}</span>
      </div>

      <template v-else-if="doc">
        <div class="mb-8">
          <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">
            {{ typeLabel }}
          </p>
          <h1 class="mt-2 text-3xl font-bold text-foreground">{{ doc.title }}</h1>
          <p v-if="doc.published_at" class="mt-2 text-sm text-muted-foreground">
            Effective {{ formatDate(doc.published_at) }}
          </p>
        </div>

        <div class="prose prose-sm max-w-none text-foreground prose-headings:font-semibold prose-a:text-primary hover:prose-a:underline" v-html="renderedContent" />

        <div class="mt-12 pt-8 border-t border-border">
          <router-link
            :to="auth.isAuthenticated ? auth.safeHome() : '/login'"
            class="text-sm text-primary hover:underline"
          >
            &larr; {{ auth.isAuthenticated ? 'Back to Dashboard' : 'Back to Login' }}
          </router-link>
        </div>
      </template>

      <div v-else class="text-center py-20">
        <p class="text-muted-foreground">Document not available.</p>
        <router-link to="/login" class="mt-4 inline-block text-sm text-primary hover:underline">
          &larr; Back to Login
        </router-link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { AlertCircle, Loader2 } from 'lucide-vue-next';
import { useLegalStore } from '@/stores/legal';
import { useAuthStore } from '@/stores/auth';
import { formatDate } from '@/utils/format';

const route = useRoute();
const legalStore = useLegalStore();
const auth = useAuthStore();

const doc = ref(null);

const typeMap = {
    terms: 'terms',
    privacy: 'privacy',
    cookies: 'cookie',
};

const typeLabels = {
    terms: 'Terms & Conditions',
    privacy: 'Privacy Policy',
    cookies: 'Cookie Policy',
};

const type = computed(() => typeMap[route.name] || route.name);
const typeLabel = computed(() => typeLabels[type.value] || 'Legal Document');

function renderMarkdown(text) {
    if (!text) return '';
    let html = text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    html = html.replace(/^### (.+)$/gm, '<h3>$1</h3>');
    html = html.replace(/^## (.+)$/gm, '<h2>$1</h2>');
    html = html.replace(/^# (.+)$/gm, '<h1>$1</h1>');
    html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    html = html.replace(/\*(.+?)\*/g, '<em>$1</em>');
    html = html.replace(/\[(.+?)\]\((.+?)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
    html = html.replace(/^- (.+)$/gm, '<li>$1</li>');
    html = html.replace(/(<li>.*<\/li>\n?)+/g, (match) => `<ul>${match}</ul>`);
    html = html.replace(/^\d+\. (.+)$/gm, '<li>$1</li>');
    html = html.replace(/\n\n+/g, '</p><p>');
    html = html.replace(/\n/g, '<br>');
    html = `<p>${html}</p>`;
    html = html.replace(/<p><(h[1-3]|ul|li)/g, '<$1');
    html = html.replace(/<\/(h[1-3]|ul|li)><\/p>/g, '</$1>');
    html = html.replace(/<p>\s*<\/p>/g, '');

    return html;
}

const renderedContent = computed(() => renderMarkdown(doc.value?.content));

onMounted(async () => {
    try {
        const result = await legalStore.fetchLatest(type.value);
        doc.value = result;
    } catch {
        doc.value = null;
    }
});
</script>
