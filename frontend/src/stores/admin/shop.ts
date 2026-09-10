import { defineStore } from 'pinia';
import { ref } from 'vue';
import { adminApi } from '@/api/admin';

export const useAdminShopStore = defineStore('adminShop', () => {
  const shops = ref<any[]>([]);
  const pagination = ref({ current_page: 1, last_page: 1, total: 0, per_page: 20 });
  const loading = ref(false);
  const error = ref<string | null>(null);

  async function fetchShops(params?: any) {
    loading.value = true;
    error.value = null;
    try {
      const response = await adminApi.getShops(params);
      console.log('📥 Fetch shops response:', response.data);
      
      const result = response.data;
      
      if (result.success && result.data) {
        // ✅ Shops are in result.data.data
        const shopData = result.data.data || [];
        shops.value = shopData;
        
        // ✅ Update pagination
        pagination.value = {
          current_page: result.data.current_page || 1,
          last_page: result.data.last_page || 1,
          total: result.data.total || 0,
          per_page: result.data.per_page || 20,
        };
        
        console.log('✅ Shops loaded:', shops.value.length);
        console.log('📊 Pagination:', pagination.value);
      } else {
        console.warn('⚠️ Unexpected response format:', result);
        shops.value = [];
      }
      
      return response.data;
    } catch (err: any) {
      console.error('❌ Fetch shops error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to fetch shops';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function fetchShop(id: number) {
    loading.value = true;
    error.value = null;
    try {
      const response = await adminApi.getShop(id);
      console.log('📥 Fetch shop response:', response.data);
      
      const shopData = response.data?.data || response.data;
      return shopData;
    } catch (err: any) {
      console.error('❌ Fetch shop error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to fetch shop';
      throw err;
    } finally {
      loading.value = false;
    }
  }

async function createShop(data: any) {
  loading.value = true;
  error.value = null;
  try {
    const response = await adminApi.createShop(data);
    const newShop = response.data?.data || response.data;
    shops.value = [newShop, ...shops.value];
    pagination.value.total += 1;
    return response.data;
  } catch (err: any) {
    console.error('❌ Create shop error:', err);
    
    // ✅ Preserve the error response
    if (err.response) {
      error.value = err.response.data?.message || err.message || 'Failed to create shop';
      // ✅ Re-throw with full response for component to handle
      throw err;
    }
    error.value = err.message || 'Failed to create shop';
    throw err;
  } finally {
    loading.value = false;
  }
}

async function updateShop(id: number, data: any) {
  loading.value = true;
  error.value = null;
  try {
    const response = await adminApi.updateShop(id, data);
    const updatedShop = response.data?.data || response.data;
    const index = shops.value.findIndex(s => s.id === id);
    if (index !== -1) {
      shops.value[index] = updatedShop;
    }
    return response.data;
  } catch (err: any) {
    console.error('❌ Update shop error:', err);
    if (err.response) {
      error.value = err.response.data?.message || err.message || 'Failed to update shop';
      throw err;
    }
    error.value = err.message || 'Failed to update shop';
    throw err;
  } finally {
    loading.value = false;
  }
}
  async function deleteShop(id: number) {
    loading.value = true;
    error.value = null;
    try {
      console.log(`🗑️ Deleting shop ${id}`);
      
      const response = await adminApi.deleteShop(id);
      console.log('✅ Delete response:', response.data);
      
      shops.value = shops.value.filter(s => s.id !== id);
      pagination.value.total -= 1;
      
      return response.data;
    } catch (err: any) {
      console.error('❌ Delete shop error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to delete shop';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function toggleShopStatus(id: number) {
    loading.value = true;
    error.value = null;
    try {
      console.log(`🔄 Toggling shop ${id}`);
      
      const response = await adminApi.toggleShopStatus(id);
      console.log('✅ Toggle response:', response.data);
      
      // ✅ Update local state
      const shop = shops.value.find(s => s.id === id);
      if (shop) {
        shop.is_active = !shop.is_active;
      }
      
      return response.data;
    } catch (err: any) {
      console.error('❌ Toggle shop error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to toggle shop';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  return {
    shops,
    pagination,
    loading,
    error,
    fetchShops,
    fetchShop,
    createShop,
    updateShop,
    deleteShop,
    toggleShopStatus,
  };
});