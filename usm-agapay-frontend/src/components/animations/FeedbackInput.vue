<template>
    <div class="form-field">
        <label
            v-if="label"
            :for="inputId"
            class="form-label"
        >
            {{ label }}
            <span v-if="required" class="text-destructive">*</span>
        </label>

        <div
            :class="[
                'relative rounded-lg',
                animationClass,
            ]"
        >
            <slot :state="state" :input-id="inputId" />
        </div>

        <Transition
            enter-active-class="transition-all duration-200 ease-out motion-reduce:transition-none motion-reduce:duration-0"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-150 ease-in motion-reduce:transition-none motion-reduce:duration-0"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0 -translate-y-1"
        >
            <p
                v-if="state === 'error' && error"
                :id="`${inputId}-error`"
                class="form-error"
                role="alert"
            >
                {{ error }}
            </p>
            <p
                v-else-if="state === 'success' && success"
                :id="`${inputId}-success`"
                class="form-help text-emerald-600 dark:text-emerald-400"
            >
                {{ success }}
            </p>
            <p
                v-else-if="hint"
                :id="`${inputId}-hint`"
                class="form-help"
            >
                {{ hint }}
            </p>
        </Transition>
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    modelValue: { type: [String, Number, null], default: null },
    state: {
        type: String,
        default: 'idle',
        validator: (v) => ['idle', 'error', 'success'].includes(v),
    },
    label: { type: String, default: '' },
    error: { type: String, default: '' },
    success: { type: String, default: '' },
    hint: { type: String, default: '' },
    required: { type: Boolean, default: false },
    inputId: {
        type: String,
        default: () => `feedback-input-${Math.random().toString(36).slice(2, 9)}`,
    },
});

defineEmits(['update:modelValue']);

const shaking = ref(false);
const pulsing = ref(false);
let shakeTimer = null;
let pulseTimer = null;

const triggerShake = () => {
    shaking.value = false;
    if (shakeTimer) clearTimeout(shakeTimer);
    requestAnimationFrame(() => {
        shaking.value = true;
        shakeTimer = setTimeout(() => {
            shaking.value = false;
        }, 450);
    });
};

const triggerPulse = () => {
    pulsing.value = false;
    if (pulseTimer) clearTimeout(pulseTimer);
    requestAnimationFrame(() => {
        pulsing.value = true;
        pulseTimer = setTimeout(() => {
            pulsing.value = false;
        }, 700);
    });
};

watch(
    () => props.state,
    (next) => {
        if (next === 'error') triggerShake();
        else if (next === 'success') triggerPulse();
    },
);

const animationClass = computed(() => {
    if (shaking.value) return 'animate-shake motion-reduce:animate-none';
    if (pulsing.value) return 'animate-pulse motion-reduce:animate-none';
    return '';
});
</script>
