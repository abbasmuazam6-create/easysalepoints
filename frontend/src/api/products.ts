import api from './index';

export interface Product {
  id: number;
  shop_id: number;
  name: string;
  sku: string;
  barcode: string;
  description: string;
  purchase_price: number;
  selling_price: number;
  wholesale_price: number;
  stock_quantity: number;
  minimum_stock: number;
  unit: string;
  vehicle: string;
  shop_type: string;
  brand_id: number;
  category_id: number;
  supplier_id: number;
  location_id: number;
  is_active: boolean;
  brand?: { id: number; name: string };
  category?: { id: number; name: string };
  location?: { id: number; name: string };
  stock_by_location?: Array<{
    location_id: number;
    location_name: string;
    quantity: number;
  }>;
  total_stock?: number;
  created_at: string;
  updated_at: string;
}

export interface ProductFilters {
  search?: string;
  brand_id?: number;
  location_id?: number;
  shop_type?: string;
  status?: 'in-stock' | 'low-stock' | 'out-of-stock';
  min_price?: number;
  max_price?: number;
  per_page?: number;
}

export const productApi = {
  // ============================================================
  // PRODUCT CRUD
  // ============================================================
  getProducts(params?: ProductFilters) {
    return api.get('/products', { params });
  },

  getProduct(id: number) {
    return api.get(`/products/${id}`);
  },

  createProduct(data: Partial<Product>) {
    return api.post('/products', data);
  },

  updateProduct(id: number, data: Partial<Product>) {
    return api.put(`/products/${id}`, data);
  },

  deleteProduct(id: number) {
    return api.delete(`/products/${id}`);
  },

  // ============================================================
  // STOCK MANAGEMENT
  // ============================================================
  updateStock(id: number, data: { quantity: number; location_id: number; type: string; notes?: string }) {
    return api.post(`/products/${id}/stock`, data);
  },

  transferStock(id: number, data: { from_location_id: number; to_location_id: number; quantity: number }) {
    return api.post(`/products/${id}/transfer`, data);
  },

  // ============================================================
  // DAMAGED ITEMS
  // ============================================================
  markDamaged(id: number, data: { quantity: number; reason: string; supplier_id?: number | null }) {
    return api.post(`/products/${id}/damaged`, data);
  },

  // ============================================================
  // SOFT DELETE
  // ============================================================
  restoreProduct(id: number) {
    return api.post(`/products/${id}/restore`);
  },

  forceDeleteProduct(id: number) {
    return api.delete(`/products/${id}/force-delete`);
  },

  getAllWithTrashed(params?: any) {
    return api.get('/products/all/with-trashed', { params });
  },

  // ============================================================
  // SEARCH & HISTORY
  // ============================================================
  getHistory(id: number, params?: { per_page?: number }) {
    return api.get(`/products/${id}/history`, { params });
  },

  getByBarcode(barcode: string) {
    return api.get(`/products/barcode/${barcode}`);
  },

  getBySku(sku: string) {
    return api.get(`/products/sku/${sku}`);
  },

  // ============================================================
  // IMPORT / EXPORT
  // ============================================================
importProducts: (data: any[]) => api.post('/products/import', { data }),
  exportProducts(params?: any) {
    return api.get('/products/export', { params, responseType: 'blob' });
  },
};