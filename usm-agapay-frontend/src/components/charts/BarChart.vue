<template>
  <div class="relative" :style="{ height: height + 'px' }">
    <SkeletonChart v-if="loading" :height="height" />
    <EmptyState
      v-else-if="!hasData"
      :title="emptyTitle"
      :description="emptyDescription"
      variant="editorial"
    />
    <div v-else ref="chartRef" class="w-full h-full"></div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import SkeletonChart from '@/components/charts/SkeletonChart.vue';
import ApexCharts from 'apexcharts';

const props = defineProps({
  labels: { type: Array, default: () => [] },
  datasets: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  height: { type: Number, default: 250 },
  emptyTitle: { type: String, default: 'No chart data' },
  emptyDescription: { type: String, default: 'There is no data available for this chart yet.' },
  horizontal: { type: Boolean, default: false },
  rotateLabels: { type: Boolean, default: false },
});

const chartRef = ref(null);
let chartInstance = null;
let chartEl = null;

const hasData = computed(() => props.labels.length > 0 && props.datasets.some(d => d.data.length > 0));

const palette = ['#1B5E20', '#FFC72C', '#2563eb', '#059669', '#d97706', '#dc2626', '#8b5cf6', '#ec4899'];

function buildSeries() {
  return props.datasets.map((d, i) => ({
    name: d.label,
    data: d.data,
    color: d.backgroundColor && Array.isArray(d.backgroundColor)
      ? d.backgroundColor[0]
      : (typeof d.backgroundColor === 'string' ? d.backgroundColor : palette[i % palette.length]),
  }));
}

function buildOptions() {
  const multi = props.datasets.length > 1;
  const colors = props.datasets.map((d, i) =>
    d.borderColor || (d.backgroundColor && Array.isArray(d.backgroundColor) ? d.backgroundColor[0] : palette[i % palette.length]),
  );
  const distributed = !multi;
  const distributedColors = distributed
    ? Array.from({ length: props.labels.length }, (_, i) => {
        const d = props.datasets[0];
        return d.borderColor
          ? (Array.isArray(d.borderColor) ? d.borderColor[i % d.borderColor.length] : d.borderColor)
          : d.backgroundColor && Array.isArray(d.backgroundColor)
            ? d.backgroundColor[i % d.backgroundColor.length]
            : palette[i % palette.length];
      })
    : colors;
  return {
    chart: {
      type: 'bar',
      stacked: false,
      toolbar: { show: false },
      fontFamily: 'inherit',
    },
    plotOptions: {
      bar: {
        horizontal: props.horizontal,
        columnWidth: '55%',
        barHeight: '55%',
        borderRadius: 4,
        distributed,
      },
    },
    dataLabels: { enabled: false },
    stroke: {
      width: multi ? 2 : 0,
      colors: ['transparent'],
    },
    colors: distributed ? distributedColors : colors,
    grid: {
      borderColor: '#f1f5f9',
      strokeDashArray: 3,
    },
    xaxis: {
      categories: props.labels,
      labels: {
        style: { colors: '#6b7280', fontSize: '11px' },
        rotate: props.rotateLabels ? -45 : 0,
        rotateAlways: props.rotateLabels,
        maxHeight: props.rotateLabels ? 55 : undefined,
      },
      axisBorder: { show: false },
      axisTicks: { show: false },
    },
    yaxis: {
      labels: { style: { colors: '#6b7280', fontSize: '11px' } },
    },
    legend: {
      show: multi,
      position: 'bottom',
      horizontalAlign: 'center',
      markers: { size: 4 },
      itemMargin: { horizontal: 10 },
      labels: { colors: '#6b7280' },
    },
    tooltip: {
      theme: 'dark',
      style: { fontSize: '12px' },
    },
  };
}

function createChart() {
  if (!chartRef.value) return;
  chartEl = chartRef.value;
  const options = buildOptions();
  options.chart.height = props.height;
  options.chart.width = '100%';
  chartInstance = new ApexCharts(chartRef.value, {
    series: buildSeries(),
    ...options,
  });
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
  }
  chartEl = null;
}

function updateChart() {
  if (!chartRef.value) return;
  if (!chartInstance || chartEl !== chartRef.value) {
    destroyChart();
    createChart();
    return;
  }
  const options = buildOptions();
  chartInstance.updateOptions(options, false, true);
  chartInstance.updateSeries(buildSeries());
}

watch(() => [props.labels, props.datasets, props.loading, props.height, props.horizontal, props.rotateLabels], () => {
  nextTick(updateChart);
});

onMounted(() => {
  nextTick(createChart);
});

onUnmounted(() => {
  destroyChart();
});
</script>
