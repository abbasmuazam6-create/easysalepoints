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

const hasTotals = computed(() => {
  return props.totals && Object.keys(props.totals).length > 0;
});

function formatValue(value: any, col: any): string {
  if (col.format) return col.format(value);
  if (value === null || value === undefined) return '-';
  return String(value);
}

function getTotalValue(key: string): string | null {
  if (!props.totals) return null;
  
  const value = props.totals[key];
  if (value === undefined || value === null) return null;
  
  const col = props.columns.find(c => c.key === key);
  if (col?.format) {
    return col.format(value);
  }
  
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
  background: rgba(255, 255, 255, 0.85);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(226, 232, 240, 0.8);
  border-radius: 12px;
  overflow: hidden;
  margin-top: 16px;
  box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.03);
}

.table-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 14px;
  border-bottom: 1px solid #e2e8f0;
  background: rgba(248, 250, 252, 0.5);
}

.table-header h3 {
  margin: 0;
  font-size: 12px;
  font-weight: 700;
  color: #1e293b;
}

.row-count {
  font-size: 10px;
  color: #64748b;
}

.table-container {
  overflow-x: auto;
}

.table-container table {
  width: 100%;
  border-collapse: collapse;
  font-size: 11px;
}

.table-container th {
  padding: 6px 10px;
  background: rgba(248, 250, 252, 0.8);
  font-weight: 600;
  color: #475569;
  border-bottom: 1px solid #e2e8f0;
  text-align: left;
  font-size: 10px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.table-container td {
  padding: 5px 10px;
  border-bottom: 1px solid #f1f5f9;
  color: #334155;
}

.table-container tbody tr:hover {
  background: #f8fafc;
}

.table-container .empty-state {
  text-align: center;
  padding: 30px;
  color: #94a3b8;
  font-size: 11px;
}

.total-row td {
  padding: 6px 10px;
  background: #f8fafc;
  border-top: 2px solid #cbd5e1;
  font-weight: 600;
  color: #1e293b;
}

.total-row td:first-child {
  font-weight: 700;
  color: #059669;
}

.table-pagination {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 10px;
  padding: 8px 14px;
  border-top: 1px solid #e2e8f0;
  background: rgba(248, 250, 252, 0.5);
}

.table-pagination button {
  padding: 2px 8px;
  border: 1px solid #cbd5e1;
  border-radius: 4px;
  background: white;
  cursor: pointer;
  font-size: 10px;
  color: #475569;
}

.table-pagination button:hover:not(:disabled) {
  background: #f1f5f9;
}

.table-pagination button:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.table-pagination span {
  font-size: 10px;
  color: #64748b;
}

@media print {
  .report-table {
    border: none;
    box-shadow: none;
  }
  .table-header {
    background: #f1f5f9;
    border-bottom: 2px solid #cbd5e1;
  }
  .table-container th {
    background: #f1f5f9;
    border-bottom: 2px solid #cbd5e1;
  }
  .table-pagination {
    display: none;
  }
  .row-count {
    display: none;
  }
  .total-row td {
    background: #f1f5f9 !important;
    border-top: 2px solid #000 !important;
  }
}
</style>