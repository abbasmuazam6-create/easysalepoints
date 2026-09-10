<template>
  <div class="global-filters">
    <!-- Search Input -->
    <div class="filter-search">
      <font-awesome-icon icon="fa-solid fa-search" class="search-icon" />
      <input
        v-model="searchQuery"
        type="text"
        :placeholder="searchPlaceholder"
        class="search-input"
        @input="onSearch"
      />
      <button v-if="searchQuery" @click="clearSearch" class="clear-btn">
        <font-awesome-icon icon="fa-solid fa-times" />
      </button>
    </div>

    <!-- Filter Dropdowns -->
    <div class="filter-dropdowns">
      <!-- Status Filter -->
      <select v-model="statusFilter" @change="onFilterChange" class="filter-select">
        <option value="">All Status</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>

      <!-- Shop Type Filter -->
      <select v-if="showShopTypeFilter" v-model="shopTypeFilter" @change="onFilterChange" class="filter-select">
        <option value="">All Types</option>
        <option v-for="type in shopTypes" :key="type.id" :value="type.id">
          {{ type.name }}
        </option>
      </select>

      <!-- Additional Filters Slot -->
      <slot name="extra-filters"></slot>

      <!-- Clear Filters -->
      <button v-if="hasActiveFilters" @click="clearAllFilters" class="clear-filters-btn">
        <font-awesome-icon icon="fa-solid fa-undo" />
        Reset
      </button>
    </div>

    <!-- Filter Summary -->
    <div v-if="filterSummary" class="filter-summary">
      <span class="filter-badge" v-for="(filter, index) in filterSummary" :key="index">
        {{ filter.label }}: {{ filter.value }}
        <button @click="removeFilter(filter.key)" class="remove-filter">×</button>
      </span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';

// ============================================================
// PROPS
// ============================================================
interface FilterOption {
  label: string;
  value: string;
}

const props = defineProps<{
  searchPlaceholder?: string;
  showShopTypeFilter?: boolean;
  shopTypes?: any[];
  initialFilters?: Record<string, any>;
}>();

// ============================================================
// EMITS
// ============================================================
const emit = defineEmits<{
  (e: 'search', query: string): void;
  (e: 'filter', filters: Record<string, any>): void;
  (e: 'clear'): void;
}>();

// ============================================================
// STATE
// ============================================================
const searchQuery = ref('');
const statusFilter = ref('');
const shopTypeFilter = ref('');
const activeFilters = ref<Record<string, any>>({});

// ============================================================
// COMPUTED
// ============================================================
const hasActiveFilters = computed(() => {
  return !!(searchQuery.value || statusFilter.value || shopTypeFilter.value || Object.keys(activeFilters.value).length);
});

const filterSummary = computed(() => {
  const summary = [];
  
  if (searchQuery.value) {
    summary.push({ key: 'search', label: 'Search', value: searchQuery.value });
  }
  
  if (statusFilter.value) {
    summary.push({ key: 'status', label: 'Status', value: statusFilter.value });
  }
  
  if (shopTypeFilter.value) {
    const type = props.shopTypes?.find(t => t.id === shopTypeFilter.value);
    summary.push({ key: 'shopType', label: 'Shop Type', value: type?.name || shopTypeFilter.value });
  }
  
  // Add custom filters
  for (const [key, value] of Object.entries(activeFilters.value)) {
    if (value) {
      summary.push({ key, label: key.charAt(0).toUpperCase() + key.slice(1), value });
    }
  }
  
  return summary;
});

// ============================================================
// METHODS
// ============================================================
function onSearch() {
  emit('search', searchQuery.value);
  updateFilters();
}

function onFilterChange() {
  updateFilters();
}

function updateFilters() {
  const filters: Record<string, any> = {
    ...activeFilters.value,
    status: statusFilter.value || undefined,
    shop_type: shopTypeFilter.value || undefined,
  };
  
  emit('filter', filters);
}

function clearSearch() {
  searchQuery.value = '';
  onSearch();
}

function clearAllFilters() {
  searchQuery.value = '';
  statusFilter.value = '';
  shopTypeFilter.value = '';
  activeFilters.value = {};
  emit('clear');
  emit('filter', {});
}

function removeFilter(key: string) {
  if (key === 'search') {
    clearSearch();
  } else if (key === 'status') {
    statusFilter.value = '';
    updateFilters();
  } else if (key === 'shopType') {
    shopTypeFilter.value = '';
    updateFilters();
  } else {
    delete activeFilters.value[key];
    updateFilters();
  }
}

// Expose methods to parent
defineExpose({
  reset: clearAllFilters,
  setFilter: (key: string, value: any) => {
    activeFilters.value[key] = value;
    updateFilters();
  }
});
</script>

<style scoped>
.global-filters {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  margin-bottom: 16px;
}

.filter-search {
  position: relative;
  flex: 1;
  min-width: 200px;
}

.search-icon {
  position: absolute;
  left: 10px;
  top: 50%;
  transform: translateY(-50%);
  color: #9ca3af;
  font-size: 12px;
}

.search-input {
  width: 100%;
  padding: 6px 30px 6px 32px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 13px;
  background: #f9fafb;
  transition: all 0.2s;
}

.search-input:focus {
  outline: none;
  border-color: #059669;
  background: white;
  box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
}

.clear-btn {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: #9ca3af;
  cursor: pointer;
  font-size: 12px;
  padding: 2px 4px;
}

.clear-btn:hover {
  color: #ef4444;
}

.filter-dropdowns {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}

.filter-select {
  padding: 6px 10px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 13px;
  background: #f9fafb;
  color: #1f2937;
  cursor: pointer;
  min-width: 120px;
}

.filter-select:focus {
  outline: none;
  border-color: #059669;
}

.clear-filters-btn {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 6px 12px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  color: #4b5563;
  cursor: pointer;
  transition: all 0.2s;
}

.clear-filters-btn:hover {
  background: #e5e7eb;
}

.filter-summary {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  width: 100%;
  padding-top: 8px;
  border-top: 1px solid #f3f4f6;
}

.filter-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 2px 8px;
  background: #f0fdf4;
  border: 1px solid #d1fae5;
  border-radius: 12px;
  font-size: 11px;
  color: #065f46;
}

.remove-filter {
  background: none;
  border: none;
  color: #6b7280;
  cursor: pointer;
  font-size: 14px;
  padding: 0 2px;
  line-height: 1;
}

.remove-filter:hover {
  color: #ef4444;
}
</style>