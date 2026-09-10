// frontend/src/stores/brand.ts

import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '@/api';
import { useShopStore } from './shop';

export const useBrandStore = defineStore('brand', () => {
    const shopStore = useShopStore();

    // ============================================================
    // STATE
    // ============================================================
    const brands = ref<any[]>([]);
    const loading = ref(false);
    const error = ref<string | null>(null);
    const lastFetched = ref<number | null>(null);
    const CACHE_DURATION = 5 * 60 * 1000; // 5 minutes

    // ============================================================
    // COMPUTED
    // ============================================================
    const isCacheValid = computed(() => {
        if (!lastFetched.value) return false;
        if (brands.value.length === 0) return false;
        return Date.now() - lastFetched.value < CACHE_DURATION;
    });

    // ============================================================
    // FETCH BRANDS
    // ============================================================
    async function fetchBrands(params?: any, force = false) {
        if (!force && isCacheValid.value) {
            console.log('📦 Using cached brands');
            return brands.value;
        }

        loading.value = true;
        error.value = null;
        try {
            const response = await api.get('/brands', {
                params: {
                    shop_id: shopStore.currentShopId,
                    active_only: true,
                    ...params,
                }
            });

            const result = response.data;
            if (result && result.success) {
                brands.value = Array.isArray(result.data) ? result.data : (result.data?.data || []);
                lastFetched.value = Date.now();
                console.log('✅ Brands loaded:', brands.value.length);
                return brands.value;
            } else {
                error.value = result?.message || 'Failed to load brands';
                brands.value = [];
                return [];
            }
        } catch (err: any) {
            console.error('❌ Fetch brands error:', err);
            error.value = err.message || 'Failed to fetch brands';
            brands.value = [];
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // CREATE BRAND
    // ============================================================
    async function createBrand(data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.post('/brands', {
                ...data,
                shop_id: shopStore.currentShopId,
            });

            const result = response.data;
            if (result && result.success) {
                const newBrand = result.data;
                brands.value = [newBrand, ...brands.value];
                lastFetched.value = Date.now();
                return newBrand;
            } else {
                error.value = result?.message || 'Failed to create brand';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Create brand error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to create brand';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // UPDATE BRAND
    // ============================================================
    async function updateBrand(id: number, data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.put(`/brands/${id}`, data);
            const result = response.data;
            if (result && result.success) {
                const updatedBrand = result.data;
                const index = brands.value.findIndex(b => b.id === id);
                if (index !== -1) {
                    brands.value[index] = updatedBrand;
                }
                lastFetched.value = Date.now();
                return updatedBrand;
            } else {
                error.value = result?.message || 'Failed to update brand';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Update brand error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to update brand';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // DELETE BRAND
    // ============================================================
    async function deleteBrand(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.delete(`/brands/${id}`);
            const result = response.data;
            if (result && result.success) {
                brands.value = brands.value.filter(b => b.id !== id);
                lastFetched.value = Date.now();
                return true;
            } else {
                error.value = result?.message || 'Failed to delete brand';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Delete brand error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to delete brand';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // CLEAR CACHE
    // ============================================================
    function clearCache() {
        brands.value = [];
        lastFetched.value = null;
    }

    // ============================================================
    // RESET
    // ============================================================
    function reset() {
        brands.value = [];
        loading.value = false;
        error.value = null;
        lastFetched.value = null;
    }

    return {
        brands,
        loading,
        error,
        fetchBrands,
        createBrand,
        updateBrand,
        deleteBrand,
        clearCache,
        reset,
    };
});