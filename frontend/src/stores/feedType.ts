import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { feedTypeApi, type FeedType } from '@/api/feedTypes';

export const useFeedTypeStore = defineStore('feedType', () => {
  // State
  const feedTypes = ref<FeedType[]>([]);
  const loading = ref(false);
  const error = ref<string | null>(null);

  // Getters
  const activeFeedTypes = computed(() => feedTypes.value.filter((f) => f.is_active));
  const getFeedTypeById = computed(() => (id: number) => feedTypes.value.find((f) => f.id === id));

  // Actions
  async function fetchFeedTypes(params?: { active_only?: boolean; search?: string }) {
    loading.value = true;
    error.value = null;
    try {
      const response = await feedTypeApi.getFeedTypes(params);
      feedTypes.value = response.data.data;
      return response.data.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to fetch feed types';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function createFeedType(data: Partial<FeedType>) {
    loading.value = true;
    error.value = null;
    try {
      const response = await feedTypeApi.createFeedType(data);
      feedTypes.value.push(response.data.data);
      return response.data.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to create feed type';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function updateFeedType(id: number, data: Partial<FeedType>) {
    loading.value = true;
    error.value = null;
    try {
      const response = await feedTypeApi.updateFeedType(id, data);
      const index = feedTypes.value.findIndex((f) => f.id === id);
      if (index !== -1) {
        feedTypes.value[index] = response.data.data;
      }
      return response.data.data;
    } catch (err: any) {
      error.value = err.message || 'Failed to update feed type';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function deleteFeedType(id: number) {
    loading.value = true;
    error.value = null;
    try {
      await feedTypeApi.deleteFeedType(id);
      feedTypes.value = feedTypes.value.filter((f) => f.id !== id);
    } catch (err: any) {
      error.value = err.message || 'Failed to delete feed type';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  function reset() {
    feedTypes.value = [];
    loading.value = false;
    error.value = null;
  }

  return {
    feedTypes,
    loading,
    error,
    activeFeedTypes,
    getFeedTypeById,
    fetchFeedTypes,
    createFeedType,
    updateFeedType,
    deleteFeedType,
    reset,
  };
});