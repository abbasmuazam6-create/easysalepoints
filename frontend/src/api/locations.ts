import api from './index';

export interface Location {
  id: number;
  shop_id: number;
  name: string;
  type: 'garage' | 'warehouse' | 'showroom' | 'storage';
  description: string;
  address: string;
  is_active: boolean;
  location_type?: { id: number; name: string; slug: string; icon: string };
  total_stock?: number;
  created_at: string;
  updated_at: string;
}

export const locationApi = {
  getLocations(params?: { type?: string; active_only?: boolean }) {
    return api.get<{ success: boolean; data: Location[] }>('/locations', { params });
  },

  getLocation(id: number) {
    return api.get<{ success: boolean; data: Location }>(`/locations/${id}`);
  },

  createLocation(data: Partial<Location>) {
    return api.post<{ success: boolean; message: string; data: Location }>('/locations', data);
  },

  updateLocation(id: number, data: Partial<Location>) {
    return api.put<{ success: boolean; message: string; data: Location }>(`/locations/${id}`, data);
  },

  deleteLocation(id: number) {
    return api.delete<{ success: boolean; message: string }>(`/locations/${id}`);
  },

  getLocationTypes() {
    return api.get<{ success: boolean; data: any[] }>('/locations/types');
  },

  getStockSummary() {
    return api.get<{ success: boolean; data: any[] }>('/locations/stock-summary');
  },
};