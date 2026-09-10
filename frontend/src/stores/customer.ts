// frontend/src/stores/customer.ts

import { defineStore } from 'pinia';
import { ref } from 'vue';
import { customerApi } from '@/api/customers';

export const useCustomerStore = defineStore('customer', () => {
    // ============================================================
    // STATE
    // ============================================================
    const customers = ref<any[]>([]);
    const currentCustomer = ref<any>(null);
    const ledger = ref<any[]>([]);
    const ledgerSummary = ref<any>(null);
    const ledgerCustomer = ref<any>(null);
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
    // FETCH CUSTOMERS
    // ============================================================
    async function fetchCustomers(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerApi.getCustomers(params);
            const result = response.data;

            if (result && result.success) {
                const responseData = result.data;
                
                if (responseData && responseData.data && Array.isArray(responseData.data)) {
                    customers.value = responseData.data;
                    pagination.value = {
                        current_page: responseData.current_page || 1,
                        last_page: responseData.last_page || 1,
                        total: responseData.total || 0,
                        per_page: responseData.per_page || 20,
                    };
                } else if (responseData && Array.isArray(responseData)) {
                    customers.value = responseData;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: responseData.length,
                        per_page: responseData.length,
                    };
                } else {
                    customers.value = [];
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: 0,
                        per_page: 20,
                    };
                }
            } else {
                error.value = result?.message || 'Failed to load customers';
                customers.value = [];
            }

            return response.data;
        } catch (err: any) {
            console.error('❌ Fetch customers error:', err);
            error.value = err.message || 'Failed to fetch customers';
            customers.value = [];
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FETCH CUSTOMERS WITH DELETED
    // ============================================================
    async function fetchCustomersWithDeleted(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerApi.getAllWithTrashed(params);
            const result = response.data;

            if (result && result.success) {
                const responseData = result.data;
                
                if (responseData && responseData.data && Array.isArray(responseData.data)) {
                    customers.value = responseData.data;
                    pagination.value = {
                        current_page: responseData.current_page || 1,
                        last_page: responseData.last_page || 1,
                        total: responseData.total || 0,
                        per_page: responseData.per_page || 20,
                    };
                } else if (responseData && Array.isArray(responseData)) {
                    customers.value = responseData;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: responseData.length,
                        per_page: responseData.length,
                    };
                } else {
                    customers.value = [];
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: 0,
                        per_page: 20,
                    };
                }
            } else {
                error.value = result?.message || 'Failed to load customers';
                customers.value = [];
            }

            return response.data;
        } catch (err: any) {
            console.error('❌ Fetch customers with deleted error:', err);
            error.value = err.message || 'Failed to fetch customers';
            customers.value = [];
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FETCH SINGLE CUSTOMER
    // ============================================================
    async function fetchCustomer(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerApi.getCustomer(id);
            const result = response.data;
            if (result && result.success) {
                currentCustomer.value = result.data;
                return result.data;
            } else {
                error.value = result?.message || 'Failed to load customer';
                return null;
            }
        } catch (err: any) {
            console.error('❌ Fetch customer error:', err);
            error.value = err.message || 'Failed to fetch customer';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // CREATE CUSTOMER
    // ============================================================
    async function createCustomer(data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerApi.createCustomer(data);
            if (response.data.success) {
                return response.data.data;
            } else {
                throw new Error(response.data.message || 'Failed to create customer');
            }
        } catch (err: any) {
            error.value = err.message;
            console.error('❌ Create customer error:', err);
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // UPDATE CUSTOMER
    // ============================================================
    async function updateCustomer(id: number, data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerApi.updateCustomer(id, data);
            const result = response.data;
            if (result && result.success) {
                const updatedCustomer = result.data;
                const index = customers.value.findIndex(c => c.id === id);
                if (index !== -1) {
                    customers.value[index] = updatedCustomer;
                }
                return updatedCustomer;
            } else {
                error.value = result?.message || 'Failed to update customer';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Update customer error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to update customer';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // DELETE CUSTOMER
    // ============================================================
    async function deleteCustomer(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerApi.deleteCustomer(id);
            const result = response.data;
            if (result && result.success) {
                customers.value = customers.value.filter(c => c.id !== id);
                pagination.value.total -= 1;
                return true;
            } else {
                error.value = result?.message || 'Failed to delete customer';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Delete customer error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to delete customer';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // RESTORE CUSTOMER
    // ============================================================
    async function restoreCustomer(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerApi.restoreCustomer(id);
            const result = response.data;
            if (result && result.success) {
                await fetchCustomersWithDeleted();
                return result.data;
            } else {
                error.value = result?.message || 'Failed to restore customer';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Restore customer error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to restore customer';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // ✅ LEDGER - FIXED
    // ============================================================
    async function fetchLedger(id: number, params?: { shop_id?: number; from?: string; to?: string }) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerApi.getCustomerLedger(id, params);
            const result = response.data;
            console.log('📊 Ledger API Response:', result);
            
            if (result && result.success) {
                const data = result.data;
                // ✅ Fixed: Use 'transactions' not 'ledger'
                ledger.value = data.transactions || [];
                ledgerSummary.value = data.summary || null;
                ledgerCustomer.value = data.customer || null;
                console.log('✅ Transactions loaded:', ledger.value.length);
                console.log('✅ Summary:', ledgerSummary.value);
                console.log('✅ Customer:', ledgerCustomer.value);
                return data;
            } else {
                error.value = result?.message || 'Failed to load ledger';
                return null;
            }
        } catch (err: any) {
            console.error('❌ Fetch ledger error:', err);
            error.value = err.message || 'Failed to fetch ledger';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // EXPORT LEDGER
    // ============================================================
    async function exportLedger(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const win = window.open('', '_blank', 'width=1000,height=800');
            if (!win) {
                throw new Error('Please allow popups for this site');
            }

            win.document.write('<html><head><title>Loading...</title></head><body style="display:flex;justify-content:center;align-items:center;height:100vh;font-family:Arial;font-size:18px;color:#666;">Loading ledger... Please wait.</body></html>');

            const response = await customerApi.exportCustomerLedger(id);
            
            win.document.write(response.data);
            win.document.close();
            
            win.print();
            
            return true;
        } catch (err: any) {
            error.value = err.message;
            console.error('❌ Export ledger error:', err);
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
        customers.value = [];
        currentCustomer.value = null;
        ledger.value = [];
        ledgerSummary.value = null;
        ledgerCustomer.value = null;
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
        // State
        customers,
        currentCustomer,
        ledger,
        ledgerSummary,
        ledgerCustomer,
        pagination,
        loading,
        error,
        editingId,
        editingField,
        
        // Actions
        fetchCustomers,
        fetchCustomersWithDeleted,
        fetchCustomer,
        createCustomer,
        updateCustomer,
        deleteCustomer,
        restoreCustomer,
        fetchLedger,
        exportLedger,
        startInlineEdit,
        cancelInlineEdit,
        reset,
    };
});