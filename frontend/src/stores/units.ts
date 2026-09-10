import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/api';

export interface Unit {
  id: number;
  name: string;
  symbol: string;
  is_active: boolean;
  shop_id: number;
  created_at: string;
  updated_at: string;
}

export const useUnitStore = defineStore('unit', () => {
  const units = ref<Unit[]>([]);
  const loading = ref(false);
  const error = ref<string | null>(null);

  async function fetchUnits(params?: { active_only?: boolean }) {
    loading.value = true;
    error.value = null;
    try {
      const response = await api.get<{ success: boolean; data: Unit[] }>('/units', { params });
      units.value = response.data.data;
      return response.data.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to fetch units';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function createUnit(data: Partial<Unit>) {
    loading.value = true;
    error.value = null;
    try {
      const response = await api.post<{ success: boolean; data: Unit }>('/units', data);
      units.value.push(response.data.data);
      return response.data.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to create unit';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function updateUnit(id: number, data: Partial<Unit>) {
    loading.value = true;
    error.value = null;
    try {
      const response = await api.put<{ success: boolean; data: Unit }>(`/units/${id}`, data);
      const index = units.value.findIndex(u => u.id === id);
      if (index !== -1) {
        units.value[index] = response.data.data;
      }
      return response.data.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to update unit';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function deleteUnit(id: number) {
    loading.value = true;
    error.value = null;
    try {
      await api.delete(`/units/${id}`);
      units.value = units.value.filter(u => u.id !== id);
    } catch (err: any) {
      error.value = err.message || 'Failed to delete unit';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  function reset() {
    units.value = [];
    loading.value = false;
    error.value = null;
  }

  return {
    units,
    loading,
    error,
    fetchUnits,
    createUnit,
    updateUnit,
    deleteUnit,
    reset,
  };
});