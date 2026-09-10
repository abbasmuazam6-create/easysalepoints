import api from './index';

export interface Supplier {
  id: number;
  shop_id: number;
  name: string;
  company_name: string;
  contact_person: string;
  phone: string;
  email: string;
  address: string;
  tax_number: string;
  opening_balance: number;
  balance: number;
  is_active: boolean;
  deleted_at: string | null;
  created_at: string;
  updated_at: string;
}

export interface SupplierFilters {
  search?: string;
  active_only?: boolean;
  per_page?: number;
  page?: number;
}

export const supplierApi = {
  // CRUD
  getSuppliers: (params?: SupplierFilters) => api.get('/suppliers', { params }),
  getSupplier: (id: number) => api.get(`/suppliers/${id}`),
  createSupplier: (data: Partial<Supplier>) => api.post('/suppliers', data),
  updateSupplier: (id: number, data: Partial<Supplier>) => api.put(`/suppliers/${id}`, data),
  deleteSupplier: (id: number) => api.delete(`/suppliers/${id}`),
  
  // Soft Delete - Restore
  restoreSupplier: (id: number) => api.post(`/suppliers/${id}/restore`),
  
  // Get with trashed
  getAllWithTrashed: (params?: any) => api.get('/suppliers/with-trashed', { params }),
};