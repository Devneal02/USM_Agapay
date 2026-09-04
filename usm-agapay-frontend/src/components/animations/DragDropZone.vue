<template>
    <div class="flex flex-col gap-3 w-full">
        <label
            v-if="!hideDropzone && !readonly"
            :class="[
                'relative flex flex-col items-center justify-center gap-1.5 px-4 py-6 sm:px-6 sm:py-10 text-center',
                'rounded-xl border-2 border-dashed cursor-pointer select-none',
                'transition-all duration-200 ease-out motion-reduce:transition-none motion-reduce:duration-0',
                isDragging
                    ? 'border-primary bg-primary/5 scale-[1.01] shadow-[0_0_0_4px_rgba(16,185,129,0.15)] motion-reduce:scale-100 motion-reduce:shadow-none'
                    : 'border-border bg-muted/40 hover:border-primary/50 hover:bg-muted',
            ]"
            role="button"
            tabindex="0"
            @click.prevent="onLabelClick"
            @keydown.enter.prevent="onLabelClick"
            @keydown.space.prevent="onLabelClick"
            @dragenter.prevent.stop="onDragEnter"
            @dragover.prevent.stop="onDragOver"
            @dragleave.prevent.stop="onDragLeave"
            @drop.prevent.stop="onDrop"
        >
            <div
                :class="[
                    'w-10 h-10 sm:w-12 sm:h-12 rounded-full flex items-center justify-center',
                    'bg-primary/10 text-primary',
                    'transition-transform duration-300 ease-out motion-reduce:transition-none motion-reduce:duration-0',
                    isDragging ? 'scale-110 motion-reduce:scale-100' : 'scale-100',
                ]"
            >
                <UploadCloud class="w-5 h-5 sm:w-6 sm:h-6" />
            </div>

            <div class="space-y-1">
                <p class="text-sm font-semibold text-foreground">
                    {{ isDragging ? t('dropZone.release') : (prompt || t('dropZone.prompt')) }}
                </p>
                <p class="text-xs text-muted-foreground">
                    <slot name="hint">
                        {{ multiple ? t('dropZone.hintMultiple') : t('dropZone.hintSingle') }}
                    </slot>
                </p>
            </div>
        </label>

        <input
            id="drag-drop-file-input"
            ref="fileInputRef"
            type="file"
            class="fixed top-[-9999px] left-[-9999px] opacity-0 pointer-events-none"
            tabindex="-1"
            :accept="accept"
            :multiple="multiple"
            @change="onInputChange"
        />

        <div v-if="files.length && !hideFiles" class="max-w-full overflow-x-auto overflow-y-hidden pb-3 scrollbar-thin scrollbar-thumb-border scrollbar-track-transparent">
            <TransitionGroup
                tag="ul"
                class="flex flex-row gap-4 pb-1 flex-nowrap"
            enter-active-class="transition-all duration-300 ease-out motion-reduce:transition-none motion-reduce:duration-0"
            enter-from-class="opacity-0 translate-x-3"
            enter-to-class="opacity-100 translate-x-0"
            leave-active-class="transition-all duration-200 ease-in absolute motion-reduce:transition-none motion-reduce:duration-0"
            leave-from-class="opacity-100 translate-x-0"
            leave-to-class="opacity-0 translate-x-3"
            move-class="transition-transform duration-300 ease-out motion-reduce:transition-none motion-reduce:duration-0"
        >
            <li
                v-for="file in files"
                :key="file.id"
                class="flex flex-col rounded-xl bg-muted/30 dark:bg-zinc-800/40 transition-shadow hover:shadow-md group w-[calc(50%-8px)] sm:w-[280px] shrink-0"
            >
                <!-- Header -->
                <div class="flex items-center gap-2 px-3 pt-3 pb-2">
                    <FileText :size="16" class="shrink-0 text-primary" />
                    <div class="flex-1 min-w-0 pr-1 flex flex-col justify-center">
                        <p class="text-sm font-medium text-foreground truncate" :title="file.name">{{ file.name }}</p>
                    </div>
                    <button
                        v-if="!readonly"
                        type="button"
                        class="shrink-0 rounded-full p-1 text-muted-foreground hover:text-foreground hover:bg-muted transition-colors duration-150 active:scale-90 transform-gpu focus:outline-none"
                        :aria-label="t('dropZone.removeAria', { name: file.name })"
                        @click="removeFile(file.id)"
                        title="Remove attachment"
                    >
                        <X :size="16" />
                    </button>
                </div>

                <!-- Preview Body -->
                <div class="px-3 pb-3">
                    <div class="relative bg-white w-full aspect-[4/3] rounded-lg border border-border/50 overflow-hidden flex items-center justify-center">
                        <template v-if="file.type?.startsWith('image/')">
                            <img :src="file.url || getFileUrl(file.raw)" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" alt="" />
                        </template>
                        <template v-else-if="isDocumentType(file)">
                            <FileThumbnail
                                :file="file.raw"
                                :mime-type="file.type"
                                :file-name="file.name"
                                :width="240"
                                :height="180"
                                class="w-full h-full"
                            />
                        </template>
                        <template v-else>
                            <div class="flex flex-col items-center justify-center text-muted-foreground/40 w-full h-full bg-white">
                                <FileText :size="40" class="mb-2" />
                            </div>
                        </template>
                    </div>
                </div>
            </li>
        </TransitionGroup>
        </div>

        <p v-if="error" class="form-error" role="alert">{{ error }}</p>
    </div>
</template>

<script setup>
import { ref, watch, onBeforeUnmount } from 'vue';
import { UploadCloud, FileText, X } from 'lucide-vue-next';
import { bytes as formatSize } from '@/utils/format';
import { useI18n } from '@/composables/useI18n';
import FileThumbnail from '@/components/FileThumbnail.vue';

const { t } = useI18n();

const isDocumentType = (file) => {
    if (!file?.type && !file?.name) return false;
    return file.type === 'application/pdf'
        || file.name?.endsWith('.pdf')
        || file.type === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        || file.name?.endsWith('.docx')
        || file.name?.endsWith('.doc')
        || file.type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        || file.name?.endsWith('.xlsx')
        || file.name?.endsWith('.xls');
};

const getFileIconClass = (file) => {
    const type = file.type || '';
    const name = file.name || '';
    if (type === 'application/pdf' || name.endsWith('.pdf')) return 'bg-red-500';
    if (type === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' || name.endsWith('.docx') || name.endsWith('.doc')) return 'bg-blue-500';
    if (type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' || name.endsWith('.xlsx') || name.endsWith('.xls')) return 'bg-emerald-500';
    if (type.startsWith('image/')) return 'bg-purple-500';
    return 'bg-blue-500';
};

const getFileUrl = (file) => {
    return URL.createObjectURL(file);
};

const props = defineProps({
    accept: { type: String, default: '' },
    multiple: { type: Boolean, default: false },
    maxSize: { type: Number, default: 0 },
    prompt: { type: String, default: '' },
    modelValue: { type: Array, default: () => [] },
    hideDropzone: { type: Boolean, default: false },
    hideFiles: { type: Boolean, default: false },
    readonly: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'files-dropped', 'file-removed', 'error']);

const isDragging = ref(false);
const error = ref('');
let dragCounter = 0;
let savedScrollY = 0;

function ensureUrl(file) {
    if (!file.url && file.raw && file.type?.startsWith('image/')) {
        file.url = URL.createObjectURL(file.raw);
    }
    return file;
}

function revokeUrl(file) {
    if (file.url) {
        URL.revokeObjectURL(file.url);
        file.url = null;
    }
}

const files = ref((props.modelValue || []).map(ensureUrl));

watch(() => props.modelValue, (val) => {
    const incoming = val || [];
    const existingIds = new Set(files.value.map((f) => f.id));
    const merged = [...files.value, ...incoming.filter((f) => !existingIds.has(f.id))];
    merged.forEach(ensureUrl);
    files.value = merged;
}, { deep: true });

const validateAndAdd = (rawFiles) => {
    error.value = '';
    const incoming = Array.from(rawFiles);

    if (!props.multiple && incoming.length > 1) {
        error.value = t('dropZone.errors.onlyOne');
        emit('error', error.value);
        return;
    }

    if (props.maxSize > 0) {
        const tooLarge = incoming.find((f) => f.size > props.maxSize);
        if (tooLarge) {
            error.value = t('dropZone.errors.exceeds', {
                name: tooLarge.name,
                size: formatSize(props.maxSize),
            });
            emit('error', error.value);
            return;
        }
    }

    const scrollY = savedScrollY || window.scrollY;
    savedScrollY = 0;

    const stamped = incoming.map((f) => ({
        id: `${Date.now()}-${Math.random().toString(36).slice(2, 9)}`,
        name: f.name,
        size: f.size,
        type: f.type,
        raw: f,
    }));

    stamped.forEach(ensureUrl);

    if (props.multiple) {
        files.value = [...files.value, ...stamped];
    } else {
        files.value = [stamped[0]];
    }

    emit('update:modelValue', files.value);
    emit('files-dropped', stamped);

    requestAnimationFrame(() => {
        window.scrollTo({ top: scrollY, behavior: 'instant' });
    });
};

const onDragEnter = (e) => {
    dragCounter += 1;
    isDragging.value = true;
};

const onDragOver = () => {
    isDragging.value = true;
};

const onDragLeave = (e) => {
    dragCounter -= 1;
    if (dragCounter <= 0) {
        dragCounter = 0;
        isDragging.value = false;
    }
};

const onLabelClick = () => {
    savedScrollY = window.scrollY;
    fileInputRef.value?.click();
};

const onDrop = (e) => {
    dragCounter = 0;
    isDragging.value = false;
    if (e.dataTransfer?.files?.length) {
        validateAndAdd(e.dataTransfer.files);
    }
};

const onInputChange = (e) => {
    if (e.target.files?.length) {
        validateAndAdd(e.target.files);
        e.target.value = '';
    }
};

const removeFile = (id) => {
    const removed = files.value.find((f) => f.id === id);
    revokeUrl(removed);
    files.value = files.value.filter((f) => f.id !== id);
    emit('update:modelValue', files.value);
    emit('file-removed', id);
};

const fileInputRef = ref(null);
const trigger = () => {
    savedScrollY = window.scrollY;
    if (fileInputRef.value) {
        fileInputRef.value.click();
    }
};

onBeforeUnmount(() => {
    files.value.forEach(revokeUrl);
});

defineExpose({ trigger, validateAndAdd });
</script>
