<template>
    <Transition name="loading-overlay">
        <div
            v-if="ui.isLoadingVisible"
            class="loading-overlay"
            role="status"
            aria-live="polite"
            aria-label="Loading"
        >
            <div class="loading-card">
                <div class="loading-spinner" aria-hidden="true">
                    <span class="loading-pulse" />
                    <span class="loading-ring" />
                    <span class="loading-core" />
                </div>
                <div class="loading-copy">
                    <p class="loading-title">Loading</p>
                    <p class="loading-sub">Please wait a moment</p>
                </div>
            </div>
        </div>
    </Transition>
</template>

<script setup>
import { useUiStore } from '@/stores/ui';

const ui = useUiStore();
</script>

<style scoped>
.loading-overlay {
    position: fixed;
    inset: 0;
    z-index: 110; /* above ToastContainer (z-100) */
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgb(15 23 42 / 0.45);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    pointer-events: none; /* non-blocking — per spec */
}

.loading-card {
    pointer-events: none;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
    padding: 1.75rem 2rem;
    background: var(--color-card);
    border: 1px solid var(--color-border);
    border-radius: 0.875rem;
    box-shadow: 0 20px 45px -15px rgb(15 23 42 / 0.35), 0 4px 12px -4px rgb(15 23 42 / 0.2);
    min-width: 12rem;
}

.loading-spinner {
    position: relative;
    width: 3.25rem;
    height: 3.25rem;
    display: flex;
    align-items: center;
    justify-content: center;
}

.loading-pulse {
    position: absolute;
    inset: 0;
    border-radius: 9999px;
    background: var(--color-primary);
    opacity: 0.18;
    animation: loading-ping 1.6s cubic-bezier(0, 0, 0.2, 1) infinite;
}

.loading-ring {
    position: absolute;
    inset: 0;
    border-radius: 9999px;
    border: 2.5px solid transparent;
    border-top-color: var(--color-primary);
    border-right-color: var(--color-primary-300);
    animation: loading-spin 0.9s linear infinite;
}

.loading-core {
    width: 0.5rem;
    height: 0.5rem;
    border-radius: 9999px;
    background: var(--color-primary);
    animation: loading-breathe 1.6s ease-in-out infinite;
}

.loading-copy {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.125rem;
    text-align: center;
}

.loading-title {
    margin: 0;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-foreground);
}

.loading-sub {
    margin: 0;
    font-size: 0.75rem;
    color: var(--color-muted-foreground);
}

@keyframes loading-ping {
    0%   { transform: scale(0.6); opacity: 0.55; }
    80%, 100% { transform: scale(1.6); opacity: 0; }
}

@keyframes loading-spin {
    to { transform: rotate(360deg); }
}

@keyframes loading-breathe {
    0%, 100% { transform: scale(0.85); opacity: 0.7; }
    50%      { transform: scale(1.15); opacity: 1;   }
}

.loading-overlay-enter-active,
.loading-overlay-leave-active {
    transition: opacity 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

.loading-overlay-enter-active .loading-card,
.loading-overlay-leave-active .loading-card {
    transition: transform 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275), opacity 0.2s ease-out;
}

.loading-overlay-enter-from,
.loading-overlay-leave-to {
    opacity: 0;
}

.loading-overlay-enter-from .loading-card,
.loading-overlay-leave-to .loading-card {
    transform: translateY(8px) scale(0.94);
    opacity: 0;
}
</style>
