<template>
  <div class="report-charts">
    <div v-if="!data || !data.labels || data.labels.length === 0" class="no-data">
      <p>No chart data available</p>
    </div>
    <div v-else>
      <!-- Bar Chart -->
      <div v-if="type === 'bar'" class="chart-container">
        <canvas ref="barCanvas"></canvas>
      </div>

      <!-- Line Chart -->
      <div v-else-if="type === 'line'" class="chart-container">
        <canvas ref="lineCanvas"></canvas>
      </div>

      <!-- Pie Chart -->
      <div v-else-if="type === 'pie'" class="chart-container pie-container">
        <canvas ref="pieCanvas"></canvas>
      </div>

      <!-- Scatter Plot -->
      <div v-else-if="type === 'scatter'" class="chart-placeholder">
        <p>⬡ Scatter Plot</p>
        <span class="text-xs text-gray-400">Coming soon</span>
      </div>

      <!-- Default -->
      <div v-else class="chart-placeholder">
        <p>📊 Chart</p>
        <span class="text-xs text-gray-400">Chart type: {{ type }}</span>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch, nextTick, onBeforeUnmount } from 'vue';
import { Chart, registerables } from 'chart.js';
import ChartDataLabels from 'chartjs-plugin-datalabels';

// ✅ Register Chart.js components
Chart.register(...registerables, ChartDataLabels);

const props = defineProps<{
  type: string;
  data?: {
    labels: string[];
    datasets: Array<{
      label: string;
      data: number[];
      backgroundColor?: string | string[];
      borderColor?: string;
      fill?: boolean;
      tension?: number;
      pointBackgroundColor?: string[];
      pointRadius?: number;
    }>;
  };
  options?: any;
}>();

const barCanvas = ref<HTMLCanvasElement | null>(null);
const lineCanvas = ref<HTMLCanvasElement | null>(null);
const pieCanvas = ref<HTMLCanvasElement | null>(null);

let barChart: Chart | null = null;
let lineChart: Chart | null = null;
let pieChart: Chart | null = null;

// ============================================================
// UNIQUE COLOR PALETTES
// ============================================================
const BAR_COLORS = [
  { bg: 'rgba(5, 150, 105, 0.85)', border: '#059669', hover: 'rgba(5, 150, 105, 1)' },
  { bg: 'rgba(59, 130, 246, 0.85)', border: '#3b82f6', hover: 'rgba(59, 130, 246, 1)' },
  { bg: 'rgba(245, 158, 11, 0.85)', border: '#f59e0b', hover: 'rgba(245, 158, 11, 1)' },
  { bg: 'rgba(239, 68, 68, 0.85)', border: '#ef4444', hover: 'rgba(239, 68, 68, 1)' },
  { bg: 'rgba(139, 92, 246, 0.85)', border: '#8b5cf6', hover: 'rgba(139, 92, 246, 1)' },
  { bg: 'rgba(236, 72, 153, 0.85)', border: '#ec4899', hover: 'rgba(236, 72, 153, 1)' },
  { bg: 'rgba(20, 184, 166, 0.85)', border: '#14b8a6', hover: 'rgba(20, 184, 166, 1)' },
  { bg: 'rgba(249, 115, 22, 0.85)', border: '#f97316', hover: 'rgba(249, 115, 22, 1)' },
];

const LINE_COLORS = [
  { border: '#059669', bg: 'rgba(5, 150, 105, 0.15)', point: '#059669' },
  { border: '#3b82f6', bg: 'rgba(59, 130, 246, 0.15)', point: '#3b82f6' },
  { border: '#8b5cf6', bg: 'rgba(139, 92, 246, 0.15)', point: '#8b5cf6' },
  { border: '#f59e0b', bg: 'rgba(245, 158, 11, 0.15)', point: '#f59e0b' },
];

const PIE_COLORS = [
  '#059669', '#3b82f6', '#f59e0b', '#ef4444', 
  '#8b5cf6', '#ec4899', '#14b8a6', '#f97316'
];

// ============================================================
// FORMAT VALUE
// ============================================================
function formatValue(value: number): string {
  if (value >= 1000000) return (value / 1000000).toFixed(1) + 'M';
  if (value >= 1000) return (value / 1000).toFixed(1) + 'K';
  return value.toFixed(0);
}

// ============================================================
// DRAW BAR CHART (High Quality)
// ============================================================
function drawBarChart() {
  const canvas = barCanvas.value;
  if (!canvas || !props.data) return;

  if (barChart) { barChart.destroy(); barChart = null; }

  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  const { labels, datasets } = props.data;
  const allValues = datasets.flatMap(d => d.data);
  const maxValue = Math.max(...allValues, 1);

  barChart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: datasets.map((dataset, index) => ({
        label: dataset.label,
        data: dataset.data,
        backgroundColor: dataset.data.map((_, i) => {
          const color = BAR_COLORS[(index + i) % BAR_COLORS.length];
          return color.bg;
        }),
        borderColor: dataset.data.map((_, i) => {
          const color = BAR_COLORS[(index + i) % BAR_COLORS.length];
          return color.border;
        }),
        borderWidth: 2,
        borderRadius: 6,
        maxBarThickness: 50,
        hoverBackgroundColor: dataset.data.map((_, i) => {
          const color = BAR_COLORS[(index + i) % BAR_COLORS.length];
          return color.hover;
        }),
        hoverBorderColor: dataset.data.map((_, i) => {
          const color = BAR_COLORS[(index + i) % BAR_COLORS.length];
          return color.border;
        }),
        hoverBorderWidth: 3,
        barPercentage: 0.8,
        categoryPercentage: 0.7,
      })),
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      devicePixelRatio: 2,
      plugins: {
        legend: {
          display: true,
          position: 'top',
          labels: {
            padding: 16,
            usePointStyle: true,
            pointStyle: 'circle',
            font: { size: 12, weight: '500' },
            color: '#374151',
          },
        },
        tooltip: {
          backgroundColor: 'rgba(255,255,255,0.95)',
          titleColor: '#1f2937',
          bodyColor: '#4b5563',
          borderColor: '#e5e7eb',
          borderWidth: 1,
          cornerRadius: 8,
          padding: 12,
          boxShadow: '0 4px 12px rgba(0,0,0,0.1)',
          callbacks: {
            label: function(context: any) {
              return 'Rs ' + Number(context.parsed.y).toLocaleString();
            },
          },
        },
      },
      scales: {
        y: {
          beginAtZero: true,
          grid: {
            color: 'rgba(0,0,0,0.06)',
            drawBorder: false,
          },
          ticks: {
            font: { size: 11 },
            color: '#6b7280',
            callback: function(value: any) {
              if (value >= 1000000) return (value / 1000000).toFixed(1) + 'M';
              if (value >= 1000) return (value / 1000).toFixed(1) + 'K';
              return value.toFixed(0);
            },
          },
        },
        x: {
          grid: { display: false },
          ticks: {
            font: { size: 11, weight: '500' },
            color: '#6b7280',
          },
        },
      },
      animation: {
        duration: 800,
        easing: 'easeInOutQuart',
      },
    },
  });
}

// ============================================================
// DRAW LINE CHART (High Quality)
// ============================================================
function drawLineChart() {
  const canvas = lineCanvas.value;
  if (!canvas || !props.data) return;

  if (lineChart) { lineChart.destroy(); lineChart = null; }

  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  const { labels, datasets } = props.data;
  const allValues = datasets.flatMap(d => d.data);
  const minValue = Math.min(...allValues, 0);
  const maxValue = Math.max(...allValues, 1);
  const padding = Math.abs(maxValue - minValue) * 0.1 || 10;

  // ✅ Create gradient backgrounds
  const gradients = datasets.map((dataset, index) => {
    const color = LINE_COLORS[index % LINE_COLORS.length];
    const gradient = ctx.createLinearGradient(0, 0, 0, 200);
    gradient.addColorStop(0, color.bg);
    gradient.addColorStop(1, 'rgba(255,255,255,0)');
    return gradient;
  });

  lineChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: datasets.map((dataset, index) => {
        const color = LINE_COLORS[index % LINE_COLORS.length];
        return {
          label: dataset.label,
          data: dataset.data,
          borderColor: color.border,
          backgroundColor: gradients[index] || color.bg,
          fill: true,
          tension: 0.4,
          pointBackgroundColor: dataset.data.map((_, i) => 
            dataset.data[i] >= 0 ? color.point : '#ef4444'
          ),
          pointBorderColor: dataset.data.map((_, i) => 
            dataset.data[i] >= 0 ? color.point : '#ef4444'
          ),
          pointRadius: 5,
          pointHoverRadius: 8,
          pointBorderWidth: 2,
          borderWidth: 3,
        };
      }),
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      devicePixelRatio: 2,
      plugins: {
        legend: {
          display: true,
          position: 'top',
          labels: {
            padding: 16,
            usePointStyle: true,
            pointStyle: 'circle',
            font: { size: 12, weight: '500' },
            color: '#374151',
          },
        },
        tooltip: {
          backgroundColor: 'rgba(255,255,255,0.95)',
          titleColor: '#1f2937',
          bodyColor: '#4b5563',
          borderColor: '#e5e7eb',
          borderWidth: 1,
          cornerRadius: 8,
          padding: 12,
          callbacks: {
            label: function(context: any) {
              return 'Rs ' + Number(context.parsed.y).toLocaleString();
            },
          },
        },
      },
      scales: {
        y: {
          beginAtZero: minValue >= 0,
          min: minValue < 0 ? minValue - padding : undefined,
          max: maxValue + padding,
          grid: {
            color: 'rgba(0,0,0,0.06)',
            drawBorder: false,
          },
          ticks: {
            font: { size: 11 },
            color: '#6b7280',
            callback: function(value: any) {
              if (value >= 1000000) return (value / 1000000).toFixed(1) + 'M';
              if (value >= 1000) return (value / 1000).toFixed(1) + 'K';
              return value.toFixed(0);
            },
          },
        },
        x: {
          grid: { display: false },
          ticks: {
            font: { size: 11, weight: '500' },
            color: '#6b7280',
          },
        },
      },
      interaction: {
        intersect: false,
        mode: 'index',
      },
      animation: {
        duration: 1000,
        easing: 'easeInOutQuart',
      },
    },
  });
}

// ============================================================
// DRAW PIE CHART (High Quality)
// ============================================================
function drawPieChart() {
  const canvas = pieCanvas.value;
  if (!canvas || !props.data) return;

  if (pieChart) { pieChart.destroy(); pieChart = null; }

  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  const { labels, datasets } = props.data;
  const data = datasets[0]?.data || [];
  const total = data.reduce((a: number, b: number) => a + b, 0);

  // ✅ Create gradient colors for pie
  const pieGradients = data.map((_: any, index: number) => {
    const color = PIE_COLORS[index % PIE_COLORS.length];
    const gradient = ctx.createRadialGradient(0, 0, 0, 0, 0, 100);
    gradient.addColorStop(0, color);
    gradient.addColorStop(1, color + 'cc');
    return gradient;
  });

  pieChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: labels,
      datasets: [
        {
          data: data,
          backgroundColor: PIE_COLORS.slice(0, data.length),
          borderColor: '#ffffff',
          borderWidth: 3,
          hoverOffset: 15,
          hoverBorderWidth: 4,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      devicePixelRatio: 2,
      cutout: '50%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            padding: 16,
            usePointStyle: true,
            pointStyle: 'circle',
            font: { size: 12, weight: '500' },
            color: '#374151',
          },
        },
        tooltip: {
          backgroundColor: 'rgba(255,255,255,0.95)',
          titleColor: '#1f2937',
          bodyColor: '#4b5563',
          borderColor: '#e5e7eb',
          borderWidth: 1,
          cornerRadius: 8,
          padding: 12,
          callbacks: {
            label: function(context: any) {
              const percentage = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
              return `Rs ${Number(context.parsed).toLocaleString()} (${percentage}%)`;
            },
          },
        },
        // ✅ Show percentage in center
        datalabels: {
          display: true,
          color: 'white',
          font: { weight: 'bold', size: 14 },
          formatter: function(value: number) {
            const percentage = total > 0 ? ((value / total) * 100).toFixed(0) : 0;
            return percentage + '%';
          },
        },
      },
      animation: {
        animateRotate: true,
        duration: 1200,
        easing: 'easeInOutQuart',
      },
    },
  });
}

// ============================================================
// RENDER CHARTS
// ============================================================
function renderCharts() {
  nextTick(() => {
    if (props.type === 'bar') drawBarChart();
    else if (props.type === 'line') drawLineChart();
    else if (props.type === 'pie') drawPieChart();
  });
}

// ============================================================
// WATCHERS & LIFECYCLE
// ============================================================
watch(() => props.data, renderCharts, { deep: true });
watch(() => props.type, renderCharts);

onMounted(renderCharts);

onBeforeUnmount(() => {
  if (barChart) { barChart.destroy(); barChart = null; }
  if (lineChart) { lineChart.destroy(); lineChart = null; }
  if (pieChart) { pieChart.destroy(); pieChart = null; }
});
</script>

<style scoped>
.report-charts {
  min-height: 200px;
}

.no-data {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 200px;
  color: #6b7280;
  font-size: 14px;
}

.chart-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: 200px;
  background: #f9fafb;
  border: 2px dashed #d1d5db;
  border-radius: 8px;
  color: #6b7280;
}

.chart-placeholder p {
  font-size: 16px;
  font-weight: 500;
  margin: 0;
}

.chart-container {
  padding: 4px 0;
  position: relative;
  min-height: 220px;
}

.chart-container canvas {
  width: 100% !important;
  max-height: 240px;
  image-rendering: auto;
}

.pie-container canvas {
  max-height: 300px;
  max-width: 300px;
  margin: 0 auto;
  display: block;
}

.text-xs {
  font-size: 0.75rem;
}
.text-gray-400 {
  color: #9ca3af;
}
</style>