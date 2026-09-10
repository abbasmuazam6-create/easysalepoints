import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/api';
import { useShopStore } from './shop';

export const useDashboardStore = defineStore('dashboard', () => {
    const shopStore = useShopStore();

    const loading = ref(false);
    const stats = ref({
        today: { sales: 0, expenses: 0, profit: 0, products: 0, in_stock: 0 },
        monthly: { sales: 0, expenses: 0, profit: 0, expense_percentage: 0, customer_dues: 0, customer_count: 0, supplier_dues: 0, supplier_count: 0 }
    });
    const charts = ref({
        sales_expenses: { labels: [], sales: [], expenses: [] },
        revenue_by_category: [] as Array<{ category: string; total: number }>,
        top_products: { names: [], sales: [] },
        cashflow: { labels: [], profit: [], loss: [] }
    });
    const tables = ref({
        cashflow: [] as Array<{ date: string; sales: number; expenses: number; net: number; status: string }>,
        recent_sales: [] as Array<{ id: number; invoice_no: string; customer_name: string; amount: number; status: string; date: string }>,
        customer_demand: [] as Array<{ id: number; product: string; category: string; customer: string; notes: string; created_at: string }>,
        low_stock: [] as Array<{ id: number; name: string; stock: number; min_stock: number }>,
        damaged_items: [] as Array<{ id: number; product: string; quantity: number; reason: string; created_at: string }>
    });
    const shopComparison = ref([] as Array<{ shop_id: number; shop_name: string; sales: number; expenses: number; profit: number }>);

    // ✅ FIXED: Respects shop_ids if provided
    async function fetchDashboard(params: {
        shop_id?: number;
        shop_ids?: string | number[];
        from_date?: string;
        to_date?: string;
    } = {}) {
        loading.value = true;
        try {
            // ✅ Build params without forcing shop_id
            const requestParams: any = {
                from_date: params.from_date,
                to_date: params.to_date,
            };

            // ✅ If shop_ids is provided, use it (comma-separated string or array)
            if (params.shop_ids) {
                if (Array.isArray(params.shop_ids)) {
                    requestParams.shop_ids = params.shop_ids.join(',');
                } else {
                    requestParams.shop_ids = params.shop_ids;
                }
            } 
            // ✅ Otherwise use shop_id or fallback to currentShopId
            else if (params.shop_id) {
                requestParams.shop_id = params.shop_id;
            } else {
                requestParams.shop_id = shopStore.currentShopId;
            }

            console.log('🔍 [DASHBOARD STORE] fetchDashboard request params:', requestParams);

            const response = await api.get('/dashboard', { params: requestParams });

            console.log('🔍 [DASHBOARD STORE] API Response success:', response.data.success);
            console.log('🔍 [DASHBOARD STORE] Full Response:', response.data);

            if (response.data.success) {
                const data = response.data.data;
                
                // ✅ DEBUG: Log the data structure
                console.log('🔍 [DASHBOARD STORE] Data received:', {
                    meta: data.meta,
                    stats: data.stats,
                    charts: data.charts,
                    tables: data.tables,
                });
                
                console.log('🔍 [DASHBOARD STORE] Shop IDs from API:', data.meta?.shop_ids);
                console.log('🔍 [DASHBOARD STORE] Shop count:', data.meta?.shop_count);
                console.log('🔍 [DASHBOARD STORE] Monthly Sales:', data.stats?.monthly?.sales);
                console.log('🔍 [DASHBOARD STORE] Monthly Expenses:', data.stats?.monthly?.expenses);
                console.log('🔍 [DASHBOARD STORE] Monthly Profit:', data.stats?.monthly?.profit);

                // ✅ Update state
                stats.value = data.stats;
                charts.value = data.charts;
                tables.value = data.tables;
                
                console.log('🔍 [DASHBOARD STORE] Stats updated:', stats.value);
                console.log('🔍 [DASHBOARD STORE] Monthly Sales after update:', stats.value.monthly.sales);
                
                return data;
            } else {
                console.error('❌ [DASHBOARD STORE] API returned success: false', response.data.message);
            }
        } catch (error) {
            console.error('❌ [DASHBOARD STORE] Dashboard fetch error:', error);
            throw error;
        } finally {
            loading.value = false;
        }
    }

    async function fetchShopComparison(params: {
        shop_ids?: number[];
        from_date?: string;
        to_date?: string;
    } = {}) {
        try {
            console.log('🔍 [DASHBOARD STORE] fetchShopComparison params:', params);
            const response = await api.get('/dashboard/shop-comparison', { params });
            console.log('🔍 [DASHBOARD STORE] Shop Comparison Response:', response.data);
            
            if (response.data.success) {
                shopComparison.value = response.data.data;
                console.log('🔍 [DASHBOARD STORE] Shop Comparison updated:', shopComparison.value);
                return response.data.data;
            }
        } catch (error) {
            console.error('❌ [DASHBOARD STORE] Shop comparison fetch error:', error);
            throw error;
        }
    }

    async function fetchDemands() {
        try {
            const response = await api.get('/dashboard/demands');
            if (response.data.success) {
                return response.data.data;
            }
        } catch (error) {
            console.error('❌ [DASHBOARD STORE] Demands fetch error:', error);
            throw error;
        }
    }

    async function createDemand(data: any) {
        try {
            const response = await api.post('/dashboard/demands', data);
            if (response.data.success) {
                return response.data.data;
            }
        } catch (error) {
            console.error('❌ [DASHBOARD STORE] Create demand error:', error);
            throw error;
        }
    }

    async function updateDemand(id: number, data: any) {
        try {
            const response = await api.put(`/dashboard/demands/${id}`, data);
            if (response.data.success) {
                return response.data.data;
            }
        } catch (error) {
            console.error('❌ [DASHBOARD STORE] Update demand error:', error);
            throw error;
        }
    }

    async function deleteDemand(id: number) {
        try {
            const response = await api.delete(`/dashboard/demands/${id}`);
            if (response.data.success) {
                return true;
            }
        } catch (error) {
            console.error('❌ [DASHBOARD STORE] Delete demand error:', error);
            throw error;
        }
    }

    function reset() {
        stats.value = { today: { sales: 0, expenses: 0, profit: 0, products: 0, in_stock: 0 }, monthly: { sales: 0, expenses: 0, profit: 0, expense_percentage: 0, customer_dues: 0, customer_count: 0, supplier_dues: 0, supplier_count: 0 } };
        charts.value = { sales_expenses: { labels: [], sales: [], expenses: [] }, revenue_by_category: [], top_products: { names: [], sales: [] }, cashflow: { labels: [], profit: [], loss: [] } };
        tables.value = { cashflow: [], recent_sales: [], customer_demand: [], low_stock: [], damaged_items: [] };
        shopComparison.value = [];
    }

    return {
        loading,
        stats,
        charts,
        tables,
        shopComparison,
        fetchDashboard,
        fetchShopComparison,
        fetchDemands,
        createDemand,
        updateDemand,
        deleteDemand,
        reset,
    };
});