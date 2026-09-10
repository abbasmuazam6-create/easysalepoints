import api from './index';

export interface Customer {
  id: number;
  shop_id: number;
  name: string;
  phone: string;
  email: string;
  address: string;
  city: string;
  state: string;
  postal_code: string;
  country: string;
  tax_number: string;
  credit_limit: number;
  current_balance: number;
  balance: number;
  notes: string;
  is_active: boolean;
  customer_type: string;
  opening_balance: number;
  total_purchases: number;
  deleted_at: string | null;
  created_at: string;
  updated_at: string;
}

export interface CustomerFilters {
  search?: string;
  active_only?: boolean;
  customer_type?: string;
  per_page?: number;
  page?: number;
}

export const customerApi = {
  // ============================================================
  // CUSTOMERS CRUD
  // ============================================================
  getCustomers: (params?: CustomerFilters) => api.get('/customers', { params }),
  
  getCustomer: (id: number) => api.get(`/customers/${id}`),
  
  createCustomer: (data: Partial<Customer>) => api.post('/customers', data),
  
  updateCustomer: (id: number, data: Partial<Customer>) => api.put(`/customers/${id}`, data),
  
  deleteCustomer: (id: number) => api.delete(`/customers/${id}`),

  // ============================================================
  // SOFT DELETE - RESTORE
  // ============================================================
  restoreCustomer: (id: number) => api.post(`/customers/${id}/restore`),

  // ============================================================
  // GET WITH TRASHED (for showing deleted)
  // ============================================================
  getAllWithTrashed: (params?: any) => api.get('/customers/all/with-trashed', { params }),

  // ============================================================
  // LEDGER
  // ============================================================
  getCustomerLedger: (id: number, params?: { from?: string; to?: string }) => 
    api.get(`/customers/${id}/ledger`, { params }),

  // ✅ Export ledger - returns HTML
  exportCustomerLedger: (id: number) => 
    api.get(`/customers/${id}/ledger/export`, {
      headers: {
        'Accept': 'text/html',
      },
    }),

  // ============================================================
  // EXPORT
  // ============================================================
  exportCustomers: (params?: any) => 
    api.get('/customers/export', { params, responseType: 'blob' }),
};