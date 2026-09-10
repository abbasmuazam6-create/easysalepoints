<template>
  <div class="report-table" ref="tableRef">
    <div class="table-header">
      <h3>{{ title }}</h3>
      <span class="row-count">{{ data.length }} rows</span>
    </div>
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th v-for="col in columns" :key="col.key" :style="{ textAlign: col.align || 'left' }">
              {{ col.label }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="data.length === 0">
            <td :colspan="columns.length" class="empty-state">No data available</td>
          </tr>
          <tr v-for="(row, index) in paginatedData" :key="index">
            <td v-for="col in columns" :key="col.key" :style="{ textAlign: col.align || 'left' }">
              {{ formatValue(row[col.key], col) }}
            </td>
          </tr>
        </tbody>
        <!-- ✅ Total Row -->
        <tfoot v-if="data.length > 0 && hasTotals">
          <tr class="total-row">
            <td v-for="col in columns" :key="col.key" :style="{ textAlign: col.align || 'left' }">
              <strong v-if="getTotalValue(col.key) !== null">
                {{ getTotalValue(col.key) }}
              </strong>
              <span v-else>&nbsp;</span>
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
    <div v-if="data.length > perPage" class="table-pagination">
      <button @click="prevPage" :disabled="currentPage === 1">◀</button>
      <span>Page {{ currentPage }} of {{ totalPages }}</span>
      <button @click="nextPage" :disabled="currentPage === totalPages">▶</button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';

const props = defineProps<{
  data: any[];
  columns: Array<{
    key: string;
    label: string;
    align?: string;
    format?: (value: any) => string;
  }>;
  title: string;
  perPage?: number;
  totals?: Record<string, any>;
}>();

const currentPage = ref(1);
const perPage = computed(() => props.perPage || 20);

const totalPages = computed(() => Math.ceil(props.data.length / perPage.value));

const paginatedData = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;
  const end = start + perPage.value;
  return props.data.slice(start, end);
});

// ✅ Check if any totals exist
const hasTotals = computed(() => {
  return props.totals && Object.keys(props.totals).length > 0;
});

function formatValue(value: any, col: any): string {
  if (col.format) return col.format(value);
  if (value === null || value === undefined) return '-';
  return String(value);
}

// ✅ Get total value for a column
function getTotalValue(key: string): string | null {
  if (!props.totals) return null;
  
  const value = props.totals[key];
  if (value === undefined || value === null) return null;
  
  // Find the column to check if it has a format function
  const col = props.columns.find(c => c.key === key);
  if (col?.format) {
    return col.format(value);
  }
  
  // Format numbers
  if (typeof value === 'number') {
    return value.toLocaleString();
  }
  
  return String(value);
}

function nextPage() {
  if (currentPage.value < totalPages.value) currentPage.value++;
}

function prevPage() {
  if (currentPage.value > 1) currentPage.value--;
}
</script>

<style scoped>
.report-table {
  background: white;
  border: 1px solid #9fa09f;
  border-radius: 8px;
  overflow: hidden;
  margin-top: 16px;
}

.table-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 16px;
  border-bottom: 1px solid #5d5e5f;
  background: #ced3d8;
}

.table-header h3 {
  margin: 0;
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
}

.row-count {
  font-size: 12px;
  color: #6b7280;
}

.table-container {
  overflow-x: auto;
}

.table-container table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.table-container th {
  padding: 10px 14px;
  background: #f9fafb;
  font-weight: 600;
  color: #4b5563;
  border-bottom: 2px solid #e5e7eb;
  text-align: left;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.table-container td {
  padding: 8px 14px;
  border-bottom: 1px solid #f3f4f6;
  color: #1f2937;
}

.table-container tbody tr:hover {
  background: #f9fafb;
}

.table-container .empty-state {
  text-align: center;
  padding: 40px;
  color: #9ca3af;
}

/* ✅ Total Row Styles */
.total-row td {
  padding: 8px 14px;
  background: #f9fafb;
  border-top: 2px solid #4b5563;
  font-weight: 600;
  color: #1f2937;
}

.total-row td:first-child {
  font-weight: 700;
  color: #059669;
}

.table-pagination {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 12px;
  padding: 10px 16px;
  border-top: 1px solid #e5e7eb;
  background: #f9fafb;
}

.table-pagination button {
  padding: 4px 12px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  background: white;
  cursor: pointer;
  font-size: 13px;
}

.table-pagination button:hover:not(:disabled) {
  background: #f3f4f6;
}

.table-pagination button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.table-pagination span {
  font-size: 13px;
  color: #4b5563;
}

/* Print styles */
@media print {
  .report-table {
    border: none;
  }
  .table-header {
    background: #f3f4f6;
    border-bottom: 2px solid #d1d5db;
  }
  .table-container th {
    background: #f3f4f6;
    border-bottom: 2px solid #d1d5db;
  }
  .table-pagination {
    display: none;
  }
  .row-count {
    display: none;
  }
  .total-row td {
    background: #f3f4f6 !important;
    border-top: 2px solid #000 !important;
  }
}
</style>