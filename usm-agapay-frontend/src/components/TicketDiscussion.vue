<template>
  <div 
    class="flex flex-col h-full bg-muted/10 relative overflow-hidden"
    @dragenter.prevent="handleDragEnter"
    @dragover.prevent="handleDragOver"
    @dragleave.prevent="handleDragLeave"
    @drop.prevent="handleDrop"
  >
    <!-- Drag-and-Drop Overlay -->
    <div 
      v-if="dragActive" 
      class="absolute inset-0 bg-primary/5 dark:bg-primary/15 backdrop-blur-sm border-2 border-dashed border-primary/40 m-2 rounded-lg flex flex-col items-center justify-center gap-3 z-30 pointer-events-none transition-all duration-200"
    >
      <div class="bg-card p-4 rounded-full shadow-md">
        <Upload class="w-8 h-8 text-primary animate-bounce" />
      </div>
      <div class="text-center">
        <p class="text-sm font-semibold text-foreground">{{ t('discussion.dropTitle') }}</p>
        <p class="text-xs text-muted-foreground mt-0.5">{{ t('discussion.dropHint') }}</p>
      </div>
    </div>

    <!-- Scrollable discussion container -->
    <div 
      ref="feedContainer"
      class="flex-1 overflow-y-auto p-3 sm:p-4 space-y-5 sm:space-y-6 scrollbar-thin"
    >
      <!-- Empty State -->
      <div v-if="!mixedFeed || mixedFeed.length === 0" class="flex flex-col items-center justify-center py-12 text-center h-full">
        <div class="bg-card p-4 rounded-full border border-border shadow-xs mb-4">
          <MessageSquareDashed :size="32" class="text-muted-foreground/40" />
        </div>
        <h3 class="text-sm font-medium text-foreground">{{ t('discussion.emptyTitle') }}</h3>
        <p class="text-xs text-muted-foreground mt-1 max-w-[200px]">
          {{ isClosed ? t('discussion.emptyDescClosed', 'There were no messages in this discussion.') : t('discussion.emptyDesc') }}
        </p>
      </div>

      <!-- Mixed Feed -->
      <TransitionGroup
        tag="div"
        class="space-y-6"
        enter-active-class="transition-all duration-300 ease-out motion-reduce:transition-none motion-reduce:duration-0"
        enter-from-class="opacity-0 translate-y-2"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition-all duration-200 ease-in absolute motion-reduce:transition-none motion-reduce:duration-0"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
        move-class="transition-transform duration-300 ease-out motion-reduce:transition-none motion-reduce:duration-0"
      >
      <div
        v-for="item in mixedFeed"
        :key="item.id"
        class="flex max-w-[92%] gap-2 sm:gap-3 md:max-w-[75%]"
        :class="isOwn(item) ? 'ml-auto flex-row-reverse' : 'mr-auto flex-row'"
      >
        <!-- Avatar -->
        <div 
          :class="[
            'size-7 sm:size-8 rounded-full flex items-center justify-center shrink-0 text-xs font-bold shadow-xs select-none',
            item.isStaff ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400'
          ]"
          :title="item.author"
        >
          {{ initials(item.author) }}
        </div>

        <!-- Bubble Wrapper -->
        <div class="flex flex-col gap-1 min-w-0 overflow-x-hidden" :class="isOwn(item) ? 'items-end' : 'items-start'">
          <!-- Metadata -->
          <div class="flex max-w-full flex-wrap items-center gap-1.5 px-1 text-xs text-muted-foreground">
            <span class="min-w-0 max-w-[9rem] truncate font-semibold sm:max-w-[12rem]">{{ item.author }}</span>
            <span>•</span>
            <span>{{ formatTime(item.created_at) }}</span>
          </div>

          <!-- Comment Text -->
          <div 
            v-if="item.type === 'comment'" 
            :class="[
              'text-sm px-4 py-2.5 rounded-2xl shadow-xs leading-relaxed whitespace-pre-wrap break-words max-w-full min-w-0 [overflow-wrap:anywhere]',
              isOwn(item) 
                ? 'bg-emerald-600 dark:bg-emerald-700 text-white rounded-tr-none' 
                : 'bg-card border border-border text-foreground rounded-tl-none'
            ]"
          >
            {{ item.text }}
          </div>

          <!-- Attachment -->
          <div 
            v-else-if="item.type === 'attachment'" 
            :class="[
              'rounded-xl shadow-xs overflow-hidden max-w-full',
              isImage(item.mimeType) ? 'border border-border bg-muted/10' : 'p-3 border rounded-xl',
              isOwn(item)
                ? (isImage(item.mimeType) ? '' : 'bg-emerald-50 dark:bg-emerald-950/20 text-emerald-900 dark:text-emerald-100 border-emerald-500/20 rounded-tr-none')
                : (isImage(item.mimeType) ? '' : 'bg-card text-foreground border-border rounded-tl-none')
            ]"
          >
            <!-- Image Attachment -->
            <div 
              v-if="isImage(item.mimeType)" 
              class="relative h-32 w-44 overflow-hidden bg-muted sm:w-56 md:h-40 md:w-60 group"
              :class="loadedUrls[item.id] ? 'cursor-pointer' : 'cursor-default'"
              @click="loadedUrls[item.id] && (selectedImage = item)"
            >
              <SecureImage 
                :ticketId="ticketId" 
                :attachmentId="item.attachmentId" 
                :alt="item.originalName"
                @load="handleImageLoad(item.id, $event)"
              />
              
              <!-- Hover Download Trigger -->
              <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity duration-200 flex items-center justify-center">
                <button
                  class="bg-white/20 hover:bg-white/30 text-white p-2 rounded-full backdrop-blur-sm transition-colors duration-150 active:scale-90 transform-gpu cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                  @click.stop="downloadAttachment(item)"
                  :aria-label="t('discussion.downloadImage')"
                  :title="t('discussion.downloadImage')"
                >
                  <Download :size="16" />
                </button>
              </div>
            </div>

            <!-- Non-Image Attachment (File Card) -->
            <div v-else class="flex items-center gap-3 w-full min-w-0">
              <div class="p-2 bg-muted rounded-lg shrink-0">
                <FileText :size="20" class="text-muted-foreground" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-xs font-semibold truncate" :class="isOwn(item) ? 'text-emerald-950 dark:text-emerald-200' : 'text-foreground'">
                  {{ item.originalName }}
                </p>
                <p class="text-xs text-muted-foreground mt-0.5">
                  {{ bytes(item.sizeBytes) }}
                </p>
              </div>
              <button
                @click="downloadAttachment(item)"
                class="btn btn-ghost p-1.5 rounded-lg shrink-0 hover:bg-muted transition-colors duration-150 active:scale-90 transform-gpu cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                :class="isOwn(item) ? 'text-emerald-700 hover:text-emerald-900 dark:text-emerald-400 dark:hover:text-emerald-200' : 'text-muted-foreground hover:text-foreground'"
                :aria-label="t('discussion.downloadFile')"
                :title="t('discussion.downloadFile')"
              >
                <Download :size="16" />
              </button>
            </div>
          </div>
        </div>
      </div>
      </TransitionGroup>
    </div>

    <!-- Input Area -->
    <div v-if="!isClosed" class="border-t border-border bg-card p-3 sm:p-4 shrink-0">
      <!-- Staged Files Area -->
      <div v-if="stagedFiles.length > 0" class="mb-3 flex flex-wrap gap-2">
        <div 
          v-for="(file, index) in stagedFiles" 
          :key="index"
          class="flex items-center gap-2 bg-muted/50 border border-border px-2.5 py-1.5 rounded-lg max-w-[200px]"
        >
          <ImageIcon v-if="file.type?.startsWith('image/')" :size="14" class="text-blue-500 shrink-0" />
          <FileText v-else :size="14" class="text-muted-foreground shrink-0" />
          <span class="text-xs text-foreground truncate flex-1">{{ file.name }}</span>
          <button
            type="button"
            @click="removeStagedFile(index)"
            class="text-muted-foreground hover:text-red-500 rounded-full p-0.5 hover:bg-red-50 dark:hover:bg-red-950/30 transition-colors duration-150 active:scale-90 transform-gpu cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
            :aria-label="t('discussion.removeFile')"
            :title="t('discussion.removeFile')"
          >
            <X :size="12" />
          </button>
        </div>
      </div>

      <textarea
        v-model.trim="commentText"
        :placeholder="t('discussion.inputPlaceholder')"
        rows="3"
        class="input resize-none w-full mb-3 transition-shadow duration-150 focus:ring-2 focus:ring-primary"
        @keydown.enter.exact.prevent="submit"
      ></textarea>
      <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <button
          type="button"
          @click="triggerFileSelect"
          class="btn btn-ghost w-full text-muted-foreground hover:text-foreground transition-colors duration-150 active:scale-95 transform-gpu cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary sm:w-auto"
        >
          <Paperclip :size="16" class="mr-2" />
          {{ t('discussion.attach') }}
        </button>
        <input
          type="file"
          ref="fileInput"
          class="hidden"
          multiple
          @change="handleFileChange"
        />

        <button
          type="button"
          @click="submit"
          :disabled="!commentText && stagedFiles.length === 0"
          class="btn btn-primary w-full shadow-sm cursor-pointer transition-transform duration-150 hover:scale-105 active:scale-95 transform-gpu disabled:hover:scale-100 disabled:active:scale-100 disabled:opacity-50 sm:w-auto"
        >
          <Send :size="16" class="mr-2" />
          {{ t('discussion.send') }}
        </button>
      </div>
    </div>

    <!-- Closed Message Area -->
    <div v-else-if="closedMessage" class="border-t border-border bg-muted/30 p-4 shrink-0 flex items-center justify-center text-center min-h-[80px]">
      <p class="text-sm font-medium text-muted-foreground">{{ closedMessage }}</p>
    </div>

    <!-- Lightbox Modal -->
    <Transition name="fade">
      <div 
        v-if="selectedImage" 
        class="fixed inset-0 bg-black/90 backdrop-blur-md z-50 flex flex-col items-center justify-center p-4"
        @click="selectedImage = null"
      >
        <!-- Close Button -->
        <button
          class="absolute top-4 right-4 bg-white/10 hover:bg-white/20 text-white rounded-full p-2.5 transition-colors duration-150 active:scale-90 transform-gpu cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
          :aria-label="t('common.close')"
          @click.stop="selectedImage = null"
        >
          <X :size="24" />
        </button>

        <!-- Image Container -->
        <div class="max-w-4xl max-h-[75vh] flex items-center justify-center" @click.stop>
          <img 
            :src="loadedUrls[selectedImage.id]" 
            :alt="selectedImage.originalName"
            class="max-w-full max-h-full object-contain rounded-lg shadow-2xl select-none"
          />
        </div>

        <!-- Info Footer -->
        <div class="mt-4 text-center text-white" @click.stop>
          <h3 class="font-semibold text-sm">{{ selectedImage.originalName }}</h3>
          <p class="text-xs text-zinc-400 mt-1">
            {{ t('discussion.uploadedBy', { author: selectedImage.author }) }} • {{ bytes(selectedImage.sizeBytes) }}
          </p>
          <button
            @click="downloadAttachment(selectedImage)"
            class="mt-3 inline-flex items-center gap-2 px-4 py-1.5 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold rounded-lg transition-all duration-150 hover:scale-105 active:scale-95 transform-gpu cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
          >
            <Download :size="14" />
            {{ t('discussion.download') }}
          </button>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, nextTick } from 'vue';
import { 
  Paperclip, 
  Send, 
  MessageSquareDashed, 
  Upload, 
  X, 
  Download, 
  FileText,
  Image as ImageIcon
} from 'lucide-vue-next';
import { bytes } from '@/utils/format';
import { useAuthStore } from '@/stores/auth';
import { useAttachmentDownload } from '@/composables/useAttachmentDownload';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import SecureImage from './SecureImage.vue';

const props = defineProps({
  comments: {
    type: Array,
    default: () => []
  },
  attachments: {
    type: Array,
    default: () => []
  },
  ticketId: {
    type: [String, Number],
    default: null
  },
  isClosed: {
    type: Boolean,
    default: false
  },
  closedMessage: {
    type: String,
    default: ''
  }
});

const emit = defineEmits(['submit-comment', 'submit-attachment']);

const commentText = ref('');
const feedContainer = ref(null);
const fileInput = ref(null);
const selectedImage = ref(null);
const dragActive = ref(false);
const loadedUrls = ref({});
const stagedFiles = ref([]);

const { t } = useI18n();

const authStore = useAuthStore();
const { downloadAttachment: _storeDownload } = useAttachmentDownload();
const currentUser = computed(() => authStore.user);

let dragCounter = 0;

// Watch ticketId and clear loadedUrls (with cleanup) on ticket switch
watch(() => props.ticketId, () => {
  Object.values(loadedUrls.value).forEach(url => {
    if (url && url.startsWith('blob:')) {
      URL.revokeObjectURL(url);
    }
  });
  loadedUrls.value = {};
});

// Feed Merge & Sort
const mixedFeed = computed(() => {
  const feed = [];
  const unknownAuthor = t('common.unknown');
  const fallbackName = t('discussion.fileNameFallback');
  
  if (props.comments) {
    props.comments.forEach(c => {
      feed.push({
        id: `comment-${c.id}`,
        type: 'comment',
        text: c.body || c.text || '',
        author: c.user?.name || c.author || unknownAuthor,
        isStaff: c.isStaff !== undefined ? c.isStaff : (c.user?.role && c.user.role !== 'client'),
        userId: c.user?.id || c.userId || null,
        created_at: c.created_at
      });
    });
  }

  if (props.attachments) {
    props.attachments.forEach(a => {
      feed.push({
        id: `attachment-${a.id}`,
        type: 'attachment',
        originalName: a.original_name || a.originalName || fallbackName,
        mimeType: a.mime_type || a.mimeType || '',
        sizeBytes: a.size_bytes !== undefined ? a.size_bytes : (a.sizeBytes || 0),
        author: a.user?.name || a.author || unknownAuthor,
        isStaff: a.isStaff !== undefined ? a.isStaff : (a.user?.role && a.user.role !== 'client'),
        userId: a.user?.id || a.userId || null,
        attachmentId: a.id,
        created_at: a.created_at
      });
    });
  }

  return feed.sort((a, b) => {
    const parseDate = (val) => {
      if (!val) return new Date();
      const d = new Date(val);
      return isNaN(d.getTime()) ? new Date() : d;
    };
    return parseDate(a.created_at) - parseDate(b.created_at);
  });
});

// Chat Alignment
const isOwn = (item) => {
  if (currentUser.value) {
    return item.userId === currentUser.value.id;
  }
  return item.isStaff;
};

// Auto-scrolling
const scrollToBottom = (smooth = true) => {
  nextTick(() => {
    if (feedContainer.value) {
      feedContainer.value.scrollTo({
        top: feedContainer.value.scrollHeight,
        behavior: smooth ? 'smooth' : 'auto'
      });
    }
  });
};

watch(mixedFeed, () => {
  scrollToBottom(true);
}, { deep: true });

onMounted(() => {
  scrollToBottom(false);
});

// Cache loaded URLs and scroll
const handleImageLoad = (itemId, objectUrl) => {
  loadedUrls.value[itemId] = objectUrl;
  scrollToBottom();
};

// File Attachment selection
const triggerFileSelect = () => {
  if (fileInput.value) {
    fileInput.value.click();
  }
};

const handleFileChange = (event) => {
  const files = Array.from(event.target.files);
  if (files.length > 0) {
    stagedFiles.value.push(...files);
  }
  event.target.value = ''; // Reset
};

// Drag and Drop Overlay (Bypassed if ticket is closed)
const handleDragEnter = () => {
  if (props.isClosed) return;
  dragCounter++;
  dragActive.value = true;
};

const handleDragLeave = () => {
  if (props.isClosed) return;
  dragCounter--;
  if (dragCounter === 0) {
    dragActive.value = false;
  }
};

const handleDragOver = (e) => {
  if (props.isClosed) return;
  e.dataTransfer.dropEffect = 'copy';
};

const handleDrop = (e) => {
  if (props.isClosed) return;
  dragCounter = 0;
  dragActive.value = false;
  
  const files = Array.from(e.dataTransfer.files);
  if (files.length > 0) {
    stagedFiles.value.push(...files);
  }
};

const removeStagedFile = (index) => {
  stagedFiles.value.splice(index, 1);
};

// Secure Downloads — mixedFeed items wrap raw attachments; normalise
// them to the { id, original_name } shape the store expects.
const downloadAttachment = (item) => {
  if (!props.ticketId || !item.attachmentId) return;
  return _storeDownload(props.ticketId, {
    id: item.attachmentId,
    original_name: item.originalName,
  });
};

const isImage = (mimeType) => {
  return mimeType && mimeType.startsWith('image/');
};

const initials = (name) => {
  if (!name) return '?';
  return name.trim().split(/\s+/).map(n => n[0]).join('').substring(0, 2).toUpperCase();
};

const { formatDateTime } = useFormat();

// Thin wrapper preserves the previous empty-string fallback for
// falsy/invalid values; the locale-aware formatting itself comes from
// the shared `useFormat` composable so the active language drives the
// month name and time style.
const formatTime = (value) => {
  if (!value) return '';
  return formatDateTime(value, {
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  });
};

const submit = () => {
  if (commentText.value) {
    emit('submit-comment', commentText.value);
    commentText.value = '';
  }
  if (stagedFiles.value.length > 0) {
    emit('submit-attachment', stagedFiles.value);
    stagedFiles.value = [];
  }
};
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
