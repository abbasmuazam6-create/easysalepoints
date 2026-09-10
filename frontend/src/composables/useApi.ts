import { ref, type Ref } from 'vue';
import apiClient from '@/api';

export function useApi<T>() {
  const data: Ref<T | null> = ref(null);
  const loading: Ref<boolean> = ref(false);
  const error: Ref<string | null> = ref(null);

  const execute = async (
    request: () => Promise<any>,
    onSuccess?: (response: any) => void,
    onError?: (error: any) => void
  ) => {
    loading.value = true;
    error.value = null;

    try {
      const response = await request();
      data.value = response.data.data;
      if (onSuccess) onSuccess(response);
      return response;
    } catch (err: any) {
      error.value = err.response?.data?.message || err.message || 'An error occurred';
      if (onError) onError(err);
      throw err;
    } finally {
      loading.value = false;
    }
  };

  const reset = () => {
    data.value = null;
    error.value = null;
    loading.value = false;
  };

  return {
    data,
    loading,
    error,
    execute,
    reset,
  };
}