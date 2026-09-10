<template>
  <div class="report-filter-bar">
    <!-- Date Range -->
    <div class="filter-group">
      <label>Date Range</label>
      <select v-model="dateRange" @change="handleFilterChange">
        <option value="today">Today</option>
        <option value="7days">Last 7 Days</option>
        <option value="30days">Last 30 Days</option>
        <option value="month">This Month</option>
        <option value="last_month">Last Month</option>
        <option value="custom">Custom Range</option>
      </select>
    </div>

    <!-- Custom Date Range -->
    <div v-if="dateRange === 'custom'" class="filter-group date-range">
      <input type="date" v-model="fromDate" @change="handleFilterChange" />
      <span>to</span>
      <input type="date" v-model="toDate" @change="handleFilterChange" />
    </div>

    <!-- Shop Type (Only if user has access to both) -->
    <div v-if="showShopFilter" class="filter-group">
      <label>Shop</label>
      <select v-model="shopType" @change="handleFilterChange">
        <option value="auto-parts">Auto Parts</option>
        <option value="feed-fodder">Feed & Fodder</option>
      </select>
    </div>

    <!-- Category Filter -->
    <div v-if="showCategoryFilter" class="filter-group">
      <label>Category</label>
      <select v-model="category" @change="handleFilterChange">
        <option value="">All Categories</option>
        <option v-for="cat in categories" :key="cat.id" :value="cat.id">
          {{ cat.name }}
        </option>
      </select>
    </div>

    <!-- Search -->
    <div class="filter-group search-group">
      <input
        type="text"
        v-model="search"
        placeholder="Search..."
        @input="handleFilterChange"
      />
    </div>

    <!-- Apply / Reset -->
    <div class="filter-actions">
      <button class="btn-apply" @click="applyFilters">Apply</button>
      <button class="btn-reset" @click="resetFilters">Reset</button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import dayjs from 'dayjs';

const props = defineProps<{
  showShopFilter?: boolean;
  showCategoryFilter?: boolean;
  categories?: any[];
  initialDateRange?: string;
}>();

const emit = defineEmits<{
  (e: 'filter-change', filters: any): void;
  (e: 'apply'): void;
  (e: 'reset'): void;
}>();

const dateRange = ref(props.initialDateRange || '30days');
const fromDate = ref(dayjs().startOf('month').format('YYYY-MM-DD'));
const toDate = ref(dayjs().format('YYYY-MM-DD'));
const shopType = ref('auto-parts');
const category = ref('');
const search = ref('');

function handleFilterChange() {
  // Emit filter change with debounce
  clearTimeout((window as any)._filterTimeout);
  (window as any)._filterTimeout = setTimeout(() => {
    applyFilters();
  }, 300);
}

function applyFilters() {
  const filters: any = {
    dateRange: dateRange.value,
    search: search.value,
    shopType: shopType.value,
    category: category.value,
  };

  if (dateRange.value === 'custom') {
    filters.fromDate = fromDate.value;
    filters.toDate = toDate.value;
  } else {
    // Calculate dates based on range
    const today = dayjs();
    switch (dateRange.value) {
      case 'today':
        filters.fromDate = today.format('YYYY-MM-DD');
        filters.toDate = today.format('YYYY-MM-DD');
        break;
      case '7days':
        filters.fromDate = today.subtract(7, 'day').format('YYYY-MM-DD');
        filters.toDate = today.format('YYYY-MM-DD');
        break;
      case '30days':
        filters.fromDate = today.subtract(30, 'day').format('YYYY-MM-DD');
        filters.toDate = today.format('YYYY-MM-DD');
        break;
      case 'month':
        filters.fromDate = today.startOf('month').format('YYYY-MM-DD');
        filters.toDate = today.format('YYYY-MM-DD');
        break;
      case 'last_month':
        filters.fromDate = today.subtract(1, 'month').startOf('month').format('YYYY-MM-DD');
        filters.toDate = today.subtract(1, 'month').endOf('month').format('YYYY-MM-DD');
        break;
    }
  }

  emit('filter-change', filters);
  emit('apply');
}

function resetFilters() {
  dateRange.value = '30days';
  fromDate.value = dayjs().startOf('month').format('YYYY-MM-DD');
  toDate.value = dayjs().format('YYYY-MM-DD');
  shopType.value = 'auto-parts';
  category.value = '';
  search.value = '';
  emit('reset');
  applyFilters();
}

// Watch for category changes from parent
watch(() => props.categories, () => {
  // Reset category if categories change
  category.value = '';
}, { deep: true });
</script>

<style scoped>
.report-filter-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: 12px;
  padding: 12px 16px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  margin-bottom: 16px;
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
  letter-spacing: 0.5px;
}

.filter-group select,
.filter-group input {
  padding: 6px 10px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 13px;
  background: white;
  min-width: 120px;
}

.filter-group select:focus,
.filter-group input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
}

.date-range {
  display: flex;
  flex-direction: row;
  align-items: center;
  gap: 6px;
}

.date-range input {
  min-width: 130px;
}

.date-range span {
  font-size: 13px;
  color: #6b7280;
}

.search-group {
  flex: 1;
  min-width: 200px;
}

.search-group input {
  width: 100%;
  min-width: 150px;
}

.filter-actions {
  display: flex;
  gap: 6px;
  align-items: flex-end;
  padding-bottom: 1px;
}

.btn-apply {
  padding: 6px 16px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 6px;
  font-size: 13px;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-apply:hover {
  background: #047857;
}

.btn-reset {
  padding: 6px 16px;
  background: #f3f4f6;
  color: #4b5563;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 13px;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-reset:hover {
  background: #e5e7eb;
}

@media (max-width: 768px) {
  .report-filter-bar {
    flex-direction: column;
    align-items: stretch;
  }
  
  .date-range {
    flex-wrap: wrap;
  }
  
  .filter-actions {
    margin-top: 4px;
  }
}
</style>