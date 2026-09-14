<template>
  <div class="report-charts">
    <div v-if="!data || !data.labels || data.labels.length === 0" class="no-data">
      <div class="pulse-icon">📊</div>
      <p>Waiting for data...</p>
    </div>
    <div v-else class="charts-inner-wrapper">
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

      <!-- Default -->
      <div v-else class="chart-placeholder">
        <p>📈 Chart Module</p>
        <span class="badge-sub">Stream: {{ type }}</span>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch, nextTick, onBeforeUnmount } from 'vue';
import { Chart, registerables } from 'chart.js';
import ChartDataLabels from 'chartjs-plugin-datalabels';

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

// Clean, cohesive monochrome-emerald palette to avoid color mixing
const PRIMARY_COLOR = '#059669'; // Emerald
const SECONDARY_COLOR = '#475569'; // Slate Gray
const ACCENT_BG = 'rgba(5, 150, 105, 0.1)';

function drawBarChart() {
  const canvas = barCanvas.value;
  if (!canvas || !props.data) return;

  if (barChart) { barChart.destroy(); barChart = null; }
  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  const { labels, datasets } = props.data;

  barChart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: datasets.map((dataset, index) => ({
        label: dataset.label,
        data: dataset.data,
        backgroundColor: index === 0 ? PRIMARY_COLOR : SECONDARY_COLOR,
        borderColor: index === 0 ? PRIMARY_COLOR : SECONDARY_COLOR,
        borderWidth: 1,
        borderRadius: 4,
        barPercentage: 0.6,
        categoryPercentage: 0.65,
      })),
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      devicePixelRatio: 2,
      plugins: {
        legend: {
          display: true,
          position: 'top',
          align: 'end',
          labels: {
            boxWidth: 8,
            boxHeight: 8,
            usePointStyle: true,
            pointStyle: 'circle',
            font: { size: 9, weight: '600', family: 'inherit' },
            color: '#475569',
            padding: 8,
          },
        },
        tooltip: {
          backgroundColor: 'rgba(15, 23, 42, 0.9)',
          titleFont: { size: 11, weight: '700' },
          bodyFont: { size: 10 },
          padding: 8,
          cornerRadius: 6,
          callbacks: {
            label: (ctx: any) => ` Rs ${Number(ctx.parsed.y).toLocaleString()}`,
          },
        },
        datalabels: { display: false },
      },
      scales: {
        y: {
          beginAtZero: true,
          grid: { color: 'rgba(226, 232, 240, 0.6)', drawBorder: false },
          ticks: {
            font: { size: 8 },
            color: '#64748b',
            callback: (val: any) => (val >= 1000 ? (val / 1000).toFixed(0) + 'k' : val),
          },
        },
        x: {
          grid: { display: false },
          ticks: { font: { size: 8, weight: '500' }, color: '#64748b', maxRotation: 0 },
        },
      },
      animation: { duration: 400 },
    },
  });
}

function drawLineChart() {
  const canvas = lineCanvas.value;
  if (!canvas || !props.data) return;

  if (lineChart) { lineChart.destroy(); lineChart = null; }
  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  const { labels, datasets } = props.data;
  const allValues = datasets.flatMap(d => d.data);
  const minValue = Math.min(...allValues, 0);

  const grad = ctx.createLinearGradient(0, 0, 0, 160);
  grad.addColorStop(0, ACCENT_BG);
  grad.addColorStop(1, 'rgba(255,255,255,0)');

  lineChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: datasets.map((dataset) => ({
        label: dataset.label,
        data: dataset.data,
        borderColor: PRIMARY_COLOR,
        backgroundColor: grad,
        fill: true,
        tension: 0.3,
        borderWidth: 2,
        pointRadius: 2,
        pointHoverRadius: 4,
        pointBackgroundColor: PRIMARY_COLOR,
      })),
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      devicePixelRatio: 2,
      plugins: {
        legend: {
          display: true,
          position: 'top',
          align: 'end',
          labels: {
            boxWidth: 8,
            boxHeight: 8,
            usePointStyle: true,
            pointStyle: 'circle',
            font: { size: 9, weight: '600', family: 'inherit' },
            color: '#475569',
            padding: 8,
          },
        },
        tooltip: {
          backgroundColor: 'rgba(15, 23, 42, 0.9)',
          titleFont: { size: 11, weight: '700' },
          bodyFont: { size: 10 },
          padding: 8,
          cornerRadius: 6,
          callbacks: {
            label: (ctx: any) => ` Rs ${Number(ctx.parsed.y).toLocaleString()}`,
          },
        },
        datalabels: { display: false },
      },
      scales: {
        y: {
          beginAtZero: minValue >= 0,
          grid: { color: 'rgba(226, 232, 240, 0.6)', drawBorder: false },
          ticks: {
            font: { size: 8 },
            color: '#64748b',
            callback: (val: any) => (val >= 1000 ? (val / 1000).toFixed(0) + 'k' : val),
          },
        },
        x: {
          grid: { display: false },
          ticks: { font: { size: 8, weight: '500' }, color: '#64748b', maxRotation: 0 },
        },
      },
      animation: { duration: 400 },
    },
  });
}

function drawPieChart() {
  const canvas = pieCanvas.value;
  if (!canvas || !props.data) return;

  if (pieChart) { pieChart.destroy(); pieChart = null; }
  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  const { labels, datasets } = props.data;
  const data = datasets[0]?.data || [];

  // Consistent gradient/shade scaling from a single base color family
  const singleFamilyColors = data.map((_, i) => {
    const opacity = Math.max(0.3, 1 - (i * 0.15));
    return `rgba(5, 150, 105, ${opacity})`;
  });

  pieChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: labels,
      datasets: [{
        data: data,
        backgroundColor: singleFamilyColors,
        borderColor: '#ffffff',
        borderWidth: 2,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      devicePixelRatio: 2,
      cutout: '65%',
      plugins: {
        legend: {
          position: 'right',
          labels: {
            boxWidth: 8,
            boxHeight: 8,
            usePointStyle: true,
            pointStyle: 'circle',
            font: { size: 8, weight: '500', family: 'inherit' },
            color: '#475569',
            padding: 6,
          },
        },
        tooltip: {
          backgroundColor: 'rgba(15, 23, 42, 0.9)',
          titleFont: { size: 10, weight: '700' },
          bodyFont: { size: 9 },
          padding: 6,
          cornerRadius: 6,
        },
        datalabels: { display: false },
      },
    },
  });
}

function renderCharts() {
  nextTick(() => {
    if (props.type === 'bar') drawBarChart();
    else if (props.type === 'line') drawLineChart();
    else if (props.type === 'pie') drawPieChart();
  });
}

watch(() => props.data, renderCharts, { deep: true });
watch(() => props.type, renderCharts);

onMounted(renderCharts);

onBeforeUnmount(() => {
  if (barChart) barChart.destroy();
  if (lineChart) lineChart.destroy();
  if (pieChart) pieChart.destroy();
});
</script>

<style scoped>
.report-charts {
  width: 100%;
}

.no-data, .chart-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 140px;
  color: #94a3b8;
  font-size: 11px;
  background: rgba(248, 250, 252, 0.5);
  border: 1px dashed #cbd5e1;
  border-radius: 8px;
}

.pulse-icon {
  font-size: 16px;
  margin-bottom: 2px;
}

.chart-container {
  height: 140px;
  position: relative;
  width: 100%;
}

.pie-container {
  height: 130px;
}

.badge-sub {
  font-size: 9px;
  color: #64748b;
  background: #f1f5f9;
  padding: 2px 6px;
  border-radius: 4px;
  margin-top: 4px;
}
</style>