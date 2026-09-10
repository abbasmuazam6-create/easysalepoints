import api from './index';

export interface StockMovement {
  id: number;
  shop_id: number;
  product_id: number;
  location_id: number;
  quantity: number;
  type: 'purchase' | 'sale' | 'return' | 'transfer' | 'adjustment' | 'damage';
  before_quantity: number;
  after_quantity: number;
  notes: string;
  created_by: number;
  created_at: string;
  updated_at: string;
  product?: { name: string; sku: string };
  location?: { name: string };
}

export const stockMovementApi = {
  getMovements(params?: { product_id?: number; location_id?: number; type?: string; from_date?: string; to_date?: string; per_page?: number }) {
    return api.get<{ success: boolean; data: any; summary: any }>('/stock-movements', { params });
  },

  getProductSummary(productId: number) {
    return api.get<{ success: boolean; data: any }>(`/stock-movements/product/${productId}/summary`);
  },

  transferStock(data: { product_id: number; from_location_id: number; to_location_id: number; quantity: number; notes?: string }) {
    return api.post<{ success: boolean; message: string; data: any }>('/stock-movements/transfer', data);
  },
};