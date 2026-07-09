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
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import SkeletonChart from '@/components/charts/SkeletonChart.vue';

const props = defineProps({
  labels: { type: Array, default: () => [] },
  datasets: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  height: { type: Number, default: 250 },
  emptyTitle: { type: String, default: 'No chart data' },
  emptyDescription: { type: String, default: 'There is no data available for this chart yet.' },
  horizontal: { type: Boolean, default: false },
});

const canvasRef = ref(null);
let chartInstance = null;

const hasData = computed(() => props.labels.length > 0 && props.datasets.some(d => d.data.length > 0));

function buildConfig() {
  const colors = ['#1B5E20', '#FFC72C', '#2563eb', '#059669', '#d97706', '#dc2626', '#8b5cf6', '#ec4899'];
  return {
    type: 'bar',
    data: {
      labels: props.labels,
      datasets: props.datasets.map((d, i) => ({
        ...d,
        backgroundColor: d.backgroundColor || (i === 0 ? '#1B5E20' : colors[i % colors.length]),
        borderColor: d.borderColor || '#1B5E20',
        borderWidth: d.borderWidth || 0,
        borderRadius: d.borderRadius || 4,
        maxBarThickness: d.maxBarThickness || 40,
      })),
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      indexAxis: props.horizontal ? 'y' : 'x',
      plugins: {
        legend: {
          display: props.datasets.length > 1,
          position: 'bottom',
          labels: { usePointStyle: true, padding: 16 },
        },
        tooltip: {
          backgroundColor: '#0f172a',
          titleColor: '#f8fafc',
          bodyColor: '#cbd5e1',
          cornerRadius: 8,
          padding: 12,
        },
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: { color: '#6b7280', font: { size: 11 } },
        },
        y: {
          beginAtZero: true,
          grid: { color: '#f1f5f9' },
          ticks: { color: '#6b7280', font: { size: 11 } },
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
  chartInstance.update('none');
}

watch(() => [props.labels, props.datasets, props.loading], () => {
  nextTick(updateChart);
});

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
      console.warn('Failed to destroy chart:', e);
    }
  }, 0);
});
</script>
