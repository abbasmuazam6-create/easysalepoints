<template>
  <div class="table-wrapper">
    <div v-if="!data?.length" class="empty-table">
      <span>✅ No damaged items</span>
    </div>
    <table v-else class="data-table">
      <thead>
        <tr>
          <th>Product</th>
          <th style="text-align:center;">Qty</th>
          <th>Reason</th>
          <th style="text-align:center;">Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in data" :key="item.id">
          <td>{{ item.product }}</td>
          <td style="text-align:center; font-weight:600;">{{ item.quantity }}</td>
          <td>{{ item.reason || '-' }}</td>
          <td style="text-align:center;">
            <span class="status-badge" :class="item.status === 'claimed' ? 'claimed' : 'damaged'">
              {{ item.status === 'claimed' ? '✅ Claimed' : '⚠️ Damaged' }}
            </span>
          </td>
        </tr>
      </tbody>
      <tfoot>
        <tr class="total-row">
          <td><strong>Total</strong></td>
          <td style="text-align:center;"><strong>{{ totalQuantity }}</strong></td>
          <td colspan="2"></td>
        </tr>
      </tfoot>
    </table>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
  data: Array<{
    id: number;
    product: string;
    quantity: number;
    reason: string;
    status: string;
  }>;
}>();

const totalQuantity = computed(() => {
  return props.data?.reduce((sum, item) => sum + (item.quantity || 0), 0) || 0;
});
</script>

<style scoped>
.table-wrapper {
  overflow: auto;
  max-height: 240px;
  position: relative;
  border-radius: 6px;
  border: 1px solid #e5e7eb;
}

.empty-table {
  padding: 30px;
  text-align: center;
  color: #10b981;
  font-size: 13px;
  min-height: 120px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f9fafb;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}

.data-table thead {
  position: sticky;
  top: 0;
  z-index: 10;
}

.data-table th {
  padding: 6px 10px;
  background: #f1f5f9;
  color: #1e293b;
  font-weight: 600;
  font-size: 10px;
  text-transform: uppercase;
  border-bottom: 2px solid #e2e8f0;
}

.data-table td {
  padding: 6px 10px;
  border-bottom: 1px solid #f1f5f9;
}

.data-table tbody tr:hover {
  background: #f8fafc;
}

.status-badge {
  padding: 2px 10px;
  border-radius: 10px;
  font-size: 10px;
  font-weight: 500;
}

.status-badge.damaged {
  background: #fee2e2;
  color: #991b1b;
}

.status-badge.claimed {
  background: #d1fae5;
  color: #065f46;
}

.data-table tfoot {
  position: sticky;
  bottom: 0;
  z-index: 10;
}

.total-row {
  background: #f1f5f9 !important;
  font-weight: 600;
  border-top: 2px solid #e2e8f0;
}

.total-row td {
  padding: 8px 10px;
  background: #f1f5f9;
}
</style>