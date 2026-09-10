<template>
  <div class="recent-sales">
    <div v-for="sale in data" :key="sale.id" class="sale-item">
      <div class="sale-icon" :class="sale.status">
        {{ sale.status === 'paid' ? '✓' : '◷' }}
      </div>
      <div class="sale-info">
        <strong>{{ sale.customer_name }}</strong>
        <span>{{ sale.invoice_no }} · {{ sale.date }}</span>
      </div>
      <div class="sale-right">
        <strong>{{ formatCurrency(sale.amount) }}</strong>
        <span class="sale-status" :class="sale.status">
          {{ sale.status === 'paid' ? 'Paid' : 'Credit' }}
        </span>
      </div>
    </div>
    <div v-if="data.length === 0" class="empty-state">No recent sales</div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{
  data: Array<{
    id: number;
    invoice_no: string;
    customer_name: string;
    amount: number;
    status: string;
    date: string;
  }>;
}>();

function formatCurrency(value: number) {
  return 'Rs ' + Math.round(value).toLocaleString();
}
</script>

<style scoped>
.recent-sales {
  display: flex;
  flex-direction: column;
}

.sale-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 6px 12px;
  border-bottom: 1px solid #f1f5f9;
}

.sale-item:last-child {
  border-bottom: none;
}

.sale-icon {
  width: 26px;
  height: 26px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 700;
  flex-shrink: 0;
}

.sale-icon.paid {
  background: #ecfdf5;
  color: #059669;
}

.sale-icon.credit {
  background: #fffbeb;
  color: #b45309;
}

.sale-info {
  flex: 1;
  min-width: 0;
}

.sale-info strong {
  display: block;
  font-size: 10px;
  color: #0f172a;
}

.sale-info span {
  display: block;
  font-size: 8px;
  color: #94a3b8;
}

.sale-right {
  text-align: right;
  flex-shrink: 0;
}

.sale-right strong {
  display: block;
  font-size: 10px;
  color: #0f172a;
}

.sale-status {
  display: inline-block;
  font-size: 7px;
  font-weight: 700;
  padding: 1px 8px;
  border-radius: 99px;
  margin-top: 1px;
}

.sale-status.paid {
  background: #ecfdf5;
  color: #059669;
}

.sale-status.credit {
  background: #fffbeb;
  color: #b45309;
}

.empty-state {
  text-align: center;
  color: #94a3b8;
  font-size: 10px;
  padding: 16px 0;
}
</style>