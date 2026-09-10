<template>
  <div class="profit-analysis-report">
    <div class="report-header">
      <h2>📈 Profit Analysis</h2>
      <p>Auto Parts Shop</p>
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
      <span>Loading profit analysis...</span>
    </div>

    <template v-else>
      <ReportSummaryCards :cards="kpiCards" />

      <div class="charts-row">
        <div class="chart-card">
          <h4>Profit by Category</h4>
          <ReportCharts type="bar" :data="categoryChartData" />
        </div>
        <div class="chart-card">
          <h4>Profit by Brand</h4>
          <ReportCharts type="bar" :data="brandChartData" />
        </div>
      </div>

      <div class="chart-card full-width">
        <h4>Revenue vs COGS vs Profit</h4>
        <ReportCharts type="bar" :data="waterfallChartData" />
      </div>

      <ReportTable
        :data="tableData"
        :columns="tableColumns"
        title="Product Profit Details"
        :per-page="20"
        :totals="tableTotals"
      />

      <ReportExport
        :report-data="tableData"
        :report-title="'Profit_Analysis'"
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

const shopStore = useShopStore();
const reportStore = useReportStore();

const categories = ref([]);
const loading = computed(() => reportStore.loading);
const profitData = computed(() => reportStore.profitData);
const profitSummary = computed(() => reportStore.profitSummary);
const profitBreakdown = computed(() => reportStore.profitBreakdown);

const kpiCards = computed(() => {
  const s = profitSummary.value || { totalRevenue: 0, totalCogs: 0, totalProfit: 0, grossProfitPercentage: 0, avgProfitPerUnit: 0, totalProducts: 0 };
  return [
    { label: 'Gross Profit %', value: s.grossProfitPercentage + '%', class: s.grossProfitPercentage > 30 ? 'primary' : 'warning' },
    { label: 'Total Profit', value: `Rs ${formatNumber(s.totalProfit)}`, class: 'primary' },
    { label: 'Avg Profit/Unit', value: `Rs ${formatNumber(s.avgProfitPerUnit)}`, class: 'info' },
    { label: 'Products Analyzed', value: s.totalProducts, class: 'info' },
  ];
});

// ✅ Updated table columns - Removed product_id and category_id
const tableColumns = [
  { key: 'product_name', label: 'Product' },
  { key: 'brand_name', label: 'Brand' },
  { key: 'category_name', label: 'Category' },
  { key: 'total_quantity', label: 'Qty Sold', align: 'right', format: formatNumber },
  { key: 'total_revenue', label: 'Revenue (Rs)', align: 'right', format: formatNumber },
  { key: 'total_cogs', label: 'COGS (Rs)', align: 'right', format: formatNumber },
  { key: 'total_profit', label: 'Profit (Rs)', align: 'right', format: formatNumber },
  { key: 'avg_profit_per_unit', label: 'Profit/Unit', align: 'right', format: formatNumber },
];

const tableData = computed(() => profitData.value || []);

const tableTotals = computed(() => {
  const data = tableData.value;
  if (!data || data.length === 0) return {};
  
  const totalQuantity = data.reduce((sum, row) => sum + (Number(row.total_quantity) || 0), 0);
  const totalRevenue = data.reduce((sum, row) => sum + (Number(row.total_revenue) || 0), 0);
  const totalCogs = data.reduce((sum, row) => sum + (Number(row.total_cogs) || 0), 0);
  const totalProfit = data.reduce((sum, row) => sum + (Number(row.total_profit) || 0), 0);
  const totalAvgProfit = totalQuantity > 0 ? totalProfit / totalQuantity : 0;
  
  return {
    total_quantity: totalQuantity,
    total_revenue: totalRevenue,
    total_cogs: totalCogs,
    total_profit: totalProfit,
    avg_profit_per_unit: totalAvgProfit,
  };
});

const categoryChartData = computed(() => {
  const b = profitBreakdown.value?.categories || [];
  return { labels: b.map((i: any) => i.category), datasets: [{ label: 'Profit Margin %', data: b.map((i: any) => i.margin), backgroundColor: b.map((i: any) => i.margin > 30 ? '#059669' : i.margin > 15 ? '#f59e0b' : '#ef4444') }] };
});

const brandChartData = computed(() => {
  const b = profitBreakdown.value?.brands || [];
  return { labels: b.map((i: any) => i.brand), datasets: [{ label: 'Profit Margin %', data: b.map((i: any) => i.margin), backgroundColor: '#3b82f6' }] };
});

const waterfallChartData = computed(() => {
  const s = profitSummary.value || { totalRevenue: 0, totalCogs: 0, totalProfit: 0 };
  return { labels: ['Revenue', 'COGS', 'Profit'], datasets: [{ label: 'Amount (Rs)', data: [s.totalRevenue, s.totalCogs, s.totalProfit], backgroundColor: ['#059669', '#ef4444', '#3b82f6'] }] };
});

function formatNumber(v: any): string {
  const n = Number(v);
  return isNaN(n) || n === 0 ? '0' : Math.round(n).toLocaleString();
}

async function fetchData() {
  const shopId = shopStore.currentShopId;
  if (!shopId) return;
  const f = reportStore.cashflowFilters;
  await reportStore.fetchProfitAnalysis({ shop_id: shopId, from_date: f.fromDate, to_date: f.toDate, shop_type: 'auto-parts', category_id: f.categoryId || undefined });
}

async function loadCategories() {
  try {
    const shopId = shopStore.currentShopId;
    if (!shopId) return;
    const r = await api.get('/categories', { params: { shop_id: shopId, shop_type: 'auto-parts', active_only: true } });
    if (r.data.success) categories.value = r.data.data || [];
  } catch (e) { console.error(e); }
}

function applyFilters(f: any) {
  reportStore.updateCashflowFilters({ fromDate: f.fromDate, toDate: f.toDate, shopType: f.shopType || 'auto-parts', categoryId: f.category || null });
  fetchData();
}

function resetFilters() { reportStore.resetCashflowFilters(); fetchData(); }
function exportPDF() {}
function exportExcel() {}
function printReport() { window.print(); }

onMounted(() => { loadCategories(); fetchData(); });
</script>

<style scoped>
.profit-analysis-report { padding: 16px; }
.report-header { margin-bottom: 16px; }
.report-header h2 { font-size: 20px; margin: 0 0 4px 0; color: #1f2937; }
.report-header p { font-size: 14px; color: #6b7280; margin: 0; }
.charts-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 16px 0; }
.chart-card { background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; }
.chart-card h4 { margin: 0 0 12px 0; font-size: 14px; font-weight: 600; color: #1f2937; }
.chart-card.full-width { grid-column: 1 / -1; }
.loading-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 20px; color: #6b7280; }
.spinner { width: 40px; height: 40px; border: 3px solid #e5e7eb; border-top-color: #059669; border-radius: 50%; animation: spin 0.8s linear infinite; margin-bottom: 12px; }
@keyframes spin { to { transform: rotate(360deg); } }
@media (max-width: 768px) { .charts-row { grid-template-columns: 1fr; } }
</style>