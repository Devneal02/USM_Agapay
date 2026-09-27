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
      v-if="dragActive && canAttach" 
      class="absolute inset-0 bg-primary/5 dark:bg-primary/15 backdrop-blur-sm border-2 border-dashed border-primary/40 m-2 rounded-lg flex flex-col items-center justify-center gap-3 z-30 pointer-events-none transition-all duration-200"
    >
      <div class="bg-card p-4 rounded-full shadow-md">
        <Upload class="w-8 h-8 text-primary animate-bounce" />
      </div>
      <div class="text-center">
        <p class="text-sm font-semibold text-foreground">Drop files here to upload</p>
        <p class="text-xs text-muted-foreground mt-0.5">Upload multiple files to this ticket</p>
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
        <h3 class="text-sm font-medium text-foreground">No messages yet</h3>
        <p class="text-xs text-muted-foreground mt-1 max-w-[200px]">
          {{ isClosed ? 'There were no messages in this discussion.' : 'Send a message or attach a file to start the discussion.' }}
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
        <div class="size-7 sm:size-8 rounded-full shrink-0 shadow-xs overflow-hidden select-none" :title="item.author">
          <img 
            v-if="item.avatarUrl"
            :src="item.avatarUrl"
            :alt="item.author"
            class="w-full h-full object-cover"
          />
          <div 
            v-else
            :class="[
              'w-full h-full flex items-center justify-center text-xs font-bold',
              item.isStaff ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400'
            ]"
          >
            {{ initials(item.author) }}
          </div>
        </div>

        <!-- Bubble Wrapper -->
        <div class="flex flex-col gap-1 min-w-0 overflow-visible" :class="isOwn(item) ? 'items-end' : 'items-start'">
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
            class="flex flex-col gap-1 max-w-full min-w-0"
          >
            <!-- Image Thumbnail -->
            <div 
              v-if="isImage(item.mimeType)" 
              class="relative rounded-xl overflow-hidden border border-border cursor-pointer w-[140px] h-[140px] sm:w-[160px] sm:h-[160px] group shadow-sm bg-muted/20 shrink-0"
              :class="isOwn(item) ? 'rounded-tr-sm' : 'rounded-tl-sm'"
              @click="loadedUrls[item.id] && (selectedImage = item)"
            >
              <SecureImage 
                :ticketId="ticketId" 
                :attachmentId="item.attachmentId" 
                :mimeType="item.mimeType"
                :alt="item.originalName"
                class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                @load="handleImageLoad(item.id, $event)"
              />
            </div>
            
            <!-- Non-Image Attachment (PDF, DOCX, etc.) -->
            <div 
              v-else 
              class="flex items-center gap-2.5 px-3 py-2 rounded-xl border border-border bg-card shadow-sm max-w-full sm:max-w-sm min-w-0 transition-colors hover:bg-accent/50 group"
              :class="[isOwn(item) ? 'rounded-tr-sm' : 'rounded-tl-sm', isPreviewable(item.mimeType) ? 'cursor-pointer' : '']"
              @click="isPreviewable(item.mimeType) && loadedUrls[item.id] && (selectedImage = item)"
            >
              <div
                v-if="isPreviewable(item.mimeType) && loadedUrls[item.id]"
                class="shrink-0 w-12 h-12 rounded-lg overflow-hidden border border-border/50"
              >
                <FileThumbnail
                  :src="loadedUrls[item.id]"
                  :mime-type="item.mimeType"
                  :file-name="item.originalName"
                  :width="96"
                  :height="96"
                  class="w-full h-full"
                />
              </div>
              <div v-else class="shrink-0 w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shadow-xs">
                <FileText :size="18" />
              </div>

              <!-- Details -->
              <div class="flex-1 min-w-0 pr-2">
                <p class="text-sm font-medium text-foreground truncate" :title="item.originalName">
                  {{ item.originalName }}
                </p>
                <p class="text-[11px] font-medium text-muted-foreground mt-0.5">
                  {{ bytes(item.sizeBytes) }}
                </p>
              </div>

              <!-- Download Button -->
              <button
                @click.stop="downloadAttachment(item)"
                class="shrink-0 p-1.5 text-muted-foreground hover:text-primary hover:bg-primary/10 rounded-md transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary opacity-0 group-hover:opacity-100"
                aria-label="Download file"
                title="Download file"
              >
                <Download :size="16" />
              </button>
            </div>
          </div>
          <!-- Delivery Status Indicator -->
          <div
            v-if="isOwn(item) && item.type === 'comment'"
            class="text-[10px] text-muted-foreground/60 mt-0.5 flex items-center gap-1 px-1"
          >
            <template v-if="item.seen_at">
              <span
                class="relative inline-flex"
                @mouseenter="handleMouseEnter(item)"
                @mouseleave="handleMouseLeave"
              >
                <button
                  type="button"
                  class="inline-flex items-center gap-1 rounded hover:text-foreground/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 cursor-pointer"
                  :title="t('discussion.seenBy')"
                  @click.stop="toggleSeenBy(item)"
                  @focus="handleFocus(item)"
                  @blur="handleBlur"
                >
                  <CheckCheck :size="12" />
                  <span>Seen</span>
                </button>

                <div
                  v-if="seenByOpen === commentIdOf(item)"
                  role="tooltip"
                  class="absolute right-0 bottom-full mb-1.5 md:right-full md:mr-2 md:top-1/2 md:-translate-y-1/2 md:bottom-auto md:mb-0 z-20 w-56 rounded-lg border border-border bg-card shadow-lg shadow-black/10 p-2.5"
                >
                  <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">
                    {{ t('discussion.seenBy') }}
                  </p>
                  <template v-if="seenByState[commentIdOf(item)]?.loading">
                    <p class="text-xs text-muted-foreground">...</p>
                  </template>
                  <template v-else-if="seenByState[commentIdOf(item)]?.readers?.length">
                    <ul class="space-y-2 max-h-48 overflow-y-auto custom-scrollbar pr-1">
                      <li
                        v-for="reader in seenByState[commentIdOf(item)].readers"
                        :key="reader.user_id"
                        class="flex flex-col gap-0.5 border-b border-border/40 pb-1.5 last:border-0 last:pb-0"
                      >
                        <div class="flex items-center justify-between gap-2">
                          <span class="text-xs font-semibold text-foreground truncate" :title="maskName(reader.name, reader.role)">{{ maskName(reader.name, reader.role) }}</span>
                          <span class="text-[9px] text-muted-foreground shrink-0">{{ formatTime(reader.read_at) }}</span>
                        </div>
                        <div v-if="reader.role" class="flex mt-0.5">
                          <span
                            :class="[
                              'text-[8px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-full shrink-0',
                              roleColor(reader.role)
                            ]"
                          >
                            {{ roleLabel(reader.role) }}
                          </span>
                        </div>
                      </li>
                    </ul>
                  </template>
                  <template v-else>
                    <p class="text-xs text-muted-foreground">{{ t('discussion.seenByNone') }}</p>
                  </template>
                </div>
              </span>
            </template>
            <template v-else-if="item.delivered_at">
              <Check :size="12" />
              <span>Delivered</span>
            </template>
            <template v-else>
              <Clock :size="12" />
              <span>Sent</span>
            </template>
          </div>
        </div>
      </div>
      </TransitionGroup>
    </div>

    <!-- Input Area -->
    <div v-if="!isClosed" class="border-t border-border bg-card p-3 sm:p-4 shrink-0">
      <!-- Staged Files Area -->
      <DragDropZone
        v-can="'tickets.add.attachments'"
        ref="dragDropZoneRef"
        v-model="stagedFiles"
        :hide-dropzone="true"
        :hide-files="true"
        accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png"
        :multiple="true"
        :max-size="25 * 1024 * 1024"
        class="hidden"
      />

      <!-- Staged Files Preview -->
      <div v-if="stagedFiles.length > 0" class="flex flex-wrap gap-2 mb-3 max-h-[140px] overflow-y-auto scrollbar-thin pt-2 pr-2">
        <div 
          v-for="(file, index) in stagedFiles" 
          :key="file.id" 
          class="flex items-center gap-2 bg-muted/50 border border-border rounded-md p-1.5 pr-2 w-[200px] max-w-full shadow-sm group relative"
        >
          <img v-if="isImage(file.type)" :src="getStagedFileUrl(file)" class="w-9 h-9 rounded object-cover border border-border/50 shrink-0" />
          <div v-else class="w-9 h-9 rounded bg-primary/10 text-primary flex items-center justify-center shrink-0 border border-border/50">
            <FileText :size="16" />
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-xs font-medium text-foreground truncate" :title="file.name">{{ file.name }}</p>
            <p class="text-[10px] font-medium text-muted-foreground">{{ bytes(file.size) }}</p>
          </div>
          <button 
            @click="removeStagedFile(index)" 
            type="button" 
            class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-destructive text-destructive-foreground shadow-sm flex items-center justify-center opacity-0 group-hover:opacity-100 hover:scale-110 active:scale-95 transition-all focus-visible:opacity-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-destructive"
            title="Remove attachment"
          >
            <X :size="12" />
          </button>
        </div>
      </div>

      <textarea
        v-model.trim="commentText"
        :placeholder="'Type a message...'"
        rows="1"
        class="input resize-none w-full mb-3 transition-shadow duration-150 focus:ring-2 focus:ring-primary"
        @keydown.enter.exact.prevent="submit"
        @paste="handlePaste"
      ></textarea>
      <div class="flex items-center justify-between gap-2 w-full">
        <button
          v-can="'tickets.add.attachments'"
          type="button"
          @click="triggerFileSelect"
          class="btn btn-ghost text-muted-foreground hover:text-foreground transition-colors duration-150 active:scale-95 transform-gpu cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
        >
          <Paperclip :size="16" class="mr-2" />
          Attach
        </button>

        <button
          type="button"
          @click="submit"
          :disabled="!commentText && stagedFiles.length === 0"
          class="btn btn-primary shadow-sm cursor-pointer transition-transform duration-150 hover:scale-105 active:scale-95 transform-gpu disabled:hover:scale-100 disabled:active:scale-100 disabled:opacity-50"
        >
          <Send :size="16" class="mr-2" />
          Send
        </button>
      </div>
    </div>

    <!-- Closed Message Area -->
    <div v-else-if="closedMessage" class="border-t border-border bg-muted/30 p-4 shrink-0 flex items-center justify-center text-center min-h-[80px]">
      <p class="text-sm font-medium text-muted-foreground">{{ closedMessage }}</p>
    </div>

    <!-- Staged File Preview Removed -->

    <!-- Lightbox Modal -->
    <Teleport to="body">
    <Transition name="fade">
      <div 
        v-if="selectedImage" 
        class="fixed inset-0 z-[200] flex items-center justify-center bg-black/80 backdrop-blur-md"
        @click="selectedImage = null"
      >
        <!-- Close Button -->
        <button
          class="absolute top-4 right-4 z-10 bg-white hover:bg-gray-100 text-gray-900 rounded-full w-10 h-10 flex items-center justify-center transition-colors duration-150 active:scale-90 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white shadow-lg border border-gray-300"
          aria-label="Close"
          @click="selectedImage = null"
        >
          <X :size="22" />
        </button>

        <!-- Download Button -->
        <button
          class="absolute top-4 right-16 z-10 bg-white hover:bg-gray-100 text-gray-900 rounded-full w-10 h-10 flex items-center justify-center transition-colors duration-150 active:scale-90 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white shadow-lg border border-gray-300"
          aria-label="Download"
          @click.stop="downloadAttachment(selectedImage)"
        >
          <Download :size="20" />
        </button>

        <!-- Prev Button -->
        <button
          v-if="hasPrev"
          class="absolute left-4 top-1/2 -translate-y-1/2 z-10 bg-white hover:bg-gray-100 text-gray-900 rounded-full w-12 h-12 flex items-center justify-center transition-colors duration-150 active:scale-90 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white shadow-lg border border-gray-300"
          aria-label="Previous"
          @click.stop="prevImage"
        >
          <ChevronLeft :size="26" />
        </button>

        <!-- Next Button -->
        <button
          v-if="hasNext"
          class="absolute right-4 top-1/2 -translate-y-1/2 z-10 bg-white hover:bg-gray-100 text-gray-900 rounded-full w-12 h-12 flex items-center justify-center transition-colors duration-150 active:scale-90 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white shadow-lg border border-gray-300"
          aria-label="Next"
          @click.stop="nextImage"
        >
          <ChevronRight :size="26" />
        </button>

        <!-- Counter -->
        <div
          v-if="previewItems.length > 1"
          class="absolute bottom-6 left-1/2 -translate-x-1/2 z-10 bg-black/60 text-white text-sm font-medium px-3 py-1.5 rounded-full"
        >
          {{ currentIndex + 1 }} / {{ previewItems.length }}
        </div>

        <!-- Image -->
        <img 
          v-if="!selectedImage.mimeType || selectedImage.mimeType.startsWith('image/')"
          :src="loadedUrls[selectedImage.id]" 
          :alt="selectedImage.originalName"
          class="max-w-[90vw] max-h-[90vh] object-contain select-none"
          @click.stop
        />

        <!-- PDF -->
        <object 
          v-else-if="selectedImage.mimeType === 'application/pdf'"
          :data="loadedUrls[selectedImage.id]"
          type="application/pdf"
          class="w-[80vw] h-[85vh] border-0 bg-white rounded-lg"
          @click.stop
        >
          <div class="flex items-center justify-center h-full text-white flex-col gap-2">
            <p>Unable to display PDF file.</p>
            <button @click="downloadAttachment(selectedImage)" class="btn btn-secondary btn-sm">Download PDF</button>
          </div>
        </object>

        <!-- DOCX -->
        <div 
          v-else-if="selectedImage.mimeType === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'"
          class="w-[80vw] h-[85vh] bg-white overflow-auto rounded-lg"
          @click.stop
        >
          <div :ref="el => { if (el && selectedImage) renderDocxLightbox(el, loadedUrls[selectedImage.id]) }" class="w-full min-h-full p-6"></div>
        </div>
      </div>
    </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import { 
  ChevronLeft,
  ChevronRight,
  Paperclip, 
  Send, 
  MessageSquareDashed, 
  Upload, 
  X, 
  Download, 
  FileText,
  Image as ImageIcon,
  Check,
  CheckCheck,
  Clock
} from 'lucide-vue-next';
import { bytes, roleLabel, roleColor } from '@/utils/format';
import { useAuthStore } from '@/stores/auth';
import { useTicketsStore } from '@/stores/tickets';
import { useI18n } from '@/composables/useI18n';
import { useAttachmentDownload } from '@/composables/useAttachmentDownload';
import { useFormat } from '@/composables/useFormat';
import SecureImage from './SecureImage.vue';
import FileThumbnail from './FileThumbnail.vue';
import DragDropZone from './animations/DragDropZone.vue';
import api from '@/services/api';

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
  },
  isClient: {
    type: Boolean,
    default: false
  },
  officeName: {
    type: String,
    default: ''
  }
});

const emit = defineEmits(['submit-comment', 'submit-attachment']);

const commentText = ref('');
const feedContainer = ref(null);
const dragDropZoneRef = ref(null);
const selectedImage = ref(null);
const dragActive = ref(false);
const loadedUrls = ref({});
const stagedFiles = ref([]);

const previewItems = computed(() =>
  mixedFeed.value.filter(item => item.type === 'attachment' && isPreviewable(item.mimeType))
);
const currentIndex = computed(() => {
  if (!selectedImage.value) return -1;
  return previewItems.value.findIndex(item => item.id === selectedImage.value.id);
});
const hasPrev = computed(() => currentIndex.value > 0);
const hasNext = computed(() => currentIndex.value < previewItems.value.length - 1);
function prevImage() {
  if (hasPrev.value) selectedImage.value = previewItems.value[currentIndex.value - 1];
}
function nextImage() {
  if (hasNext.value) selectedImage.value = previewItems.value[currentIndex.value + 1];
}

const authStore = useAuthStore();
const ticketsStore = useTicketsStore();
const { t } = useI18n();
const { downloadAttachment: _storeDownload } = useAttachmentDownload();
const currentUser = computed(() => authStore.user);
const canAttach = computed(() => authStore.hasPermission('tickets.add.attachments'));

// ── Seen By readers ─────────────────────────────────────────────────
const commentIdOf = (item) => item.id.replace('comment-', '');

const seenByOpen = ref(null);
const seenByState = ref({});

const openSeenBy = (item) => {
  if (!props.ticketId) return;
  const commentId = commentIdOf(item);

  if (!seenByState.value[commentId]) {
    seenByState.value[commentId] = { loading: true, readers: [] };
    api
      .get(`/tickets/${props.ticketId}/comments/${commentId}/seen-by`)
      .then(({ data }) => {
        seenByState.value[commentId] = { loading: false, readers: data?.data ?? [] };
      })
      .catch(() => {
        seenByState.value[commentId] = { loading: false, readers: [] };
      });
  }

  seenByOpen.value = commentId;
};

const toggleSeenBy = (item) => {
  const commentId = commentIdOf(item);
  if (seenByOpen.value === commentId) {
    seenByOpen.value = null;
  } else {
    openSeenBy(item);
  }
};

const closeSeenBy = () => {
  seenByOpen.value = null;
};

const isMobileDevice = () => {
  return window.matchMedia('(pointer: coarse)').matches || window.innerWidth < 768;
};

const handleMouseEnter = (item) => {
  if (!isMobileDevice()) {
    openSeenBy(item);
  }
};

const handleMouseLeave = () => {
  if (!isMobileDevice()) {
    closeSeenBy();
  }
};

const handleFocus = (item) => {
  if (!isMobileDevice()) {
    openSeenBy(item);
  }
};

const handleBlur = () => {
  if (!isMobileDevice()) {
    closeSeenBy();
  }
};

const handleOutsideClick = () => {
  if (seenByOpen.value !== null) {
    seenByOpen.value = null;
  }
};

onMounted(() => {
  document.addEventListener('click', handleOutsideClick);
});

onUnmounted(() => {
  document.removeEventListener('click', handleOutsideClick);
});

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

// Masking helpers — must be declared before mixedFeed computed
const maskName = (name, role) => {
  if (!props.isClient || !name) return name;
  if (role === 'office_admin') return props.officeName ? `${props.officeName} Administrator` : 'Office Administrator';
  if (role === 'service_staff') return props.officeName ? `${props.officeName} Staff` : 'Staff';
  if (role === 'system_admin') return 'System Administrator';
  return name;
};

const initials = (name) => {
  if (!name) return '?';
  return name.trim().split(/\s+/).map(n => n[0]).join('').substring(0, 2).toUpperCase();
};

const isImage = (mimeType) => {
  return mimeType && mimeType.startsWith('image/');
};

const isPreviewable = (mimeType) => {
  if (!mimeType) return false;
  if (mimeType.startsWith('image/')) return true;
  if (mimeType === 'application/pdf') return true;
  if (mimeType === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') return true;
  return false;
};

const { formatDateTime } = useFormat();

const stagedUrls = {};
const getStagedFileUrl = (file) => {
  if (!stagedUrls[file.id]) {
    stagedUrls[file.id] = URL.createObjectURL(file.raw);
  }
  return stagedUrls[file.id];
};

const formatTime = (value) => {
  if (!value) return '';
  return formatDateTime(value, {
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  });
};

// Feed Merge & Sort
const mixedFeed = computed(() => {
  const feed = [];

  if (props.comments) {
    props.comments.forEach(c => {
      if (!c) return;
      const user = c.user;
      feed.push({
        id: `comment-${c.id}`,
        type: 'comment',
        text: c.body || c.text || '',
        author: maskName(user?.name || c.author || 'Unknown', user?.role),
        isStaff: c.isStaff !== undefined ? c.isStaff : (user?.role && user.role !== 'client'),
        userId: user?.id || c.userId || null,
        avatarUrl: user?.avatar_url || null,
        delivered_at: c.delivered_at || null,
        seen_at: c.seen_at || null,
        created_at: c.created_at
      });
    });
  }

  if (props.attachments) {
    props.attachments.forEach(a => {
      feed.push({
        id: `attachment-${a.id}`,
        type: 'attachment',
        originalName: a.original_name || a.originalName || 'file',
        mimeType: a.mime_type || a.mimeType || '',
        sizeBytes: a.size_bytes !== undefined ? a.size_bytes : (a.sizeBytes || 0),
        author: maskName(a.user?.name || a.author || 'Unknown', a.user?.role),
        isStaff: a.isStaff !== undefined ? a.isStaff : (a.user?.role && a.user.role !== 'client'),
        userId: a.user?.id || a.userId || null,
        avatarUrl: a.user?.avatar_url || null,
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

// ── Seen acknowledgement ──────────────────────────────────────────────
// When a comment from another user is actually rendered in the discussion
// feed, tell the backend it was seen (viewed).  Broadcast-delivered comments
// arrive with seen_at null; the backend already marks seen_at for comments
// that were part of the initial fetch.
const _seenAcked = new Set();
let _seenAckTimer = null;

const _ackSeen = (commentId) => {
  if (!props.ticketId || _seenAcked.has(commentId)) return;
  _seenAcked.add(commentId);
  api.post(`/tickets/${props.ticketId}/comments/${commentId}/seen`)
    .then(({ data }) => {
      ticketsStore.patchCommentState(props.ticketId, commentId, {
        delivered_at: data.delivered_at,
        seen_at: data.seen_at,
      });
    })
    .catch(() => { /* non-critical, ignore */ });
};

watch(
  () => mixedFeed.value,
  (feed) => {
    if (!feed || feed.length === 0) return;
    clearTimeout(_seenAckTimer);
    _seenAckTimer = setTimeout(() => {
      feed
        .filter((item) => item.type === 'comment' && !isOwn(item) && !item.seen_at)
        .forEach((item) => _ackSeen(item.id.replace('comment-', '')));
    }, 1200);
  },
  { deep: false },
);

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

// Preload blob URLs for non-image previewable attachments so the lightbox can open them
watch(mixedFeed, async (items) => {
  const previewable = items.filter(
    (item) => item.type === 'attachment' && isPreviewable(item.mimeType) && !isImage(item.mimeType) && !loadedUrls.value[item.id]
  );
  for (const item of previewable) {
    try {
      const { data } = await api.get(`/tickets/${props.ticketId}/attachments/${item.attachmentId}/download`, { responseType: 'blob' });
      const blobType = item.mimeType || 'application/octet-stream';
      const typedBlob = new Blob([data], { type: blobType });
      loadedUrls.value[item.id] = URL.createObjectURL(typedBlob);
    } catch {
      // silent — preview will be unavailable
    }
  }
}, { immediate: true });

// File Attachment selection
const triggerFileSelect = () => {
  dragDropZoneRef.value?.trigger();
};

const handleDragEnter = () => {
  if (props.isClosed || !canAttach.value) return;
  dragCounter++;
  dragActive.value = true;
};

const handleDragLeave = () => {
  if (props.isClosed || !canAttach.value) return;
  dragCounter--;
  if (dragCounter === 0) {
    dragActive.value = false;
  }
};

const handleDragOver = (e) => {
  if (props.isClosed || !canAttach.value) return;
  e.dataTransfer.dropEffect = 'copy';
};

const handleDrop = (e) => {
  dragCounter = 0;
  dragActive.value = false;
  if (!props.isClosed && canAttach.value && e.dataTransfer.files) {
    dragDropZoneRef.value?.validateAndAdd(e.dataTransfer.files);
  }
};

const removeStagedFile = (index) => {
  stagedFiles.value.splice(index, 1);
};

const handlePaste = (e) => {
  if (props.isClosed || !canAttach.value) return;
  const items = e.clipboardData?.items;
  if (!items) return;
  for (const item of items) {
    if (item.type.startsWith('image/')) {
      const file = item.getAsFile();
      if (file) {
        dragDropZoneRef.value?.validateAndAdd([file]);
      }
    }
  }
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


const submit = () => {
  if (commentText.value) {
    emit('submit-comment', commentText.value);
    commentText.value = '';
  }
  if (stagedFiles.value.length > 0) {
    const filesToUpload = stagedFiles.value.map(f => f.raw || f);
    emit('submit-attachment', filesToUpload);
    stagedFiles.value = [];
  }
};

const renderDocxLightbox = async (el, objectUrl) => {
  if (!el || !objectUrl || el.dataset.rendered === objectUrl) return;
  el.dataset.rendered = objectUrl;
  
  try {
    const docx = await import('docx-preview');
    const response = await fetch(objectUrl);
    const blob = await response.blob();
    el.innerHTML = '';
    await docx.renderAsync(blob, el, el, {
        inWrapper: false,
        ignoreWidth: false,
        ignoreHeight: false,
        ignoreFonts: false,
        breakPages: true
    });
  } catch (err) {
    console.error('Failed to render DOCX in lightbox:', err);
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
