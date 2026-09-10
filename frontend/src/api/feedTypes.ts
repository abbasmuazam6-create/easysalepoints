import api from './index';

export interface FeedType {
  id: number;
  shop_id: number;
  name: string;
  description: string;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export const feedTypeApi = {
  getFeedTypes(params?: { active_only?: boolean; search?: string }) {
    return api.get<{ success: boolean; data: FeedType[] }>('/feed-types', { params });
  },

  getFeedType(id: number) {
    return api.get<{ success: boolean; data: FeedType }>(`/feed-types/${id}`);
  },

  createFeedType(data: Partial<FeedType>) {
    return api.post<{ success: boolean; message: string; data: FeedType }>('/feed-types', data);
  },

  updateFeedType(id: number, data: Partial<FeedType>) {
    return api.put<{ success: boolean; message: string; data: FeedType }>(`/feed-types/${id}`, data);
  },

  deleteFeedType(id: number) {
    return api.delete<{ success: boolean; message: string }>(`/feed-types/${id}`);
  },
};