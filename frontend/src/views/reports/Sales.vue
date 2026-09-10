<!-- frontend/src/views/reports/Sales.vue -->

<template>
  <div class="sales-report">
    <!-- Header -->
    <div class="report-header">
      <div class="header-left">
        <h1>📊 Sales Report</h1>
        <span class="report-period">{{ formattedDateRange }}</span>
      </div>
      <div class="header-right">
        <button class="btn-outline" @click="refresh" :disabled="loading">
          <span class="icon">⟳</span> Refresh
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="filter-section">
      <div class="filter-row">
        <!-- Date Range -->
        <div class="filter-group">
          <label>Date Range</label>
          <div class="date-presets">
            <button
              v-for="preset in datePresets"
              :key="preset.value"
              class="preset-btn"
              :class="{ active: filters.dateRange.preset === preset.value }"
              @click="setDatePreset(preset.value)"
            >
              {{ preset.label }}
            </button>
          </div>
          <div class="date-inputs">
            <input
              type="date"
              :value="filters.dateRange.start"
              @change="updateDate('start', $event)"
              class="date-input"
            />
            <span class="date-sep">→</span>
            <input
              type="date"
              :value="filters.dateRange.end"
              @change="updateDate('end', $event)"
              class="date-input"
            />
          </div>
        </div>

        <!-- Payment Status -->
        <div class="filter-group">
          <label>Payment Status</label>
          <select :value="filters.paymentStatus" @change="updateFilter('paymentStatus', $event)" class="filter-select">
            <option :value="null">All Status</option>
            <option value="paid">✅ Paid</option>
            <option value="partial">🟡 Partial</option>
            <option value="unpaid">❌ Unpaid</option>
          </select>
        </div>

        <!-- Apply/Reset -->
        <div class="filter-actions">
          <button class="btn-apply" @click="applyFilters" :disabled="loading">
            Apply Filters
          </button>
          <button class="btn-reset" @click="resetFilters" :disabled="loading">
            Reset
          </button>
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="loading-state">
      <div class="spinner"></div>
      <span>Loading report data...</span>
    </div>

    <!-- Report Content -->
    <div v-else-if="salesData.length > 0" class="report-content">
      <!-- KPI Cards -->
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-icon">💰</div>
          <div class="kpi-info">
            <div class="kpi-label">Total Revenue</div>
            <div class="kpi-value">Rs {{ formatCurrency(summary?.totalSales || 0) }}</div>
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-icon">📊</div>
          <div class="kpi-info">
            <div class="kpi-label">Total Transactions</div>
            <div class="kpi-value">{{ formatNumber(summary?.totalCount || 0) }}</div>
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-icon">📦</div>
          <div class="kpi-info">
            <div class="kpi-label">Items Sold</div>
            <div class="kpi-value">{{ formatNumber(summary?.totalItems || 0) }}</div>
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-icon">✅</div>
          <div class="kpi-info">
            <div class="kpi-label">Collection Rate</div>
            <div class="kpi-value">{{ summary?.collectionRate || 0 }}%</div>
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-icon">👤</div>
          <div class="kpi-info">
            <div class="kpi-label">Top Customer</div>
            <div class="kpi-value">{{ insights?.topCustomer?.name || '—' }}</div>
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-icon">🏆</div>
          <div class="kpi-info">
            <div class="kpi-label">Best Product</div>
            <div class="kpi-value">{{ insights?.bestProduct?.name || '—' }}</div>
          </div>
        </div>
      </div>

      <!-- Data Table -->
      <div class="table-section">
        <div class="table-header">
          <h3>📋 Transaction Details</h3>
          <span class="table-count">{{ pagination?.total || 0 }} records</span>
        </div>
        <DataTable
          :data="salesData"
          :columns="tableColumns"
          :loading="loading"
          :show-pagination="true"
          :pagination="pagination"
          :items-per-page="filters.perPage"
          @update:items-per-page="handlePerPageChange"
          @page-change="handlePageChange"
          empty-message="No sales data found for the selected filters"
        >
          <template #col-status="{ item }">
            <span class="status-badge" :class="getStatusClass(item.status)">
              {{ getStatusLabel(item.status) }}
            </span>
          </template>

          <template #col-customer="{ item }">
            {{ item.customer?.name || 'Walk-in' }}
          </template>

          <template #col-amount="{ item }">
            <span class="amount">Rs {{ formatCurrency(item.grand_total) }}</span>
          </template>
        </DataTable>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else class="empty-state">
      <span class="empty-icon">📭</span>
      <h3>No Sales Data</h3>
      <p>Try adjusting your filters or date range</p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useReportStore } from '@/stores/report';
import { storeToRefs } from 'pinia';
import DataTable from '@/components/common/DataTable.vue';
import dayjs from 'dayjs';

const reportStore = useReportStore();

// ✅ Store to refs
const { loading, salesData, summary, pagination, chartData, insights, filters } = storeToRefs(reportStore);
const { fetchSalesReport, updateFilters,  goToPage, setPerPage } = reportStore;

// Date Presets
const datePresets = [
  { label: 'Today', value: 'today' },
  { label: 'This Week', value: 'this_week' },
  { label: 'This Month', value: 'this_month' },
  { label: 'Last Month', value: 'last_month' },
  { label: 'This Year', value: 'this_year' },
];

// Table Columns
const tableColumns = [
  { key: 'invoice_number', label: 'Invoice #', width: '12%' },
  { key: 'sale_date', label: 'Date', width: '12%' },
  { key: 'customer', label: 'Customer', width: '15%' },
  { key: 'items_count', label: 'Items', width: '8%', align: 'center' },
  { key: 'amount', label: 'Amount', width: '15%', align: 'right' },
  { key: 'discount', label: 'Discount', width: '10%', align: 'right' },
  { key: 'status', label: 'Status', width: '12%', align: 'center' },
];

// Computed
const formattedDateRange = computed(() => {
  if (!filters.value?.dateRange) return 'Select date range';
  const start = dayjs(filters.value.dateRange.start).format('DD MMM YYYY');
  const end = dayjs(filters.value.dateRange.end).format('DD MMM YYYY');
  return `${start} - ${end}`;
});

// Methods
function formatCurrency(value: number): string {
  return Math.round(value || 0).toLocaleString();
}

function formatNumber(value: number): string {
  return Math.round(value || 0).toLocaleString();
}

function getStatusClass(status: string): string {
  const classes: Record<string, string> = {
    paid: 'status-paid',
    partial: 'status-partial',
    unpaid: 'status-unpaid',
  };
  return classes[status] || '';
}

function getStatusLabel(status: string): string {
  const labels: Record<string, string> = {
    paid: '✅ Paid',
    partial: '🟡 Partial',
    unpaid: '❌ Unpaid',
  };
  return labels[status] || status;
}

function setDatePreset(preset: string) {
  const today = dayjs();
  let start: dayjs.Dayjs, end: dayjs.Dayjs;

  switch (preset) {
    case 'today':
      start = today;
      end = today;
      break;
    case 'this_week':
      start = today.startOf('week');
      end = today;
      break;
    case 'this_month':
      start = today.startOf('month');
      end = today;
      break;
    case 'last_month':
      start = today.subtract(1, 'month').startOf('month');
      end = today.subtract(1, 'month').endOf('month');
      break;
    case 'this_year':
      start = today.startOf('year');
      end = today;
      break;
    default:
      start = today.startOf('month');
      end = today;
  }

  updateFilters({
    dateRange: {
      start: start.format('YYYY-MM-DD'),
      end: end.format('YYYY-MM-DD'),
      preset,
    },
  });
  fetchSalesReport();
}

function updateDate(field: 'start' | 'end', event: Event) {
  const target = event.target as HTMLInputElement;
  const current = filters.value.dateRange;
  updateFilters({
    dateRange: {
      ...current,
      [field]: target.value,
      preset: 'custom',
    },
  });
}

function updateFilter(field: string, event: Event) {
  const target = event.target as HTMLSelectElement;
  const value = target.value === 'null' ? null : target.value;
  updateFilters({ [field]: value });
}

function applyFilters() {
  fetchSalesReport();
}

function resetFilters() {
  resetFilters();
  fetchSalesReport();
}

function refresh() {
  fetchSalesReport();
}

function handlePageChange(page: number) {
  goToPage(page);
  fetchSalesReport();
}

function handlePerPageChange(perPage: number) {
  setPerPage(perPage);
  fetchSalesReport();
}

// Lifecycle
onMounted(() => {
  fetchSalesReport();
});
</script>

<style scoped>
.sales-report {
  padding: 20px;
  background: #f8fafc;
  min-height: 100vh;
}

/* Header */
.report-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  background: white;
  padding: 16px 24px;
  border-radius: 12px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.header-left h1 {
  font-size: 24px;
  font-weight: 700;
  color: #0f172a;
  margin: 0;
}

.report-period {
  font-size: 13px;
  color: #64748b;
  display: block;
  margin-top: 4px;
}

.header-right button {
  padding: 8px 16px;
  border: none;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 6px;
  transition: all 0.2s;
}

.btn-outline {
  background: #f1f5f9;
  color: #334155;
}

.btn-outline:hover {
  background: #e2e8f0;
}

/* Filters */
.filter-section {
  background: white;
  padding: 16px 20px;
  border-radius: 12px;
  margin-bottom: 24px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.filter-row {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  align-items: flex-end;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.filter-group label {
  font-size: 11px;
  font-weight: 600;
  color: #475569;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.date-presets {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}

.preset-btn {
  padding: 2px 12px;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
  font-size: 11px;
  cursor: pointer;
  height: 28px;
  transition: all 0.2s;
  color: #475569;
}

.preset-btn:hover {
  background: #e2e8f0;
}

.preset-btn.active {
  background: #059669;
  color: white;
  border-color: #059669;
}

.date-inputs {
  display: flex;
  align-items: center;
  gap: 8px;
}

.date-input {
  padding: 4px 8px;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
  font-size: 12px;
  height: 28px;
  background: white;
}

.date-input:focus {
  outline: none;
  border-color: #059669;
}

.date-sep {
  color: #94a3b8;
  font-size: 12px;
}

.filter-select {
  padding: 4px 8px;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
  font-size: 12px;
  height: 28px;
  min-width: 140px;
  background: white;
}

.filter-actions {
  display: flex;
  gap: 8px;
}

.btn-apply {
  padding: 4px 20px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  font-size: 12px;
  cursor: pointer;
  height: 28px;
  font-weight: 500;
}

.btn-apply:hover:not(:disabled) {
  background: #047857;
}

.btn-apply:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-reset {
  padding: 4px 16px;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
  font-size: 12px;
  cursor: pointer;
  height: 28px;
  color: #475569;
}

.btn-reset:hover:not(:disabled) {
  background: #e2e8f0;
}

/* Loading */
.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px;
  background: white;
  border-radius: 12px;
}

.spinner {
  width: 40px;
  height: 40px;
  border: 3px solid #e2e8f0;
  border-top-color: #059669;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 60px;
  background: white;
  border-radius: 12px;
}

.empty-icon {
  font-size: 48px;
  display: block;
  margin-bottom: 16px;
}

.empty-state h3 {
  font-size: 18px;
  color: #0f172a;
  margin: 0;
}

.empty-state p {
  color: #94a3b8;
  margin-top: 8px;
}

/* KPI Cards */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.kpi-card {
  background: white;
  padding: 16px 20px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  gap: 14px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.kpi-icon {
  font-size: 28px;
  width: 48px;
  height: 48px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f1f5f9;
  border-radius: 10px;
}

.kpi-info {
  flex: 1;
}

.kpi-label {
  font-size: 11px;
  font-weight: 600;
  color: #94a3b8;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.kpi-value {
  font-size: 20px;
  font-weight: 700;
  color: #0f172a;
  line-height: 1.2;
}

/* Table */
.table-section {
  background: white;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.table-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 20px;
  border-bottom: 1px solid #f1f5f9;
}

.table-header h3 {
  font-size: 14px;
  font-weight: 600;
  color: #0f172a;
  margin: 0;
}

.table-count {
  font-size: 12px;
  color: #94a3b8;
}

.status-badge {
  padding: 2px 12px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 500;
  display: inline-block;
}

.status-paid {
  background: #dcfce7;
  color: #166534;
}

.status-partial {
  background: #fef3c7;
  color: #92400e;
}

.status-unpaid {
  background: #fee2e2;
  color: #991b1b;
}

.amount {
  font-weight: 600;
  color: #059669;
}

/* Responsive */
@media (max-width: 768px) {
  .filter-row {
    flex-direction: column;
    align-items: stretch;
  }
  
  .filter-group {
    width: 100%;
  }
  
  .date-presets {
    flex-wrap: wrap;
  }
  
  .kpi-grid {
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  }
}
</style>