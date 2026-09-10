import { defineStore } from 'pinia';
import { ref } from 'vue';
import { productApi } from '@/api/products';

export const useProductStore = defineStore('product', () => {
    // ============================================================
    // STATE
    // ============================================================
    const products = ref<any[]>([]);
    const pagination = ref({
        current_page: 1,
        last_page: 1,
        total: 0,
        per_page: 20,
    });
    const summary = ref({
        total_products: 0,
        active_products: 0,
        low_stock: 0,
        out_of_stock: 0,
    });
    const loading = ref(false);
    const error = ref<string | null>(null);
    
    const editingId = ref<number | null>(null);
    const editingField = ref<string | null>(null);

    // ============================================================
    // FETCH PRODUCTS
    // ============================================================
    async function fetchProducts(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await productApi.getProducts(params);
            console.log('📥 Product API response:', response.data);

            const result = response.data;

            if (result && result.success) {
                const responseData = result.data;
                console.log('📦 responseData structure:', {
                    hasData: !!responseData,
                    hasDataData: !!(responseData && responseData.data),
                    isArray: Array.isArray(responseData?.data),
                    dataLength: responseData?.data?.length,
                });
                
                if (responseData && responseData.data && Array.isArray(responseData.data)) {
                    console.log('✅ Assigning products from data.data:', responseData.data);
                    products.value = responseData.data;
                    pagination.value = {
                        current_page: responseData.current_page || 1,
                        last_page: responseData.last_page || 1,
                        total: responseData.total || 0,
                        per_page: responseData.per_page || 20,
                    };
                } else if (responseData && Array.isArray(responseData)) {
                    console.log('✅ Assigning products from data (array):', responseData);
                    products.value = responseData;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: responseData.length,
                        per_page: responseData.length,
                    };
                } else {
                    console.warn('❌ No products found, using empty array');
                    products.value = [];
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: 0,
                        per_page: 20,
                    };
                }

                if (result.summary) {
                    summary.value = result.summary;
                }

                console.log('✅ Products loaded:', products.value.length);
                console.log('📊 Pagination:', pagination.value);

            } else {
                error.value = result?.message || 'Failed to load products';
                products.value = [];
            }

            return response.data;
        } catch (err: any) {
            console.error('❌ Fetch products error:', err);
            error.value = err.message || 'Failed to fetch products';
            products.value = [];
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FETCH PRODUCTS WITH DELETED
    // ============================================================
    async function fetchProductsWithDeleted(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await productApi.getAllWithTrashed(params);
            console.log('📥 Products with deleted response:', response.data);

            const result = response.data;

            if (result && result.success) {
                const responseData = result.data;
                
                if (responseData && responseData.data && Array.isArray(responseData.data)) {
                    products.value = responseData.data;
                    pagination.value = {
                        current_page: responseData.current_page || 1,
                        last_page: responseData.last_page || 1,
                        total: responseData.total || 0,
                        per_page: responseData.per_page || 20,
                    };
                } else if (responseData && Array.isArray(responseData)) {
                    products.value = responseData;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: responseData.length,
                        per_page: responseData.length,
                    };
                } else {
                    products.value = [];
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: 0,
                        per_page: 20,
                    };
                }

                console.log('✅ Products with deleted loaded:', products.value.length);
                console.log('📊 Pagination:', pagination.value);

            } else {
                error.value = result?.message || 'Failed to load products';
                products.value = [];
            }

            return response.data;
        } catch (err: any) {
            console.error('❌ Fetch products with deleted error:', err);
            error.value = err.message || 'Failed to fetch products';
            products.value = [];
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FETCH SINGLE PRODUCT
    // ============================================================
async function fetchProduct(id: number) {
  loading.value = true;
  error.value = null;
  try {
    const response = await productApi.getProduct(id);
    const result = response.data;
    if (result && result.success) {
      return result.data;
    } else {
      error.value = result?.message || 'Failed to load product';
      return null;
    }
  } catch (err: any) {
    console.error('❌ Fetch product error:', err);
    error.value = err.message || 'Failed to fetch product';
    throw err;
  } finally {
    loading.value = false;
  }
}
    // ============================================================
    // CREATE PRODUCT
    // ============================================================
    async function createProduct(data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await productApi.createProduct(data);
            if (response.data.success) {
                return response.data.data;
            } else {
                throw new Error(response.data.message || 'Failed to create product');
            }
        } catch (err: any) {
            error.value = err.message;
            console.error('❌ Create product error:', err);
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // UPDATE PRODUCT
    // ============================================================
    async function updateProduct(id: number, data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await productApi.updateProduct(id, data);
            const result = response.data;
            if (result && result.success) {
                const updatedProduct = result.data;
                const index = products.value.findIndex(p => p.id === id);
                if (index !== -1) {
                    products.value[index] = updatedProduct;
                }
                return updatedProduct;
            } else {
                error.value = result?.message || 'Failed to update product';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Update product error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to update product';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // DELETE PRODUCT (Soft Delete)
    // ============================================================
    async function deleteProduct(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await productApi.deleteProduct(id);
            const result = response.data;
            if (result && result.success) {
                products.value = products.value.filter(p => p.id !== id);
                pagination.value.total -= 1;
                return true;
            } else {
                error.value = result?.message || 'Failed to delete product';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Delete product error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to delete product';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // RESTORE PRODUCT
    // ============================================================
    async function restoreProduct(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await productApi.restoreProduct(id);
            const result = response.data;
            if (result && result.success) {
                await fetchProductsWithDeleted();
                return result.data;
            } else {
                error.value = result?.message || 'Failed to restore product';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Restore product error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to restore product';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FORCE DELETE PRODUCT
    // ============================================================
    async function forceDeleteProduct(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await productApi.forceDeleteProduct(id);
            const result = response.data;
            if (result && result.success) {
                await fetchProductsWithDeleted();
                return result.data;
            } else {
                error.value = result?.message || 'Failed to permanently delete product';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Force delete product error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to permanently delete product';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // IMPORT PRODUCTS – FIXED: Force refresh with page 1
    // ============================================================
    async function importProducts(data: any[]) {
        loading.value = true;
        error.value = null;
        try {
            const response = await productApi.importProducts(data);
            const result = response.data;
            if (result && result.success) {
                // ✅ Force a full refresh with page 1 to reset any stale state
                await fetchProducts({ page: 1, per_page: pagination.value.per_page });
                return result.data;
            } else {
                error.value = result?.message || 'Import failed';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Import products error:', err);
            error.value = err.response?.data?.message || err.message || 'Import failed';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // UPDATE STOCK
    // ============================================================
    async function updateStock(id: number, data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await productApi.updateStock(id, data);
            const result = response.data;
            if (result && result.success) {
                const updatedProduct = result.data?.product;
                if (updatedProduct) {
                    const index = products.value.findIndex(p => p.id === id);
                    if (index !== -1) {
                        products.value[index] = updatedProduct;
                    }
                }
                return result.data;
            } else {
                error.value = result?.message || 'Failed to update stock';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Update stock error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to update stock';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // TRANSFER STOCK
    // ============================================================
    async function transferStock(id: number, data: { from_location_id: number; to_location_id: number; quantity: number }) {
        loading.value = true;
        error.value = null;
        try {
            const response = await productApi.transferStock(id, data);
            const result = response.data;
            if (result.success) {
                await fetchProducts();
                return result.data;
            } else {
                error.value = result.message || 'Failed to transfer stock';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Transfer stock error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to transfer stock';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // MARK DAMAGED
    // ============================================================
    async function markDamaged(id: number, data: { quantity: number; reason: string; supplier_id?: number | null }) {
        loading.value = true;
        error.value = null;
        try {
            const response = await productApi.markDamaged(id, data);
            const result = response.data;
            if (result.success) {
                await fetchProducts();
                return result.data;
            } else {
                error.value = result.message || 'Failed to mark as damaged';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Mark damaged error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to mark as damaged';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // INLINE EDITING
    // ============================================================
    function startInlineEdit(id: number, field: string) {
        editingId.value = id;
        editingField.value = field;
    }

    function cancelInlineEdit() {
        editingId.value = null;
        editingField.value = null;
    }

    // ============================================================
    // RESET
    // ============================================================
    function reset() {
        products.value = [];
        pagination.value = {
            current_page: 1,
            last_page: 1,
            total: 0,
            per_page: 20,
        };
        summary.value = {
            total_products: 0,
            active_products: 0,
            low_stock: 0,
            out_of_stock: 0,
        };
        loading.value = false;
        error.value = null;
        editingId.value = null;
        editingField.value = null;
    }

    return {
        products,
        pagination,
        summary,
        loading,
        error,
        editingId,
        editingField,
        fetchProducts,
        fetchProductsWithDeleted,
        fetchProduct,
        createProduct,
        updateProduct,
        deleteProduct,
        restoreProduct,
        forceDeleteProduct,
        updateStock,
        transferStock,
        markDamaged,
        importProducts,
        startInlineEdit,
        cancelInlineEdit,
        reset,
    };
});