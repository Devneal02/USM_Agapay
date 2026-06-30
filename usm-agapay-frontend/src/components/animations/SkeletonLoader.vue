<template>
    <div :class="wrapperClass" aria-hidden="true">
        <template v-if="type === 'text'">
            <div
                v-for="n in lines"
                :key="n"
                :class="barClass"
                :style="`width: ${n === lines ? '60%' : '100%'};`"
            />
        </template>

        <template v-else-if="type === 'card'">
            <div :class="[barClass, 'h-40 w-full rounded-lg']" />
            <div class="flex items-center gap-3 mt-3">
                <div :class="[barClass, 'h-10 w-10 rounded-full shrink-0']" />
                <div class="flex-1 space-y-2">
                    <div :class="[barClass, 'h-3 w-2/3']" />
                    <div :class="[barClass, 'h-3 w-1/2']" />
                </div>
            </div>
        </template>

        <template v-else-if="type === 'table-row'">
            <div
                v-for="n in lines"
                :key="n"
                class="flex items-center gap-4 py-3 border-b border-border last:border-b-0"
            >
                <div :class="[barClass, 'h-3 w-1/3']" />
                <div :class="[barClass, 'h-3 w-1/4']" />
                <div :class="[barClass, 'h-3 w-1/5']" />
                <div :class="[barClass, 'h-3 w-16 ml-auto']" />
            </div>
        </template>

        <template v-else-if="type === 'avatar'">
            <div
                :class="[
                    barClass,
                    sizeMap[size].container,
                    'rounded-full shrink-0',
                ]"
            />
        </template>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    type: {
        type: String,
        default: 'text',
        validator: (v) => ['text', 'card', 'table-row', 'avatar'].includes(v),
    },
    lines: {
        type: Number,
        default: 3,
        validator: (v) => v >= 1,
    },
    size: {
        type: String,
        default: 'md',
        validator: (v) => ['sm', 'md', 'lg'].includes(v),
    },
});

const barClass = computed(() => {
    const heights = { sm: 'h-2', md: 'h-3', lg: 'h-4' };
    return `bg-muted rounded ${heights[props.size]} animate-pulse motion-reduce:animate-none`;
});

const sizeMap = {
    sm: { container: 'w-8 h-8' },
    md: { container: 'w-10 h-10' },
    lg: { container: 'w-14 h-14' },
};

const wrapperClass = computed(() => {
    if (props.type === 'text') return 'space-y-2 w-full';
    if (props.type === 'card') return 'rounded-xl border border-border bg-card p-4 w-full';
    if (props.type === 'table-row') return 'w-full';
    if (props.type === 'avatar') return 'inline-flex';
    return '';
});
</script>
