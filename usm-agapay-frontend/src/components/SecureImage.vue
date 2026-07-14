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

    <!-- Loaded PDF -->
    <div v-else-if="isPdf" class="w-full h-full relative pointer-events-none">
      <iframe :src="src + '#toolbar=0&navpanes=0&scrollbar=0'" class="w-full h-full border-0 absolute inset-0 pointer-events-none scale-[2.5] origin-top-left" style="width: 250%; height: 250%;"></iframe>
      <div class="absolute inset-0 bg-transparent z-10"></div>
    </div>

    <!-- Loaded DOCX -->
    <div v-show="isDocx" class="w-full h-full relative overflow-hidden pointer-events-none bg-white">
      <div ref="docxContainer" class="absolute top-0 left-0 origin-top-left transform scale-[0.4] w-[250%] h-[250%] pointer-events-none"></div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onBeforeUnmount, nextTick } from 'vue';
import { Image as ImageIcon } from 'lucide-vue-next';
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
const docxContainer = ref(null);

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
    
    const objectUrl = URL.createObjectURL(response.data);
    src.value = objectUrl;

    if (isDocx.value) {
      await nextTick();
      if (docxContainer.value) {
        docxContainer.value.innerHTML = '';
        const docx = await import('docx-preview');
        await docx.renderAsync(response.data, docxContainer.value, docxContainer.value, {
            inWrapper: false,
            ignoreWidth: true,
            ignoreHeight: true,
            ignoreFonts: true,
            breakPages: false
        });
      }
    }
    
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
