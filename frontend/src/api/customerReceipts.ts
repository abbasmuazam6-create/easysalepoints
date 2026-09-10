import api from './index';

export const customerReceiptApi = {
  getReceipts: (params?: any) => {
    console.log('🔍 API getReceipts called with params:', params);
    return api.get('/customer-receipts', { params });
  },

  getWithTrashed: (params?: any) => api.get('/customer-receipts/with-trashed', { params }),
  getReceipt: (id: number) => api.get(`/customer-receipts/${id}`),
  // NEW: update an existing receipt (sale). Maps to
  // CustomerReceiptController::update() — PUT /customer-receipts/{id}.
  updateReceipt: (id: number, data: any) => api.put(`/customer-receipts/${id}`, data),
  payReceipts: (data: any) => api.post('/customer-receipts/pay', data),
  partialPayReceipts: (data: any) => api.post('/customer-receipts/partial-pay', data),
  deleteReceipt: (id: number) => api.delete(`/customer-receipts/${id}`),
  restoreReceipt: (id: number) => api.post(`/customer-receipts/${id}/restore`),
  bulkDeleteReceipts: (ids: number[]) => api.delete('/customer-receipts/bulk', { data: { ids } }),
};