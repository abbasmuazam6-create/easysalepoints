import api from './index';

export const purchaseApi = {
  // ============================================================
  // PURCHASES
  // ============================================================
  getPurchases: (params?: any) => api.get('/purchases', { params }),
  createPurchase: (data: any) => api.post('/purchases', data),
  updatePurchase: (id: number, data: any) => api.put(`/purchases/${id}`, data),
  deletePurchase: (id: number) => api.delete(`/purchases/${id}`),
  restorePurchase: (id: number) => api.post(`/purchases/${id}/restore`),
  forceDeletePurchase: (id: number) => api.delete(`/purchases/${id}/force`),
  getPurchase: (id: number) => api.get(`/purchases/${id}`),
  getWithTrashed: (params?: any) => api.get('/purchases/with-trashed', { params }),
  
  // ============================================================
  // PAYMENTS & LEDGER
  // ============================================================
  payPurchases: (data: { billIds: number[]; paymentMethod: string; notes: string; payment_date?: string | null }) => 
    api.post('/purchases/pay', data),

  partialPayPurchases: (data: { billPayments: { billId: number; amount: number }[]; paymentMethod: string; notes: string; payment_date?: string | null }) => 
    api.post('/purchases/partial-pay', data),

  getSupplierLedger: (supplierId: number, params?: { start_date?: string; end_date?: string }) =>
    api.get(`/suppliers/${supplierId}/ledger`, { params }),
  
  // ============================================================
  // BULK DELETE
  // ============================================================
  bulkDeletePurchases: (ids: number[]) => {
    return api.delete('/purchases/bulk', { 
      data: { ids: ids } 
    });
  },
};