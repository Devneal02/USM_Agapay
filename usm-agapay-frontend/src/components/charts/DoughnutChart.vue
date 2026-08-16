<template>
  <div class="relative" :style="{ minHeight: height + 'px' }">
    <SkeletonChart v-if="loading" :height="height" />
    <EmptyState
      v-else-if="!hasData"
      :title="emptyTitle"
      :description="emptyDescription"
      variant="editorial"
    />
    <div v-else ref="chartEl" class="w-full"></div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import ApexCharts from 'apexcharts';
import 'apexcharts/dist/apexcharts.css';
import EmptyState from '@/components/EmptyState.vue';
import SkeletonChart from '@/components/charts/SkeletonChart.vue';

const props = defineProps({
  labels: { type: Array, default: () => [] },
  datasets: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  height: { type: Number, default: 250 },
  emptyTitle: { type: String, default: 'No distribution data' },
  emptyDescription: {
    type: String,
    default: 'There is no distribution data available yet.',
  },
  legendMaxHeight: { type: Number, default: 130 },
});

const chartEl = ref(null);
let chartInstance = null;

const defaultColors = [
  '#1B5E20',
  '#FFC72C',
  '#2563eb',
  '#059669',
  '#d97706',
  '#dc2626',
  '#8b5cf6',
  '#ec4899',
  '#14b8a6',
  '#f97316',
  '#6366f1',
  '#84cc16',
];

function toNumbers(list) {
  return (list || []).map((v) => {
    const n = Number(v);
    return Number.isFinite(n) ? n : 0;
  });
}

const hasData = computed(() => {
  const dataset = props.datasets[0] || {};
  return props.labels.length > 0 && toNumbers(dataset.data).some((v) => v > 0);
});

function buildOptions() {
  const dataset = props.datasets[0] || {};
  const series = toNumbers(dataset.data);
  const palette = dataset.backgroundColor || defaultColors;

  return {
    chart: {
      type: 'donut',
      height: props.height,
      width: '100%',
      parentHeightOffset: 0,
      animations: { enabled: false },
      fontFamily: 'inherit',
      foreColor: '#6b7280',
    },
    series,
    labels: props.labels,
    colors: palette,
    dataLabels: { enabled: false },
    legend: {
      position: 'bottom',
      horizontalAlign: 'center',
      fontSize: '11px',
      maxHeight: props.legendMaxHeight,
      markers: { size: 5, strokeWidth: 0 },
    },
    plotOptions: {
      pie: {
        donut: {
          size: '80%',
        },
      },
    },
    stroke: {
      show: true,
      colors: ['#fff'],
      width: 3,
      lineCap: 'round',
    },
    tooltip: { theme: 'dark' },
  };
}

function createChart() {
  if (!chartEl.value) return;
  chartInstance = new ApexCharts(chartEl.value, buildOptions());
  chartInstance.render();
}

function destroyChart() {
  try {
    if (chartInstance) {
      chartInstance.destroy();
      chartInstance = null;
    }
  } catch (e) {
    console.warn('Failed to destroy chart:', e);
    chartInstance = null;
  }
}

function updateChart() {
  if (!chartEl.value) {
    destroyChart();
    return;
  }
  if (!chartInstance) {
    createChart();
    return;
  }
  const options = buildOptions();
  chartInstance.updateOptions(
    {
      series: options.series,
      labels: options.labels,
      colors: options.colors,
      legend: options.legend,
      plotOptions: options.plotOptions,
      stroke: options.stroke,
      tooltip: options.tooltip,
      chart: options.chart,
    },
    true,
    false
  );
}

watch(
  () => [props.labels, props.datasets, props.loading],
  () => {
    nextTick(updateChart);
  }
);

onMounted(() => {
  nextTick(createChart);
});

onUnmounted(destroyChart);
</script>