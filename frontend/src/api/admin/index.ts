import api from '@/api/index';

export const adminApi = {
    // ============================================================
    // DASHBOARD
    // ============================================================
    getDashboard() {
        return api.get('/admin/dashboard');
    },

    // ============================================================
    // USERS
    // ============================================================
    getUsers(params?: any) {
        return api.get('/admin/users', { params });
    },
    getUser(id: number) {
        return api.get(`/admin/users/${id}`);
    },
    createUser(data: any) {
        return api.post('/admin/users', data);
    },
    updateUser(id: number, data: any) {
        return api.put(`/admin/users/${id}`, data);
    },
    deleteUser(id: number) {
        return api.delete(`/admin/users/${id}`);
    },

    // ============================================================
    // SHOPS
    // ============================================================
    getShops(params?: any) {
        return api.get('/admin/shops', { params });
    },
    getShop(id: number) {
        return api.get(`/admin/shops/${id}`);
    },
    createShop(data: any) {
        return api.post('/admin/shops', data);
    },
    updateShop(id: number, data: any) {
        return api.put(`/admin/shops/${id}`, data);
    },
    deleteShop(id: number) {
        return api.delete(`/admin/shops/${id}`);
    },
    toggleShopStatus(id: number) {
        return api.post(`/admin/shops/${id}/toggle-status`);
    },

    // ============================================================
    // SHOP TYPES
    // ============================================================
    getShopTypes(params?: any) {
        return api.get('/admin/shop-types', { params });
    },
    getShopType(id: number) {
        return api.get(`/admin/shop-types/${id}`);
    },
    createShopType(data: any) {
        return api.post('/admin/shop-types', data);
    },
    updateShopType(id: number, data: any) {
        return api.put(`/admin/shop-types/${id}`, data);
    },
    deleteShopType(id: number) {
        return api.delete(`/admin/shop-types/${id}`);
    },

    // ============================================================
    // FEATURES
    // ============================================================
    getFeatures(params?: any) {
        return api.get('/admin/features', { params });
    },
    getFeature(id: number) {
        return api.get(`/admin/features/${id}`);
    },
    createFeature(data: any) {
        return api.post('/admin/features', data);
    },
    updateFeature(id: number, data: any) {
        return api.put(`/admin/features/${id}`, data);
    },
    deleteFeature(id: number) {
        return api.delete(`/admin/features/${id}`);
    },
};