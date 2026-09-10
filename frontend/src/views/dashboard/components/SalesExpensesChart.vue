<template>
  <div class="chart-wrapper">
    <div class="chart-container">
      <canvas ref="chartCanvas"></canvas>
    </div>
    <div class="chart-legend">
      <div class="legend-item">
        <span class="legend-dot sales"></span>
        <span>Sales</span>
        <strong>{{ totalSales }}</strong>
      </div>
      <div class="legend-item">
        <span class="legend-dot expenses"></span>
        <span>Expenses</span>
        <strong>{{ totalExpenses }}</strong>
      </div>
      <div class="legend-item">
        <span class="legend-dot profit"></span>
        <span>Profit</span>
        <strong>{{ totalProfit }}</strong>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch, onMounted, onUnmounted, nextTick } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps<{
  data: {
    labels: string[];
    sales: number[];
    expenses: number[];
  };
}>();

const chartCanvas = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;

const formatCurrency = (value: number) => {
  if (value >= 1000000) return 'Rs ' + (value / 1000000).toFixed(1) + 'M';
  if (value >= 1000) return 'Rs ' + (value / 1000).toFixed(1) + 'K';
  return 'Rs ' + Math.round(value).toString();
};

const totalSales = ref('0');
const totalExpenses = ref('0');
const totalProfit = ref('0');

function createChart() {
  if (!chartCanvas.value) {
    console.warn('Canvas not ready');
    return;
  }

  const ctx = chartCanvas.value.getContext('2d');
  if (!ctx) {
    console.warn('Cannot get 2d context');
    return;
  }

  const salesTotal = props.data.sales.reduce((a, b) => a + b, 0);
  const expensesTotal = props.data.expenses.reduce((a, b) => a + b, 0);
  totalSales.value = formatCurrency(salesTotal);
  totalExpenses.value = formatCurrency(expensesTotal);
  totalProfit.value = formatCurrency(salesTotal - expensesTotal);

  const profitData = props.data.sales.map((s, i) => s - (props.data.expenses[i] || 0));

  chartInstance = new Chart(ctx, {
    type: 'line',
    data: {
      labels: props.data.labels,
      datasets: [
        {
          label: 'Sales',
          data: props.data.sales,
          borderColor: '#059669',
          backgroundColor: 'rgba(5, 150, 105, 0.06)',
          fill: true,
          tension: 0.35,
          borderWidth: 2,
          pointRadius: 2,
          pointHoverRadius: 5,
        },
        {
          label: 'Expenses',
          data: props.data.expenses,
          borderColor: '#f59e0b',
          backgroundColor: 'transparent',
          tension: 0.35,
          borderWidth: 2,
          borderDash: [4, 4],
          pointRadius: 2,
          pointHoverRadius: 5,
        },
        {
          label: 'Profit',
          data: profitData,
          borderColor: '#14532d',
          backgroundColor: 'transparent',
          tension: 0.35,
          borderWidth: 1.5,
          borderDash: [3, 3],
          pointRadius: 1,
          pointHoverRadius: 4,
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { intersect: false, mode: 'index' },
      plugins: { legend: { display: false } },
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
  height: 220px;
  position: relative;
}

.chart-container canvas {
  width: 100% !important;
  height: 100% !important;
}

.chart-legend {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 24px;
  margin-top: 6px;
  padding-top: 8px;
  border-top: 1px solid #f1f5f9;
}

.legend-item {
  display: flex;
  align-items: center;
  gap: 5px;
  color: #64748b;
  font-size: 9px;
}

.legend-item strong {
  color: #0f172a;
  font-weight: 700;
}

.legend-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.legend-dot.sales {
  background: #059669;
}

.legend-dot.expenses {
  background: #f59e0b;
}

.legend-dot.profit {
  background: #14532d;
}
</style>