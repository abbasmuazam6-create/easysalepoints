import { defineStore } from 'pinia';
import { ref } from 'vue';
import { adminApi } from '@/api/admin';

export const useAdminUserStore = defineStore('adminUser', () => {
  const users = ref<any[]>([]);
  const pagination = ref({ current_page: 1, last_page: 1, total: 0, per_page: 20 });
  const loading = ref(false);
  const error = ref<string | null>(null);

  async function fetchUsers(params?: any) {
    loading.value = true;
    error.value = null;
    try {
      const response = await adminApi.getUsers(params);
      console.log('📥 Fetch users response:', response.data);
      
      // ✅ Extract data correctly
      const result = response.data;
      
      if (result.success && result.data) {
        // ✅ Users are in result.data.data
        const userData = result.data.data || [];
        users.value = userData;
        
        // ✅ Update pagination
        pagination.value = {
          current_page: result.data.current_page || 1,
          last_page: result.data.last_page || 1,
          total: result.data.total || 0,
          per_page: result.data.per_page || 20,
        };
        
        console.log('✅ Users loaded:', users.value.length);
        console.log('📊 Pagination:', pagination.value);
      } else {
        console.warn('⚠️ Unexpected response format:', result);
        users.value = [];
      }
      
      return response.data;
    } catch (err: any) {
      console.error('❌ Fetch users error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to fetch users';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function createUser(data: any) {
    loading.value = true;
    error.value = null;
    try {
      console.log('📤 Creating user:', data);
      
      const response = await adminApi.createUser(data);
      console.log('✅ Create response:', response.data);
      
      // ✅ Add new user to list
      const newUser = response.data?.data || response.data;
      users.value = [newUser, ...users.value];
      
      // ✅ Update total
      pagination.value.total += 1;
      
      return response.data;
    } catch (err: any) {
      console.error('❌ Create user error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to create user';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function updateUser(id: number, data: any) {
    loading.value = true;
    error.value = null;
    try {
      console.log(`📤 Updating user ${id}:`, data);
      
      const response = await adminApi.updateUser(id, data);
      console.log('✅ Update response:', response.data);
      
      // ✅ Update user in list
      const updatedUser = response.data?.data || response.data;
      const index = users.value.findIndex(u => u.id === id);
      if (index !== -1) {
        users.value[index] = updatedUser;
      }
      
      return response.data;
    } catch (err: any) {
      console.error('❌ Update user error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to update user';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function deleteUser(id: number) {
    loading.value = true;
    error.value = null;
    try {
      console.log(`🗑️ Deleting user ${id}`);
      
      const response = await adminApi.deleteUser(id);
      console.log('✅ Delete response:', response.data);
      
      // ✅ Remove user from list
      users.value = users.value.filter(u => u.id !== id);
      pagination.value.total -= 1;
      
      return response.data;
    } catch (err: any) {
      console.error('❌ Delete user error:', err);
      error.value = err.response?.data?.message || err.message || 'Failed to delete user';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  return { 
    users, 
    pagination, 
    loading, 
    error, 
    fetchUsers, 
    createUser, 
    updateUser, 
    deleteUser 
  };
});