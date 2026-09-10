// frontend/src/stores/location.ts

import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '@/api';
import { useShopStore } from './shop';

export const useLocationStore = defineStore('location', () => {
    const shopStore = useShopStore();

    // ============================================================
    // STATE
    // ============================================================
    const locations = ref<any[]>([]);
    const loading = ref(false);
    const error = ref<string | null>(null);
    const lastFetched = ref<number | null>(null);
    const CACHE_DURATION = 5 * 60 * 1000; // 5 minutes

    // ============================================================
    // COMPUTED
    // ============================================================
    const isCacheValid = computed(() => {
        if (!lastFetched.value) return false;
        if (locations.value.length === 0) return false;
        return Date.now() - lastFetched.value < CACHE_DURATION;
    });

    // ============================================================
    // FETCH LOCATIONS
    // ============================================================
    async function fetchLocations(params?: any, force = false) {
        if (!force && isCacheValid.value) {
            console.log('📦 Using cached locations');
            return locations.value;
        }

        loading.value = true;
        error.value = null;
        try {
            const response = await api.get('/locations', {
                params: {
                    shop_id: shopStore.currentShopId,
                    active_only: true,
                    ...params,
                }
            });

            const result = response.data;
            if (result && result.success) {
                locations.value = Array.isArray(result.data) ? result.data : (result.data?.data || []);
                lastFetched.value = Date.now();
                console.log('✅ Locations loaded:', locations.value.length);
                return locations.value;
            } else {
                error.value = result?.message || 'Failed to load locations';
                locations.value = [];
                return [];
            }
        } catch (err: any) {
            console.error('❌ Fetch locations error:', err);
            error.value = err.message || 'Failed to fetch locations';
            locations.value = [];
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // CREATE LOCATION
    // ============================================================
    async function createLocation(data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.post('/locations', {
                ...data,
                shop_id: shopStore.currentShopId,
            });

            const result = response.data;
            if (result && result.success) {
                const newLocation = result.data;
                locations.value = [newLocation, ...locations.value];
                lastFetched.value = Date.now();
                return newLocation;
            } else {
                error.value = result?.message || 'Failed to create location';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Create location error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to create location';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // UPDATE LOCATION
    // ============================================================
    async function updateLocation(id: number, data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.put(`/locations/${id}`, data);
            const result = response.data;
            if (result && result.success) {
                const updatedLocation = result.data;
                const index = locations.value.findIndex(l => l.id === id);
                if (index !== -1) {
                    locations.value[index] = updatedLocation;
                }
                lastFetched.value = Date.now();
                return updatedLocation;
            } else {
                error.value = result?.message || 'Failed to update location';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Update location error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to update location';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // DELETE LOCATION
    // ============================================================
    async function deleteLocation(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.delete(`/locations/${id}`);
            const result = response.data;
            if (result && result.success) {
                locations.value = locations.value.filter(l => l.id !== id);
                lastFetched.value = Date.now();
                return true;
            } else {
                error.value = result?.message || 'Failed to delete location';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Delete location error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to delete location';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // CLEAR CACHE
    // ============================================================
    function clearCache() {
        locations.value = [];
        lastFetched.value = null;
    }

    // ============================================================
    // RESET
    // ============================================================
    function reset() {
        locations.value = [];
        loading.value = false;
        error.value = null;
        lastFetched.value = null;
    }

    return {
        locations,
        loading,
        error,
        fetchLocations,
        createLocation,
        updateLocation,
        deleteLocation,
        clearCache,
        reset,
    };
});