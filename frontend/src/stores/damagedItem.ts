import { defineStore } from 'pinia';
import { ref } from 'vue';
import { damagedItemApi, type DamagedItem } from '@/api/damagedItems';

export const useDamagedItemStore = defineStore('damagedItem', () => {
  const items = ref<DamagedItem[]>([]);
  const summary = ref({ total: 0, total_quantity: 0, pending: 0, claimed: 0, refunded: 0 });
  const pagination = ref({ current_page: 1, last_page: 1, total: 0, per_page: 20 });
  const loading = ref(false);
  const error = ref<string | null>(null);

  async function fetchItems(params?: any) {
    loading.value = true;
    error.value = null;
    try {
      const response = await damagedItemApi.getItems(params);
      items.value = response.data.data.data;
      summary.value = response.data.summary;
      pagination.value = {
        current_page: response.data.data.current_page,
        last_page: response.data.data.last_page,
        total: response.data.data.total,
        per_page: response.data.data.per_page,
      };
      return response.data.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to fetch damaged items';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function createItems(data: { items: any[]; date?: string; notes?: string }) {
    loading.value = true;
    error.value = null;
    try {
      const response = await damagedItemApi.createItems(data);
      await fetchItems();
      return response.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to mark items as damaged';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function claimItem(id: number, data: { claim_reference: string; notes?: string }) {
    loading.value = true;
    error.value = null;
    try {
      const response = await damagedItemApi.claimItem(id, data);
      const index = items.value.findIndex((i) => i.id === id);
      if (index !== -1) {
        items.value[index] = response.data.data;
      }
      return response.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to claim item';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function refundItem(id: number, data: { refund_amount: number; refund_reference: string; notes?: string }) {
    loading.value = true;
    error.value = null;
    try {
      const response = await damagedItemApi.refundItem(id, data);
      const index = items.value.findIndex((i) => i.id === id);
      if (index !== -1) {
        items.value[index] = response.data.data;
      }
      return response.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to refund item';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function deleteItem(id: number) {
    loading.value = true;
    error.value = null;
    try {
      await damagedItemApi.deleteItem(id);
      items.value = items.value.filter((i) => i.id !== id);
    } catch (err: any) {
      error.value = err.message || 'Failed to delete item';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  function reset() {
    items.value = [];
    summary.value = { total: 0, total_quantity: 0, pending: 0, claimed: 0, refunded: 0 };
    pagination.value = { current_page: 1, last_page: 1, total: 0, per_page: 20 };
    loading.value = false;
    error.value = null;
  }

  return {
    items,
    summary,
    pagination,
    loading,
    error,
    fetchItems,
    createItems,
    claimItem,
    refundItem,
    deleteItem,
    reset,
  };
});