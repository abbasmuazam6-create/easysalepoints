import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/api';

export const useAdminShopTypeStore = defineStore('adminShopType', () => {
  const shopTypes = ref<any[]>([]);
  const pagination = ref({ current_page: 1, last_page: 1, total: 0, per_page: 20 });
  const loading = ref(false);
  const error = ref<string | null>(null);

  async function fetchShopTypes(params?: any) {
    loading.value = true;
    error.value = null;
    try {
      const response = await api.get('/admin/shop-types', { params });
      console.log('📥 Fetch shop types response:', response.data);
      
      const data = response.data;
      let typeData = [];
      let currentPage = 1;
      let lastPage = 1;
      let total = 0;
      let perPage = 20;
      
      if (data.data && data.data.data) {
        typeData = data.data.data || [];
        currentPage = data.data.current_page || 1;
        lastPage = data.data.last_page || 1;
        total = data.data.total || 0;
        perPage = data.data.per_page || 20;
      } else if (data.data && Array.isArray(data.data)) {
        typeData = data.data || [];
        currentPage = data.current_page || 1;
        lastPage = data.last_page || 1;
        total = data.total || 0;
        perPage = data.per_page || 20;
      } else if (Array.isArray(data)) {
        typeData = data;
      } else {
        typeData = data.data || [];
        currentPage = data.current_page || 1;
        lastPage = data.last_page || 1;
        total = data.total || 0;
        perPage = data.per_page || 20;
      }
      
      shopTypes.value = typeData;
      pagination.value = {
        current_page: currentPage,
        last_page: lastPage,
        total: total,
        per_page: perPage,
      };
      
      return response.data;
    } catch (err: any) {
      console.error('❌ Fetch shop types error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to fetch shop types';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function createShopType(data: any) {
    loading.value = true;
    error.value = null;
    try {
      const response = await api.post('/admin/shop-types', data);
      console.log('✅ Create shop type response:', response.data);
      
      const newType = response.data.data || response.data;
      shopTypes.value.unshift(newType);
      return response.data;
    } catch (err: any) {
      console.error('❌ Create shop type error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to create shop type';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function updateShopType(id: number, data: any) {
    loading.value = true;
    error.value = null;
    try {
      const response = await api.put(`/admin/shop-types/${id}`, data);
      console.log('✅ Update shop type response:', response.data);
      
      const updatedType = response.data.data || response.data;
      const index = shopTypes.value.findIndex(t => t.id === id);
      if (index !== -1) shopTypes.value[index] = updatedType;
      return response.data;
    } catch (err: any) {
      console.error('❌ Update shop type error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to update shop type';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function deleteShopType(id: number) {
    loading.value = true;
    error.value = null;
    try {
      const response = await api.delete(`/admin/shop-types/${id}`);
      console.log('✅ Delete shop type response:', response.data);
      
      shopTypes.value = shopTypes.value.filter(t => t.id !== id);
      return response.data;
    } catch (err: any) {
      console.error('❌ Delete shop type error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to delete shop type';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  return {
    shopTypes,
    pagination,
    loading,
    error,
    fetchShopTypes,
    createShopType,
    updateShopType,
    deleteShopType,
  };
});