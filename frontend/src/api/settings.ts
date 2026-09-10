import api from './index';

export interface ShopSetting {
  key: string;
  value: any;
  type: 'string' | 'integer' | 'boolean' | 'json';
}

export const settingsApi = {
  // Get all settings
  getSettings(params?: { group?: string }) {
    return api.get<{ success: boolean; data: Record<string, any> }>('/shop-settings', { params });
  },

  // Get a specific setting
  getSetting(key: string) {
    return api.get<{ success: boolean; data: { key: string; value: any; type: string } }>(`/shop-settings/${key}`);
  },

  // Update a setting
  updateSetting(key: string, value: any, type?: string) {
    return api.put<{ success: boolean; message: string; data: { key: string; value: any; type: string } }>(
      `/shop-settings/${key}`,
      { value, type }
    );
  },

  // Update multiple settings
  bulkUpdateSettings(settings: { key: string; value: any; type?: string }[]) {
    return api.post<{ success: boolean; message: string; data: any[] }>('/shop-settings/bulk', { settings });
  },

  // Delete a setting
  deleteSetting(key: string) {
    return api.delete<{ success: boolean; message: string }>(`/shop-settings/${key}`);
  },
};