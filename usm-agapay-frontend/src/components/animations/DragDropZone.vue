<template>
    <div class="flex flex-col gap-3 w-full">
        <label
            v-if="!hideDropzone"
            for="drag-drop-file-input"
            :class="[
                'relative flex flex-col items-center justify-center gap-2 px-6 py-10 text-center',
                'rounded-xl border-2 border-dashed cursor-pointer select-none',
                'transition-all duration-200 ease-out motion-reduce:transition-none motion-reduce:duration-0',
                isDragging
                    ? 'border-primary bg-primary/5 scale-[1.01] shadow-[0_0_0_4px_rgba(16,185,129,0.15)] motion-reduce:scale-100 motion-reduce:shadow-none'
                    : 'border-border bg-muted/40 hover:border-primary/50 hover:bg-muted',
            ]"
            @dragenter.prevent.stop="onDragEnter"
            @dragover.prevent.stop="onDragOver"
            @dragleave.prevent.stop="onDragLeave"
            @drop.prevent.stop="onDrop"
        >
            <div
                :class="[
                    'w-12 h-12 rounded-full flex items-center justify-center',
                    'bg-primary/10 text-primary',
                    'transition-transform duration-300 ease-out motion-reduce:transition-none motion-reduce:duration-0',
                    isDragging ? 'scale-110 motion-reduce:scale-100' : 'scale-100',
                ]"
            >
                <UploadCloud :size="22" />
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
            class="sr-only"
            :accept="accept"
            :multiple="multiple"
            @change="onInputChange"
        />

        <TransitionGroup
            v-if="files.length"
            tag="ul"
            class="flex flex-col gap-2"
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
                class="flex items-center gap-3 px-3 py-2 rounded-lg border border-border bg-card"
            >
                <div v-if="file.type.startsWith('image/')" class="shrink-0 w-10 h-10 rounded-md overflow-hidden bg-muted border border-border">
                    <img :src="getFileUrl(file.raw)" class="w-full h-full object-cover" alt="" />
                </div>
                <div v-else class="shrink-0 w-9 h-9 rounded-md bg-primary/10 text-primary flex items-center justify-center">
                    <FileText :size="16" />
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-foreground truncate">{{ file.name }}</p>
                    <p class="text-xs text-muted-foreground">{{ formatSize(file.size) }}</p>
                </div>
                <button
                    type="button"
                    class="shrink-0 rounded-md p-1.5 text-muted-foreground hover:text-destructive hover:bg-destructive/10 transition-all duration-150 active:scale-90 transform-gpu focus:outline-none focus:ring-2 focus:ring-primary"
                    :aria-label="t('dropZone.removeAria', { name: file.name })"
                    @click="removeFile(file.id)"
                >
                    <X :size="16" />
                </button>
            </li>
        </TransitionGroup>

        <p v-if="error" class="form-error" role="alert">{{ error }}</p>
    </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { UploadCloud, FileText, X } from 'lucide-vue-next';
import { bytes as formatSize } from '@/utils/format';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();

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
});

const emit = defineEmits(['update:modelValue', 'files-dropped', 'file-removed', 'error']);

const isDragging = ref(false);
const error = ref('');
let dragCounter = 0;

const files = ref([...props.modelValue]);

watch(() => props.modelValue, (val) => {
    files.value = [...val];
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

    const stamped = incoming.map((f) => ({
        id: `${Date.now()}-${Math.random().toString(36).slice(2, 9)}`,
        name: f.name,
        size: f.size,
        type: f.type,
        raw: f,
    }));

    if (props.multiple) {
        files.value = [...files.value, ...stamped];
    } else {
        files.value = [stamped[0]];
    }

    emit('update:modelValue', files.value);
    emit('files-dropped', stamped);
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
    files.value = files.value.filter((f) => f.id !== id);
    emit('update:modelValue', files.value);
    emit('file-removed', id);
};

const fileInputRef = ref(null);
const trigger = () => {
    if (fileInputRef.value) {
        fileInputRef.value.click();
    }
};

defineExpose({ trigger, validateAndAdd });
</script>
