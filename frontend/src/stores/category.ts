// frontend/src/stores/category.ts

import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/api';
import { useShopStore } from './shop';

export const useCategoryStore = defineStore('category', () => {
    const shopStore = useShopStore();

    // ============================================================
    // STATE
    // ============================================================
    const categories = ref<any[]>([]);
    const loading = ref(false);
    const error = ref<string | null>(null);

    // ============================================================
    // FETCH CATEGORIES
    // ============================================================
    async function fetchCategories(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const shopType = shopStore.currentShopType || 'auto-parts';
            const response = await api.get('/categories', {
                params: {
                    shop_id: shopStore.currentShopId,
                    shop_type: shopType,
                    active_only: true,
                    ...params,
                }
            });

            const result = response.data;
            if (result && result.success) {
                categories.value = Array.isArray(result.data) ? result.data : (result.data?.data || []);
                return categories.value;
            } else {
                error.value = result?.message || 'Failed to load categories';
                categories.value = [];
                return [];
            }
        } catch (err: any) {
            console.error('❌ Fetch categories error:', err);
            error.value = err.message || 'Failed to fetch categories';
            categories.value = [];
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // CREATE CATEGORY
    // ============================================================
    async function createCategory(data: any) {
        loading.value = true;
        error.value = null;
        try {
            const shopType = shopStore.currentShopType || 'auto-parts';
            const response = await api.post('/categories', {
                ...data,
                shop_id: shopStore.currentShopId,
                shop_type: shopType,
            });

            const result = response.data;
            if (result && result.success) {
                const newCategory = result.data;
                categories.value = [newCategory, ...categories.value];
                return newCategory;
            } else {
                error.value = result?.message || 'Failed to create category';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Create category error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to create category';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // UPDATE CATEGORY
    // ============================================================
    async function updateCategory(id: number, data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.put(`/categories/${id}`, data);
            const result = response.data;
            if (result && result.success) {
                const updatedCategory = result.data;
                const index = categories.value.findIndex(c => c.id === id);
                if (index !== -1) {
                    categories.value[index] = updatedCategory;
                }
                return updatedCategory;
            } else {
                error.value = result?.message || 'Failed to update category';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Update category error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to update category';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // DELETE CATEGORY
    // ============================================================
    async function deleteCategory(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.delete(`/categories/${id}`);
            const result = response.data;
            if (result && result.success) {
                categories.value = categories.value.filter(c => c.id !== id);
                return true;
            } else {
                error.value = result?.message || 'Failed to delete category';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Delete category error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to delete category';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // RESET
    // ============================================================
    function reset() {
        categories.value = [];
        loading.value = false;
        error.value = null;
    }

    return {
        categories,
        loading,
        error,
        fetchCategories,
        createCategory,
        updateCategory,
        deleteCategory,
        reset,
    };
});