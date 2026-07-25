<template>
  <div class="relative w-full h-full overflow-hidden bg-white dark:bg-zinc-900">
    <div v-if="rendering" class="absolute inset-0 flex items-center justify-center bg-muted/30 z-10">
      <Loader2 :size="18" class="animate-spin text-muted-foreground" />
    </div>

    <canvas
      v-if="rendered === 'pdf'"
      ref="pdfCanvas"
      class="w-full h-full object-contain"
    />

    <div
      v-else-if="rendered === 'docx'"
      ref="docxContainer"
      class="absolute top-0 left-0 origin-top-left pointer-events-none"
    />

    <div
      v-else
      class="flex flex-col items-center justify-center w-full h-full gap-1.5"
      :class="fallbackBg"
    >
      <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-sm" :class="fallbackIconBg">
        <FileText :size="20" class="text-white" />
      </div>
      <span class="text-[10px] font-bold uppercase tracking-wide" :class="fallbackLabel">{{ ext }}</span>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch, nextTick } from 'vue';
import { Loader2, FileText } from 'lucide-vue-next';

const props = defineProps({
  file: { type: Object, default: null },
  src: { type: String, default: '' },
  mimeType: { type: String, default: '' },
  fileName: { type: String, default: '' },
  width: { type: Number, default: 200 },
  height: { type: Number, default: 160 },
});

const pdfCanvas = ref(null);
const docxContainer = ref(null);
const rendering = ref(false);
const rendered = ref('fallback');

let blobUrl = null;

const ext = computed(() => (props.fileName || '').split('.').pop()?.toUpperCase() || '');

const isPdf = computed(() => props.mimeType === 'application/pdf');
const isDocx = computed(() =>
  props.mimeType === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ||
  props.fileName?.endsWith('.docx') ||
  props.fileName?.endsWith('.doc')
);
const isXlsx = computed(() =>
  props.mimeType === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' ||
  props.fileName?.endsWith('.xlsx') ||
  props.fileName?.endsWith('.xls')
);

const fallbackBg = computed(() => {
  if (isPdf.value) return 'bg-red-50 dark:bg-red-950/20';
  if (isDocx.value) return 'bg-blue-50 dark:bg-blue-950/20';
  if (isXlsx.value) return 'bg-emerald-50 dark:bg-emerald-950/20';
  return 'bg-muted/40';
});
const fallbackIconBg = computed(() => {
  if (isPdf.value) return 'bg-red-600';
  if (isDocx.value) return 'bg-blue-600';
  if (isXlsx.value) return 'bg-emerald-600';
  return 'bg-muted-foreground/60';
});
const fallbackLabel = computed(() => {
  if (isPdf.value) return 'text-red-600 dark:text-red-400';
  if (isDocx.value) return 'text-blue-600 dark:text-blue-400';
  if (isXlsx.value) return 'text-emerald-600 dark:text-emerald-400';
  return 'text-muted-foreground';
});

function getBlobUrl() {
  if (blobUrl) return blobUrl;
  if (props.src) {
    blobUrl = props.src;
    return blobUrl;
  }
  if (props.file) {
    blobUrl = URL.createObjectURL(props.file);
    return blobUrl;
  }
  return null;
}

function cleanup() {
  if (blobUrl && blobUrl.startsWith('blob:') && props.file) {
    URL.revokeObjectURL(blobUrl);
    blobUrl = null;
  }
}

async function renderPdf() {
  const url = getBlobUrl();
  if (!url) return;
  rendering.value = true;
  try {
    const pdfjsLib = await import('pdfjs-dist');
    pdfjsLib.GlobalWorkerOptions.workerSrc =
      `https://cdnjs.cloudflare.com/ajax/libs/pdf.js/${pdfjsLib.version}/pdf.worker.min.mjs`;

    const doc = await pdfjsLib.getDocument(url).promise;
    const page = await doc.getPage(1);
    const unscaled = page.getViewport({ scale: 1 });
    const scale = Math.min(props.width / unscaled.width, props.height / unscaled.height);
    const viewport = page.getViewport({ scale });

    await nextTick();
    if (!pdfCanvas.value) return;

    pdfCanvas.value.width = viewport.width;
    pdfCanvas.value.height = viewport.height;
    await page.render({ canvasContext: pdfCanvas.value.getContext('2d'), viewport }).promise;
    rendered.value = 'pdf';
  } catch (err) {
    console.error('PDF thumbnail failed:', err);
    rendered.value = 'fallback';
  } finally {
    rendering.value = false;
  }
}

async function renderDocx() {
  const url = getBlobUrl();
  if (!url) return;
  rendering.value = true;
  try {
    const docx = await import('docx-preview');
    const response = await fetch(url);
    const blob = await response.blob();

    await nextTick();
    if (!docxContainer.value) return;

    const container = docxContainer.value;
    container.innerHTML = '';

    const scale = 0.35;
    container.style.width = `${props.width / scale}px`;
    container.style.height = `${props.height / scale}px`;
    container.style.transform = `scale(${scale})`;

    await docx.renderAsync(blob, container, container, {
      inWrapper: false,
      ignoreWidth: false,
      ignoreHeight: false,
      ignoreFonts: false,
      breakPages: true,
    });
    rendered.value = 'docx';
  } catch (err) {
    console.error('DOCX thumbnail failed:', err);
    rendered.value = 'fallback';
  } finally {
    rendering.value = false;
  }
}

async function render() {
  rendered.value = 'fallback';
  cleanup();
  if (isPdf.value) {
    await renderPdf();
  } else if (isDocx.value) {
    await renderDocx();
  } else {
    rendered.value = 'fallback';
  }
}

onMounted(render);
watch([() => props.src, () => props.file, () => props.mimeType], render);
onBeforeUnmount(() => { cleanup(); });
</script>
