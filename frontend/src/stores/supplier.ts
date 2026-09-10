import { defineStore } from 'pinia';
import { ref } from 'vue';
import { supplierApi } from '@/api/suppliers';

export const useSupplierStore = defineStore('supplier', () => {
    // ============================================================
    // STATE
    // ============================================================
    const suppliers = ref<any[]>([]);
    const currentSupplier = ref<any>(null);
    const pagination = ref({
        current_page: 1,
        last_page: 1,
        total: 0,
        per_page: 20,
    });
    const loading = ref(false);
    const error = ref<string | null>(null);
    
    const editingId = ref<number | null>(null);
    const editingField = ref<string | null>(null);

    // ============================================================
    // FETCH SUPPLIERS
    // ============================================================
    async function fetchSuppliers(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await supplierApi.getSuppliers(params);
            const result = response.data;

            if (result && result.success) {
                const responseData = result.data;
                
                if (responseData && responseData.data && Array.isArray(responseData.data)) {
                    suppliers.value = responseData.data;
                    pagination.value = {
                        current_page: responseData.current_page || 1,
                        last_page: responseData.last_page || 1,
                        total: responseData.total || 0,
                        per_page: responseData.per_page || 20,
                    };
                } else if (responseData && Array.isArray(responseData)) {
                    suppliers.value = responseData;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: responseData.length,
                        per_page: responseData.length,
                    };
                } else {
                    suppliers.value = [];
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: 0,
                        per_page: 20,
                    };
                }
            } else {
                error.value = result?.message || 'Failed to load suppliers';
                suppliers.value = [];
            }

            return response.data;
        } catch (err: any) {
            console.error('❌ Fetch suppliers error:', err);
            error.value = err.message || 'Failed to fetch suppliers';
            suppliers.value = [];
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FETCH SUPPLIERS WITH DELETED
    // ============================================================
    async function fetchSuppliersWithDeleted(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await supplierApi.getAllWithTrashed(params);
            const result = response.data;

            if (result && result.success) {
                const responseData = result.data;
                
                if (responseData && responseData.data && Array.isArray(responseData.data)) {
                    suppliers.value = responseData.data;
                    pagination.value = {
                        current_page: responseData.current_page || 1,
                        last_page: responseData.last_page || 1,
                        total: responseData.total || 0,
                        per_page: responseData.per_page || 20,
                    };
                } else if (responseData && Array.isArray(responseData)) {
                    suppliers.value = responseData;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: responseData.length,
                        per_page: responseData.length,
                    };
                } else {
                    suppliers.value = [];
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: 0,
                        per_page: 20,
                    };
                }
            } else {
                error.value = result?.message || 'Failed to load suppliers';
                suppliers.value = [];
            }

            return response.data;
        } catch (err: any) {
            console.error('❌ Fetch suppliers with deleted error:', err);
            error.value = err.message || 'Failed to fetch suppliers';
            suppliers.value = [];
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FETCH SINGLE SUPPLIER
    // ============================================================
    async function fetchSupplier(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await supplierApi.getSupplier(id);
            const result = response.data;
            if (result && result.success) {
                currentSupplier.value = result.data;
                return result.data;
            } else {
                error.value = result?.message || 'Failed to load supplier';
                return null;
            }
        } catch (err: any) {
            console.error('❌ Fetch supplier error:', err);
            error.value = err.message || 'Failed to fetch supplier';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // CREATE SUPPLIER
    // ============================================================
    async function createSupplier(data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await supplierApi.createSupplier(data);
            if (response.data.success) {
                return response.data.data;
            } else {
                throw new Error(response.data.message || 'Failed to create supplier');
            }
        } catch (err: any) {
            error.value = err.message;
            console.error('❌ Create supplier error:', err);
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // UPDATE SUPPLIER
    // ============================================================
    async function updateSupplier(id: number, data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await supplierApi.updateSupplier(id, data);
            const result = response.data;
            if (result && result.success) {
                const updatedSupplier = result.data;
                const index = suppliers.value.findIndex(s => s.id === id);
                if (index !== -1) {
                    suppliers.value[index] = updatedSupplier;
                }
                return updatedSupplier;
            } else {
                error.value = result?.message || 'Failed to update supplier';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Update supplier error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to update supplier';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // DELETE SUPPLIER (Soft Delete)
    // ============================================================
    async function deleteSupplier(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await supplierApi.deleteSupplier(id);
            const result = response.data;
            if (result && result.success) {
                suppliers.value = suppliers.value.filter(s => s.id !== id);
                pagination.value.total -= 1;
                return true;
            } else {
                error.value = result?.message || 'Failed to delete supplier';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Delete supplier error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to delete supplier';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // RESTORE SUPPLIER
    // ============================================================
    async function restoreSupplier(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await supplierApi.restoreSupplier(id);
            const result = response.data;
            if (result && result.success) {
                await fetchSuppliersWithDeleted();
                return result.data;
            } else {
                error.value = result?.message || 'Failed to restore supplier';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Restore supplier error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to restore supplier';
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
        suppliers.value = [];
        currentSupplier.value = null;
        pagination.value = {
            current_page: 1,
            last_page: 1,
            total: 0,
            per_page: 20,
        };
        loading.value = false;
        error.value = null;
        editingId.value = null;
        editingField.value = null;
    }

    return {
        suppliers,
        currentSupplier,
        pagination,
        loading,
        error,
        editingId,
        editingField,
        fetchSuppliers,
        fetchSuppliersWithDeleted,
        fetchSupplier,
        createSupplier,
        updateSupplier,
        deleteSupplier,
        restoreSupplier,
        startInlineEdit,
        cancelInlineEdit,
        reset,
    };
});