<template>
  <div class="filters-bar">
    <!-- Search Input -->
    <input
      v-if="filters.search !== undefined"
      v-model="filters.search"
      type="text"
      :placeholder="searchPlaceholder || 'Search...'"
      class="filter-input"
      @input="$emit('filter-change', filters)"
    />

    <!-- Dynamic Filter Fields -->
    <template v-for="field in filterFields" :key="field.key">
      <!-- Select Filter -->
      <select
        v-if="field.type === 'select'"
        v-model="filters[field.key]"
        class="filter-select"
        @change="$emit('filter-change', filters)"
      >
        <option :value="null">All {{ field.label }}</option>
        <option v-for="opt in field.options" :key="opt.value" :value="opt.value">
          {{ opt.label }}
        </option>
      </select>

      <!-- Date Range with Custom -->
      <div v-if="field.type === 'date_range'" class="date-range-wrapper">
        <select
          v-model="filters[field.key]"
          class="filter-select"
          @change="handleDateRangeChange"
        >
          <option :value="null">All Dates</option>
          <option v-for="opt in field.options" :key="opt.value" :value="opt.value">
            {{ opt.label }}
          </option>
        </select>
        
        <!-- Custom Date Range Inputs -->
        <div v-if="filters[field.key] === 'custom'" class="custom-date-range">
          <input
            type="date"
            v-model="filters.from_date"
            class="filter-input date-input"
            @input="$emit('filter-change', filters)"
          />
          <span class="date-separator">to</span>
          <input
            type="date"
            v-model="filters.to_date"
            class="filter-input date-input"
            @input="$emit('filter-change', filters)"
          />
        </div>
      </div>
    </template>

    <!-- Clear Button -->
    <button class="btn-clear" @click="clearFilters">✕ Clear</button>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{
  filters: Record<string, any>;
  filterFields?: Array<{
    key: string;
    label: string;
    type: 'select' | 'date_range';
    options?: Array<{ value: any; label: string }>;
  }>;
  searchPlaceholder?: string;
}>();

const emit = defineEmits<{
  (e: 'filter-change', filters: Record<string, any>): void;
  (e: 'clear'): void;
}>();

function handleDateRangeChange() {
  // If not custom, clear from_date and to_date
  if (props.filters.date_range !== 'custom') {
    props.filters.from_date = '';
    props.filters.to_date = '';
  }
  emit('filter-change', props.filters);
}

function clearFilters() {
  const cleared: Record<string, any> = {};
  Object.keys(props.filters).forEach(key => {
    cleared[key] = null;
  });
  // Reset date fields
  cleared.from_date = '';
  cleared.to_date = '';
  emit('clear');
}
</script>

<style scoped>
.filters-bar {
  display: flex;
  gap: 6px;
  padding: 8px 0;
  flex-wrap: wrap;
  border-top: 1px solid #e5e7eb;
  border-bottom: 1px solid #e5e7eb;
  margin-bottom: 8px;
  align-items: center;
}

.filter-input {
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  height: 28px;
  background: white;
}

.filter-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.filter-select {
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  height: 28px;
  background: white;
}

.filter-select:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.date-range-wrapper {
  display: flex;
  align-items: center;
  gap: 4px;
  flex-wrap: wrap;
}

.custom-date-range {
  display: flex;
  align-items: center;
  gap: 4px;
}

.date-input {
  width: 130px;
}

.date-separator {
  font-size: 12px;
  color: #6b7280;
}

.btn-clear {
  padding: 4px 10px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
  height: 28px;
  transition: all 0.2s;
}

.btn-clear:hover {
  background: #e5e7eb;
}
</style>