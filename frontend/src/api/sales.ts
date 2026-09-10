import api from './index';

export const saleApi = {
    // ============================================================
    // SALES
    // ============================================================
    getSales: (params?: any) => api.get('/sales', { params }),
    createSale: (data: any) => api.post('/sales', data),
    getSale: (id: number) => api.get(`/sales/${id}`),
    deleteSale: (id: number) => api.delete(`/sales/${id}`),
    getCustomerBalance: (customerId: number) => api.get(`/sales/customer/${customerId}/balance`),
// ============================================================
    // HOLD SALE
    // ============================================================
    holdSale: (data: any) => api.post('/sales/hold', data),
    getHeldSales: () => api.get('/sales/held'),
    deleteHeldSale: (id: number) => api.delete(`/sales/held/${id}`),
};