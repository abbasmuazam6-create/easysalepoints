import api from './index';

export interface Feature {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  icon: string | null;
  config: Record<string, any> | null;
  is_active: boolean;
  created_at: string;
  updated_at: string;
  pivot?: {
    is_enabled: boolean;
    config: Record<string, any> | null;
  };
}

export const featureApi = {
  // Get all features
  getFeatures(params?: { active_only?: boolean; search?: string }) {
    return api.get<{ success: boolean; data: Feature[] }>('/features', { params });
  },

  // Get features for current shop
  getShopFeatures() {
    return api.get<{ success: boolean; data: Feature[] }>('/features/shop');
  },

  // Get a single feature
  getFeature(id: number) {
    return api.get<{ success: boolean; data: Feature }>(`/features/${id}`);
  },

  // Create a feature (Super Admin only)
  createFeature(data: Partial<Feature>) {
    return api.post<{ success: boolean; message: string; data: Feature }>('/features', data);
  },

  // Update a feature (Super Admin only)
  updateFeature(id: number, data: Partial<Feature>) {
    return api.put<{ success: boolean; message: string; data: Feature }>(`/features/${id}`, data);
  },

  // Delete a feature (Super Admin only)
  deleteFeature(id: number) {
    return api.delete<{ success: boolean; message: string }>(`/features/${id}`);
  },

  // Assign features to a shop (Super Admin only)
  assignFeaturesToShop(shopId: number, features: { id: number; enabled?: boolean; config?: any }[]) {
    return api.post<{ success: boolean; message: string; data: any }>('/features/assign', {
      shop_id: shopId,
      features,
    });
  },
};