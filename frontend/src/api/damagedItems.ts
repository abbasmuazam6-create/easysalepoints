import api from './index';

export interface DamagedItem {
  id: number;
  shop_id: number;
  product_id: number;
  location_id: number;
  supplier_id: number;
  quantity: number;
  reason: string;
  date: string;
  status: 'pending' | 'claimed' | 'refunded';
  claim_reference: string;
  claim_notes: string;
  claimed_at: string;
  refund_reference: string;
  refund_amount: number;
  refund_notes: string;
  refunded_at: string;
  notes: string;
  created_by: number;
  created_at: string;
  updated_at: string;
  product?: { name: string; sku: string };
  location?: { name: string };
  supplier?: { name: string };
}

export const damagedItemApi = {
  getItems(params?: { status?: string; product_id?: number; location_id?: number; from_date?: string; to_date?: string; per_page?: number }) {
    return api.get<{ success: boolean; data: any; summary: any }>('/damaged-items', { params });
  },

  createItems(data: { items: any[]; date?: string; notes?: string }) {
    return api.post<{ success: boolean; message: string; data: any; errors: string[] }>('/damaged-items', data);
  },

  claimItem(id: number, data: { claim_reference: string; notes?: string }) {
    return api.post<{ success: boolean; message: string; data: DamagedItem }>(`/damaged-items/${id}/claim`, data);
  },

  refundItem(id: number, data: { refund_amount: number; refund_reference: string; notes?: string }) {
    return api.post<{ success: boolean; message: string; data: DamagedItem }>(`/damaged-items/${id}/refund`, data);
  },

  deleteItem(id: number) {
    return api.delete<{ success: boolean; message: string }>(`/damaged-items/${id}`);
  },
};