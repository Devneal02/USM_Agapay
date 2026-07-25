<template>
  <div class="relative w-full h-full overflow-hidden bg-white dark:bg-zinc-900">
    <div v-if="rendering" class="absolute inset-0 flex items-center justify-center bg-muted/30 z-10">
      <Loader2 :size="18" class="animate-spin text-muted-foreground" />
    </div>

    <img
      v-if="thumbUrl"
      :src="thumbUrl"
      class="w-full h-full object-contain"
      alt=""
      @error="thumbUrl = ''"
    />

    <div
      v-if="!thumbUrl && !rendering"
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
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import { Loader2, FileText } from 'lucide-vue-next';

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
  const url = getSourceUrl();
  if (!url) return;

  rendering.value = true;
  try {
    const pdfjsLib = await import('pdfjs-dist');
    pdfjsLib.GlobalWorkerOptions.workerSrc =
      `https://cdnjs.cloudflare.com/ajax/libs/pdf.js/${pdfjsLib.version}/pdf.worker.min.mjs`;

    if (cancelled) return;

    const doc = await pdfjsLib.getDocument({ url, isEvalSupported: false }).promise;
    if (cancelled) { doc.destroy(); return; }

    const page = await doc.getPage(1);
    if (cancelled) { doc.destroy(); return; }

    const unscaled = page.getViewport({ scale: 1 });
    const scale = Math.min(props.width / unscaled.width, props.height / unscaled.height);
    const viewport = page.getViewport({ scale: Math.max(scale, 0.5) });

    const canvas = document.createElement('canvas');
    canvas.width = Math.floor(viewport.width);
    canvas.height = Math.floor(viewport.height);

    await page.render({
      canvasContext: canvas.getContext('2d'),
      viewport,
    }).promise;

    if (cancelled) { doc.destroy(); return; }

    const dataUrl = canvas.toDataURL('image/png');
    thumbUrl.value = dataUrl;

    doc.destroy();
  } catch (err) {
    console.error('PDF thumbnail failed:', err);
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

    const response = await fetch(url);
    const blob = await response.blob();

    if (cancelled) return;

    const container = document.createElement('div');
    container.style.position = 'fixed';
    container.style.left = '-99999px';
    container.style.top = '0';
    container.style.pointerEvents = 'none';

    const scale = 0.35;
    container.style.width = `${props.width / scale}px`;
    container.style.height = `${props.height / scale}px`;
    container.style.transform = `scale(${scale})`;
    container.style.transformOrigin = 'top left';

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
      width: props.width / scale,
      height: props.height / scale,
      scale: 1,
      useCORS: true,
      logging: false,
    });

    document.body.removeChild(container);

    if (cancelled) return;

    thumbUrl.value = canvas.toDataURL('image/png');
  } catch (err) {
    console.error('DOCX thumbnail failed:', err);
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
