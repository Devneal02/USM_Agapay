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
  emptyTitle: { type: String, default: 'No trend data' },
  emptyDescription: { type: String, default: 'There is no trend data available for this chart yet.' },
});

const chartEl = ref(null);
let chartInstance = null;

// Reserve horizontal space per monthly point so multi-year charts expand and
// the wrapper scrolls instead of compressing the labels together.
const perPointWidth = 64;
const chartStyle = computed(() => ({
  minWidth: `${Math.max(props.labels.length, 1) * perPointWidth}px`,
}));

function toNumbers(list) {
  return (list || []).map((v) => {
    const n = Number(v);
    return Number.isFinite(n) ? n : 0;
  });
}

// Lighten a hex color toward white so trend lines read as a softer,
// complementary companion to the full-strength scatter dots.
function lighten(hex, amount = 0.55) {
  const h = String(hex || '#1B5E20').replace('#', '');
  const full = h.length === 3 ? h.split('').map((c) => c + c).join('') : h;
  const num = parseInt(full, 16);
  const r = Math.min(255, ((num >> 16) & 0xff) + Math.round(255 * amount));
  const g = Math.min(255, ((num >> 8) & 0xff) + Math.round(255 * amount));
  const b = Math.min(255, (num & 0xff) + Math.round(255 * amount));
  return `#${((1 << 24) | (r << 16) | (g << 8) | b).toString(16).slice(1)}`;
}

const hasData = computed(() =>
  props.labels.length > 0 &&
  props.datasets.some((d) => (d.data || []).some((v) => Number(v) > 0))
);

function buildOptions() {
  const series = props.datasets.flatMap((d) => {
    const color = d.borderColor || '#1B5E20';
    const name = d.label || 'Trend';
    const data = toNumbers(d.data);
    return [
      {
        name,
        type: 'line',
        data,
        color: lighten(color),
        markers: { size: 0, strokeWidth: 0 },
      },
      {
        name,
        type: 'scatter',
        data,
        color,
        markers: {
          size: 8,
          strokeWidth: 3,
          strokeColors: ['#fff'],
          colors: [color],
          shape: 'circle',
        },
      },
    ];
  });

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
    series,
    stroke: {
      curve: 'smooth',
      width: 2,
      lineCap: 'round',
    },
    fill: { opacity: 1 },
    dataLabels: { enabled: false },
    legend: { show: false },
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
      xaxis: options.xaxis,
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