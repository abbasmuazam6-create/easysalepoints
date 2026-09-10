import api from './index';

export interface Unit {
  id: number;
  name: string;
  symbol: string;
  is_active: boolean;
  shop_id: number;
}

export const unitApi = {
  getUnits(params?: { active_only?: boolean }) {
    return api.get<{ success: boolean; data: Unit[] }>('/units', { params });
  },
  createUnit(data: Partial<Unit>) {
    return api.post<{ success: boolean; data: Unit }>('/units', data);
  },
  updateUnit(id: number, data: Partial<Unit>) {
    return api.put<{ success: boolean; data: Unit }>(`/units/${id}`, data);
  },
  deleteUnit(id: number) {
    return api.delete<{ success: boolean; message: string }>(`/units/${id}`);
  },
};