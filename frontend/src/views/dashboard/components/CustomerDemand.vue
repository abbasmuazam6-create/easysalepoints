<template>
  <div class="customer-demand">
    <div v-for="item in data" :key="item.id" class="demand-item">
      <div class="demand-info">
        <strong>{{ item.product }}</strong>
        <span>{{ item.customer }} · {{ item.category }}</span>
      </div>
      <div class="demand-right">
        <span class="demand-date">{{ item.created_at }}</span>
        <div class="demand-actions">
          <button class="action-btn edit" @click="$emit('edit', item)">✎</button>
          <button class="action-btn delete" @click="$emit('delete', item.id)">✕</button>
        </div>
      </div>
    </div>
    <div v-if="data.length === 0" class="empty-state">No customer demands</div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  data: Array<{
    id: number;
    product: string;
    category: string;
    customer: string;
    notes: string;
    created_at: string;
  }>;
}>();

defineEmits<{
  (e: 'edit', item: any): void;
  (e: 'delete', id: number): void;
}>();
</script>

<style scoped>
.customer-demand {
  display: flex;
  flex-direction: column;
}

.demand-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 5px 12px;
  border-bottom: 1px solid #f1f5f9;
}

.demand-item:last-child {
  border-bottom: none;
}

.demand-info {
  flex: 1;
  min-width: 0;
}

.demand-info strong {
  display: block;
  font-size: 10px;
  color: #0f172a;
}

.demand-info span {
  display: block;
  font-size: 8px;
  color: #94a3b8;
}

.demand-right {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

.demand-date {
  font-size: 8px;
  color: #94a3b8;
}

.demand-actions {
  display: flex;
  gap: 2px;
}

.action-btn {
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: none;
  border-radius: 4px;
  font-size: 9px;
  cursor: pointer;
  transition: background 0.2s;
}

.action-btn.edit {
  background: transparent;
  color: #64748b;
}

.action-btn.edit:hover {
  background: #f1f5f9;
  color: #0f172a;
}

.action-btn.delete {
  background: transparent;
  color: #94a3b8;
}

.action-btn.delete:hover {
  background: #fef2f2;
  color: #dc2626;
}

.empty-state {
  text-align: center;
  color: #94a3b8;
  font-size: 10px;
  padding: 16px 0;
}
</style>