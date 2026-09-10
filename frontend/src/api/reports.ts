// frontend/src/api/reports.ts

import api from './index';
import { SalesReportFilters, SalesReportData } from '@/types/report';

export const reportsApi = {
  // ============================================================
  // SALES REPORT (Existing)
  // ============================================================
  getSalesReport: (params: Partial<SalesReportFilters>): Promise<{ data: SalesReportData }> => {
    return api.get('/reports/sales', { params });
  },

  exportSalesReport: (params: Partial<SalesReportFilters>, format: 'csv' | 'pdf' | 'excel') => {
    return api.get('/reports/sales/export', {
      params: { ...params, format },
      responseType: 'blob',
    });
  },

  // ============================================================
  // DAILY CASHFLOW REPORT
  // ============================================================
  getDailyCashflow: (params: {
    shop_id: number;
    from_date: string;
    to_date: string;
    shop_type: string;
    category_id?: string;
  }) => {
    return api.get('/reports/daily-cashflow', { params });
  },

  // ============================================================
  // PROFIT ANALYSIS REPORT
  // ============================================================
  getProfitAnalysis: (params: {
    shop_id: number;
    from_date: string;
    to_date: string;
    shop_type: string;
    category_id?: string;
  }) => {
    return api.get('/reports/profit-analysis', { params });
  },

  // ============================================================
  // PROGRESS DASHBOARD REPORT
  // ============================================================
  getProgressDashboard: (params: {
    shop_id: number;
    from_date: string;
    to_date: string;
    shop_type: string;
  }) => {
    return api.get('/reports/progress-dashboard', { params });
  },

  // ============================================================
  // BOTTLENECK BREAKER REPORT
  // ============================================================
  getBottleneckBreaker: (params: {
    shop_id: number;
    from_date: string;
    to_date: string;
    shop_type: string;
    category_id?: string;
  }) => {
    return api.get('/reports/bottleneck-breaker', { params });
  },

  // ============================================================
  // UNIT VARIABILITY REPORT (Feed & Fodder only)
  // ============================================================
  getUnitVariability: (params: {
    shop_id: number;
    from_date: string;
    to_date: string;
    customer_id?: string;
  }) => {
    return api.get('/reports/unit-variability', { params });
  },
};