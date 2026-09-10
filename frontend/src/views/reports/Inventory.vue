<!-- frontend/src/views/reports/Inventory.vue -->

<template>
  <div class="report-page">
    <div class="report-header">
      <h2>📦 Inventory Report</h2>
      <div class="header-actions">
        <button class="btn-refresh" @click="refresh" :disabled="loading">
          <span v-if="loading">⏳</span>
          <span v-else>🔄</span>
          Refresh
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="filter-bar">
      <div class="filter-group">
        <label>Category</label>
        <select :value="filters.categoryId" @change="updateFilter('categoryId', $event)">
          <option :value="null">All Categories</option>
          <option v-for="cat in categories" :key="cat.id" :value="cat.id">
            {{ cat.name }}
          </option>
        </select>
      </div>

      <div class="filter-group" v-if="shopType === 'auto-parts'">
        <label>Brand</label>
        <select :value="filters.brandId" @change="updateFilter('brandId', $event)">
          <option :value="null">All Brands</option>
          <option v-for="brand in brands" :key="brand.id" :value="brand.id">
            {{ brand.name }}
          </option>
        </select>
      </div>

      <button class="btn-apply" @click="applyFilters" :disabled="loading">
        Apply
      </button>
      <button class="btn-reset" @click="resetFilters" :disabled="loading">
        Reset
      </button>
      <button class="btn-export" @click="exportCSV" :disabled="exporting || inventoryData.length === 0">
        📥 CSV
      </button>
    </div>

    <!-- Summary Cards -->
    <div class="summary-cards" v-if="summary">
      <div class="card">
        <div class="card-label">Total Products</div>
        <div class="card-value">{{ summary.totalProducts }}</div>
      </div>
      <div class="card">
        <div class="card-label">Total Stock</div>
        <div class="card-value">{{ formatNumber(summary.totalStock) }}</div>
      </div>
      <div class="card">
        <div class="card-label">Low Stock</div>
        <div class="card-value text-warning">{{ summary.lowStock }}</div>
      </div>
      <div class="card">
        <div class="card-label">Out of Stock</div>
        <div class="card-value text-red">{{ summary.outOfStock }}</div>
      </div>
    </div>

    <!-- Data Table -->
    <div class="table-container">
      <DataTable
        :data="inventoryData"
        :columns="columns"
        :loading="loading"
        :show-pagination="true"
        :pagination="pagination"
        :items-per-page="filters.perPage"
        @update:items-per-page="handlePerPageChange"
        @page-change="handlePageChange"
        empty-message="No inventory data found"
      >
        <template #col-status="{ item }">
          <span class="status-badge" :class="getStockStatusClass(item)">
            {{ getStockStatusLabel(item) }}
          </span>
        </template>
      </DataTable>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useReportStore } from '@/stores/report';
import { useShopStore } from '@/stores/shop';
import DataTable from '@/components/common/DataTable.vue';

const reportStore = useReportStore();
const shopStore = useShopStore();

// Computed
const loading = computed(() => reportStore.loading);
const exporting = computed(() => reportStore.exporting);
const inventoryData = computed(() => reportStore.inventoryData);
const summary = computed(() => reportStore.summary);
const pagination = computed(() => reportStore.pagination);
const filters = computed(() => reportStore.filters);
const shopType = computed(() => shopStore.currentShopType || 'auto-parts');

// State
const categories = ref<any[]>([]);
const brands = ref<any[]>([]);

// Columns
const columns = computed(() => {
  const base = [
    { key: 'name', label: 'Product Name', width: '20%' },
    { key: 'category', label: 'Category', width: '12%' },
  ];

  if (shopType.value === 'auto-parts') {
    base.push({ key: 'brand', label: 'Brand', width: '10%' });
  }

  if (shopType.value === 'auto-parts') {
    base.push(
      { key: 'stock', label: 'Stock', width: '10%', align: 'center' },
      { key: 'min_stock', label: 'Min Stock', width: '10%', align: 'center' },
    );
  } else {
    base.push(
      { key: 'stock_1', label: 'Unit 1 (Bags)', width: '12%', align: 'center' },
      { key: 'stock_2', label: 'Unit 2 (KG)', width: '12%', align: 'center' },
    );
  }

  base.push(
    { key: 'status', label: 'Status', width: '10%', align: 'center' },
  );

  return base;
});

// Methods
function formatNumber(value: number): string {
  return Math.round(value || 0).toLocaleString();
}

function getStockStatusClass(item: any): string {
  const stock = shopType.value === 'auto-parts' 
    ? (item.stock_quantity || 0) 
    : (item.stock_quantity_2 || 0);
  const minStock = item.minimum_stock || 0;
  
  if (stock <= 0) return 'status-out';
  if (stock <= minStock) return 'status-low';
  return 'status-in';
}

function getStockStatusLabel(item: any): string {
  const stock = shopType.value === 'auto-parts' 
    ? (item.stock_quantity || 0) 
    : (item.stock_quantity_2 || 0);
  const minStock = item.minimum_stock || 0;
  
  if (stock <= 0) return '❌ Out of Stock';
  if (stock <= minStock) return '🟡 Low Stock';
  return '✅ In Stock';
}

function updateFilter(field: string, event: Event) {
  const target = event.target as HTMLSelectElement;
  const value = target.value === 'null' ? null : target.value;
  reportStore.updateFilters({ [field]: value });
}

function applyFilters() {
  reportStore.fetchInventoryReport();
}

function resetFilters() {
  reportStore.resetFilters();
  reportStore.fetchInventoryReport();
}

function refresh() {
  reportStore.fetchInventoryReport();
}

function exportCSV() {
  reportStore.exportReport('inventory', 'csv');
}

function handlePageChange(page: number) {
  reportStore.goToPage(page);
  reportStore.fetchInventoryReport();
}

function handlePerPageChange(perPage: number) {
  reportStore.setPerPage(perPage);
  reportStore.fetchInventoryReport();
}

// Lifecycle
onMounted(() => {
  reportStore.fetchInventoryReport();
  // Load categories and brands
  // You can add API calls here
});
</script>

<style scoped>
.report-page {
  padding: 16px;
}

.report-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.report-header h2 {
  font-size: 18px;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}

.btn-refresh {
  padding: 6px 16px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 12px;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 6px;
}

.btn-refresh:hover:not(:disabled) {
  background: #e5e7eb;
}

.btn-refresh:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.filter-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  padding: 16px;
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  margin-bottom: 16px;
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
  color: #4b5563;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.filter-group select {
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  height: 28px;
  min-width: 120px;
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
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  cursor: pointer;
  height: 28px;
}

.btn-reset:hover:not(:disabled) {
  background: #e5e7eb;
}

.btn-reset:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-export {
  padding: 4px 16px;
  background: #3b82f6;
  color: white;
  border: none;
  border-radius: 4px;
  font-size: 12px;
  cursor: pointer;
  height: 28px;
}

.btn-export:hover:not(:disabled) {
  background: #2563eb;
}

.btn-export:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Summary Cards */
.summary-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 12px;
  margin-bottom: 16px;
}

.card {
  padding: 12px 16px;
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.card-label {
  font-size: 10px;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.card-value {
  font-size: 18px;
  font-weight: 700;
  color: #1f2937;
}

.text-warning {
  color: #f59e0b;
}

.text-red {
  color: #dc2626;
}

/* Table */
.table-container {
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  overflow: hidden;
}

.status-badge {
  padding: 2px 12px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 500;
  display: inline-block;
}

.status-in {
  background: #dcfce7;
  color: #166534;
}

.status-low {
  background: #fef3c7;
  color: #92400e;
}

.status-out {
  background: #fee2e2;
  color: #991b1b;
}

@media (max-width: 768px) {
  .filter-bar {
    flex-direction: column;
    align-items: stretch;
  }

  .filter-group {
    width: 100%;
  }

  .summary-cards {
    grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
  }
}
</style>