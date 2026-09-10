<template>
  <div class="sticky-total-row">
    <div class="total-row-inner">
      <!-- Left: Label + Per Page -->
      <div class="total-left">
        <div class="total-label">
          <span class="total-label-text">Total</span>
          <span v-if="rowCount !== undefined" class="total-count">
            ({{ rowCount }})
          </span>
          <span v-if="totalItems !== undefined" class="total-display">
            · {{ rowCount || 0 }} / {{ totalItems }}
          </span>
        </div>

        <div class="per-page-wrapper">
          <span class="per-page-label">Show</span>
          <select v-model="perPageLocal" class="per-page-select" @change="onPerPageChange">
            <option v-for="option in pageOptions" :key="option" :value="option">
              {{ option }}
            </option>
          </select>
        </div>
      </div>

      <!-- Middle: Column Totals -->
      <div class="total-values">
        <div
          v-for="col in allColumns"
          :key="col.key"
          class="total-col"
          :style="{
            width: col.width || 'auto',
            textAlign: col.align || 'left'
          }"
        >
          <span 
            v-if="hasTotal(col.key)" 
            class="total-value-amount"
          >
            {{ formatTotal(col.key) }}
          </span>
          <span v-else class="total-empty">-</span>
        </div>
      </div>

      <!-- Right: Pagination Controls -->
      <div class="pagination-controls">
        <button
          class="pagination-btn"
          :disabled="currentPage <= 1"
          @click="emitPageChange(currentPage - 1)"
        >
          ◀
        </button>

        <span class="pagination-info">
          {{ currentPage }} / {{ totalPages }}
        </span>

        <button
          class="pagination-btn"
          :disabled="currentPage >= totalPages"
          @click="emitPageChange(currentPage + 1)"
        >
          ▶
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';

// ============================================================
// TYPES
// ============================================================
interface Column {
  key: string;
  label: string;
  width?: string;
  align?: 'left' | 'center' | 'right';
}

interface Props {
  columns: Column[];
  totals: Record<string, any>;
  rowCount?: number;
  totalItems?: number;
  formatters?: Record<string, (value: any) => string>;
  perPage?: number;
  currentPage?: number;
  totalPages?: number;
}

// ============================================================
// PROPS & EMITS
// ============================================================
const props = withDefaults(defineProps<Props>(), {
  rowCount: undefined,
  totalItems: undefined,
  formatters: () => ({}),
  perPage: 20,
  currentPage: 1,
  totalPages: 1,
});

const emit = defineEmits<{
  (e: 'update:perPage', value: number): void;
  (e: 'pageChange', page: number): void;
}>();

// ============================================================
// STATE
// ============================================================
const pageOptions = [10, 20, 50, 100, 200, 500];
const perPageLocal = ref(props.perPage);

// ============================================================
// COMPUTED
// ============================================================
const allColumns = computed(() => props.columns);

function hasTotal(key: string): boolean {
  return props.totals[key] !== undefined && props.totals[key] !== null;
}

// ============================================================
// METHODS
// ============================================================
function formatTotal(key: string): string {
  const value = props.totals[key];
  const customFormatter = props.formatters?.[key];

  if (customFormatter) {
    return customFormatter(value);
  }

  if (value === undefined || value === null) return '-';

  // Format numbers without currency symbol
  if (typeof value === 'number') {
    if (value >= 1000000) return (value / 1000000).toFixed(1) + 'M';
    if (value >= 1000) return (value / 1000).toFixed(1) + 'K';
    return Math.round(value).toLocaleString();
  }

  return String(value);
}

function onPerPageChange() {
  emit('update:perPage', perPageLocal.value);
}

function emitPageChange(page: number) {
  emit('pageChange', page);
}

watch(() => props.perPage, (newVal) => {
  if (newVal !== perPageLocal.value) {
    perPageLocal.value = newVal;
  }
});
</script>

<style scoped>
/* ============================================================
   STICKY TOTAL ROW - Compact
   ============================================================ */
.sticky-total-row {
  position: sticky;
  bottom: 0;
  z-index: 10;
  background: #ffffff;
  border-top: 1px solid #e5e7eb;
  box-shadow: 0 -2px 8px rgba(0, 0, 0, 0.05);
  padding: 0 10px;
  min-height: 28px;
  height: 28px;
  display: flex;
  align-items: center;
}

.total-row-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  width: 100%;
}

/* ============================================================
   LEFT SIDE
   ============================================================ */
.total-left {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

.total-label {
  display: flex;
  align-items: center;
  gap: 2px;
  font-size: 10px;
  font-weight: 400;
  color: #4b5563;
}

.total-label-text {
  color: #4b5563;
}

.total-count {
  font-weight: 400;
  color: #6b7280;
  font-size: 9px;
}

.total-display {
  font-weight: 400;
  color: #9ca3af;
  font-size: 9px;
}

/* ============================================================
   PER PAGE
   ============================================================ */
.per-page-wrapper {
  display: flex;
  align-items: center;
  gap: 2px;
  font-size: 10px;
  color: #6b7280;
}

.per-page-label {
  font-size: 9px;
  color: #9ca3af;
}

.per-page-select {
  padding: 0 4px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 9px;
  background: #ffffff;
  color: #1f2937;
  cursor: pointer;
  outline: none;
  height: 18px;
}

.per-page-select:focus {
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.15);
}

/* ============================================================
   MIDDLE: TOTALS
   ============================================================ */
.total-values {
  display: flex;
  align-items: center;
  flex: 1;
  gap: 0;
  min-width: 0;
}

.total-col {
  padding: 0 4px;
  font-size: 10px;
  font-weight: 400;
  color: #1f2937;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  height: 28px;
  display: flex;
  align-items: center;
}

.total-col[style*="text-align: right"] {
  justify-content: flex-end;
}

.total-col[style*="text-align: center"] {
  justify-content: center;
}

.total-value-amount {
  font-size: 10px;
  font-weight: 400;
  color: #1f2937;
}

.total-empty {
  color: #d1d5db;
  font-weight: 300;
  font-size: 9px;
}

/* ============================================================
   RIGHT: PAGINATION
   ============================================================ */
.pagination-controls {
  display: flex;
  align-items: center;
  gap: 3px;
  flex-shrink: 0;
}

.pagination-btn {
  padding: 0 5px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  background: #ffffff;
  color: #1f2937;
  font-size: 9px;
  cursor: pointer;
  transition: all 0.15s;
  height: 18px;
  display: flex;
  align-items: center;
  justify-content: center;
  min-width: 18px;
}

.pagination-btn:hover:not(:disabled) {
  background: #f0fdf4;
  border-color: #059669;
  color: #059669;
}

.pagination-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.pagination-info {
  font-size: 9px;
  color: #6b7280;
  white-space: nowrap;
  min-width: 35px;
  text-align: center;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 768px) {
  .sticky-total-row {
    padding: 0 4px;
    min-height: 24px;
    height: auto;
  }

  .total-row-inner {
    flex-wrap: wrap;
    gap: 2px;
    padding: 2px 0;
  }

  .total-left {
    gap: 4px;
    flex-wrap: wrap;
  }

  .total-label {
    font-size: 9px;
  }

  .total-col {
    padding: 0 3px;
    font-size: 8px;
    height: 20px;
  }

  .total-value-amount {
    font-size: 8px;
  }

  .total-empty {
    font-size: 7px;
  }

  .pagination-btn {
    font-size: 8px;
    height: 16px;
    min-width: 16px;
    padding: 0 4px;
  }

  .pagination-info {
    font-size: 8px;
    min-width: 25px;
  }

  .per-page-select {
    font-size: 8px;
    height: 16px;
  }

  .per-page-label {
    font-size: 8px;
  }
}

/* ============================================================
   SCROLL CONTAINER - For horizontal scrolling if needed
   ============================================================ */
.total-values::-webkit-scrollbar {
  height: 2px;
}

.total-values::-webkit-scrollbar-track {
  background: #f1f1f1;
}

.total-values::-webkit-scrollbar-thumb {
  background: #d1d5db;
  border-radius: 2px;
}

.total-values {
  overflow-x: auto;
  scrollbar-width: thin;
}
</style>