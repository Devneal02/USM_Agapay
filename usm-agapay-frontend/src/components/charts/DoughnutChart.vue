<template>
  <div class="relative" :style="{ minHeight: height + 'px' }">
    <SkeletonChart v-if="loading" :height="height" />
    <EmptyState
      v-else-if="!hasData"
      :title="emptyTitle"
      :description="emptyDescription"
      variant="editorial"
    />
    <canvas v-else ref="canvasRef" :height="height"></canvas>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from "vue";
import EmptyState from "@/components/EmptyState.vue";
import SkeletonChart from "@/components/charts/SkeletonChart.vue";

const props = defineProps({
  labels: { type: Array, default: () => [] },
  datasets: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  height: { type: Number, default: 250 },
  emptyTitle: { type: String, default: "No distribution data" },
  emptyDescription: {
    type: String,
    default: "There is no distribution data available yet.",
  },
});

const canvasRef = ref(null);
let chartInstance = null;

const hasData = computed(
  () =>
    props.labels.length > 0 && props.datasets.some((d) => d.data.length > 0),
);

const defaultColors = [
  "#1B5E20",
  "#FFC72C",
  "#2563eb",
  "#059669",
  "#d97706",
  "#dc2626",
  "#8b5cf6",
  "#ec4899",
  "#14b8a6",
  "#f97316",
  "#6366f1",
  "#84cc16",
];

function buildConfig() {
  return {
    type: "doughnut",
    data: {
      labels: props.labels,
      datasets: props.datasets.map((d) => ({
        ...d,
        backgroundColor: d.backgroundColor || defaultColors,
        borderColor: d.borderColor || "#ffffff",
        borderWidth: d.borderWidth || 2,
        hoverOffset: d.hoverOffset || 8,
      })),
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: "65%",
      plugins: {
        legend: {
          position: "bottom",
          labels: { usePointStyle: true, padding: 16, font: { size: 11 } },
        },
        tooltip: {
          backgroundColor: "#0f172a",
          titleColor: "#f8fafc",
          bodyColor: "#cbd5e1",
          cornerRadius: 8,
          padding: 12,
          callbacks: {
            label: (ctx) => {
              const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
              const pct =
                total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
              return ` ${ctx.label}: ${ctx.parsed} (${pct}%)`;
            },
          },
        },
      },
    },
  };
}

function createChart() {
  if (!canvasRef.value) return;
  chartInstance = new window.Chart(canvasRef.value, buildConfig());
}

function updateChart() {
  if (!chartInstance || !canvasRef.value) {
    if (canvasRef.value) createChart();
    return;
  }
  if (chartInstance.canvas !== canvasRef.value) {
    chartInstance.destroy();
    chartInstance = null;
    createChart();
    return;
  }
  const config = buildConfig();
  chartInstance.data = config.data;
  chartInstance.options = config.options;
  chartInstance.update("none");
}

watch(
  () => [props.labels, props.datasets, props.loading],
  () => {
    nextTick(updateChart);
  },
);

onMounted(() => {
  nextTick(createChart);
});

onUnmounted(() => {
  const instance = chartInstance;
  chartInstance = null;
  setTimeout(() => {
    try {
      if (instance) instance.destroy();
    } catch (e) {
      console.warn("Failed to destroy chart:", e);
    }
  }, 0);
});
</script>
