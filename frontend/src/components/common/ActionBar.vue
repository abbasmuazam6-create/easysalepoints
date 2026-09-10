<template>
  <div class="action-bar">
    <div class="action-bar-left">
      <div class="select-all">
        <input 
          type="checkbox" 
          :checked="allSelected" 
          @change="toggleAll" 
          :disabled="loading"
        />
        <span class="select-label">Select All</span>
        <span v-if="selectedCount > 0" class="selected-count">
          ({{ selectedCount }} selected)
        </span>
      </div>
    </div>

    <div class="action-bar-right">
      <!-- Dynamic actions from props -->
      <button
        v-for="action in actions"
        :key="action.key"
        class="action-btn"
        :class="[action.class || action.key, { 'btn-delete': action.key === 'delete' }]"
        @click="emit(action.event)"
        :disabled="action.requiresSelection ? selectedCount === 0 : false"
        :title="action.label"
      >
        {{ action.label }}
      </button>

      <!-- Refresh button is always present -->
      <button class="action-btn refresh" @click="emit('refresh')" :disabled="loading">
        {{ loading ? 'Loading...' : 'Refresh' }}
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { defineProps, defineEmits } from 'vue';

interface Action {
  key: string;
  label: string;
  icon?: string;
  class?: string;
  event: string;
  requiresSelection?: boolean;
}

const props = defineProps<{
  selectedCount?: number;
  allSelected?: boolean;
  loading?: boolean;
  actions?: Action[];
}>();

const emit = defineEmits<{
  (e: 'toggle-all', checked: boolean): void;
  (e: 'refresh'): void;
  (e: 'add'): void;
  (e: 'edit'): void;
  (e: 'delete'): void;
  (e: 'damaged'): void;
  (e: 'export'): void;
  (e: 'import'): void;
  (e: 'stock'): void;
  (e: 'pay'): void;
  (e: 'partial_pay'): void;
  (e: 'revert'): void;
  (e: 'print-ledger'): void; 
  (e: string, payload?: any): void;
}>();

function toggleAll(event: Event) {
  const target = event.target as HTMLInputElement;
  emit('toggle-all', target.checked);
}
</script>

<style scoped>
.action-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 6px 12px;
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  flex-wrap: wrap;
  gap: 6px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08), 0 1px 2px rgba(0, 0, 0, 0.04);
  transition: box-shadow 0.2s ease;
}

.action-bar:hover {
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.08), 0 2px 4px rgba(0, 0, 0, 0.04);
}

.action-bar-left {
  display: flex;
  align-items: center;
  gap: 6px;
}

.select-all {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  color: #4b5563;
}

.select-all input[type="checkbox"] {
  width: 14px;
  height: 14px;
  cursor: pointer;
  accent-color: #059669;
}

.select-label { cursor: pointer; }
.selected-count {
  font-weight: 500;
  color: #059669;
  font-size: 11px;
}

.action-bar-right {
  display: flex;
  gap: 4px;
  flex-wrap: wrap;
}

.action-btn {
  padding: 4px 12px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 11px;
  font-weight: 500;
  transition: all 0.2s ease;
  white-space: nowrap;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
}

.action-btn:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1), 0 2px 4px rgba(0, 0, 0, 0.06);
}

.action-btn:active:not(:disabled) {
  transform: translateY(0px);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
}

.action-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
  transform: none !important;
}

/* ✅ All buttons are lightest green */
.action-btn.add,
.action-btn.edit,
.action-btn.damaged,
.action-btn.transfer,
.action-btn.export,
.action-btn.import,
.action-btn.refresh,
.action-btn.pay,
.action-btn.partial_pay,
.action-btn.revert {
  background: #f0fdf4;
  color: #065f46;
  border-color: #d1d5db;
}

.action-btn.add:hover:not(:disabled),
.action-btn.edit:hover:not(:disabled),
.action-btn.damaged:hover:not(:disabled),
.action-btn.transfer:hover:not(:disabled),
.action-btn.export:hover:not(:disabled),
.action-btn.import:hover:not(:disabled),
.action-btn.refresh:hover:not(:disabled),
.action-btn.pay:hover:not(:disabled),
.action-btn.partial_pay:hover:not(:disabled),
.action-btn.revert:hover:not(:disabled) {
  background: #dcfce7;
  border-color: #86efac;
}

/* ✅ Delete button - Lightly red */
.action-btn.delete,
.btn-delete {
  background: #fef2f2;
  color: #991b1b;
  border-color: #d1d5db;
}

.action-btn.delete:hover:not(:disabled),
.btn-delete:hover:not(:disabled) {
  background: #fee2e2;
  border-color: #fca5a5;
}

@media (max-width: 600px) {
  .action-bar {
    flex-direction: column;
    align-items: stretch;
  }
  .action-bar-left { justify-content: center; }
  .action-bar-right { 
    justify-content: center;
    flex-wrap: wrap;
  }
}
</style>