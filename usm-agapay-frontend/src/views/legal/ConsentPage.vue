<template>
  <div class="min-h-screen bg-background flex flex-col">
    <div class="mx-auto w-full max-w-2xl px-6 py-12 lg:py-16 flex-1 flex flex-col">
      <div class="flex items-center gap-2.5 mb-10">
        <div class="w-9 h-9 rounded-md bg-white flex items-center justify-center overflow-hidden shadow-sm">
          <img :src="logoLightUrl || '/logo.png'" alt="USM Agapay Logo" class="w-full h-full object-contain p-0.5" />
        </div>
        <div>
          <p class="text-base font-medium text-foreground leading-none">{{ siteName || 'USM Agapay' }}</p>
          <p class="font-sans text-[10px] tracking-[0.14em] uppercase text-muted-foreground mt-1">{{ tagline || 'Service Management System' }}</p>
        </div>
      </div>

      <div v-if="legalStore.loading" class="flex justify-center py-20">
        <Loader2 :size="28" class="animate-spin text-muted-foreground" />
      </div>

      <div v-else-if="legalStore.error" class="error-strip" role="alert">
        <AlertCircle :size="18" aria-hidden="true" />
        <span>{{ legalStore.error }}</span>
      </div>

      <template v-else>
        <div class="mb-6">
          <p class="text-[11px] uppercase tracking-[0.14em] text-muted-foreground font-medium">Action Required</p>
          <h1 class="mt-2 text-2xl font-bold text-foreground">Terms &amp; Privacy Agreement</h1>
          <p class="mt-2 text-sm text-muted-foreground">
            Please review and accept the Terms &amp; Conditions and Privacy Policy before continuing.
          </p>
        </div>

        <div class="flex-1 overflow-y-auto space-y-6">
          <div v-if="termsDoc" class="bg-card border border-border rounded-xl p-5">
            <h2 class="text-lg font-semibold text-foreground mb-3">Terms &amp; Conditions</h2>
            <div class="text-sm text-muted-foreground prose prose-sm max-w-none" v-html="renderMarkdown(termsDoc.content)" />
          </div>

          <div v-if="privacyDoc" class="bg-card border border-border rounded-xl p-5">
            <h2 class="text-lg font-semibold text-foreground mb-3">Privacy Policy</h2>
            <div class="text-sm text-muted-foreground prose prose-sm max-w-none" v-html="renderMarkdown(privacyDoc.content)" />
          </div>

          <div v-if="!termsDoc && !privacyDoc && !legalStore.loading" class="text-center py-8 text-muted-foreground text-sm">
            No legal documents available at this time.
          </div>
        </div>

        <div v-if="termsDoc || privacyDoc" class="mt-8 pt-6 border-t border-border space-y-4">
          <div v-if="saveError" class="error-strip" role="alert">
            <AlertCircle :size="18" aria-hidden="true" />
            <span>{{ saveError }}</span>
          </div>

          <label class="flex items-start gap-3 cursor-pointer group">
            <input
              v-model="agreed"
              type="checkbox"
              class="mt-0.5 h-4 w-4 rounded border-border text-primary focus:ring-primary"
            />
            <span class="text-sm text-foreground group-hover:text-primary transition-colors">
              I have read and agree to the Terms &amp; Conditions and Privacy Policy.
            </span>
          </label>

          <button
            type="button"
            class="btn btn-primary w-full"
            :disabled="!agreed || legalStore.saving"
            @click="handleAccept"
          >
            <Loader2 v-if="legalStore.saving" :size="14" class="animate-spin motion-reduce:animate-none" />
            Accept &amp; Continue
          </button>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { AlertCircle, Loader2 } from 'lucide-vue-next';
import { useLegalStore } from '@/stores/legal';
import { useSiteSettings } from '@/composables/useSiteSettings';
import { useAuthStore } from '@/stores/auth';
import router from '@/router';

const legalStore = useLegalStore();
const auth = useAuthStore();
const { siteName, tagline, logoLightUrl, fetchSettings } = useSiteSettings();

onMounted(fetchSettings);

const agreed = ref(false);
const termsDoc = ref(null);
const privacyDoc = ref(null);
const saveError = ref(null);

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

async function handleAccept() {
    if (!agreed.value) return;
    saveError.value = null;

    const ids = [];
    if (termsDoc.value?.id) ids.push(termsDoc.value.id);
    if (privacyDoc.value?.id) ids.push(privacyDoc.value.id);

    try {
        await legalStore.acceptDocuments(ids);
        if (router.resetConsentCache) {
            router.resetConsentCache();
        }
        await router.push(auth.safeHome());
    } catch (err) {
        saveError.value = legalStore.error || 'Failed to accept documents. Please try again.';
    }
}

onMounted(async () => {
    try {
        const [terms, privacy] = await Promise.allSettled([
            legalStore.fetchLatest('terms'),
            legalStore.fetchLatest('privacy'),
        ]);
        if (terms.status === 'fulfilled') termsDoc.value = terms.value;
        if (privacy.status === 'fulfilled') privacyDoc.value = privacy.value;
    } catch {
        // individual errors handled in store
    }
});
</script>
