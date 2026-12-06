<template>
  <div class="data-table-wrapper">
    <div class="table-container" :class="{ 'is-loading': loading }" :style="{ maxHeight: maxHeight }">
      <!-- Thin progress bar while loading (data already on screen stays visible) -->
      <div v-if="loading" class="table-progress"><span></span></div>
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
          <!-- Loading (first load): skeleton rows shaped like the real columns -->
          <template v-if="loading && (!data || data.length === 0)">
            <tr v-for="r in 8" :key="'sk' + r" class="skeleton-tr">
              <td v-for="c in totalCols" :key="c"><span class="sk" :style="{ width: skeletonWidth(r, c) }"></span></td>
            </tr>
          </template>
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

// Varied skeleton bar widths so the placeholder looks like real rows
function skeletonWidth(row: number, col: number) {
  return `${45 + ((row * 37 + col * 23) % 50)}%`;
}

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
  background: #ecfdf5;
  color: #065f46;
  font-weight: 600;
  font-size: 9px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  border-bottom: 2px solid #a7f3d0;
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
  background: #d1fae5;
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
  background-color: #fafcfb;
}

/* Hover effect */
.data-table tbody tr:hover {
  background-color: #f0fdf4 !important;
}

/* ============================================================
   ✅ NEW: Selected row - darker than hover
   ============================================================ */
/* Selected row - darker than hover */
.data-table tbody tr.row-selected {
  background-color: #d1fae5 !important;
}

/* Even darker when selected and hovered */
.data-table tbody tr.row-selected:hover {
  background-color: #bbf7d0 !important;
}

/* Different shades based on row parity when selected */
.data-table tbody tr.row-selected.row-even {
  background-color: #d1fae5 !important;
}

.data-table tbody tr.row-selected.row-odd {
  background-color: #d1fae5 !important;
}

/* Even darker when selected and hovered with parity */
.data-table tbody tr.row-selected.row-even:hover {
  background-color: #bbf7d0 !important;
}

.data-table tbody tr.row-selected.row-odd:hover {
  background-color: #bbf7d0 !important;
}

/* Cell border for clarity */
.data-table tbody td:not(:last-child) {
  border-right: 1px solid #f1f5f9;
}

/* ============================================================
   LOADING: skeleton rows (first load) + thin top progress bar
   ============================================================ */
.table-container { position: relative; }
.table-progress { position: sticky; top: 0; left: 0; height: 0; z-index: 30; }
.table-progress span {
  position: absolute; top: 0; left: 0; height: 3px; width: 35%;
  background: linear-gradient(90deg, transparent, #10b981, #059669, transparent);
  border-radius: 3px; animation: table-progress 1.1s ease-in-out infinite;
}
@keyframes table-progress { 0% { left: -35%; } 100% { left: 100%; } }
.is-loading tbody .table-row { opacity: .55; transition: opacity .15s; }
.skeleton-tr td { padding: 9px 8px !important; border-bottom: 1px solid #f1f5f9; }
.sk {
  display: block; height: 10px; border-radius: 999px;
  background: linear-gradient(90deg, #eef2f5 0%, #dfe7ec 50%, #eef2f5 100%);
  background-size: 200% 100%; animation: shimmer 1.3s ease-in-out infinite;
}
@keyframes shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }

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