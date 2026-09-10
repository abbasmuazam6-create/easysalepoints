<template>
  <div class="daily-cashflow-report">
    <div class="report-header">
      <h2>💵 Daily Cashflow Report</h2>
      <p>Feed & Fodder Shop</p>
    </div>

    <ReportFilterBar
      :show-shop-filter="false"
      :show-category-filter="true"
      :categories="categories"
      initial-date-range="30days"
      @filter-change="applyFilters"
      @reset="resetFilters"
    />

    <div v-if="loading" class="loading-state">
      <div class="spinner"></div>
      <span>Loading cashflow data...</span>
    </div>

    <template v-else>
      <ReportSummaryCards :cards="kpiCards" />

      <div class="charts-row">
        <div class="chart-card">
          <h4>Sales vs Expenses</h4>
          <ReportCharts
            type="bar"
            :data="barChartData"
            :options="barChartOptions"
          />
        </div>
        <div class="chart-card">
          <h4>Cashflow Trend</h4>
          <ReportCharts
            type="line"
            :data="lineChartData"
            :options="lineChartOptions"
          />
        </div>
      </div>

      <ReportTable
        :data="tableData"
        :columns="tableColumns"
        title="Daily Cashflow Details"
        :per-page="20"
        :totals="tableTotals"
      />

      <ReportExport
        :report-data="tableData"
        :report-title="'Daily Cashflow'"
        @export-pdf="exportPDF"
        @export-excel="exportExcel"
        @print="printReport"
      />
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

// ============================================================
// STATE
// ============================================================
const categories = ref([]);

// ============================================================
// COMPUTED - Store Data
// ============================================================
const loading = computed(() => reportStore.loading);
const cashflowData = computed(() => reportStore.cashflowData);
const cashflowSummary = computed(() => reportStore.cashflowSummary);

// ============================================================
// KPI CARDS
// ============================================================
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

// ============================================================
// TABLE CONFIG
// ============================================================
const tableColumns = [
  { key: 'date', label: 'Date' },
  { key: 'sales', label: 'Sales (Rs)', align: 'right', format: formatNumber },
  { key: 'expenses', label: 'Expenses (Rs)', align: 'right', format: formatNumber },
  { key: 'net', label: 'Net (Rs)', align: 'right', format: formatNumber },
  { key: 'cumulative', label: 'Cumulative (Rs)', align: 'right', format: formatNumber },
];

const tableData = computed(() => {
  if (!cashflowData.value || cashflowData.value.length === 0) return [];
  
  return cashflowData.value.map((item) => ({
    ...item,
  }));
});

// ✅ Calculate table totals
const tableTotals = computed(() => {
  const data = tableData.value;
  if (!data || data.length === 0) return {};
  
  const totalSales = data.reduce((sum, row) => sum + (Number(row.sales) || 0), 0);
  const totalExpenses = data.reduce((sum, row) => sum + (Number(row.expenses) || 0), 0);
  const totalNet = data.reduce((sum, row) => sum + (Number(row.net) || 0), 0);
  const totalCumulative = data.length > 0 ? Number(data[data.length - 1]?.cumulative) || 0 : 0;
  
  return {
    sales: totalSales,
    expenses: totalExpenses,
    net: totalNet,
    cumulative: totalCumulative,
  };
});

// ============================================================
// CHART DATA
// ============================================================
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
        backgroundColor: '#059669',
        borderColor: '#047857',
        borderWidth: 1,
      },
      {
        label: 'Expenses',
        data: expenses,
        backgroundColor: '#dc2626',
        borderColor: '#b91c1c',
        borderWidth: 1,
      },
    ],
  };
});

const barChartOptions = {
  responsive: true,
  maintainAspectRatio: true,
  plugins: {
    legend: { position: 'top' },
  },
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
        borderColor: '#8b5cf6',
        backgroundColor: 'rgba(139, 92, 246, 0.1)',
        fill: true,
        tension: 0.4,
        pointBackgroundColor: net.map((v: number) => v >= 0 ? '#059669' : '#dc2626'),
      },
    ],
  };
});

const lineChartOptions = {
  responsive: true,
  maintainAspectRatio: true,
  plugins: {
    legend: { position: 'top' },
  },
};

// ============================================================
// METHODS
// ============================================================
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
function printReport() {
  window.print();
}

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(() => {
  loadCategories();
  fetchData();
});
</script>

<style scoped>
.daily-cashflow-report {
  padding: 16px;
}

.report-header {
  margin-bottom: 16px;
}

.report-header h2 {
  font-size: 20px;
  margin: 0 0 4px 0;
  color: #1f2937;
}

.report-header p {
  font-size: 14px;
  color: #6b7280;
  margin: 0;
}

.charts-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  margin: 16px 0;
}

.chart-card {
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 16px;
}

.chart-card h4 {
  margin: 0 0 12px 0;
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
}

.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  color: #6b7280;
}

.spinner {
  width: 40px;
  height: 40px;
  border: 3px solid #e5e7eb;
  border-top-color: #059669;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  margin-bottom: 12px;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 768px) {
  .charts-row {
    grid-template-columns: 1fr;
  }
}

@media print {
  .daily-cashflow-report {
    padding: 0;
  }
}
</style>