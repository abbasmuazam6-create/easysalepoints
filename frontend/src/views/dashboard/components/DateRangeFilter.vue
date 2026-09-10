<template>
  <div class="date-range-filter">
    <div class="filter-group">
      <label class="filter-label">From</label>
      <input
        type="date"
        :value="fromDate"
        @input="$emit('update:fromDate', ($event.target as HTMLInputElement).value)"
        class="filter-input"
      />
    </div>
    <div class="filter-group">
      <label class="filter-label">To</label>
      <input
        type="date"
        :value="toDate"
        @input="$emit('update:toDate', ($event.target as HTMLInputElement).value)"
        class="filter-input"
      />
    </div>
    <button class="filter-apply" @click="$emit('apply')" :disabled="loading">
      {{ loading ? '...' : 'Apply' }}
    </button>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  fromDate: string;
  toDate: string;
  loading?: boolean;
}>();

defineEmits<{
  (e: 'update:fromDate', value: string): void;
  (e: 'update:toDate', value: string): void;
  (e: 'apply'): void;
}>();
</script>

<style scoped>
.date-range-filter {
  display: flex;
  align-items: center;
  gap: 6px;
}

.filter-group {
  display: flex;
  align-items: center;
  gap: 4px;
}

.filter-label {
  font-size: 9px;
  font-weight: 600;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.filter-input {
  padding: 3px 6px;
  font-size: 10px;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
  background: #ffffff;
  color: #0f172a;
  outline: none;
  min-height: 26px;
}

.filter-input:focus {
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.08);
}

.filter-apply {
  padding: 3px 10px;
  font-size: 9px;
  font-weight: 600;
  background: #059669;
  color: #ffffff;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  min-height: 26px;
  transition: background 0.2s;
}

.filter-apply:hover:not(:disabled) {
  background: #047857;
}

.filter-apply:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
</style>