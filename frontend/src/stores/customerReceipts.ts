import { defineStore } from 'pinia';
import { ref } from 'vue';
import { customerReceiptApi } from '@/api/customerReceipts';

export const useCustomerReceiptStore = defineStore('customerReceipt', () => {
    // ============================================================
    // STATE
    // ============================================================
    const receipts = ref<any[]>([]);
    const currentReceipt = ref<any>(null);
    const pagination = ref({
        current_page: 1,
        last_page: 1,
        total: 0,
        per_page: 20,
    });
    const summary = ref({
        total_receipts: 0,
        total_amount: 0,
        paid_amount: 0,
        unpaid_amount: 0,
    });
    const loading = ref(false);
    const error = ref<string | null>(null);
    
    const editingId = ref<number | null>(null);
    const editingField = ref<string | null>(null);

    // ============================================================
    // FETCH RECEIPTS
    // ============================================================
    async function fetchReceipts(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerReceiptApi.getReceipts(params);
            console.log('📥 Receipt API response:', response.data);

            const result = response.data;

            if (result && result.success) {
                const responseData = result.data;
                
                // ✅ Check if we have data
                if (responseData && responseData.data && Array.isArray(responseData.data)) {
                    // ✅ Even if empty array, update with empty array (this is the search result)
                    receipts.value = responseData.data;
                    pagination.value = {
                        current_page: responseData.current_page || 1,
                        last_page: responseData.last_page || 1,
                        total: responseData.total || 0,
                        per_page: responseData.per_page || 20,
                    };
                    console.log('✅ Receipts updated:', receipts.value.length);
                } 
                else if (responseData && Array.isArray(responseData)) {
                    receipts.value = responseData;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: responseData.length,
                        per_page: responseData.length,
                    };
                } 
                else if (result.data && Array.isArray(result.data)) {
                    receipts.value = result.data;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: result.data.length,
                        per_page: result.data.length,
                    };
                }
                else {
                    // ✅ If no data found, set empty array (this is the search result)
                    receipts.value = [];
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: 0,
                        per_page: 20,
                    };
                    console.log('✅ No receipts found, empty array set');
                }

                if (result.summary) {
                    summary.value = result.summary;
                }

                console.log('📊 Pagination:', pagination.value);

            } else {
                error.value = result?.message || 'Failed to load receipts';
                // ✅ Don't reset on error
            }

            return response.data;
        } catch (err: any) {
            console.error('❌ Fetch receipts error:', err);
            error.value = err.message || 'Failed to fetch receipts';
            // ✅ Don't reset on error
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FETCH WITH DELETED
    // ============================================================
    async function fetchReceiptsWithDeleted(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerReceiptApi.getWithTrashed(params);
            console.log('📥 Receipts with deleted response:', response.data);

            const result = response.data;

            if (result && result.success) {
                const responseData = result.data;
                
                if (responseData && responseData.data && Array.isArray(responseData.data)) {
                    receipts.value = responseData.data;
                    pagination.value = {
                        current_page: responseData.current_page || 1,
                        last_page: responseData.last_page || 1,
                        total: responseData.total || 0,
                        per_page: responseData.per_page || 20,
                    };
                } else if (responseData && Array.isArray(responseData)) {
                    receipts.value = responseData;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: responseData.length,
                        per_page: responseData.length,
                    };
                } else if (result.data && Array.isArray(result.data)) {
                    receipts.value = result.data;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: result.data.length,
                        per_page: result.data.length,
                    };
                } else {
                    receipts.value = [];
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: 0,
                        per_page: 20,
                    };
                }

                console.log('✅ Receipts with deleted loaded:', receipts.value.length);

            } else {
                error.value = result?.message || 'Failed to load receipts';
            }

            return response.data;
        } catch (err: any) {
            console.error('❌ Fetch receipts with deleted error:', err);
            error.value = err.message || 'Failed to fetch receipts';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FETCH SINGLE RECEIPT
    // ============================================================
    async function fetchReceipt(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerReceiptApi.getReceipt(id);
            const result = response.data;
            if (result && result.success) {
                currentReceipt.value = result.data;
                return result.data;
            } else {
                error.value = result?.message || 'Failed to load receipt';
                return null;
            }
        } catch (err: any) {
            console.error('❌ Fetch receipt error:', err);
            error.value = err.message || 'Failed to fetch receipt';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // UPDATE RECEIPT (NEW)
    // ============================================================
    async function updateReceipt(id: number, data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerReceiptApi.updateReceipt(id, data);
            const result = response.data;
            if (result && result.success) {
                const updated = result.data;
                const index = receipts.value.findIndex(r => r.id === id);
                if (index !== -1) {
                    receipts.value[index] = updated;
                }
                if (currentReceipt.value?.id === id) {
                    currentReceipt.value = updated;
                }
                return updated;
            } else {
                error.value = result?.message || 'Failed to update receipt';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Update receipt error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to update receipt';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // PAY RECEIPTS (Full Payment)
    // ============================================================
    async function payReceipts(data: { 
        receiptIds: number[]; 
        paymentMethod: string; 
        notes: string;
    }) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerReceiptApi.payReceipts(data);
            if (response.data.success) {
                await fetchReceipts();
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
    // PARTIAL PAY RECEIPTS
    // ============================================================
    async function partialPayReceipts(data: {
        receiptPayments: { receiptId: number; amount: number }[];
        paymentMethod: string;
        notes: string;
    }) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerReceiptApi.partialPayReceipts(data);
            if (response.data.success) {
                await fetchReceipts();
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
    // DELETE RECEIPT (Soft Delete)
    // ============================================================
    async function deleteReceipt(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerReceiptApi.deleteReceipt(id);
            const result = response.data;
            if (result && result.success) {
                receipts.value = receipts.value.filter(p => p.id !== id);
                pagination.value.total -= 1;
                if (currentReceipt.value?.id === id) {
                    currentReceipt.value = null;
                }
                return true;
            } else {
                error.value = result?.message || 'Failed to delete receipt';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Delete receipt error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to delete receipt';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // RESTORE RECEIPT
    // ============================================================
    async function restoreReceipt(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerReceiptApi.restoreReceipt(id);
            const result = response.data;
            if (result && result.success) {
                await fetchReceiptsWithDeleted();
                return result.data;
            } else {
                error.value = result?.message || 'Failed to restore receipt';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Restore receipt error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to restore receipt';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // BULK DELETE RECEIPTS
    // ============================================================
    async function bulkDeleteReceipts(ids: number[]) {
        loading.value = true;
        error.value = null;
        try {
            const response = await customerReceiptApi.bulkDeleteReceipts(ids);
            if (response.data.success) {
                receipts.value = receipts.value.filter(p => !ids.includes(p.id));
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
        receipts.value = [];
        currentReceipt.value = null;
        pagination.value = {
            current_page: 1,
            last_page: 1,
            total: 0,
            per_page: 20,
        };
        summary.value = {
            total_receipts: 0,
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
        receipts,
        currentReceipt,
        pagination,
        summary,
        loading,
        error,
        editingId,
        editingField,
        fetchReceipts,
        fetchReceiptsWithDeleted,
        fetchReceipt,
        updateReceipt,
        deleteReceipt,
        restoreReceipt,
        payReceipts,
        partialPayReceipts,
        bulkDeleteReceipts,
        startInlineEdit,
        cancelInlineEdit,
        reset,
    };
});