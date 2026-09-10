<template>
  <div v-if="hasData" class="top-products">
    <div class="chart-wrapper">
      <canvas ref="chartCanvas"></canvas>
    </div>
  </div>
  <div v-else class="empty-state">No product data available</div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps<{
  data: {
    names: string[];
    sales: number[];
  };
}>();

const chartCanvas = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;

const colors = [
  '#059669',
  '#0D9488', 
  '#0891B2',
  '#6366F1',
  '#8B5CF6',
  '#D946EF',
  '#EC4899',
  '#F43F5E',
  '#EF4444',
  '#F97316',
  '#F59E0B',
  '#EAB308',
  '#84CC16',
  '#22C55E',
  '#10B981'
];

const hasData = computed(() => {
  return props.data.names && props.data.names.length > 0 && props.data.sales && props.data.sales.length > 0;
});

function createChart() {
  if (!chartCanvas.value || !hasData.value) return;

  const ctx = chartCanvas.value.getContext('2d');
  if (!ctx) return;

  const colorSet = colors.slice(0, props.data.names.length);

  chartInstance = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: props.data.names,
      datasets: [{
        data: props.data.sales,
        backgroundColor: colorSet,
        hoverBackgroundColor: colorSet.map(c => c + 'CC'),
        borderRadius: 4,
        maxBarThickness: 32,
        borderWidth: 0,
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: function(context) {
              const value = context.raw as number;
              if (value >= 1000000) return 'Rs ' + (value / 1000000).toFixed(1) + 'M';
              if (value >= 1000) return 'Rs ' + (value / 1000).toFixed(1) + 'K';
              return 'Rs ' + Math.round(value).toString();
            }
          }
        }
      },
      scales: {
        x: {
          beginAtZero: true,
          grid: { color: '#f1f5f9', drawBorder: false },
          ticks: {
            color: '#94a3b8',
            font: { size: 9 },
            callback: function(value) {
              if (value >= 1000000) return (Number(value) / 1000000).toFixed(1) + 'M';
              if (value >= 1000) return (Number(value) / 1000).toFixed(1) + 'K';
              return Number(value).toString();
            }
          }
        },
        y: {
          grid: { display: false },
          ticks: {
            color: '#0f172a',
            font: { size: 10 },
          }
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
.top-products {
  display: flex;
  flex-direction: column;
}

.chart-wrapper {
  height: 200px;
  position: relative;
}

.chart-wrapper canvas {
  width: 100% !important;
  height: 100% !important;
}

.empty-state {
  text-align: center;
  color: #94a3b8;
  font-size: 11px;
  padding: 20px 0;
}
</style>