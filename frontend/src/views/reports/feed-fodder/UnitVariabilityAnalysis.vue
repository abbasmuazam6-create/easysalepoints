<template>
  <div class="unit-variability">
    <div class="report-header">
      <h2>📦 Unit Variability Analysis</h2>
      <p>Feed & Fodder Shop - Track inconsistent customer weights</p>
    </div>

    <ReportFilterBar
      :show-shop-filter="false"
      :show-category-filter="false"
      :show-customer-filter="true"
      initial-date-range="30days"
      @filter-change="applyFilters"
      @reset="resetFilters"
    />

    <div v-if="loading" class="loading-state">
      <div class="spinner"></div>
      <span>Loading variability data...</span>
    </div>

    <template v-else>
      <ReportSummaryCards :cards="kpiCards" />

      <div class="chart-card">
        <h4>Variability by Customer</h4>
        <ReportCharts type="bar" :data="variabilityChartData" />
      </div>

      <ReportTable
        :data="tableData"
        :columns="tableColumns"
        title="Customer Variability Details"
        :per-page="20"
      />

      <ReportExport
        :report-data="tableData"
        :report-title="'Unit_Variability_Analysis'"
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

const shopStore = useShopStore();
const reportStore = useReportStore();

const loading = computed(() => reportStore.loading);
const unitVariabilityData = computed(() => reportStore.unitVariabilityData);
const unitVariabilitySummary = computed(() => reportStore.unitVariabilitySummary);

const kpiCards = computed(() => {
  const s = unitVariabilitySummary.value || { total_customers: 0, avg_variability: 0, highest_variability: 0 };
  return [
    { label: 'Total Customers', value: s.total_customers || 0, class: 'info' },
    { label: 'Avg Variability', value: s.avg_variability || 0, class: 'primary' },
    { label: 'Highest Variability', value: s.highest_variability || 0, class: 'danger' },
  ];
});

const tableColumns = [
  { key: 'customer_name', label: 'Customer' },
  { key: 'avg_kg_per_unit', label: 'Avg KG/Unit', align: 'right' },
  { key: 'variability', label: 'Variability (StdDev)', align: 'right' },
  { key: 'transactions', label: 'Transactions', align: 'center' },
  { key: 'min_kg', label: 'Min KG', align: 'right' },
  { key: 'max_kg', label: 'Max KG', align: 'right' },
];

const tableData = computed(() => unitVariabilityData.value || []);

const variabilityChartData = computed(() => {
  const data = unitVariabilityData.value || [];
  const sorted = [...data].sort((a, b) => b.variability - a.variability).slice(0, 15);
  return {
    labels: sorted.map((i: any) => i.customer_name),
    datasets: [{ label: 'Variability', data: sorted.map((i: any) => i.variability), backgroundColor: sorted.map((i: any) => i.variability > 10 ? '#ef4444' : i.variability > 5 ? '#f59e0b' : '#059669') }],
  };
});

async function fetchData() {
  const shopId = shopStore.currentShopId;
  if (!shopId) return;
  const f = reportStore.cashflowFilters;
  await reportStore.fetchUnitVariability({ shop_id: shopId, from_date: f.fromDate, to_date: f.toDate });
}

function applyFilters(f: any) {
  reportStore.updateCashflowFilters({ fromDate: f.fromDate, toDate: f.toDate, shopType: f.shopType || 'feed-fodder' });
  fetchData();
}

function resetFilters() { reportStore.resetCashflowFilters(); fetchData(); }
function exportPDF() {}
function exportExcel() {}
function printReport() { window.print(); }

onMounted(() => { fetchData(); });
</script>

<style scoped>
.unit-variability { padding: 16px; }
.report-header { margin-bottom: 16px; }
.report-header h2 { font-size: 20px; margin: 0 0 4px 0; color: #1f2937; }
.report-header p { font-size: 14px; color: #6b7280; margin: 0; }
.chart-card { background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; margin: 16px 0; }
.chart-card h4 { margin: 0 0 12px 0; font-size: 14px; font-weight: 600; color: #1f2937; }
.loading-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 20px; color: #6b7280; }
.spinner { width: 40px; height: 40px; border: 3px solid #e5e7eb; border-top-color: #059669; border-radius: 50%; animation: spin 0.8s linear infinite; margin-bottom: 12px; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>