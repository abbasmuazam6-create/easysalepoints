import { ref, computed, watch, type Ref } from 'vue';
import type { TableColumn, QueryParams } from '@/types/api';

export function useTable<T>(
  fetchFn: (params: QueryParams) => Promise<any>,
  initialParams: QueryParams = {}
) {
  const data = ref<T[]>([]) as Ref<T[]>;
  const loading = ref(false);
  const total = ref(0);
  const currentPage = ref(1);
  const perPage = ref(15);
  const search = ref('');
  const sortBy = ref('');
  const sortOrder = ref<'asc' | 'desc'>('desc');
  const filters = ref<Record<string, any>>({});

  const columns = ref<TableColumn[]>([]);

  const params = computed(() => ({
    page: currentPage.value,
    per_page: perPage.value,
    search: search.value,
    sort_by: sortBy.value,
    sort_order: sortOrder.value,
    ...filters.value,
    ...initialParams,
  }));

  const fetchData = async () => {
    loading.value = true;
    try {
      const response = await fetchFn(params.value);
      data.value = response.data.data || response.data || [];
      total.value = response.data.total || response.data.length || 0;
      return response;
    } catch (error) {
      console.error('Error fetching data:', error);
      throw error;
    } finally {
      loading.value = false;
    }
  };

  const handleSort = (column: string) => {
    if (sortBy.value === column) {
      sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
    } else {
      sortBy.value = column;
      sortOrder.value = 'asc';
    }
    currentPage.value = 1;
    fetchData();
  };

  const handleSearch = (value: string) => {
    search.value = value;
    currentPage.value = 1;
    fetchData();
  };

  const handleFilter = (key: string, value: any) => {
    filters.value[key] = value;
    currentPage.value = 1;
    fetchData();
  };

  const handlePageChange = (page: number) => {
    currentPage.value = page;
    fetchData();
  };

  const reset = () => {
    currentPage.value = 1;
    search.value = '';
    sortBy.value = '';
    sortOrder.value = 'desc';
    filters.value = {};
    fetchData();
  };

  const totalPages = computed(() => Math.ceil(total.value / perPage.value));

  // Auto-fetch on mount
  fetchData();

  return {
    data,
    loading,
    total,
    currentPage,
    perPage,
    search,
    sortBy,
    sortOrder,
    filters,
    columns,
    params,
    totalPages,
    fetchData,
    handleSort,
    handleSearch,
    handleFilter,
    handlePageChange,
    reset,
  };
}