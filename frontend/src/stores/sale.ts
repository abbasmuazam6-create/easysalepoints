import { defineStore } from 'pinia';
import { ref } from 'vue';
import { saleApi } from '@/api/sales';

export const useSaleStore = defineStore('sale', () => {
    // ============================================================
    // STATE
    // ============================================================
    const sales = ref<any[]>([]);
    const currentSale = ref<any>(null);
    const pagination = ref({
        current_page: 1,
        last_page: 1,
        total: 0,
        per_page: 20,
    });
    const loading = ref(false);
    const error = ref<string | null>(null);

    // ============================================================
    // FETCH SALES
    // ============================================================
    async function fetchSales(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await saleApi.getSales(params);
            const result = response.data;

            if (result && result.success) {
                const responseData = result.data;
                if (responseData && responseData.data && Array.isArray(responseData.data)) {
                    sales.value = responseData.data;
                    pagination.value = {
                        current_page: responseData.current_page || 1,
                        last_page: responseData.last_page || 1,
                        total: responseData.total || 0,
                        per_page: responseData.per_page || 20,
                    };
                }
            }
            return response.data;
        } catch (err: any) {
            error.value = err.message || 'Failed to fetch sales';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FETCH SINGLE SALE
    // ============================================================
    async function fetchSale(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await saleApi.getSale(id);
            const result = response.data;
            if (result && result.success) {
                currentSale.value = result.data;
                return result.data;
            }
            return null;
        } catch (err: any) {
            error.value = err.message || 'Failed to fetch sale';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // CREATE SALE
    // ============================================================
    async function createSale(data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await saleApi.createSale(data);
            if (response.data.success) {
                return response.data.data;
            }
            throw new Error(response.data.message || 'Failed to create sale');
        } catch (err: any) {
            error.value = err.message;
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // DELETE SALE
    // ============================================================
    async function deleteSale(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await saleApi.deleteSale(id);
            if (response.data.success) {
                sales.value = sales.value.filter(s => s.id !== id);
                return true;
            }
            throw new Error(response.data.message || 'Failed to delete sale');
        } catch (err: any) {
            error.value = err.message;
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // GET CUSTOMER BALANCE
    // ============================================================
    async function getCustomerBalance(customerId: number) {
        try {
            const response = await saleApi.getCustomerBalance(customerId);
            if (response.data.success) {
                return response.data.data.balance;
            }
            return 0;
        } catch (err) {
            return 0;
        }
    }

    // Add these methods to your existing store

// ============================================================
// HOLD SALE
// ============================================================
async function holdSale(data: any) {
  loading.value = true;
  error.value = null;
  try {
    const response = await saleApi.holdSale(data);
    if (response.data.success) {
      return response.data.data;
    }
    throw new Error(response.data.message || 'Failed to hold sale');
  } catch (err: any) {
    error.value = err.message;
    throw err;
  } finally {
    loading.value = false;
  }
}

async function getHeldSales() {
  loading.value = true;
  error.value = null;
  try {
    const response = await saleApi.getHeldSales();
    if (response.data.success) {
      return response.data.data;
    }
    return [];
  } catch (err: any) {
    error.value = err.message;
    return [];
  } finally {
    loading.value = false;
  }
}

async function deleteHeldSale(id: number) {
  loading.value = true;
  error.value = null;
  try {
    const response = await saleApi.deleteHeldSale(id);
    if (response.data.success) {
      return true;
    }
    throw new Error(response.data.message || 'Failed to delete held sale');
  } catch (err: any) {
    error.value = err.message;
    throw err;
  } finally {
    loading.value = false;
  }
}
    // ============================================================
    // RESET
    // ============================================================
    function reset() {
        sales.value = [];
        currentSale.value = null;
        pagination.value = {
            current_page: 1,
            last_page: 1,
            total: 0,
            per_page: 20,
        };
        loading.value = false;
        error.value = null;
    }

    return {
        sales,
        currentSale,
        pagination,
        loading,
        error,
        fetchSales,
        fetchSale,
        createSale,
        deleteSale,
        getCustomerBalance,
        holdSale,
        getHeldSales,
        deleteHeldSale,
        reset,
    };
});