// frontend/src/stores/expense.ts

import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/api';
import { useShopStore } from './shop';
import { useToastStore } from './toast';

export const useExpenseStore = defineStore('expense', () => {
    const shopStore = useShopStore();
    const toastStore = useToastStore();
    const { showToast } = toastStore;

    // ============================================================
    // STATE
    // ============================================================
    const expenses = ref<any[]>([]);
    const pagination = ref({
        current_page: 1,
        last_page: 1,
        total: 0,
        per_page: 20,
    });
    const summary = ref({
        total_expenses: 0,
        total_amount: 0,
    });
    const loading = ref(false);
    const error = ref<string | null>(null);

    // ============================================================
    // FETCH EXPENSES
    // ============================================================
    async function fetchExpenses(params?: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.get('/expenses', {
                params: {
                    shop_id: shopStore.currentShopId,
                    ...params,
                }
            });

            const result = response.data;
            if (result && result.success) {
                const responseData = result.data;
                if (responseData && responseData.data && Array.isArray(responseData.data)) {
                    expenses.value = responseData.data;
                    pagination.value = {
                        current_page: responseData.current_page || 1,
                        last_page: responseData.last_page || 1,
                        total: responseData.total || 0,
                        per_page: responseData.per_page || 20,
                    };
                } else if (responseData && Array.isArray(responseData)) {
                    expenses.value = responseData;
                    pagination.value = {
                        current_page: 1,
                        last_page: 1,
                        total: responseData.length,
                        per_page: responseData.length,
                    };
                } else {
                    expenses.value = [];
                }

                if (result.summary) {
                    summary.value = result.summary;
                }

                return response.data;
            } else {
                error.value = result?.message || 'Failed to load expenses';
                expenses.value = [];
                return [];
            }
        } catch (err: any) {
            console.error('❌ Fetch expenses error:', err);
            error.value = err.message || 'Failed to fetch expenses';
            expenses.value = [];
            throw err;
        } finally {
            loading.value = false;
        }
    }


    // ============================================================
// FETCH EXPENSES WITH DELETED
// ============================================================
async function fetchExpensesWithDeleted(params?: any) {
    loading.value = true;
    error.value = null;
    try {
        const response = await api.get('/expenses/with-trashed', {
            params: {
                shop_id: shopStore.currentShopId,
                ...params,
            }
        });

        const result = response.data;
        if (result && result.success) {
            const responseData = result.data;
            if (responseData && responseData.data && Array.isArray(responseData.data)) {
                expenses.value = responseData.data;
                pagination.value = {
                    current_page: responseData.current_page || 1,
                    last_page: responseData.last_page || 1,
                    total: responseData.total || 0,
                    per_page: responseData.per_page || 20,
                };
            } else if (responseData && Array.isArray(responseData)) {
                expenses.value = responseData;
                pagination.value = {
                    current_page: 1,
                    last_page: 1,
                    total: responseData.length,
                    per_page: responseData.length,
                };
            } else {
                expenses.value = [];
            }

            if (result.summary) {
                summary.value = result.summary;
            }

            return response.data;
        } else {
            error.value = result?.message || 'Failed to load expenses with deleted';
            expenses.value = [];
            return [];
        }
    } catch (err: any) {
        console.error('❌ Fetch expenses with deleted error:', err);
        error.value = err.message || 'Failed to fetch expenses with deleted';
        expenses.value = [];
        throw err;
    } finally {
        loading.value = false;
    }
}
    // ============================================================
    // ✅ CREATE EXPENSES - FIXED
    // ============================================================
    async function createExpenses(data: any) {
        loading.value = true;
        error.value = null;
        try {
            console.log('📦 createExpenses received:', JSON.stringify(data, null, 2));
            
            // ✅ If data is an array, loop through and send each
            if (Array.isArray(data)) {
                let results = [];
                for (const item of data) {
                    // ✅ Build payload with ALL required fields
                    const payload = {
                        category: item.category,
                        description: item.description || '',
                        amount: parseFloat(item.amount),
                        expense_date: item.expense_date,
                        payment_method: item.payment_method || 'cash',
                        shop_id: shopStore.currentShopId,
                    };
                    
                    console.log('📦 Sending payload:', JSON.stringify(payload, null, 2));
                    
                    const response = await api.post('/expenses', payload);
                    results.push(response.data);
                }
                await fetchExpenses();
                return results;
            } else {
                // ✅ Single expense
                const payload = {
                    category: data.category,
                    description: data.description || '',
                    amount: parseFloat(data.amount),
                    expense_date: data.expense_date,
                    payment_method: data.payment_method || 'cash',
                    shop_id: shopStore.currentShopId,
                };
                
                console.log('📦 Sending payload:', JSON.stringify(payload, null, 2));
                
                const response = await api.post('/expenses', payload);
                const result = response.data;
                if (result && result.success) {
                    await fetchExpenses();
                    return result.data;
                } else {
                    error.value = result?.message || 'Failed to add expense';
                    throw new Error(error.value);
                }
            }
        } catch (err: any) {
            console.error('❌ Create expenses error:', err);
            console.error('❌ Error response:', err.response?.data);
            error.value = err.response?.data?.message || err.message || 'Failed to add expenses';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // CREATE MULTIPLE EXPENSES (Alias)
    // ============================================================
    async function createMultipleExpenses(data: any) {
        return await createExpenses(data);
    }

    // ============================================================
    // UPDATE EXPENSE
    // ============================================================
    async function updateExpense(id: number, data: any) {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.put(`/expenses/${id}`, {
                ...data,
                shop_id: shopStore.currentShopId,
            });
            const result = response.data;
            if (result && result.success) {
                const index = expenses.value.findIndex(e => e.id === id);
                if (index !== -1) {
                    expenses.value[index] = result.data;
                }
                return result.data;
            } else {
                error.value = result?.message || 'Failed to update expense';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Update expense error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to update expense';
            throw err;
        } finally {
            loading.value = false;
        }
    }

async function deleteExpense(id: number) {
    loading.value = true;
    error.value = null;
    try {
        const response = await api.delete(`/expenses/${id}`);
        const result = response.data;
        if (result && result.success) {
            // ✅ Refresh the list to show the soft-deleted state
            await fetchExpenses();
            return true;
        } else {
            error.value = result?.message || 'Failed to delete expense';
            throw new Error(error.value);
        }
    } catch (err: any) {
        console.error('❌ Delete expense error:', err);
        error.value = err.response?.data?.message || err.message || 'Failed to delete expense';
        throw err;
    } finally {
        loading.value = false;
    }
}
    // ============================================================
    // BULK DELETE
    // ============================================================
    async function bulkDeleteExpenses(ids: number[]) {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.delete('/expenses/bulk', { data: { ids } });
            const result = response.data;
            if (result && result.success) {
                expenses.value = expenses.value.filter(e => !ids.includes(e.id));
                pagination.value.total -= ids.length;
                return true;
            } else {
                error.value = result?.message || 'Failed to delete expenses';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Bulk delete expenses error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to delete expenses';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // RESTORE EXPENSE
    // ============================================================
    async function restoreExpense(id: number) {
        loading.value = true;
        error.value = null;
        try {
            const response = await api.post(`/expenses/${id}/restore`);
            const result = response.data;
            if (result && result.success) {
                await fetchExpenses();
                return result.data;
            } else {
                error.value = result?.message || 'Failed to restore expense';
                throw new Error(error.value);
            }
        } catch (err: any) {
            console.error('❌ Restore expense error:', err);
            error.value = err.response?.data?.message || err.message || 'Failed to restore expense';
            throw err;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // RESET
    // ============================================================
    function reset() {
        expenses.value = [];
        pagination.value = {
            current_page: 1,
            last_page: 1,
            total: 0,
            per_page: 20,
        };
        summary.value = {
            total_expenses: 0,
            total_amount: 0,
        };
        loading.value = false;
        error.value = null;
    }

    return {
        expenses,
        pagination,
        summary,
        loading,
        error,
        fetchExpenses,
        createExpenses,
        createMultipleExpenses,
        updateExpense,
        deleteExpense,
        fetchExpensesWithDeleted,
        bulkDeleteExpenses,
        restoreExpense,
        reset,
    };
});