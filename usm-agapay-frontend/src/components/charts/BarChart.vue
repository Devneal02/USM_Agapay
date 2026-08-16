<template>
  <div class="relative" :style="{ minHeight: height + 'px' }">
    <SkeletonChart v-if="loading" :height="height" />
    <EmptyState
      v-else-if="!hasData"
      :title="emptyTitle"
      :description="emptyDescription"
      variant="editorial"
    />
    <div v-else class="overflow-x-auto w-full">
      <div ref="chartEl" class="w-full" :style="chartStyle"></div>
    </div>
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
  columnWidth: { type: String, default: '55%' },
  emptyTitle: { type: String, default: 'No chart data' },
  emptyDescription: { type: String, default: 'There is no data available for this chart yet.' },
});

const chartEl = ref(null);
let chartInstance = null;

// Minimum horizontal space per bar (px). When there are many bars/categories
// the chart widens beyond its panel and the wrapper scrolls horizontally so
// every rotated label stays fully visible.
const perBarWidth = 90;
const chartStyle = computed(() => ({
  minWidth: `${Math.max(props.labels.length, 1) * perBarWidth}px`,
}));

const fallbackColors = ['#1B5E20', '#FFC72C', '#2563eb', '#059669', '#d97706', '#dc2626', '#8b5cf6', '#ec4899'];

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
      type: 'bar',
      height: props.height,
      width: '100%',
      parentHeightOffset: 0,
      toolbar: { show: false },
      animations: { enabled: false },
      fontFamily: 'inherit',
      foreColor: '#6b7280',
    },
    series: props.datasets.map((d) => ({
      name: d.label || '',
      data: toNumbers(d.data),
    })),
    colors: props.datasets.map((d, i) => d.backgroundColor || (i === 0 ? '#1B5E20' : fallbackColors[i % fallbackColors.length])),
    dataLabels: { enabled: false },
    plotOptions: {
      bar: {
        horizontal: false,
        columnWidth: props.columnWidth,
        borderRadius: 4,
        borderRadiusApplication: 'end',
      },
    },
    grid: {
      borderColor: '#f1f5f9',
      padding: { left: 5, right: 5 },
    },
    legend: {
      show: props.datasets.length > 1,
      position: 'bottom',
      horizontalAlign: 'center',
      markers: { size: 5, strokeWidth: 0 },
    },
    xaxis: {
      categories: props.labels,
      axisBorder: { show: false },
      axisTicks: { show: false },
      labels: {
        rotate: -45,
        rotateAlways: true,
        hideOverlappingLabels: false,
        style: { fontSize: '11px' },
      },
    },
    yaxis: {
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
      legend: options.legend,
      plotOptions: options.plotOptions,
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