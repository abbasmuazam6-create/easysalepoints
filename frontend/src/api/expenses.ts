import api from './index';

export interface Expense {
  id: number;
  shop_id: number;
  user_id: number;
  name: string;
  category: string;
  expense_category_id: number | null;
  description: string;
  amount: number;
  expense_date: string;
  payment_method: string;
  receipt: string | null;
  status: string;
  deleted_at: string | null;
  created_at: string;
  updated_at: string;
  user?: {
    id: number;
    name: string;
  };
}

export interface ExpenseFilters {
  search?: string;
  category?: string;
  status?: string;
  date_range?: string;
  from_date?: string;
  to_date?: string;
  per_page?: number;
  page?: number;
}

export const expenseApi = {
  getExpenses: (params?: ExpenseFilters) => api.get('/expenses', { params }),
  getExpense: (id: number) => api.get(`/expenses/${id}`),
  createExpense: (data: Partial<Expense>) => api.post('/expenses', data),
  updateExpense: (id: number, data: Partial<Expense>) => api.put(`/expenses/${id}`, data),
  deleteExpense: (id: number) => api.delete(`/expenses/${id}`),
  restoreExpense: (id: number) => api.post(`/expenses/${id}/restore`),
  bulkDeleteExpenses: (ids: number[]) => api.delete('/expenses/bulk', { data: { ids } }),
};