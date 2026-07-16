<template>
  <div class="relative w-full h-full flex items-center justify-center bg-muted/30 overflow-hidden rounded-md" ref="containerRef">
    <!-- Loading State -->
    <div v-if="loading" class="absolute inset-0 flex items-center justify-center bg-muted/40 animate-pulse z-10">
      <div class="w-6 h-6 border-2 border-primary border-t-transparent rounded-full animate-spin"></div>
    </div>

    <!-- Error State -->
    <div v-else-if="(!src && !loading) || error" class="flex flex-col items-center justify-center p-3 text-muted-foreground/60 text-center">
      <ImageIcon class="w-8 h-8 mb-1.5 stroke-[1.5]" />
      <span class="text-xs font-medium max-w-[120px] truncate">{{ alt }}</span>
    </div>

    <!-- Loaded Image -->
    <img
      v-else-if="isImage"
      :src="src"
      :alt="alt"
      class="w-full h-full object-cover transition-opacity duration-200 pointer-events-none"
    />

    <!-- Fallback for Non-Image Files -->
    <div v-else class="w-full h-full flex items-center justify-center bg-primary/10 text-primary">
      <FileText class="w-1/2 h-1/2 max-w-[24px] max-h-[24px] opacity-90" />
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onBeforeUnmount, nextTick } from 'vue';
import { Image as ImageIcon, FileText } from 'lucide-vue-next';
import api from '@/services/api';

const props = defineProps({
  ticketId: { type: [String, Number], default: null },
  attachmentId: { type: [String, Number], default: null },
  mimeType: { type: String, default: '' },
  alt: { type: String, default: 'Attachment' },
  fallbackSrc: { type: String, default: '' }
});

const emit = defineEmits(['load']);

const src = ref('');
const loading = ref(false);
const error = ref(false);

const isImage = ref(false);
const isPdf = ref(false);
const isDocx = ref(false);

let abortController = null;

const loadImage = async () => {
  if (abortController) {
    abortController.abort();
  }
  abortController = new AbortController();

  if (!props.ticketId || !props.attachmentId) {
    if (props.fallbackSrc) {
      src.value = props.fallbackSrc;
      error.value = false;
    } else {
      error.value = true;
    }
    return;
  }

  isImage.value = !props.mimeType || props.mimeType.startsWith('image/');
  isPdf.value = props.mimeType === 'application/pdf';
  isDocx.value = props.mimeType === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

  loading.value = true;
  error.value = false;

  try {
    const response = await api.get(`/tickets/${props.ticketId}/attachments/${props.attachmentId}/download`, {
      responseType: 'blob',
      signal: abortController.signal
    });
    
    if (src.value && src.value.startsWith('blob:')) {
      URL.revokeObjectURL(src.value);
    }
    
    // Create a new blob with the explicit MIME type so the browser knows how to render it natively
    const blobType = props.mimeType || response.headers['content-type'] || 'application/octet-stream';
    const typedBlob = new Blob([response.data], { type: blobType });
    
    const objectUrl = URL.createObjectURL(typedBlob);
    src.value = objectUrl;
    
    emit('load', objectUrl);
  } catch (err) {
    if (err.name === 'CanceledError' || err.name === 'AbortError' || err.code === 'ERR_CANCELED') {
      return;
    }
    
    console.error('Failed to load secure attachment:', err);
    error.value = true;
    if (props.fallbackSrc) {
      src.value = props.fallbackSrc;
    }
  } finally {
    if (abortController && !abortController.signal.aborted) {
      loading.value = false;
    }
  }
};

watch([() => props.ticketId, () => props.attachmentId], () => {
  loadImage();
}, { immediate: true });

onBeforeUnmount(() => {
  if (abortController) {
    abortController.abort();
  }
  if (src.value && src.value.startsWith('blob:')) {
    URL.revokeObjectURL(src.value);
  }
});
</script>
