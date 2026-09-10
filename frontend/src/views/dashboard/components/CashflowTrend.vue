<template>
  <div class="chart-wrapper">
    <div class="chart-container">
      <canvas ref="chartCanvas"></canvas>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch, onMounted, onUnmounted, nextTick } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps<{
  data: {
    labels: string[];
    profit: number[];
    loss: number[];
  };
}>();

const chartCanvas = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;

function createChart() {
  if (!chartCanvas.value) {
    return;
  }

  const ctx = chartCanvas.value.getContext('2d');
  if (!ctx) {
    return;
  }

  chartInstance = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: props.data.labels,
      datasets: [
        {
          label: 'Profit',
          data: props.data.profit,
          backgroundColor: '#059669',
          borderRadius: 3,
          maxBarThickness: 24,
        },
        {
          label: 'Loss',
          data: props.data.loss,
          backgroundColor: '#ef4444',
          borderRadius: 3,
          maxBarThickness: 24,
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: true,
          position: 'top',
          labels: {
            font: { size: 9 },
            boxWidth: 10,
            padding: 8,
            color: '#64748b',
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          grid: { color: '#f1f5f9', drawBorder: false },
          ticks: {
            color: '#94a3b8',
            font: { size: 9 },
            callback: (value) => 'Rs ' + Number(value) / 1000 + 'K'
          }
        },
        x: {
          grid: { display: false },
          ticks: { color: '#94a3b8', font: { size: 9 } }
        }
      }
    }
  });
}

function destroyChart() {
  if (chartInstance) {
    chartInstance.destroy();
    chartInstance = null;
  }
}

function renderChart() {
  destroyChart();
  nextTick(() => {
    setTimeout(createChart, 50);
  });
}

watch(() => props.data, renderChart, { deep: true });

onMounted(() => {
  renderChart();
});

onUnmounted(destroyChart);
</script>

<style scoped>
.chart-wrapper {
  width: 100%;
}

.chart-container {
  height: 200px;
  position: relative;
}

.chart-container canvas {
  width: 100% !important;
  height: 100% !important;
}
</style>