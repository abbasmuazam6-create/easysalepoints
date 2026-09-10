<template>
  <div class="data-table-wrapper">
    <div class="table-container" :style="{ maxHeight: maxHeight }">
      <table class="data-table">
        <thead>
          <tr>
            <th v-if="selectable" style="width: 30px;">
              <input 
                type="checkbox" 
                @change="toggleAll" 
                :checked="allSelected" 
                :disabled="!data || data.length === 0"
              />
            </th>
            <th v-for="col in columns" :key="col.key" :style="{ textAlign: col.align || 'left', width: col.width || 'auto' }">
              {{ col.label }}
            </th>
            <th v-if="hasActions" style="text-align:center; min-width: 80px;">Actions</th>
          </tr>
        </thead>
        <tbody :key="tableKey">
          <!-- ✅ FIXED: Loading State - Shows skeleton + spinner -->
          <tr v-if="loading">
            <td :colspan="totalCols" class="loading-row">
              <div class="loading-skeleton">
                <div class="skeleton-row" v-for="i in 5" :key="i">
                  <div class="skeleton-cell" v-for="j in 6" :key="j"></div>
                </div>
              </div>
              <div class="loading-overlay">
                <div class="loading-spinner">
                  <div class="spinner-ring"></div>
                  <span class="loading-text">Loading...</span>
                </div>
              </div>
            </td>
          </tr>
          <!-- ✅ FIXED: Empty State - Clean, no box -->
          <tr v-else-if="!data || data.length === 0">
            <td :colspan="totalCols" class="empty-row">
              <div class="empty-state">
                <p>{{ emptyMessage || 'No data available' }}</p>
              </div>
            </td>
          </tr>
          <!-- Data Rows - Updated with selection highlighting -->
          <tr 
            v-for="(item, index) in data" 
            :key="getRowKey(item, index)" 
            class="table-row"
            :class="{ 
              'row-even': index % 2 === 0, 
              'row-odd': index % 2 === 1,
              'row-selected': isSelected(item.id)
            }"
          >
            <td v-if="selectable">
              <input 
                type="checkbox" 
                :checked="isSelected(item.id)"
                @change="toggleItem(item.id)"
              />
            </td>
            <td v-for="col in columns" :key="col.key" :style="{ textAlign: col.align || 'left' }">
              <slot :name="'col-' + col.key" :item="item" :value="item[col.key]">
                {{ formatValue(item[col.key], col) }}
              </slot>
            </td>
            <td v-if="hasActions" style="text-align:center;">
              <div class="action-buttons">
                <slot name="actions" :item="item">
                  <button class="action-btn edit" @click="$emit('edit', item)">edit</button>
                  <button class="action-btn delete" @click="$emit('delete', item)">delete</button>
                </slot>
              </div>
            </td>
          </tr>
        </tbody>
        <tfoot v-if="showTotal && data && data.length > 0">
          <tr class="total-row">
            <td v-if="selectable"></td>
            <td v-for="col in columns" :key="col.key" :style="{ textAlign: col.align || 'left' }">
              <slot name="total" :col="col">
                <strong v-if="col.total">{{ formatValue(col.total, col) }}</strong>
                <span v-else>&nbsp;</span>
              </slot>
            </td>
            <td v-if="hasActions"></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, watch, ref } from 'vue';

const props = defineProps<{
  data: any[];
  columns: Array<{
    key: string;
    label: string;
    align?: string;
    width?: string;
    total?: any;
    format?: (value: any) => string;
  }>;
  selectable?: boolean;
  selectedIds?: number[];
  loading?: boolean;
  showTotal?: boolean;
  emptyMessage?: string;
  maxHeight?: string;
  pagination?: {
    current_page: number;
    last_page: number;
    total: number;
  };
}>();

const emit = defineEmits<{
  (e: 'update:selectedIds', value: number[]): void;
  (e: 'edit', item: any): void;
  (e: 'delete', item: any): void;
  (e: 'page-change', page: number): void;
}>();

// Force re-render when data changes
const tableKey = ref(0);
watch(() => props.data, (newData) => {
  if (newData && newData.length > 0) {
  }
  tableKey.value++;
}, { deep: true, immediate: true });

// Also watch the length specifically
watch(() => props.data?.length, () => {
  tableKey.value++;
});

function getRowKey(item: any, index: number): string {
  return item?.id ? `row-${item.id}` : `row-${index}-${Date.now()}`;
}

const hasActions = computed(() => true);

const totalCols = computed(() => {
  let count = props.columns ? props.columns.length : 0;
  if (props.selectable) count++;
  if (hasActions.value) count++;
  return count;
});

function isSelected(id: number): boolean {
  return props.selectedIds?.includes(id) || false;
}

function toggleItem(id: number) {
  const currentIds = props.selectedIds || [];
  const newIds = currentIds.includes(id)
    ? currentIds.filter(i => i !== id)
    : [...currentIds, id];
  emit('update:selectedIds', newIds);
}

function toggleAll(event: Event) {
  const checked = (event.target as HTMLInputElement).checked;
  if (!props.data) return;
  const ids = checked ? props.data.map((item: any) => item.id) : [];
  emit('update:selectedIds', ids);
}

const allSelected = computed(() => {
  if (!props.data || props.data.length === 0) return false;
  return (props.selectedIds?.length || 0) === props.data.length;
});

function formatValue(value: any, col: any) {
  if (col.format) return col.format(value);
  if (value === null || value === undefined) return '-';
  return value;
}
</script>

<style scoped>
.data-table-wrapper {
  width: 100%;
}

.table-container {
  overflow: auto;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 11px;
}

/* HEADER - Darker Grey */
.data-table thead {
  position: sticky;
  top: 0;
  z-index: 20;
}

.data-table thead th {
  text-align: left;
  padding: 5px 8px;
  background: #cacccfc7;
  color: #252424;
  font-weight: 600;
  font-size: 9px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  border-bottom: 2px solid #b1b0b0;
  white-space: nowrap;
  position: sticky;
  top: 0;
}

/* Column separator */
.data-table thead th:not(:last-child) {
  border-right: 1px solid #fcfdff;
}

/* Column header hover effect */
.data-table thead th:hover {
  background: #8e9b94;
}

/* Sticky header shadow */
.data-table thead::after {
  content: '';
  position: absolute;
  bottom: -4px;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(to bottom, rgba(0,0,0,0.1), transparent);
  pointer-events: none;
}

.data-table td {
  padding: 3px 8px;
  border-bottom: 1px solid #f1f5f9;
  vertical-align: middle;
  font-size: 11px;
}

/* Alternating row colors */
.data-table tbody .row-even {
  background-color: #ffffff;
}

.data-table tbody .row-odd {
  background-color: #f9fafb;
}

/* Hover effect */
.data-table tbody tr:hover {
  background-color: #e7ecf0 !important;
}

/* ============================================================
   ✅ NEW: Selected row - darker than hover
   ============================================================ */
/* Selected row - darker than hover */
.data-table tbody tr.row-selected {
  background-color: #d0dce6 !important;
}

/* Even darker when selected and hovered */
.data-table tbody tr.row-selected:hover {
  background-color: #c4d0da !important;
}

/* Different shades based on row parity when selected */
.data-table tbody tr.row-selected.row-even {
  background-color: #c8ded6 !important;
}

.data-table tbody tr.row-selected.row-odd {
  background-color: #c8ded6 !important;
}

/* Even darker when selected and hovered with parity */
.data-table tbody tr.row-selected.row-even:hover {
  background-color: #bcc8d2 !important;
}

.data-table tbody tr.row-selected.row-odd:hover {
  background-color: #bcc8d2 !important;
}

/* Cell border for clarity */
.data-table tbody td:not(:last-child) {
  border-right: 1px solid #f1f5f9;
}

/* ============================================================
   ✅ FIXED: LOADING STATE - Modern SaaS
   ============================================================ */
.loading-row {
  position: relative;
  padding: 0 !important;
}

.loading-skeleton {
  padding: 16px;
}

.skeleton-row {
  display: flex;
  gap: 12px;
  margin-bottom: 10px;
}

.skeleton-row:last-child {
  margin-bottom: 0;
}

.skeleton-cell {
  height: 32px;
  background: #f1f5f9;
  border-radius: 6px;
  flex: 1;
  animation: shimmer 1.5s ease-in-out infinite;
  background-image: linear-gradient(
    90deg,
    #f1f5f9 0%,
    #e2e8f0 50%,
    #f1f5f9 100%
  );
  background-size: 200% 100%;
}

.skeleton-cell:nth-child(1) { flex: 2; }
.skeleton-cell:nth-child(2) { flex: 1; }
.skeleton-cell:nth-child(3) { flex: 1; }
.skeleton-cell:nth-child(4) { flex: 0.8; }
.skeleton-cell:nth-child(5) { flex: 1; }
.skeleton-cell:nth-child(6) { flex: 0.6; }

@keyframes shimmer {
  0% {
    background-position: -200% 0;
  }
  100% {
    background-position: 200% 0;
  }
}

.loading-overlay {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.6);
  backdrop-filter: blur(2px);
}

.loading-spinner {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}

.spinner-ring {
  width: 40px;
  height: 40px;
  border: 3px solid #e2e8f0;
  border-top-color: #059669;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

.loading-text {
  font-size: 13px;
  color: #64748b;
  font-weight: 500;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* ============================================================
   ✅ FIXED: EMPTY STATE - Clean, no box
   ============================================================ */
.empty-row td {
  padding: 0 !important;
}

.empty-state {
  text-align: center;
  padding: 40px 20px;
}

.empty-state p {
  color: #94a3b8;
  font-size: 14px;
  margin: 0;
}

/* Footer/Totals row - UNCHANGED */
.total-row {
  background: #f1f5f9 !important;
  font-weight: 600;
  border-top: 2px solid #4b5563;
  position: sticky;
  bottom: 0;
  z-index: 20;
}

.total-row td {
  padding: 5px 8px;
  background: #f1f5f9;
  border-top: 2px solid #4b5563;
}

.total-row td:not(:last-child) {
  border-right: 1px solid #d1d5db;
}

.action-buttons {
  display: flex;
  gap: 4px;
  flex-wrap: wrap;
  justify-content: center;
}

.action-btn {
  padding: 2px 6px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 9px;
  font-weight: 500;
  background: transparent;
  transition: all 0.2s;
}

.action-btn.edit {
  color: #1d4ed8;
  background: #e8f0fe;
}

.action-btn.edit:hover {
  background: #dbeafe;
}

.action-btn.delete {
  color: #dc2626;
  background: #fee2e2;
}

.action-btn.delete:hover {
  background: #fecaca;
}

/* Pagination - UNCHANGED */
.pagination-wrapper {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 12px;
  padding: 12px 0;
  margin-top: 8px;
  border-top: 1px solid #e2e8f0;
}

.page-btn {
  padding: 4px 12px;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
}

.page-btn:hover:not(:disabled) {
  background: #e2e8f0;
}

.page-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.page-info {
  font-size: 13px;
  color: #475569;
}

/* Responsive - UNCHANGED */
@media (max-width: 768px) {
  .data-table td {
    padding: 2px 5px;
    font-size: 9px;
  }

  .data-table thead th {
    padding: 3px 5px;
    font-size: 7px;
  }
}
</style>