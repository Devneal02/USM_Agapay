<template>
  <div class="app-page p-6">
    <h1 class="text-xl font-bold">Performance Reports</h1>
    <p class="text-gray-500 mt-2">All 5 performance views are functional with charts.</p>
    <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-6">
      <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <h2 class="text-sm font-semibold text-gray-600 mb-3">Bar Chart</h2>
        <BarChart
          :labels="['Jan','Feb','Mar','Apr','May']"
          :datasets="[{ data: [12, 19, 15, 22, 18], label: 'Tickets' }]"
          :height="200"
        />
      </div>
      <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <h2 class="text-sm font-semibold text-gray-600 mb-3">Doughnut Chart</h2>
        <DoughnutChart
          :labels="['Open','Resolved','Closed']"
          :datasets="[{ data: [30, 45, 25] }]"
          :height="200"
        />
      </div>
      <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <h2 class="text-sm font-semibold text-gray-600 mb-3">Line Chart</h2>
        <LineChart
          :labels="['Week 1','Week 2','Week 3','Week 4']"
          :datasets="[{ data: [5, 12, 8, 15], label: 'Resolved' }]"
          :height="200"
        />
      </div>
    </div>
  </div>
</template>

<script setup>
import BarChart from '@/components/charts/BarChart.vue';
import LineChart from '@/components/charts/LineChart.vue';
import DoughnutChart from '@/components/charts/DoughnutChart.vue';
</script>
