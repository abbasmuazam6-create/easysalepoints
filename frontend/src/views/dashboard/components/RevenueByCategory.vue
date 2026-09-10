<template>
  <div class="revenue-chart">
    <div v-if="data.length === 0" class="empty-state">No category data available</div>
    <div v-else>
      <div class="chart-container">
        <canvas ref="chartCanvas"></canvas>
      </div>
      <div class="chart-footer">
        <div class="footer-left">
          <span class="total-label">Total Revenue</span>
          <span class="total-value">{{ formatCurrency(totalSum) }}</span>
        </div>
        <div class="footer-right">
          <span class="category-count">{{ data.length }} categories</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch, onMounted, onUnmounted, nextTick, computed } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps<{
  data: Array<{ category: string; total: number }>;
}>();

const chartCanvas = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;

// Expanded color palette for more categories
const colors = [
  '#059669', '#10b981', '#34d399', '#6ee7b7', '#a7f3d0',
  '#3b82f6', '#6366f1', '#8b5cf6', '#d946ef', '#ec4899',
  '#f43f5e', '#ef4444', '#f97316', '#f59e0b', '#eab308'
];
const hoverColors = [
  '#047857', '#059669', '#10b981', '#34d399', '#6ee7b7',
  '#2563eb', '#4f46e5', '#7c3aed', '#c026d3', '#db2777',
  '#e11d48', '#dc2626', '#ea580c', '#d97706', '#ca8a04'
];

const totalSum = computed(() => {
  return props.data.reduce((sum, item) => sum + item.total, 0);
});

function formatCurrency(value: number) {
  if (value >= 1000000) return 'Rs ' + (value / 1000000).toFixed(1) + 'M';
  if (value >= 1000) return 'Rs ' + (value / 1000).toFixed(1) + 'K';
  return 'Rs ' + Math.round(value).toLocaleString();
}

function createChart() {
  if (!chartCanvas.value || props.data.length === 0) {
    return;
  }

  const ctx = chartCanvas.value.getContext('2d');
  if (!ctx) {
    console.warn('Cannot get 2d context');
    return;
  }

  const categories = props.data.map(d => d.category);
  const totals = props.data.map(d => d.total);
  const total = totalSum.value;

  chartInstance = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: categories,
      datasets: [{
        label: 'Revenue',
        data: totals,
        backgroundColor: colors.slice(0, categories.length),
        hoverBackgroundColor: hoverColors.slice(0, categories.length),
        borderWidth: 0,
        borderRadius: 4,
        maxBarThickness: 32,
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false,
        },
        tooltip: {
          callbacks: {
            label: function(context) {
              const value = context.raw as number;
              const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
              return `${context.label}: Rs ${value.toLocaleString()} (${percentage}%)`;
            }
          }
        }
      },
      scales: {
        x: {
          beginAtZero: true,
          grid: {
            color: '#f1f5f9',
            drawBorder: false,
          },
          ticks: {
            color: '#94a3b8',
            font: { size: 9 },
            callback: function(value) {
              if (value >= 1000000) return 'Rs ' + (Number(value) / 1000000).toFixed(1) + 'M';
              if (value >= 1000) return 'Rs ' + (Number(value) / 1000).toFixed(1) + 'K';
              return 'Rs ' + Number(value).toLocaleString();
            }
          }
        },
        y: {
          grid: {
            display: false,
          },
          ticks: {
            color: '#0f172a',
            font: { size: 10 },
            weight: '600',
          }
        }
      },
      hover: {
        mode: 'index',
        intersect: true,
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
.revenue-chart {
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

.chart-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 4px 0 4px;
  border-top: 1px solid #f1f5f9;
  margin-top: 8px;
}

.footer-left {
  display: flex;
  align-items: center;
  gap: 10px;
}

.total-label {
  font-size: 10px;
  color: #64748b;
  font-weight: 500;
}

.total-value {
  font-size: 13px;
  font-weight: 700;
  color: #0f172a;
}

.footer-right {
  display: flex;
  align-items: center;
}

.category-count {
  font-size: 10px;
  color: #94a3b8;
  font-weight: 500;
}

.empty-state {
  text-align: center;
  color: #94a3b8;
  font-size: 11px;
  padding: 30px 0;
}
</style>