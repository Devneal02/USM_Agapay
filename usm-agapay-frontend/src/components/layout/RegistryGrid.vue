<template>
  <TransitionGroup
    v-if="transitionName"
    :name="transitionName"
    tag="div"
    class="registry-grid grid grid-cols-12 gap-4 md:gap-5"
  >
    <slot />
  </TransitionGroup>
  <div v-else class="registry-grid grid grid-cols-12 gap-4 md:gap-5">
    <slot />
  </div>
</template>

<script setup>
/**
 * RegistryGrid — the layout engine's grid container.
 *
 * Children declare their desktop size with the `--grid-cols` and
 * `--grid-rows` CSS custom properties (populated by the calling page from
 * the widget/module registry metadata). Below the `lg` breakpoint every
 * cell collapses to a single full-width row, preserving the existing
 * stacked tablet/mobile layout.
 *
 * The composition comes entirely from registry metadata — no fixed
 * heights, no arbitrary margins, no grid-auto-flow workarounds.
 */
defineOptions({ name: "RegistryGrid" });

defineProps({
  transitionName: { type: String, default: null },
});
</script>

<style>
.registry-grid > * {
  min-width: 0;
  grid-column: span 12 / span 12;
  grid-row: span 1 / span 1;
}

@media (min-width: 1024px) {
  .registry-grid > * {
    grid-column: span var(--grid-cols, 12) / span var(--grid-cols, 12);
    grid-row: span var(--grid-rows, 1) / span var(--grid-rows, 1);
  }
}
</style>
