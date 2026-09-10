import { defineStore } from 'pinia';
import { ref } from 'vue';
import { purchaseApi } from '@/api/purchases';

export const usePurchaseStore = defineStore('purchase', () => {
    // ============================================================
    // STATE
    // ============================================================
    const purchases = ref<any[]>([]);
    const currentPurchase = ref<any>(null);  // ✅ ADDED
    const pagination = ref({
        current_page: 1,
        last_page: 1,
        total: 0,
        per_page: 20,
    });
    const summary = ref({
        total_purchases: 0,
        total_amount: 0,
        paid_amount: 0,
        unpaid_amount: 0,
    });
    const loading = ref(false);
    const error = ref<string | null>(null);
    
    const editingId = ref<number | null>(null);
    const editingField = ref<string | null>(null);

    // ============================================================
    // FETCH PURCHASES
    // ============================================================
    async function fetchPurchases(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await purchaseApi.getPurchases(params);
            console.log('📥 Purchase API response:', response.data);

            const result = response.data;

            if (result && result.success) {
                const responseData = result.data;
                
                if (responseData && responseData.data && Array.isArray(responseData.data)) {
                    purchases.value = responseData.data;
                    pagination.value = {
                        current_page: responseData.current_page || 1,
                        last_page: responseData.last_page || 1,
                        total: responseData.total || 0,
                        per_page: responseData.per_page || 20,
                    };
                } else if (responseData && Array.isArray(responseData)) {
                    purchases.value = responseData;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: responseData.length,
                        per_page: responseData.length,
                    };
                } else {
                    purchases.value = [];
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

                console.log('✅ Purchases loaded:', purchases.value.length);
                console.log('📊 Pagination:', pagination.value);

            } else {
                error.value = result?.message || 'Failed to load purchases';
                purchases.value = [];
            }

            return response.data;
        } catch (err: any) {
            console.error('❌ Fetch purchases error:', err);
            error.value = err.message || 'Failed to fetch purchases';
            purchases.value = [];
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FETCH WITH DELETED
    // ============================================================
    async function fetchPurchasesWithDeleted(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await purchaseApi.getWithTrashed(params);
            console.log('📥 Purchases with deleted response:', response.data);

            const result = response.data;

            if (result && result.success) {
                const responseData = result.data;
                
                if (responseData && responseData.data && Array.isArray(responseData.data)) {
                    purchases.value = responseData.data;
                    pagination.value = {
                        current_page: responseData.current_page || 1,
                        last_page: responseData.last_page || 1,
                        total: responseData.total || 0,
                        per_page: responseData.per_page || 20,
                    };
                } else if (responseData && Array.isArray(responseData)) {
                    purchases.value = responseData;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: responseData.length,
                        per_page: responseData.length,
                    };
                } else {
                    purchases.value = [];
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: 0,
                        per_page: 20,
                    };
                }

                console.log('✅ Purchases with deleted loaded:', purchases.value.length);
                console.log('📊 Pagination:', pagination.value);

            } else {
                error.value = result?.message || 'Failed to load purchases';
                purchases.value = [];
            }

            return response.data;
        } catch (err: any) {
            console.error('❌ Fetch purchases with deleted error:', err);
            error.value = err.message || 'Failed to fetch purchases';
            purchases.value = [];
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FETCH SINGLE PURCHASE
    // ============================================================
    async function fetchPurchase(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await purchaseApi.getPurchase(id);
            const result = response.data;
            if (result && result.success) {
                // ✅ Store the current purchase for later use
                currentPurchase.value = result.data;
                return result.data;
            } else {
                error.value = result?.message || 'Failed to load purchase';
                return null;
            }
        } catch (err: any) {
            console.error('❌ Fetch purchase error:', err);
            error.value = err.message || 'Failed to fetch purchase';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // CREATE PURCHASE
    // ============================================================
    async function createPurchase(data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await purchaseApi.createPurchase(data);
            if (response.data.success) {
                return response.data.data;
            } else {
                throw new Error(response.data.message || 'Failed to create purchase');
            }
        } catch (err: any) {
            error.value = err.message;
            console.error('❌ Create purchase error:', err);
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // UPDATE PURCHASE
    // ============================================================
    async function updatePurchase(id: number, data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await purchaseApi.updatePurchase(id, data);
            const result = response.data;
            if (result && result.success) {
                const updatedPurchase = result.data;
                const index = purchases.value.findIndex(p => p.id === id);
                if (index !== -1) {
                    purchases.value[index] = updatedPurchase;
                }
                // ✅ Update currentPurchase if it matches
                if (currentPurchase.value?.id === id) {
                    currentPurchase.value = updatedPurchase;
                }
                return updatedPurchase;
            } else {
                error.value = result?.message || 'Failed to update purchase';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Update purchase error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to update purchase';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // DELETE PURCHASE (Soft Delete)
    // ============================================================
    async function deletePurchase(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await purchaseApi.deletePurchase(id);
            const result = response.data;
            if (result && result.success) {
                purchases.value = purchases.value.filter(p => p.id !== id);
                pagination.value.total -= 1;
                // ✅ Clear currentPurchase if it matches
                if (currentPurchase.value?.id === id) {
                    currentPurchase.value = null;
                }
                return true;
            } else {
                error.value = result?.message || 'Failed to delete purchase';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Delete purchase error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to delete purchase';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // RESTORE PURCHASE
    // ============================================================
    async function restorePurchase(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await purchaseApi.restorePurchase(id);
            const result = response.data;
            if (result && result.success) {
                await fetchPurchasesWithDeleted();
                return result.data;
            } else {
                error.value = result?.message || 'Failed to restore purchase';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Restore purchase error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to restore purchase';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FORCE DELETE PURCHASE
    // ============================================================
    async function forceDeletePurchase(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await purchaseApi.forceDeletePurchase(id);
            const result = response.data;
            if (result && result.success) {
                await fetchPurchasesWithDeleted();
                return result.data;
            } else {
                error.value = result?.message || 'Failed to permanently delete purchase';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Force delete purchase error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to permanently delete purchase';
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
// PAY PURCHASES (Full Payment)
// ============================================================
async function payPurchases(data: { 
    billIds?: number[]; 
    itemIds?: number[];
    paymentMethod: string; 
    notes: string;
    paymentDate?: string;
    payment_date?: string;
}) {
    loading.value = true;
    error.value = null;
    try {
        const rawDate = data.payment_date || data.paymentDate;
        
        const payload = {
            billIds: data.billIds || data.itemIds || [],
            paymentMethod: data.paymentMethod,
            notes: data.notes,
            payment_date: rawDate ? new Date(rawDate).toISOString().split('T')[0] : null,
        };
        
        const response = await purchaseApi.payPurchases(payload);
        if (response.data?.success) {
            await fetchPurchases();
            return response.data.data;
        }
    } catch (err: any) {
        error.value = err.message;
        throw err;
    } finally {
        loading.value = false;
    }
}

// ============================================================
// PARTIAL PAY PURCHASES
// ============================================================
async function partialPayPurchases(data: {
    billPayments?: { billId: number; amount: number }[];
    itemPayments?: { itemId: number; amount: number }[];
    paymentMethod: string;
    notes: string;
    paymentDate?: string;
    payment_date?: string;
}) {
    loading.value = true;
    error.value = null;
    try {
        let billPayments = data.billPayments || [];
        
        if (data.itemPayments && data.itemPayments.length > 0) {
            billPayments = data.itemPayments.map(p => ({
                billId: p.itemId,
                amount: p.amount,
            }));
        }
        
        const rawDate = data.payment_date || data.paymentDate;

        const payload = {
            billPayments: billPayments,
            paymentMethod: data.paymentMethod,
            notes: data.notes,
            payment_date: rawDate ? new Date(rawDate).toISOString().split('T')[0] : null,
        };
        
        const response = await purchaseApi.partialPayPurchases(payload);
        if (response.data?.success) {
            await fetchPurchases();
            return response.data.data;
        }
    } catch (err: any) {
        error.value = err.message;
        throw err;
    } finally {
        loading.value = false;
    }
}
// ============================================================
// GET SUPPLIER LEDGER
// ============================================================
async function fetchSupplierLedger(supplierId: number) {
    loading.value = true;
    error.value = null;
    try {
        const response = await purchaseApi.getSupplierLedger(supplierId);
        if (response.data.success) {
            return response.data.data;
        }
    } catch (err: any) {
        error.value = err.message;
        throw err;
    } finally {
        loading.value = false;
    }
}

// ============================================================
    // BULK DELETE PURCHASES
    // ============================================================
    async function bulkDeletePurchases(ids: number[]) {
        loading.value = true;
        error.value = null;
        try {
            const response = await purchaseApi.bulkDeletePurchases(ids);
            if (response.data.success) {
                purchases.value = purchases.value.filter(p => !ids.includes(p.id));
                pagination.value.total -= ids.length;
                return true;
            }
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
        purchases.value = [];
        currentPurchase.value = null;  // ✅ ADDED
        pagination.value = {
            current_page: 1,
            last_page: 1,
            total: 0,
            per_page: 20,
        };
        summary.value = {
            total_purchases: 0,
            total_amount: 0,
            paid_amount: 0,
            unpaid_amount: 0,
        };
        loading.value = false;
        error.value = null;
        editingId.value = null;
        editingField.value = null;
    }

    return {
        purchases,
        currentPurchase,  // ✅ ADDED
        pagination,
        summary,
        loading,
        error,
        editingId,
        editingField,
        fetchPurchases,
        fetchPurchasesWithDeleted,
        fetchPurchase,
        createPurchase,
        updatePurchase,
        deletePurchase,
        restorePurchase,
        forceDeletePurchase,
        startInlineEdit,
        cancelInlineEdit,
        payPurchases,          
        partialPayPurchases,   
        bulkDeletePurchases, 
        reset,
    };
});