<template>
    <Transition
        :mode="mode"
        :enter-active-class="enterActive"
        :enter-from-class="enterFrom"
        :enter-to-class="enterTo"
        :leave-active-class="leaveActive"
        :leave-from-class="leaveFrom"
        :leave-to-class="leaveTo"
        v-bind="$attrs"
    >
        <slot />
    </Transition>
</template>

<script setup>
import { computed } from 'vue';

// Tailwind v4 JIT cannot see dynamic class strings (e.g. `duration-${n}`),
// so keep a literal map for every supported duration value.
const DURATION_CLASS = {
    150: 'duration-150',
    200: 'duration-200',
    300: 'duration-300',
    500: 'duration-500',
};

const props = defineProps({
    variant: {
        type: String,
        default: 'fade',
        validator: (v) => ['fade', 'slide-up', 'slide-down', 'slide-left', 'scale'].includes(v),
    },
    mode: {
        type: String,
        default: 'out-in',
    },
    duration: {
        type: Number,
        default: 300,
        validator: (v) => v === 150 || v === 200 || v === 300 || v === 500,
    },
});

const durationClass = computed(() => DURATION_CLASS[props.duration] ?? DURATION_CLASS[300]);

const base = computed(
    () =>
        `transition-all ${durationClass.value} ease-out motion-reduce:transition-none motion-reduce:duration-0`,
);

const enterActive = computed(() => base.value);
const leaveActive = computed(() => base.value);

const enterFrom = computed(() => {
    switch (props.variant) {
        case 'slide-up':   return 'opacity-0 translate-y-3';
        case 'slide-down': return 'opacity-0 -translate-y-3';
        case 'slide-left': return 'opacity-0 translate-x-12';
        case 'scale':      return 'opacity-0 scale-95';
        case 'fade':
        default:           return 'opacity-0';
    }
});

const enterTo = computed(() => {
    switch (props.variant) {
        case 'slide-up':   return 'opacity-100 translate-y-0';
        case 'slide-down': return 'opacity-100 translate-y-0';
        case 'slide-left': return 'opacity-100 translate-x-0';
        case 'scale':      return 'opacity-100 scale-100';
        case 'fade':
        default:           return 'opacity-100';
    }
});

const leaveFrom = computed(() => {
    switch (props.variant) {
        case 'slide-up':   return 'opacity-100 translate-y-0';
        case 'slide-down': return 'opacity-100 translate-y-0';
        case 'slide-left': return 'opacity-100 translate-x-0';
        case 'scale':      return 'opacity-100 scale-100';
        case 'fade':
        default:           return 'opacity-100';
    }
});

const leaveTo = computed(() => {
    switch (props.variant) {
        case 'slide-up':   return 'opacity-0 -translate-y-3';
        case 'slide-down': return 'opacity-0 translate-y-3';
        case 'slide-left': return 'opacity-0 translate-x-12';
        case 'scale':      return 'opacity-0 scale-95';
        case 'fade':
        default:           return 'opacity-0';
    }
});
</script>
