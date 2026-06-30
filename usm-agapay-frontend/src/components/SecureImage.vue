<template>
  <div class="relative w-full h-full flex items-center justify-center bg-muted/30 overflow-hidden rounded-md">
    <!-- Loading State -->
    <div v-if="loading" class="absolute inset-0 flex items-center justify-center bg-muted/40 animate-pulse">
      <div class="w-6 h-6 border-2 border-primary border-t-transparent rounded-full animate-spin"></div>
    </div>

    <!-- Mockup Preview / Error State -->
    <div v-else-if="(!src && !loading) || error" class="flex flex-col items-center justify-center p-3 text-muted-foreground/60 text-center">
      <ImageIcon class="w-8 h-8 mb-1.5 stroke-[1.5]" />
      <span class="text-xs font-medium max-w-[120px] truncate">{{ alt }}</span>
    </div>

    <!-- Loaded Image -->
    <img
      v-else
      :src="src"
      :alt="alt"
      class="w-full h-full object-cover transition-opacity duration-200"
    />
  </div>
</template>

<script setup>
import { ref, watch, onBeforeUnmount } from 'vue';
import { Image as ImageIcon } from 'lucide-vue-next';
import api from '@/services/api';

const props = defineProps({
  ticketId: {
    type: [String, Number],
    default: null
  },
  attachmentId: {
    type: [String, Number],
    default: null
  },
  alt: {
    type: String,
    default: 'Attachment'
  },
  fallbackSrc: {
    type: String,
    default: ''
  }
});

const emit = defineEmits(['load']);

const src = ref('');
const loading = ref(false);
const error = ref(false);

let abortController = null;

const loadImage = async () => {
  if (abortController) {
    abortController.abort();
  }
  abortController = new AbortController();

  // If ticketId or attachmentId is missing, check fallbackSrc
  if (!props.ticketId || !props.attachmentId) {
    if (props.fallbackSrc) {
      src.value = props.fallbackSrc;
      error.value = false;
    } else {
      error.value = true;
    }
    return;
  }

  loading.value = true;
  error.value = false;

  try {
    const response = await api.get(`/tickets/${props.ticketId}/attachments/${props.attachmentId}`, {
      responseType: 'blob',
      signal: abortController.signal
    });
    
    // Revoke previous URL if any
    if (src.value && src.value.startsWith('blob:')) {
      URL.revokeObjectURL(src.value);
    }
    
    const objectUrl = URL.createObjectURL(response.data);
    src.value = objectUrl;
    emit('load', objectUrl);
  } catch (err) {
    // Ignore cancellations
    if (err.name === 'CanceledError' || err.name === 'AbortError' || err.code === 'ERR_CANCELED') {
      return;
    }
    
    console.error('Failed to load secure image:', err);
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
