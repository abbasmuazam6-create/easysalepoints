<template>
  <div class="shop-comp-wrapper">
    <div v-if="data.length > 0" class="content-fade-in">
      <!-- Chart View Layout -->
      <div v-if="view === 'chart'" class="chart-outer">
        <div class="chart-container">
          <canvas ref="chartCanvas"></canvas>
        </div>
      </div>

      <!-- Enhanced Table View Layout -->
      <div v-else class="table-card">
        <div class="table-container">
          <table>
            <thead>
              <tr>
                <th>Shop Location</th>
                <th class="right">Sales Revenue</th>
                <th class="right">Operational Expenses</th>
                <th class="right">Net Profit / Loss</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in data" :key="item.shop_id" class="table-row">
                <td class="shop-name-cell">
                  <div class="shop-avatar">{{ item.shop_name.charAt(0) }}</div>
                  <div class="shop-info">
                    <span class="shop-name">{{ item.shop_name }}</span>
                    <span v-if="item.address" class="shop-address">{{ item.address }}</span>
                  </div>
                </td>
                <td class="right numeric-val">{{ formatCurrencyFull(item.sales) }}</td>
                <td class="right numeric-val expense-color">{{ formatCurrencyFull(item.expenses) }}</td>
                <td class="right">
                  <span :class="['profit-badge', item.profit >= 0 ? 'badge-positive' : 'badge-negative']">
                    <span class="badge-indicator"></span>
                    {{ formatCurrencyFull(item.profit) }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Clean Minimalist Empty State -->
    <div v-else class="empty-state">
      <div class="empty-icon">📊</div>
      <div class="empty-title">No shop data available</div>
      <div class="empty-subtitle">Check back later once transactional data logs populate.</div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch, onMounted, onUnmounted, nextTick, computed } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps<{
  data: Array<{
    shop_id: number;
    shop_name: string;
    address?: string;
    sales: number;
    expenses: number;
    profit: number;
  }>;
  view: 'chart' | 'table';
}>();

const chartCanvas = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;
let renderTimeout: any = null;

function formatCurrencyFull(value: number) {
  if (value === 0) return 'Rs 0';
  return 'Rs ' + Math.round(value).toLocaleString();
}

const hasData = computed(() => {
  return props.data && props.data.length > 0;
});

function createChart() {
  if (renderTimeout) {
    clearTimeout(renderTimeout);
    renderTimeout = null;
  }

  if (!chartCanvas.value || !hasData.value) return;

  const ctx = chartCanvas.value.getContext('2d');
  if (!ctx) return;

  const sortedData = [...props.data].sort((a, b) => b.sales - a.sales);

  // ✅ Build multi-line labels: shop name + address
  const shops = sortedData.map(d => {
    const name = d.shop_name || 'Unknown';
    const address = d.address ? d.address : '';
    return address ? [name, address] : [name];
  });

  const sales = sortedData.map(d => d.sales || 0);
  const expenses = sortedData.map(d => d.expenses || 0);
  const profit = sortedData.map(d => d.profit || 0);

  chartInstance = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: shops,
      datasets: [
        {
          label: 'Sales',
          data: sales,
          backgroundColor: '#0ea5e9',
          hoverBackgroundColor: '#0284c7',
          borderRadius: 3,
          barPercentage: 0.88,
          categoryPercentage: 0.85,
        },
        {
          label: 'Expenses',
          data: expenses,
          backgroundColor: '#f43f5e',
          hoverBackgroundColor: '#e11d48',
          borderRadius: 3,
          barPercentage: 0.88,
          categoryPercentage: 0.85,
        },
        {
          label: 'Profit',
          data: profit,
          backgroundColor: '#10b981',
          hoverBackgroundColor: '#059669',
          borderRadius: 3,
          barPercentage: 0.88,
          categoryPercentage: 0.85,
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: {
        duration: 400,
        easing: 'easeOutQuart'
      },
      plugins: {
        legend: {
          position: 'top',
          align: 'end',
          labels: {
            usePointStyle: true,
            pointStyle: 'circle',
            font: { size: 10, weight: '600', family: 'system-ui' },
            boxWidth: 6,
            boxHeight: 6,
            padding: 16,
            color: '#475569',
          }
        },
        tooltip: {
          backgroundColor: 'rgba(15, 23, 42, 0.95)',
          titleFont: { size: 11, weight: '700' },
          bodyFont: { size: 11 },
          padding: 10,
          cornerRadius: 6,
          boxWidth: 6,
          boxHeight: 6,
          boxPadding: 4,
          callbacks: {
            title: function(context) {
              // ✅ Show only shop name in tooltip title (not the address)
              const shopIndex = context[0].dataIndex;
              return sortedData[shopIndex]?.shop_name || '';
            },
            label: function(context) {
              let label = context.dataset.label || '';
              if (label) label += ': ';
              if (context.parsed.y !== null) {
                label += formatCurrencyFull(context.parsed.y);
              }
              return label;
            },
            afterBody: function(context) {
              // ✅ Show address as an extra tooltip line
              const shopIndex = context[0].dataIndex;
              const address = sortedData[shopIndex]?.address;
              return address ? [' ' + address] : [];
            }
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          border: { display: false },
          grid: { color: '#f1f5f9' },
          ticks: {
            color: '#64748b',
            font: { size: 9, family: 'system-ui' },
            callback: (value) => formatCurrencyFull(Number(value)),
            maxTicksLimit: 6
          }
        },
        x: {
          border: { display: false },
          grid: { display: false },
          ticks: { 
            color: '#1e293b', 
            font: { size: 10, weight: '600', family: 'system-ui' },
            maxRotation: 0,
            autoSkip: false,
          }
        }
      }
    }
  });
}

function destroyChart() {
  if (renderTimeout) {
    clearTimeout(renderTimeout);
    renderTimeout = null;
  }
  if (chartInstance) {
    chartInstance.destroy();
    chartInstance = null;
  }
}

function renderChart() {
  if (props.view !== 'chart') {
    destroyChart();
    return;
  }
  destroyChart();
  renderTimeout = setTimeout(() => {
    nextTick(() => {
      createChart();
    });
  }, 40);
}

watch(() => props.data, renderChart, { deep: true });
watch(() => props.view, renderChart);

onMounted(renderChart);
onUnmounted(destroyChart);
</script>

<style scoped>
/* Core Container Reset */
.shop-comp-wrapper {
  width: 100%;
  font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  -webkit-font-smoothing: antialiased;
}

.content-fade-in {
  animation: fadeIn 0.3s ease-out;
}

/* Polished Chart Card Layout */
.chart-outer {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 14px 16px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
}

.chart-container {
  height: 280px;
  position: relative;
  width: 100%;
}

/* Modern Card Table Layout */
.table-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
  overflow: hidden;
}

.table-container {
  overflow-x: auto;
  width: 100%;
}

table {
  width: 100%;
  border-collapse: collapse;
  font-size: 11px;
  text-align: left;
}

thead {
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
}

th {
  padding: 10px 14px;
  font-weight: 600;
  color: #64748b;
  font-size: 9px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  white-space: nowrap;
}

/* Interactive Rows */
.table-row {
  transition: background-color 0.15s ease;
}

.table-row:hover {
  background-color: #f8fafc;
}

td {
  padding: 10px 14px;
  border-bottom: 1px solid #f1f5f9;
  color: #334155;
  vertical-align: middle;
}

.table-row:last-child td {
  border-bottom: none;
}

/* Row Visual Styling Meta */
.shop-name-cell {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 600;
  color: #0f172a;
  min-width: 140px;
}

.shop-avatar {
  width: 22px;
  height: 22px;
  background: #f1f5f9;
  color: #475569;
  font-size: 9px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  border: 1px solid #e2e8f0;
  flex-shrink: 0;
}

/* Shop Info (name + address) */
.shop-info {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.shop-name {
  font-weight: 600;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.shop-address {
  font-size: 9px;
  font-weight: 400;
  color: #94a3b8;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-top: 1px;
}

.numeric-val {
  font-weight: 500;
  color: #0f172a;
  letter-spacing: -0.01em;
}

.expense-color {
  color: #475569;
}

.right {
  text-align: right;
}

/* Status Badging UI Engine */
.profit-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 4px 8px;
  border-radius: 6px;
  font-weight: 700;
  font-size: 10px;
  letter-spacing: -0.01em;
}

.badge-positive {
  color: #047857;
  background-color: #ecfdf5;
}

.badge-positive .badge-indicator {
  width: 5px;
  height: 5px;
  background-color: #10b981;
  border-radius: 50%;
}

.badge-negative {
  color: #be123c;
  background-color: #fff1f2;
}

.badge-negative .badge-indicator {
  width: 5px;
  height: 5px;
  background-color: #f43f5e;
  border-radius: 50%;
}

/* Elegant Empty State Block */
.empty-state {
  text-align: center;
  padding: 36px 16px;
  background: #f8fafc;
  border: 1px dashed #cbd5e1;
  border-radius: 12px;
}

.empty-icon {
  font-size: 20px;
  margin-bottom: 6px;
}

.empty-title {
  font-weight: 600;
  color: #334155;
  font-size: 12px;
}

.empty-subtitle {
  color: #94a3b8;
  font-size: 10px;
  margin-top: 2px;
}

/* Entry Animation Keyframes */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(4px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>