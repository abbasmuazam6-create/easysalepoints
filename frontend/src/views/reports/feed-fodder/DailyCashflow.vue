<template>
  <div class="daily-cashflow-report">
    <!-- Ambient Background Elements -->
    <div class="ambient-glow glow-1"></div>
    <div class="ambient-glow glow-2"></div>

    <ReportFilterBar
      class="custom-filter-bar"
      :show-shop-filter="false"
      :show-category-filter="true"
      :categories="categories"
      initial-date-range="30days"
      @filter-change="applyFilters"
      @reset="resetFilters"
    />

    <div v-if="loading" class="loading-state">
      <div class="spinner-wrapper">
        <div class="spinner"></div>
        <div class="spinner-ring"></div>
      </div>
      <span>Crunching your harvest metrics...</span>
    </div>

    <template v-else>
      <ReportSummaryCards :cards="kpiCards" class="custom-kpi-grid" />

      <div class="charts-row">
        <div class="chart-card">
          <div class="chart-header">
            <h4>Sales vs Expenses</h4>
            <span class="chart-pill">Comparison</span>
          </div>
          <div class="chart-container">
            <ReportCharts
              type="bar"
              :data="barChartData"
              :options="barChartOptions"
            />
          </div>
        </div>
        <div class="chart-card">
          <div class="chart-header">
            <h4>Cashflow Trend</h4>
            <span class="chart-pill trend">Net Flow</span>
          </div>
          <div class="chart-container">
            <ReportCharts
              type="line"
              :data="lineChartData"
              :options="lineChartOptions"
            />
          </div>
        </div>
      </div>

      <div class="table-wrapper-card compact-table">
        <ReportTable
          :data="tableData"
          :columns="tableColumns"
          title="Daily Ledger Details"
          :per-page="20"
          :totals="tableTotals"
        />
      </div>

      <div class="export-dock">
        <ReportExport
          :report-data="tableData"
          :report-title="'Daily Cashflow'"
          @export-pdf="exportPDF"
          @export-excel="exportExcel"
          @print="printReport"
        />
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useShopStore } from '@/stores/shop';
import { useReportStore } from '@/stores/report';
import ReportFilterBar from '../components/ReportFilterBar.vue';
import ReportSummaryCards from '../components/ReportSummaryCards.vue';
import ReportCharts from '../components/ReportCharts.vue';
import ReportTable from '../components/ReportTable.vue';
import ReportExport from '../components/ReportExport.vue';
import api from '@/api';
import dayjs from 'dayjs';

const shopStore = useShopStore();
const reportStore = useReportStore();

const categories = ref([]);

const loading = computed(() => reportStore.loading);
const cashflowData = computed(() => reportStore.cashflowData);
const cashflowSummary = computed(() => reportStore.cashflowSummary);

const kpiCards = computed(() => {
  const summary = cashflowSummary.value || {
    totalSales: 0,
    totalExpenses: 0,
    netCashflow: 0,
    avgDailySales: 0,
  };
  
  return [
    {
      label: 'Total Sales',
      value: `Rs ${formatNumber(summary.totalSales)}`,
      class: 'primary',
    },
    {
      label: 'Total Expenses',
      value: `Rs ${formatNumber(summary.totalExpenses)}`,
      class: 'danger',
    },
    {
      label: 'Net Cashflow',
      value: `Rs ${formatNumber(summary.netCashflow)}`,
      class: summary.netCashflow >= 0 ? 'primary' : 'danger',
    },
    {
      label: 'Avg Daily Sales',
      value: `Rs ${formatNumber(summary.avgDailySales)}`,
      class: 'info',
    },
  ];
});

const tableColumns = [
  { key: 'date', label: 'Date' },
  { key: 'sales', label: 'Sales (Rs)', align: 'right', format: formatNumber },
  { key: 'expenses', label: 'Expenses (Rs)', align: 'right', format: formatNumber },
  { key: 'net', label: 'Net (Rs)', align: 'right', format: formatNumber },
  { key: 'cumulative', label: 'Cumulative (Rs)', align: 'right', format: formatNumber },
];

const tableData = computed(() => {
  if (!cashflowData.value || cashflowData.value.length === 0) return [];
  return cashflowData.value.map((item) => ({ ...item }));
});

const tableTotals = computed(() => {
  const data = tableData.value;
  if (!data || data.length === 0) return {};
  
  return {
    sales: data.reduce((sum, row) => sum + (Number(row.sales) || 0), 0),
    expenses: data.reduce((sum, row) => sum + (Number(row.expenses) || 0), 0),
    net: data.reduce((sum, row) => sum + (Number(row.net) || 0), 0),
    cumulative: data.length > 0 ? Number(data[data.length - 1]?.cumulative) || 0 : 0,
  };
});

const barChartData = computed(() => {
  if (!cashflowData.value || cashflowData.value.length === 0) {
    return { labels: [], datasets: [] };
  }
  
  const dates = cashflowData.value.map((item) => dayjs(item.date).format('DD MMM'));
  const sales = cashflowData.value.map((item) => Number(item.sales) || 0);
  const expenses = cashflowData.value.map((item) => Number(item.expenses) || 0);

  return {
    labels: dates,
    datasets: [
      {
        label: 'Sales',
        data: sales,
        backgroundColor: '#10B981',
        borderRadius: 4,
        borderSkipped: false,
      },
      {
        label: 'Expenses',
        data: expenses,
        backgroundColor: '#F43F5E',
        borderRadius: 4,
        borderSkipped: false,
      },
    ],
  };
});

const barChartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { 
      position: 'top', 
      labels: { boxWidth: 10, font: { size: 10, family: 'inherit', weight: '500' } } 
    },
  },
  scales: {
    x: { 
      grid: { display: false },
      ticks: { font: { size: 9 } }
    },
    y: { 
      grid: { color: '#F3F4F6' },
      ticks: { font: { size: 9 } }
    }
  }
};

const lineChartData = computed(() => {
  if (!cashflowData.value || cashflowData.value.length === 0) {
    return { labels: [], datasets: [] };
  }
  
  const dates = cashflowData.value.map((item) => dayjs(item.date).format('DD MMM'));
  const net = cashflowData.value.map((item) => Number(item.net) || 0);

  return {
    labels: dates,
    datasets: [
      {
        label: 'Net Cashflow',
        data: net,
        borderColor: '#6366F1',
        backgroundColor: 'rgba(99, 102, 241, 0.08)',
        fill: true,
        tension: 0.35,
        borderWidth: 2,
        pointRadius: 2,
        pointBackgroundColor: net.map((v: number) => v >= 0 ? '#10B981' : '#F43F5E'),
      },
    ],
  };
});

const lineChartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { 
      position: 'top', 
      labels: { boxWidth: 10, font: { size: 10, family: 'inherit', weight: '500' } } 
    },
  },
  scales: {
    x: { 
      grid: { display: false },
      ticks: { font: { size: 9 } }
    },
    y: { 
      grid: { color: '#F3F4F6' },
      ticks: { font: { size: 9 } }
    }
  }
};

function formatNumber(value: any): string {
  const num = Number(value);
  if (isNaN(num) || num === 0) return '0';
  return Math.round(num).toLocaleString();
}

async function fetchData() {
  const shopId = shopStore.currentShopId;
  if (!shopId) return;

  const filters = reportStore.cashflowFilters;
  await reportStore.fetchDailyCashflow({
    shop_id: shopId,
    from_date: filters.fromDate,
    to_date: filters.toDate,
    shop_type: filters.shopType,
    category_id: filters.categoryId || undefined,
  });
}

async function loadCategories() {
  try {
    const shopId = shopStore.currentShopId;
    if (!shopId) return;
    
    const response = await api.get('/categories', {
      params: { shop_id: shopId, shop_type: 'feed-fodder', active_only: true },
    });
    
    if (response.data.success) {
      categories.value = response.data.data || [];
    }
  } catch (error) {
    console.error('Error loading categories:', error);
  }
}

function applyFilters(newFilters: any) {
  reportStore.updateCashflowFilters({
    fromDate: newFilters.fromDate,
    toDate: newFilters.toDate,
    shopType: newFilters.shopType || 'feed-fodder',
    categoryId: newFilters.category || null,
  });
  fetchData();
}

function resetFilters() {
  reportStore.resetCashflowFilters();
  fetchData();
}

function exportPDF() {}
function exportExcel() {}
function printReport() { window.print(); }

onMounted(() => {
  loadCategories();
  fetchData();
});
</script>

<style scoped>
.daily-cashflow-report {
  position: relative;
  padding: 16px;
  background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
  min-height: 100vh;
  font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  overflow: hidden;
}

.ambient-glow {
  position: absolute;
  width: 350px;
  height: 350px;
  border-radius: 50%;
  filter: blur(80px);
  z-index: 0;
  pointer-events: none;
  opacity: 0.4;
}
.glow-1 { top: -100px; right: -50px; background: rgba(16, 185, 129, 0.15); }
.glow-2 { bottom: 10%; left: -100px; background: rgba(99, 102, 241, 0.12); }

.custom-filter-bar, .custom-kpi-grid, .charts-row, .table-wrapper-card, .export-dock {
  position: relative;
  z-index: 1;
}

.charts-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  margin: 16px 0;
}

.chart-card, .table-wrapper-card {
  background: rgba(255, 255, 255, 0.85);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(226, 232, 240, 0.8);
  border-radius: 12px;
  padding: 14px;
  box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.03);
}

.chart-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}

.chart-card h4 {
  margin: 0;
  font-size: 13px;
  font-weight: 700;
  color: #1e293b;
}

.chart-pill {
  font-size: 10px;
  font-weight: 600;
  color: #059669;
  background: #ecfdf5;
  padding: 1px 6px;
  border-radius: 4px;
}

.chart-pill.trend {
  color: #4f46e5;
  background: #eef2ff;
}

/* Force smaller footprint for chart elements */
.chart-container {
  height: 220px;
  position: relative;
}

/* Compact Table Layout & Typography */
.compact-table :deep(table) {
  font-size: 11px !important;
}

.compact-table :deep(th) {
  font-size: 11px !important;
  padding: 6px 8px !important;
  font-weight: 600 !important;
  color: #475569 !important;
}

.compact-table :deep(td) {
  font-size: 11px !important;
  padding: 5px 8px !important;
  color: #334155 !important;
}

.compact-table :deep(.card-title), 
.compact-table :deep(h3), 
.compact-table :deep(h4) {
  font-size: 13px !important;
  margin-bottom: 8px !important;
}

.table-wrapper-card {
  margin-bottom: 16px;
}

.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  color: #64748b;
  font-weight: 500;
  font-size: 13px;
}

.spinner-wrapper {
  position: relative;
  width: 36px;
  height: 36px;
  margin-bottom: 12px;
}

.spinner {
  position: absolute;
  width: 100%;
  height: 100%;
  border: 2px solid #e2e8f0;
  border-top-color: #10b981;
  border-radius: 50%;
  animation: spin 0.8s cubic-bezier(0.68, -0.55, 0.265, 1.55) infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 768px) {
  .charts-row {
    grid-template-columns: 1fr;
  }
  .daily-cashflow-report {
    padding: 10px;
  }
}

@media print {
  .daily-cashflow-report {
    background: white;
    padding: 0;
  }
  .ambient-glow {
    display: none;
  }
}
</style>