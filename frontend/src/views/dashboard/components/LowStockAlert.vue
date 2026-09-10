<template>
  <div class="low-stock">
    <div v-for="item in data" :key="item.id" class="stock-item">
      <span class="stock-name">{{ item.name }}</span>
      <div class="stock-info">
        <span class="stock-count" :class="getStockClass(item.stock, item.min_stock)">
          {{ item.stock }} left
        </span>
        <span class="stock-min">min: {{ item.min_stock }}</span>
      </div>
    </div>
    <div v-if="data.length === 0" class="empty-state">No low stock alerts</div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{
  data: Array<{
    id: number;
    name: string;
    stock: number;
    min_stock: number;
  }>;
}>();

function getStockClass(stock: number, min: number): string {
  const ratio = stock / min;
  if (ratio <= 0.3) return 'critical';
  if (ratio <= 0.6) return 'warning';
  return 'normal';
}
</script>

<style scoped>
.low-stock {
  display: flex;
  flex-direction: column;
}

.stock-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 5px 12px;
  border-bottom: 1px solid #f1f5f9;
}

.stock-item:last-child {
  border-bottom: none;
}

.stock-name {
  font-size: 10px;
  font-weight: 500;
  color: #0f172a;
}

.stock-info {
  display: flex;
  align-items: center;
  gap: 8px;
}

.stock-count {
  font-size: 9px;
  font-weight: 600;
}

.stock-count.critical {
  color: #dc2626;
}

.stock-count.warning {
  color: #b45309;
}

.stock-count.normal {
  color: #059669;
}

.stock-min {
  font-size: 8px;
  color: #94a3b8;
}

.empty-state {
  text-align: center;
  color: #94a3b8;
  font-size: 10px;
  padding: 16px 0;
}
</style>