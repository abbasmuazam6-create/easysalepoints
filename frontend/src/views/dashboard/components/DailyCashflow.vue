<template>
  <div class="cashflow-table">
    <table>
      <thead>
        <tr>
          <th>Date</th>
          <th class="right">Sales</th>
          <th class="right">Expenses</th>
          <th class="right">Net</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in data" :key="row.date">
          <td>{{ formatDate(row.date) }}</td>
          <td class="right">{{ formatCurrency(row.sales) }}</td>
          <td class="right">{{ formatCurrency(row.expenses) }}</td>
          <td class="right" :class="row.net >= 0 ? 'positive' : 'negative'">
            {{ formatCurrency(row.net) }}
          </td>
          <td>
            <span class="status-badge" :class="row.status">
              {{ row.status === 'profit' ? 'Profit' : 'Loss' }}
            </span>
          </td>
        </tr>
        <tr v-if="data.length === 0">
          <td colspan="5" class="empty-state">No data available</td>
        </tr>
      </tbody>
      <tfoot v-if="data.length > 0">
        <tr>
          <td><strong>Total</strong></td>
          <td class="right"><strong>{{ formatCurrency(totalSales) }}</strong></td>
          <td class="right"><strong>{{ formatCurrency(totalExpenses) }}</strong></td>
          <td class="right" :class="totalNet >= 0 ? 'positive' : 'negative'">
            <strong>{{ formatCurrency(totalNet) }}</strong>
          </td>
          <td>
            <span class="status-badge" :class="totalNet >= 0 ? 'profit' : 'loss'">
              {{ totalNet >= 0 ? 'Profit' : 'Loss' }}
            </span>
          </td>
        </tr>
      </tfoot>
    </table>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
  data: Array<{
    date: string;
    sales: number;
    expenses: number;
    net: number;
    status: string;
  }>;
}>();

const totalSales = computed(() => {
  return props.data.reduce((sum, row) => sum + (row.sales || 0), 0);
});

const totalExpenses = computed(() => {
  return props.data.reduce((sum, row) => sum + (row.expenses || 0), 0);
});

const totalNet = computed(() => {
  return props.data.reduce((sum, row) => sum + (row.net || 0), 0);
});

function formatDate(date: string) {
  const d = new Date(date);
  return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' });
}

function formatCurrency(value: number) {
  return 'Rs ' + Math.round(value).toLocaleString();
}
</script>

<style scoped>
.cashflow-table {
  height: 220px;
  overflow-y: auto;
  overflow-x: auto;
  position: relative;
}

.cashflow-table::-webkit-scrollbar {
  width: 4px;
  height: 4px;
}

.cashflow-table::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 9999px;
}

.cashflow-table::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 9999px;
}

.cashflow-table::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
  font-size: 10px;
}

/* ===== STICKY HEADER ===== */
thead {
  position: sticky;
  top: 0;
  z-index: 2;
  background: #f8fafc;
}

thead tr {
  background: #f8fafc;
}

th {
  padding: 6px 10px;
  text-align: left;
  font-weight: 600;
  color: #64748b;
  font-size: 8px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  border-bottom: 1px solid #e2e8f0;
  background: #f8fafc;
}

/* ===== STICKY FOOTER ===== */
tfoot {
  position: sticky;
  bottom: 0;
  z-index: 2;
  background: #f8fafc;
}

tfoot td {
  padding: 6px 10px;
  border-top: 2px solid #e2e8f0;
  background: #f8fafc;
  color: #0f172a;
}

/* ===== BODY ===== */
td {
  padding: 5px 10px;
  border-bottom: 1px solid #f1f5f9;
  color: #334155;
  background: #ffffff;
}

.right {
  text-align: right;
}

.positive {
  color: #059669;
  font-weight: 600;
}

.negative {
  color: #dc2626;
  font-weight: 600;
}

.status-badge {
  display: inline-block;
  padding: 1px 8px;
  border-radius: 99px;
  font-size: 8px;
  font-weight: 600;
}

.status-badge.profit {
  background: #ecfdf5;
  color: #059669;
}

.status-badge.loss {
  background: #fef2f2;
  color: #dc2626;
}

.empty-state {
  text-align: center;
  color: #94a3b8;
  padding: 16px 0;
  background: #ffffff;
}
</style>