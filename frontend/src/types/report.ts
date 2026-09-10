// frontend/src/types/report.ts

export interface DateRange {
  start: string;
  end: string;
  preset: 'today' | 'yesterday' | 'this_week' | 'this_month' | 'last_month' | 'this_quarter' | 'this_year' | 'custom';
}

export interface SalesReportFilters {
  dateRange: DateRange;
  customerId: number | null;
  categoryId: number | null;
  brandId: number | null;
  paymentStatus: 'paid' | 'partial' | 'unpaid' | null;
  paymentMethod: string | null;
  minAmount: number | null;
  maxAmount: number | null;
  shopType: 'auto-parts' | 'feed-fodder' | null;
  page: number;
  perPage: number;
  sortBy: string;
  sortOrder: 'asc' | 'desc';
}

export interface SalesReportSummary {
  totalSales: number;
  totalCount: number;
  averageSale: number;
  minSale: number;
  maxSale: number;
  totalItems: number;
  totalDiscount: number;
  totalTax: number;
  paidAmount: number;
  unpaidAmount: number;
  partialAmount: number;
}

export interface SalesReportData {
  summary: SalesReportSummary;
  data: SaleItem[];
  pagination: {
    currentPage: number;
    lastPage: number;
    perPage: number;
    total: number;
  };
  chartData: {
    dailyTrend: { date: string; total: number; count: number }[];
    categoryDistribution: { label: string; value: number; percentage: number }[];
    paymentMethods: { label: string; value: number; percentage: number }[];
    topProducts: { id: number; name: string; total: number; quantity: number }[];
    weeklyTrend: { week: string; total: number }[];
  };
  insights: {
    bestSellingProduct: { id: number; name: string; total: number };
    topCustomer: { id: number; name: string; total: number };
    busiestDay: { day: string; total: number };
    trend: 'up' | 'down' | 'stable';
    percentageChange: number;
  };
}

export interface SaleItem {
  id: number;
  invoice_number: string;
  sale_date: string;
  customer: {
    id: number;
    name: string;
  } | null;
  subtotal: number;
  discount: number;
  grand_total: number;
  amount_paid: number;
  balance: number;
  payment_method: string;
  status: 'paid' | 'partial' | 'unpaid';
  items_count: number;
}