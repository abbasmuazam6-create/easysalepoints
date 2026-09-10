import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/api';

export const useAdminFeatureStore = defineStore('adminFeature', () => {
  const features = ref<any[]>([]);
  const pagination = ref({ current_page: 1, last_page: 1, total: 0, per_page: 20 });
  const loading = ref(false);
  const error = ref<string | null>(null);

  async function fetchFeatures(params?: any) {
    loading.value = true;
    error.value = null;
    try {
      const response = await api.get('/admin/features', { params });
      console.log('📥 Fetch features response:', response.data);
      
      const data = response.data;
      let featureData = [];
      let currentPage = 1;
      let lastPage = 1;
      let total = 0;
      let perPage = 20;
      
      if (data.data && data.data.data) {
        featureData = data.data.data || [];
        currentPage = data.data.current_page || 1;
        lastPage = data.data.last_page || 1;
        total = data.data.total || 0;
        perPage = data.data.per_page || 20;
      } else if (data.data && Array.isArray(data.data)) {
        featureData = data.data || [];
        currentPage = data.current_page || 1;
        lastPage = data.last_page || 1;
        total = data.total || 0;
        perPage = data.per_page || 20;
      } else if (Array.isArray(data)) {
        featureData = data;
      } else {
        featureData = data.data || [];
        currentPage = data.current_page || 1;
        lastPage = data.last_page || 1;
        total = data.total || 0;
        perPage = data.per_page || 20;
      }
      
      features.value = featureData;
      pagination.value = {
        current_page: currentPage,
        last_page: lastPage,
        total: total,
        per_page: perPage,
      };
      
      return response.data;
    } catch (err: any) {
      console.error('❌ Fetch features error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to fetch features';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function createFeature(data: any) {
    loading.value = true;
    error.value = null;
    try {
      const response = await api.post('/admin/features', data);
      console.log('✅ Create feature response:', response.data);
      
      const newFeature = response.data.data || response.data;
      features.value.unshift(newFeature);
      return response.data;
    } catch (err: any) {
      console.error('❌ Create feature error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to create feature';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function updateFeature(id: number, data: any) {
    loading.value = true;
    error.value = null;
    try {
      const response = await api.put(`/admin/features/${id}`, data);
      console.log('✅ Update feature response:', response.data);
      
      const updatedFeature = response.data.data || response.data;
      const index = features.value.findIndex(f => f.id === id);
      if (index !== -1) features.value[index] = updatedFeature;
      return response.data;
    } catch (err: any) {
      console.error('❌ Update feature error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to update feature';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function deleteFeature(id: number) {
    loading.value = true;
    error.value = null;
    try {
      const response = await api.delete(`/admin/features/${id}`);
      console.log('✅ Delete feature response:', response.data);
      
      features.value = features.value.filter(f => f.id !== id);
      return response.data;
    } catch (err: any) {
      console.error('❌ Delete feature error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to delete feature';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  return {
    features,
    pagination,
    loading,
    error,
    fetchFeatures,
    createFeature,
    updateFeature,
    deleteFeature,
  };
});