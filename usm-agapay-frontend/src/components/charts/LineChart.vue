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
  area: { type: Boolean, default: true },
  emptyTitle: { type: String, default: 'No trend data' },
  emptyDescription: { type: String, default: 'There is no trend data available for this chart yet.' },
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
    color: d.borderColor || (d.backgroundColor && Array.isArray(d.backgroundColor) ? d.backgroundColor[0] : palette[i % palette.length]),
    ...(props.area
      ? {
          fill: {
            type: 'gradient',
            gradient: {
              shade: 'light',
              type: 'vertical',
              opacityFrom: 0.3,
              opacityTo: 0.05,
              stops: [0, 100],
            },
          },
        }
      : {}),
  }));
}

function buildOptions() {
  const multi = props.datasets.length > 1;
  const colors = props.datasets.map((d, i) =>
    d.borderColor || (d.backgroundColor && Array.isArray(d.backgroundColor) ? d.backgroundColor[0] : palette[i % palette.length]),
  );
  return {
    chart: {
      type: props.area ? 'area' : 'line',
      toolbar: { show: false },
      fontFamily: 'inherit',
      zoom: { enabled: false },
    },
    dataLabels: { enabled: false },
    stroke: {
      curve: 'smooth',
      width: 2,
    },
    colors,
    markers: {
      size: 3,
      strokeWidth: 0,
    },
    fill: {
      type: 'gradient',
      gradient: {
        shadeIntensity: 1,
        opacityFrom: 0.25,
        opacityTo: 0.05,
      },
    },
    grid: {
      borderColor: '#f1f5f9',
      strokeDashArray: 3,
    },
    xaxis: {
      categories: props.labels,
      labels: { style: { colors: '#6b7280', fontSize: '11px' } },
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

watch(() => [props.labels, props.datasets, props.loading, props.height], () => {
  nextTick(updateChart);
});

onMounted(() => {
  nextTick(createChart);
});

onUnmounted(() => {
  destroyChart();
});
</script>
