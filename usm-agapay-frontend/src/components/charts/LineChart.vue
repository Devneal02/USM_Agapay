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
  integerValues: { type: Boolean, default: false },
  emptyTitle: { type: String, default: 'No trend data' },
  emptyDescription: { type: String, default: 'There is no trend data available for this chart yet.' },
});

const chartEl = ref(null);
let chartInstance = null;

function toNumbers(list) {
  return (list || []).map((v) => {
    const n = Number(v);
    return Number.isFinite(n) ? n : 0;
  });
}

const hasData = computed(() =>
  props.labels.length > 0 &&
  props.datasets.some((d) => (d.data || []).some((v) => Number(v) > 0))
);

function buildOptions() {
  return {
    chart: {
      type: 'line',
      height: props.height,
      width: '100%',
      parentHeightOffset: 0,
      toolbar: { show: false },
      zoom: { enabled: false },
      animations: { enabled: false },
      fontFamily: 'inherit',
      foreColor: '#6b7280',
    },
    series: props.datasets.map((d) => ({
      name: d.label || '',
      data: toNumbers(d.data),
    })),
    colors: props.datasets.map((d) => d.borderColor || '#1B5E20'),
    stroke: {
      curve: 'smooth',
      width: 2,
    },
    fill: {
      type: 'gradient',
      gradient: {
        shadeIntensity: 0,
        opacityFrom: 0.25,
        opacityTo: 0.05,
      },
    },
    markers: {
      size: 3,
      strokeWidth: 0,
    },
    dataLabels: { enabled: false },
    legend: {
      show: props.datasets.length > 1,
      position: 'bottom',
      horizontalAlign: 'center',
      markers: { size: 5, strokeWidth: 0 },
    },
    grid: {
      borderColor: '#f1f5f9',
      padding: { left: 5, right: 5 },
    },
    xaxis: {
      categories: props.labels,
      axisBorder: { show: false },
      axisTicks: { show: false },
      labels: { style: { fontSize: '11px' } },
    },
    yaxis: {
      ...(props.integerValues ? { min: 0, decimalsInFloat: 0 } : {}),
      labels: { style: { fontSize: '11px' } },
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
      colors: options.colors,
      xaxis: options.xaxis,
      yaxis: options.yaxis,
      legend: options.legend,
      stroke: options.stroke,
      fill: options.fill,
      markers: options.markers,
      grid: options.grid,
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
