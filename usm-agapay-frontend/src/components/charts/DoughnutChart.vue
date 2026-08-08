<template>
  <div class="relative" :style="{ minHeight: height + 'px' }">
    <SkeletonChart v-if="loading" :height="height" />
    <EmptyState
      v-else-if="!hasData"
      :title="emptyTitle"
      :description="emptyDescription"
      variant="editorial"
    />
    <template v-else>
      <div :style="{ height: chartHeight + 'px' }">
        <div ref="chartRef" class="w-full h-full"></div>
      </div>
      <div
        v-if="legendItems.length"
        class="mt-3 max-h-36 overflow-y-auto overflow-x-hidden pr-1.5"
        role="list"
      >
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-1.5 gap-x-4">
          <button
            v-for="(item, index) in legendItems"
            :key="index"
            type="button"
            role="listitem"
            @click="toggleSlice(index)"
            class="group flex items-center gap-2 text-left text-xs text-muted-foreground hover:text-foreground transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded-sm cursor-pointer min-w-0"
          >
            <span
              class="w-2.5 h-2.5 rounded-full shrink-0 transition-opacity"
              :style="{ backgroundColor: item.color, opacity: item.hidden ? 0.3 : 1 }"
            ></span>
            <span class="truncate" :class="item.hidden ? 'line-through opacity-50' : ''">
              {{ item.label }}
            </span>
          </button>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from "vue";
import EmptyState from "@/components/EmptyState.vue";
import SkeletonChart from "@/components/charts/SkeletonChart.vue";
import ApexCharts from "apexcharts";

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

const chartRef = ref(null);
let chartInstance = null;
let chartEl = null;
const hiddenIndices = new Set();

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

const hasData = computed(
  () =>
    props.labels.length > 0 && props.datasets.some((d) => d.data.length > 0),
);

const chartHeight = computed(() => props.height);

const legendItems = computed(() => {
  const dataset = props.datasets[0];
  if (!dataset) return [];
  const colors =
    Array.isArray(dataset.backgroundColor) && dataset.backgroundColor.length
      ? dataset.backgroundColor
      : typeof dataset.backgroundColor === "string"
        ? props.labels.map(() => dataset.backgroundColor)
        : defaultColors;
  return props.labels.map((label, i) => ({
    label,
    color: colors[i % colors.length],
    hidden: hiddenIndices.has(i),
  }));
});

function visibleData() {
  const dataset = props.datasets[0];
  if (!dataset) return [];
  return dataset.data.map((value, i) => (hiddenIndices.has(i) ? 0 : value));
}

function buildOptions() {
  return {
    chart: {
      type: "donut",
      height: props.height,
      width: "100%",
      toolbar: { show: false },
      fontFamily: "inherit",
    },
    series: visibleData(),
    labels: props.labels,
    colors:
      Array.isArray(props.datasets[0]?.backgroundColor) &&
      props.datasets[0].backgroundColor.length
        ? props.datasets[0].backgroundColor
        : defaultColors,
    legend: { show: false },
    dataLabels: { enabled: false },
    plotOptions: {
      pie: {
        donut: {
          size: "65%",
        },
        borderRadius: 4,
      },
    },
    stroke: {
      width: 2,
      colors: ["#ffffff"],
    },
    tooltip: {
      theme: "dark",
      style: { fontSize: "12px" },
      y: {
        formatter: (value) => `${value} tickets`,
      },
    },
  };
}

function createChart() {
  if (!chartRef.value) return;
  chartEl = chartRef.value;
  chartInstance = new ApexCharts(chartRef.value, buildOptions());
  chartInstance.render();
}

function destroyChart() {
  const instance = chartInstance;
  chartInstance = null;
  chartEl = null;
  setTimeout(() => {
    try {
      if (instance) instance.destroy();
    } catch (e) {
      console.warn("Failed to destroy chart:", e);
    }
  }, 0);
}

function updateChart() {
  if (!chartRef.value) return;
  if (!chartInstance || chartEl !== chartRef.value) {
    destroyChart();
    createChart();
    return;
  }
  chartInstance.updateOptions(buildOptions(), false, true);
}

function toggleSlice(index) {
  if (hiddenIndices.has(index)) {
    hiddenIndices.delete(index);
  } else {
    hiddenIndices.add(index);
  }
  if (chartInstance) {
    chartInstance.updateSeries(visibleData());
  }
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
  destroyChart();
});
</script>
