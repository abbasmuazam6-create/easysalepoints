import api from './index';

export interface Brand {
  id: number;
  name: string;
  slug: string;
  description: string;
  is_active: boolean;
  shop_id: number;
}

export const brandApi = {
  getBrands(params?: { active_only?: boolean }) {
    return api.get<{ success: boolean; data: Brand[] }>('/brands', { params });
  },
  createBrand(data: Partial<Brand>) {
    return api.post<{ success: boolean; data: Brand }>('/brands', data);
  },
  updateBrand(id: number, data: Partial<Brand>) {
    return api.put<{ success: boolean; data: Brand }>(`/brands/${id}`, data);
  },
  deleteBrand(id: number) {
    return api.delete<{ success: boolean; message: string }>(`/brands/${id}`);
  },
};