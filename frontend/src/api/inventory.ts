import api from './index';

export interface StockItem {
  id: number;
  name: string;
  group: string | null;
  unit: string;
  stock: number;
  min_stock: number;
  is_low: boolean;
  avg_cost: number;
  stock_value: number;
  is_active: boolean;
  description?: string | null;
}

export interface InventoryMeta {
  groups: string[];
  units: string[];
  wastage_reasons: string[];
  has_starter_items: boolean;
  is_empty: boolean;
}

export interface RecipeLine {
  product_id: number;
  quantity: number;
  name?: string;
  unit?: string;
  purchase_price?: number | string;
  notes?: string | null;
}

export const inventoryApi = {
  meta: () => api.get('/inventory/meta'),
  items: (params?: Record<string, any>) => api.get('/inventory/items', { params }),
  createItem: (data: Record<string, any>) => api.post('/inventory/items', data),
  updateItem: (id: number, data: Record<string, any>) => api.put(`/inventory/items/${id}`, data),
  deleteItem: (id: number) => api.delete(`/inventory/items/${id}`),
  starter: () => api.post('/inventory/items/starter'),
  adjust: (id: number, data: { type: string; quantity: number; unit_cost?: number | null; reason?: string | null; notes?: string | null; date?: string }) =>
    api.post(`/inventory/items/${id}/adjust`, data),
  movements: (params?: Record<string, any>) => api.get('/inventory/movements', { params }),
  stockIns: (params?: Record<string, any>) => api.get('/inventory/stock-ins', { params }),
  createStockIn: (data: Record<string, any>) => api.post('/inventory/stock-ins', data),
  deleteStockIn: (id: number) => api.delete(`/inventory/stock-ins/${id}`),
  recipe: (owner_type: string, owner_id: number) => api.get('/inventory/recipes', { params: { owner_type, owner_id } }),
  saveRecipe: (owner_type: string, owner_id: number, lines: RecipeLine[]) =>
    api.put('/inventory/recipes', { owner_type, owner_id, lines: lines.map((l) => ({ product_id: l.product_id, quantity: l.quantity, notes: l.notes || null })) }),
  // Supplier bill payments through the existing Purchases endpoints (same ledger as before)
  payBill: (billId: number, amount: number, balance: number, paymentMethod: string, date?: string) =>
    Math.abs(amount - balance) < 0.01
      ? api.post('/purchases/pay', { billIds: [billId], paymentMethod, date })
      : api.post('/purchases/partial-pay', { billPayments: [{ billId, amount }], paymentMethod, date }),
  revertBillPayments: (billId: number) => api.post(`/purchases/${billId}/revert`),
  // existing general suppliers module
  suppliers: (search = '') => api.get('/suppliers', { params: { search, per_page: 100 } }),
};

export const MOVEMENT_LABELS: Record<string, string> = {
  opening: 'Opening stock',
  stock_in: 'Stock-in (bill)',
  stock_in_reversal: 'Bill deleted',
  usage: 'Used',
  wastage: 'Wastage',
  adjustment: 'Correction',
  recipe: 'Sold (recipe)',
  recipe_reversal: 'Bill cancelled',
};

export const qtyFmt = (v: number | string) => {
  const n = Number(v || 0);
  return Number.isInteger(n) ? String(n) : n.toFixed(3).replace(/0+$/, '').replace(/\.$/, '');
};
