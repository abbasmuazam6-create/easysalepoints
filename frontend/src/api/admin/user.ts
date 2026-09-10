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
      
      const data = response.data;
      let userData = [];
      let currentPage = 1;
      let lastPage = 1;
      let total = 0;
      let perPage = 20;
      
      // ✅ Handle different response formats
      if (data.data && data.data.data) {
        // Nested format: { data: { data: [...], current_page: 1 } }
        userData = data.data.data || [];
        currentPage = data.data.current_page || 1;
        lastPage = data.data.last_page || 1;
        total = data.data.total || 0;
        perPage = data.data.per_page || 20;
      } else if (data.data && Array.isArray(data.data)) {
        // Simple format: { data: [...], current_page: 1 }
        userData = data.data || [];
        currentPage = data.current_page || 1;
        lastPage = data.last_page || 1;
        total = data.total || 0;
        perPage = data.per_page || 20;
      } else if (Array.isArray(data)) {
        // Direct array: [...]
        userData = data;
      } else {
        userData = data.data || [];
        currentPage = data.current_page || 1;
        lastPage = data.last_page || 1;
        total = data.total || 0;
        perPage = data.per_page || 20;
      }
      
      users.value = userData;
      pagination.value = {
        current_page: currentPage,
        last_page: lastPage,
        total: total,
        per_page: perPage,
      };
      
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
      console.log('📤 Creating user with data:', data);
      
      const response = await adminApi.createUser(data);
      console.log('✅ Create user response:', response.data);
      
      // ✅ Handle different response formats
      const newUser = response.data.data || response.data;
      users.value.unshift(newUser);
      
      return response.data;
    } catch (err: any) {
      console.error('❌ Create user error:', err);
      
      if (err.response) {
        console.error('Response status:', err.response.status);
        console.error('Response data:', err.response.data);
        
        if (err.response.status === 419) {
          error.value = 'CSRF token expired. Please refresh the page.';
        } else if (err.response.status === 422) {
          const errors = err.response.data.errors;
          const errorMessages = Object.values(errors).flat().join(', ');
          error.value = `Validation error: ${errorMessages}`;
        } else {
          error.value = err.response.data?.message || err.message || 'Failed to create user';
        }
      } else {
        error.value = err.message || 'Failed to create user';
      }
      
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function updateUser(id: number, data: any) {
    loading.value = true;
    error.value = null;
    try {
      console.log(`📤 Updating user ${id} with data:`, data);
      
      const response = await adminApi.updateUser(id, data);
      console.log('✅ Update user response:', response.data);
      
      // ✅ Handle different response formats
      const updatedUser = response.data.data || response.data;
      const index = users.value.findIndex(u => u.id === id);
      if (index !== -1) users.value[index] = updatedUser;
      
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
      console.log('✅ Delete user response:', response.data);
      
      users.value = users.value.filter(u => u.id !== id);
      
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