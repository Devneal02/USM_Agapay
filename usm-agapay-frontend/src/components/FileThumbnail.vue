<template>
  <div class="relative w-full h-full overflow-hidden bg-white">
    <div v-if="rendering" class="absolute inset-0 flex items-center justify-center bg-muted/30 z-10">
      <Loader2 :size="18" class="animate-spin text-primary" />
    </div>

    <img
      v-if="thumbUrl"
      :src="thumbUrl"
      class="w-full h-full object-cover object-top bg-white"
      alt=""
      @error="thumbUrl = ''"
    />

    <div
      v-if="!thumbUrl && !rendering"
      class="flex flex-col items-center justify-center w-full h-full gap-1.5"
      :class="fallbackBg"
    >
      <div class="w-14 h-14 rounded-2xl flex items-center justify-center shadow-sm" :class="fallbackIconBg">
        <FileText :size="28" class="text-white" />
      </div>
      <span class="text-xs font-bold uppercase tracking-wide" :class="fallbackLabel">{{ ext }}</span>
      <div v-if="debugError" class="absolute bottom-0 left-0 w-full p-2 bg-red-900/80 text-white text-[10px] break-words whitespace-pre-wrap overflow-y-auto max-h-24">
        {{ debugError }}
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import { Loader2, FileText } from 'lucide-vue-next';
import pdfWorkerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

const props = defineProps({
  file: { type: Object, default: null },
  src: { type: String, default: '' },
  mimeType: { type: String, default: '' },
  fileName: { type: String, default: '' },
  width: { type: Number, default: 200 },
  height: { type: Number, default: 160 },
});

const rendering = ref(false);
const thumbUrl = ref('');
const debugError = ref('');

let internalBlobUrl = null;
let cancelled = false;

const ext = computed(() => (props.fileName || '').split('.').pop()?.toUpperCase() || '');

const isPdf = computed(() => props.mimeType === 'application/pdf' || props.fileName?.endsWith('.pdf'));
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

function getSourceUrl() {
  if (props.src) return props.src;
  if (props.file) {
    if (!internalBlobUrl) {
      internalBlobUrl = URL.createObjectURL(props.file);
    }
    return internalBlobUrl;
  }
  return null;
}

function cleanup() {
  if (internalBlobUrl) {
    URL.revokeObjectURL(internalBlobUrl);
    internalBlobUrl = null;
  }
  thumbUrl.value = '';
}

async function renderPdf() {
  rendering.value = true;
  try {
    const pdfjsLib = await import('pdfjs-dist');
    // Previous production responses cached this asset as application/octet-stream
    // for 30 days. Use a new URL so existing clients receive the corrected MIME type.
    pdfjsLib.GlobalWorkerOptions.workerSrc = `${pdfWorkerUrl}${pdfWorkerUrl.includes('?') ? '&' : '?'}preview-worker=2`;

    if (cancelled) return;

    let docTask;
    if (props.file) {
      const arrayBuffer = await props.file.arrayBuffer();
      const data = new Uint8Array(arrayBuffer);
      docTask = pdfjsLib.getDocument({ data });
    } else {
      const url = getSourceUrl();
      if (!url) {
        rendering.value = false;
        return;
      }
      docTask = pdfjsLib.getDocument({ url });
    }

    const doc = await docTask.promise;
    if (cancelled) { 
        doc?.destroy?.() ?? doc?.cleanup?.();
        docTask?.destroy?.();
        return; 
    }

    const page = await doc.getPage(1);
    if (cancelled) { 
        doc?.destroy?.() ?? doc?.cleanup?.();
        docTask?.destroy?.();
        return; 
    }

    const unscaled = page.getViewport({ scale: 1 });
    const scale = Math.min(props.width / unscaled.width, props.height / unscaled.height) * 2;
    const viewport = page.getViewport({ scale: Math.max(scale, 1.0) });

    const canvas = document.createElement('canvas');
    canvas.width = Math.floor(viewport.width);
    canvas.height = Math.floor(viewport.height);

    await page.render({
      canvasContext: canvas.getContext('2d'),
      viewport,
    }).promise;

    if (cancelled) { 
        doc?.destroy?.() ?? doc?.cleanup?.();
        docTask?.destroy?.();
        return; 
    }

    const dataUrl = canvas.toDataURL('image/png');
    thumbUrl.value = dataUrl;

    doc?.destroy?.() ?? doc?.cleanup?.();
    docTask?.destroy?.();
  } catch (err) {
    console.error('PDF thumbnail failed:', err);
    debugError.value = String(err.message || err);
    thumbUrl.value = '';
  } finally {
    rendering.value = false;
  }
}

async function renderDocx() {
  const url = getSourceUrl();
  if (!url) return;

  rendering.value = true;
  try {
    const [docx, html2canvasMod] = await Promise.all([
      import('docx-preview'),
      import('html2canvas'),
    ]);
    const html2canvas = html2canvasMod.default;

    if (cancelled) return;

    const blob = props.file || await (await fetch(url)).blob();

    if (cancelled) return;

    const container = document.createElement('div');
    container.style.position = 'fixed';
    container.style.left = '-99999px';
    container.style.top = '0';
    container.style.pointerEvents = 'none';

    const docxWidth = 816;
    const docxHeight = 1056;
    container.style.width = `${docxWidth}px`;
    container.style.height = `${docxHeight}px`;
    container.style.overflow = 'hidden';

    document.body.appendChild(container);

    await docx.renderAsync(blob, container, container, {
      inWrapper: false,
      ignoreWidth: false,
      ignoreHeight: false,
      ignoreFonts: false,
      breakPages: true,
    });

    if (cancelled) { document.body.removeChild(container); return; }

    const canvas = await html2canvas(container, {
      width: docxWidth,
      height: docxHeight,
      scale: 0.5,
      useCORS: true,
      logging: false,
      backgroundColor: '#ffffff',
    });

    document.body.removeChild(container);

    if (cancelled) return;

    thumbUrl.value = canvas.toDataURL('image/png');
  } catch (err) {
    console.error('DOCX thumbnail failed:', err);
    debugError.value = String(err.message || err);
    thumbUrl.value = '';
  } finally {
    rendering.value = false;
  }
}

async function render() {
  cancelled = false;
  thumbUrl.value = '';
  if (isPdf.value) {
    await renderPdf();
  } else if (isDocx.value) {
    await renderDocx();
  }
}

onMounted(render);

watch([() => props.src, () => props.file, () => props.mimeType], () => {
  cleanup();
  render();
});

onBeforeUnmount(() => {
  cancelled = true;
  cleanup();
});
</script>
