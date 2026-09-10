// frontend/src/stores/report.ts

import { defineStore } from 'pinia';
import { ref } from 'vue';
import { reportsApi } from '@/api/reports';
import { useToastStore } from '@/stores/toast';

// ✅ Define response types
interface ApiResponse<T = any> {
    success?: boolean;
    message?: string;
    data?: T;
    summary?: any;
    pagination?: any;
    charts?: any;
    insights?: any;
    breakdown?: any;
    avg_volume?: number;
    avg_margin?: number;
}

export const useReportStore = defineStore('report', () => {
    const toastStore = useToastStore();
    const { showToast } = toastStore;

    // ============================================================
    // STATE
    // ============================================================
    const loading = ref(false);
    
    // Sales Report
    const salesData = ref<any[]>([]);
    const summary = ref<any>(null);
    const pagination = ref<any>(null);
    const chartData = ref<any>(null);
    const insights = ref<any>(null);

    // Daily Cashflow Report
    const cashflowData = ref<any[]>([]);
    const cashflowSummary = ref<any>(null);

    // ✅ Profit Analysis Report
    const profitData = ref<any[]>([]);
    const profitSummary = ref<any>(null);
    const profitBreakdown = ref<any>(null);

    // ✅ Progress Dashboard Report
    const progressData = ref<any>(null);

    // ✅ Bottleneck Breaker Report
    const bottleneckData = ref<any[]>([]);
    const bottleneckAvgVolume = ref<number>(0);
    const bottleneckAvgMargin = ref<number>(0);

    // ✅ Unit Variability Report (Feed & Fodder only)
    const unitVariabilityData = ref<any[]>([]);
    const unitVariabilitySummary = ref<any>(null);

    // Filters
    const filters = ref({
        dateRange: {
            start: new Date(new Date().setDate(1)).toISOString().split('T')[0],
            end: new Date().toISOString().split('T')[0],
            preset: 'this_month',
        },
        customerId: null as number | null,
        categoryId: null as number | null,
        brandId: null as number | null,
        paymentStatus: null as string | null,
        paymentMethod: null as string | null,
        minAmount: null as number | null,
        maxAmount: null as number | null,
        page: 1,
        perPage: 20,
    });

    // Report specific filters
    const cashflowFilters = ref({
        fromDate: new Date(new Date().setDate(1)).toISOString().split('T')[0],
        toDate: new Date().toISOString().split('T')[0],
        shopType: 'auto-parts' as string,
        categoryId: null as number | null,
    });

    // ============================================================
    // ACTIONS - Daily Cashflow
    // ============================================================
    async function fetchDailyCashflow(params: {
        shop_id: number;
        from_date: string;
        to_date: string;
        shop_type: string;
        category_id?: string;
    }) {
        loading.value = true;
        try {
            const response = await reportsApi.getDailyCashflow(params);
            
            if (response && response.data) {
                const result = response.data as ApiResponse;
                
                if (result.success !== undefined && result.success === true) {
                    cashflowData.value = result.data || [];
                    cashflowSummary.value = result.summary || {
                        totalSales: 0,
                        totalExpenses: 0,
                        netCashflow: 0,
                        avgDailySales: 0,
                        bestDay: '',
                        worstDay: '',
                    };
                    return result;
                } else if (result.success !== undefined && result.success === false) {
                    showToast(result.message || 'Failed to load cashflow data', 'error');
                    return null;
                } else {
                    cashflowData.value = result as any[] || [];
                    return result;
                }
            } else {
                showToast('Failed to load cashflow data', 'error');
                return null;
            }
        } catch (error: any) {
            console.error('❌ Error fetching cashflow data:', error);
            showToast(error.response?.data?.message || 'Failed to load cashflow data', 'error');
            return null;
        } finally {
            loading.value = false;
        }
    }

    function updateCashflowFilters(newFilters: any) {
        cashflowFilters.value = { ...cashflowFilters.value, ...newFilters };
    }

    function resetCashflowFilters() {
        cashflowFilters.value = {
            fromDate: new Date(new Date().setDate(1)).toISOString().split('T')[0],
            toDate: new Date().toISOString().split('T')[0],
            shopType: 'auto-parts',
            categoryId: null,
        };
    }

    // ============================================================
    // ACTIONS - Profit Analysis
    // ============================================================
    async function fetchProfitAnalysis(params: {
        shop_id: number;
        from_date: string;
        to_date: string;
        shop_type: string;
        category_id?: string;
    }) {
        loading.value = true;
        try {
            const response = await reportsApi.getProfitAnalysis(params);
            
            if (response && response.data) {
                const result = response.data as ApiResponse;
                
                if (result.success === true) {
                    profitData.value = result.data || [];
                    profitSummary.value = result.summary || null;
                    profitBreakdown.value = result.breakdown || null;
                    return result;
                } else {
                    showToast(result.message || 'Failed to load profit analysis', 'error');
                    return null;
                }
            } else {
                showToast('Failed to load profit analysis', 'error');
                return null;
            }
        } catch (error: any) {
            console.error('❌ Error fetching profit analysis:', error);
            showToast(error.response?.data?.message || 'Failed to load profit analysis', 'error');
            return null;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // ACTIONS - Progress Dashboard
    // ============================================================
    async function fetchProgressDashboard(params: {
        shop_id: number;
        from_date: string;
        to_date: string;
        shop_type: string;
    }) {
        loading.value = true;
        try {
            const response = await reportsApi.getProgressDashboard(params);
            
            if (response && response.data) {
                const result = response.data as ApiResponse;
                
                if (result.success === true) {
                    progressData.value = result.summary || null;
                    return result;
                } else {
                    showToast(result.message || 'Failed to load progress dashboard', 'error');
                    return null;
                }
            } else {
                showToast('Failed to load progress dashboard', 'error');
                return null;
            }
        } catch (error: any) {
            console.error('❌ Error fetching progress dashboard:', error);
            showToast(error.response?.data?.message || 'Failed to load progress dashboard', 'error');
            return null;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // ACTIONS - Bottleneck Breaker
    // ============================================================
    async function fetchBottleneckBreaker(params: {
        shop_id: number;
        from_date: string;
        to_date: string;
        shop_type: string;
        category_id?: string;
    }) {
        loading.value = true;
        try {
            const response = await reportsApi.getBottleneckBreaker(params);
            
            if (response && response.data) {
                const result = response.data as ApiResponse;
                
                if (result.success === true) {
                    bottleneckData.value = result.data || [];
                    bottleneckAvgVolume.value = result.avg_volume || 0;
                    bottleneckAvgMargin.value = result.avg_margin || 0;
                    return result;
                } else {
                    showToast(result.message || 'Failed to load bottleneck breaker', 'error');
                    return null;
                }
            } else {
                showToast('Failed to load bottleneck breaker', 'error');
                return null;
            }
        } catch (error: any) {
            console.error('❌ Error fetching bottleneck breaker:', error);
            showToast(error.response?.data?.message || 'Failed to load bottleneck breaker', 'error');
            return null;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // ACTIONS - Unit Variability (Feed & Fodder only)
    // ============================================================
    async function fetchUnitVariability(params: {
        shop_id: number;
        from_date: string;
        to_date: string;
        customer_id?: string;
    }) {
        loading.value = true;
        try {
            const response = await reportsApi.getUnitVariability(params);
            
            if (response && response.data) {
                const result = response.data as ApiResponse;
                
                if (result.success === true) {
                    unitVariabilityData.value = result.data || [];
                    unitVariabilitySummary.value = result.summary || null;
                    return result;
                } else {
                    showToast(result.message || 'Failed to load unit variability', 'error');
                    return null;
                }
            } else {
                showToast('Failed to load unit variability', 'error');
                return null;
            }
        } catch (error: any) {
            console.error('❌ Error fetching unit variability:', error);
            showToast(error.response?.data?.message || 'Failed to load unit variability', 'error');
            return null;
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // ACTIONS - Sales Report
    // ============================================================
    async function fetchSalesReport() {
        loading.value = true;
        try {
            const params: any = {
                start_date: filters.value.dateRange.start,
                end_date: filters.value.dateRange.end,
                page: filters.value.page,
                per_page: filters.value.perPage,
            };

            if (filters.value.customerId) params.customer_id = filters.value.customerId;
            if (filters.value.categoryId) params.category_id = filters.value.categoryId;
            if (filters.value.brandId) params.brand_id = filters.value.brandId;
            if (filters.value.paymentStatus) params.payment_status = filters.value.paymentStatus;
            if (filters.value.paymentMethod) params.payment_method = filters.value.paymentMethod;
            if (filters.value.minAmount) params.min_amount = filters.value.minAmount;
            if (filters.value.maxAmount) params.max_amount = filters.value.maxAmount;

            const response = await reportsApi.getSalesReport(params);
            
            if (response && response.data) {
                const result = response.data as ApiResponse;
                
                if (result.success !== undefined) {
                    if (result.success === true) {
                        salesData.value = result.data || [];
                        summary.value = result.summary || null;
                        pagination.value = result.pagination || null;
                        chartData.value = result.charts || null;
                        insights.value = result.insights || null;
                    } else {
                        showToast(result.message || 'Failed to load sales report', 'error');
                    }
                } else {
                    salesData.value = result as any[] || [];
                }
            } else {
                showToast('Failed to load sales report', 'error');
            }
        } catch (error: any) {
            console.error('❌ Error loading sales report:', error);
            showToast(error.response?.data?.message || 'Failed to load sales report', 'error');
        } finally {
            loading.value = false;
        }
    }

    // ============================================================
    // FILTERS - Sales Report
    // ============================================================
    function updateFilters(newFilters: any) {
        filters.value = { ...filters.value, ...newFilters };
    }

    function resetFilters() {
        filters.value = {
            dateRange: {
                start: new Date(new Date().setDate(1)).toISOString().split('T')[0],
                end: new Date().toISOString().split('T')[0],
                preset: 'this_month',
            },
            customerId: null,
            categoryId: null,
            brandId: null,
            paymentStatus: null,
            paymentMethod: null,
            minAmount: null,
            maxAmount: null,
            page: 1,
            perPage: 20,
        };
    }

    function goToPage(page: number) {
        filters.value.page = page;
    }

    function setPerPage(perPage: number) {
        filters.value.perPage = perPage;
        filters.value.page = 1;
    }

    // ============================================================
    // EXPORT
    // ============================================================
    async function exportSalesReport(format: 'csv' | 'pdf' | 'excel') {
        try {
            const params: any = {
                start_date: filters.value.dateRange.start,
                end_date: filters.value.dateRange.end,
            };

            if (filters.value.customerId) params.customer_id = filters.value.customerId;
            if (filters.value.categoryId) params.category_id = filters.value.categoryId;
            if (filters.value.brandId) params.brand_id = filters.value.brandId;

            const response = await reportsApi.exportSalesReport(params, format);
            
            const url = window.URL.createObjectURL(new Blob([response.data]));
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', `sales_report.${format === 'excel' ? 'xlsx' : format}`);
            document.body.appendChild(link);
            link.click();
            link.remove();
            
            showToast(`Report exported as ${format.toUpperCase()}`, 'success');
        } catch (error: any) {
            console.error('❌ Error exporting report:', error);
            showToast(error.response?.data?.message || 'Failed to export report', 'error');
        }
    }

    return {
        // State - Sales Report
        loading,
        salesData,
        summary,
        pagination,
        chartData,
        insights,
        filters,

        // State - Cashflow Report
        cashflowData,
        cashflowSummary,
        cashflowFilters,

        // ✅ State - Profit Analysis
        profitData,
        profitSummary,
        profitBreakdown,

        // ✅ State - Progress Dashboard
        progressData,

        // ✅ State - Bottleneck Breaker
        bottleneckData,
        bottleneckAvgVolume,
        bottleneckAvgMargin,

        // ✅ State - Unit Variability
        unitVariabilityData,
        unitVariabilitySummary,

        // Actions - Sales Report
        fetchSalesReport,
        updateFilters,
        resetFilters,
        goToPage,
        setPerPage,
        exportSalesReport,

        // Actions - Cashflow Report
        fetchDailyCashflow,
        updateCashflowFilters,
        resetCashflowFilters,

        // ✅ Actions - New Reports
        fetchProfitAnalysis,
        fetchProgressDashboard,
        fetchBottleneckBreaker,
        fetchUnitVariability,
    };
});