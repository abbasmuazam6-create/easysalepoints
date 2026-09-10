<template>
  <button 
    class="btn-refresh" 
    @click="$emit('refresh')" 
    :disabled="loading"
  >
    <font-awesome-icon 
      :icon="loading ? 'fa-solid fa-spinner' : 'fa-solid fa-rotate'" 
      :class="{ 'spin': loading }" 
    />
    <span>{{ loading ? 'Refreshing...' : label }}</span>
  </button>
</template>

<script setup lang="ts">
defineProps<{
  loading?: boolean;
  label?: string;
}>();

defineEmits<{
  (e: 'refresh'): void;
}>();
</script>

<style scoped>
.btn-refresh {
  padding: 4px 14px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
  display: flex;
  align-items: center;
  gap: 6px;
  transition: all 0.2s;
}
.btn-refresh:hover {
  background: #e5e7eb;
}
.btn-refresh:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.btn-refresh .spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
</style>