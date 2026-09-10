import { defineStore } from 'pinia';
import { ref } from 'vue';
import { stockMovementApi } from '@/api/stockMovements';

export const useStockMovementStore = defineStore('stockMovement', () => {
  const movements = ref<any[]>([]);
  const summary = ref<any>(null);
  const loading = ref(false);
  const error = ref<string | null>(null);

  async function fetchMovements(params?: any) {
    loading.value = true;
    error.value = null;
    try {
      const response = await stockMovementApi.getMovements(params);
      movements.value = response.data.data.data;
      summary.value = response.data.summary;
      return response.data.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to fetch stock movements';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function getProductSummary(productId: number) {
    loading.value = true;
    error.value = null;
    try {
      const response = await stockMovementApi.getProductSummary(productId);
      return response.data.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to fetch product summary';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function transferStock(data: { product_id: number; from_location_id: number; to_location_id: number; quantity: number; notes?: string }) {
    loading.value = true;
    error.value = null;
    try {
      const response = await stockMovementApi.transferStock(data);
      return response.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to transfer stock';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  function reset() {
    movements.value = [];
    summary.value = null;
    loading.value = false;
    error.value = null;
  }

  return {
    movements,
    summary,
    loading,
    error,
    fetchMovements,
    getProductSummary,
    transferStock,
    reset,
  };
});