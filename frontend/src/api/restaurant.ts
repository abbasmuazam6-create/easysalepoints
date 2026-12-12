import api from './index';

// ============================================================
// TYPES
// ============================================================
export interface RestaurantOption {
  key: string;
  label: string;
  active: boolean;
  requires_reference?: boolean;
}

/** Extra kitchen station with its own KOT and token series (e.g. Fish counter, token F-001). */
export interface KitchenStation {
  key: string;
  name: string;
  token_prefix: string;
  category_ids: number[];
  item_ids: number[];
  active: boolean;
}

export interface RestaurantSettings {
  token_prefix: string;
  token_digits: number;
  currency: string;
  tax_percent: number;
  tax_label: string;
  service_charge_percent: number;
  delivery_fee: number;
  max_discount_percent: number;
  order_types: RestaurantOption[];
  tables: string[];
  payment_methods: RestaurantOption[];
  receipt_copies: number;
  kot_copies: number;
  cashier_can_change_copies: boolean;
  auto_print_kot: boolean;
  auto_print_receipt: boolean;
  paper_width_mm: number;
  receipt_language: 'en' | 'ur' | 'both';
  receipt_style?: 'bold' | 'light';
  receipt_fit?: 'exact' | 'printer';
  receipt_print_width_mm?: number; // 0 = automatic
  receipt_offset_mm?: number; // move left (-) / right (+) on the paper
  receipt_header: string;
  receipt_footer: string;
  show_logo_on_receipt: boolean;
  show_duplicate_on_reprint?: boolean;
  kitchen_flow?: boolean;
  main_kitchen_name?: string;
  kitchen_stations?: KitchenStation[];
  payment_qr_text: string;
  allow_credit: boolean;
  deduct_stock_on_sale: boolean;
}

export interface RestaurantShopInfo {
  id: number;
  name: string;
  phone?: string | null;
  address?: string | null;
  logo?: string | null;
  logo_url?: string | null;
}

export interface MenuCategory {
  id: number;
  name: string;
  name_ur?: string | null;
  color?: string | null;
  sort_order: number;
  is_active?: boolean;
  items_count?: number;
}

export interface MenuItem {
  id: number;
  category_id: number | null;
  name: string;
  name_ur?: string | null;
  description?: string | null;
  price: number | string;
  cost_price?: number | string | null;
  unit: string;
  allow_decimal_qty: boolean;
  image?: string | null;
  image_url?: string | null;
  kitchen_station?: string | null;
  is_available: boolean;
  sort_order: number;
  category?: { id: number; name: string } | null;
}

export interface OrderItem {
  id?: number;
  menu_item_id: number | null;
  name: string;
  name_ur?: string | null;
  unit?: string | null;
  unit_price: number | string;
  quantity: number | string;
  done_quantity?: number | string;
  line_total: number | string;
  amount_entered?: number | string | null; // set when sold by amount (e.g. Rs 200 worth)
  station?: string | null; // kitchen station key; null = main kitchen
  notes?: string | null;
}

export interface RestaurantOrder {
  id: number;
  order_no: string;
  business_date: string;
  token_no: number;
  token_label: string;
  order_type: 'dine_in' | 'takeaway' | 'delivery';
  table_label?: string | null;
  customer_name?: string | null;
  customer_phone?: string | null;
  customer_address?: string | null;
  rider_id?: number | null;
  rider_name?: string | null;
  payments?: OrderPaymentLine[];
  station_tokens?: Record<string, string> | null;
  deleted_at?: string | null;
  delete_reason?: string | null;
  deleted_by_name?: string | null;
  status: 'open' | 'paid' | 'cancelled';
  kitchen_status: 'pending' | 'ready' | 'served';
  kitchen_round?: number;
  subtotal: number | string;
  discount_amount: number | string;
  service_charge_percent: number | string;
  service_charge_amount: number | string;
  tax_percent: number | string;
  tax_amount: number | string;
  delivery_fee: number | string;
  total: number | string;
  paid_amount: number | string;
  change_amount: number | string;
  payment_method?: string | null;
  payment_reference?: string | null;
  paid_at?: string | null;
  customer_id?: number | null;
  sale_id?: number | null;
  khata_paid?: number;
  khata_balance?: number;
  cancel_reason?: string | null;
  receipt_print_count: number;
  kot_print_count: number;
  notes?: string | null;
  created_at: string;
  items: OrderItem[];
  user?: { id: number; name: string } | null;
  paid_by_user?: { id: number; name: string } | null;
}

export interface OrderPayload {
  order_type: string;
  table_label?: string | null;
  customer_name?: string | null;
  customer_phone?: string | null;
  customer_address?: string | null;
  rider_id?: number | null;
  notes?: string | null;
  discount_amount?: number;
  service_charge_amount?: number | null; // typed on this order (null = from Settings)
  delivery_fee?: number | null;
  items: Array<{ menu_item_id: number; quantity: number; amount?: number | null; notes?: string | null }>;
  payment?: PaymentPayload | null;
}

export interface PaymentPart {
  method: string; // payment method key, or CREDIT_METHOD for udhaar
  amount: number;
  reference?: string | null;
}

export interface PaymentPayload {
  method?: string | null; // single method
  parts?: PaymentPart[]; // split / partial payment (udhaar = CREDIT_METHOD)
  customer_id?: number | null;
  customer_phone?: string | null; // udhaar: finds or saves the customer
  customer_name?: string | null;
  reference?: string | null;
  amount_received?: number | null; // cash handed over (for change)
}

/** One payment line saved on a bill. */
export interface OrderPaymentLine {
  method: string;
  amount: number | string;
  received?: number | string | null;
  reference?: string | null;
}

// ============================================================
// API
// ============================================================
export const restaurantApi = {
  // Settings
  getSettings: () => api.get('/restaurant/settings'),
  saveSettings: (settings: Partial<RestaurantSettings>) => api.put('/restaurant/settings', { settings }),
  addStarterMenu: () => api.post('/restaurant/setup/starter-menu'),

  // POS
  getPosMenu: () => api.get('/restaurant/pos/menu'),

  // Menu management
  getCategories: () => api.get('/restaurant/menu/categories'),
  createCategory: (data: Partial<MenuCategory>) => api.post('/restaurant/menu/categories', data),
  updateCategory: (id: number, data: Partial<MenuCategory>) => api.put(`/restaurant/menu/categories/${id}`, data),
  deleteCategory: (id: number) => api.delete(`/restaurant/menu/categories/${id}`),
  getItems: (params?: Record<string, any>) => api.get('/restaurant/menu/items', { params }),
  createItem: (data: Partial<MenuItem>) => api.post('/restaurant/menu/items', data),
  updateItem: (id: number, data: Partial<MenuItem>) => api.put(`/restaurant/menu/items/${id}`, data),
  deleteItem: (id: number) => api.delete(`/restaurant/menu/items/${id}`),
  toggleItem: (id: number) => api.post(`/restaurant/menu/items/${id}/toggle`),
  uploadItemImage: (id: number, file: File) => {
    const form = new FormData();
    form.append('image', file);
    return api.post(`/restaurant/menu/items/${id}/image`, form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
  },

  // Orders
  getOrders: (params?: Record<string, any>) => api.get('/restaurant/orders', { params }),
  getOrder: (id: number) => api.get(`/restaurant/orders/${id}`),
  createOrder: (data: OrderPayload) => api.post('/restaurant/orders', data),
  updateOrder: (id: number, data: OrderPayload) => api.put(`/restaurant/orders/${id}`, data),
  payOrder: (id: number, payment: PaymentPayload) => api.post(`/restaurant/orders/${id}/pay`, { payment }),
  payOrders: (ids: number[], payment: PaymentPayload) => api.post('/restaurant/orders/pay-many', { ids, payment }),
  cancelOrder: (id: number, reason: string) => api.post(`/restaurant/orders/${id}/cancel`, { reason }),
  deleteOrder: (id: number, reason: string) => api.delete(`/restaurant/orders/${id}`, { data: { reason } }),
  restoreOrder: (id: number) => api.post(`/restaurant/orders/${id}/restore`),
  getRiders: () => api.get('/restaurant/riders'),
  revertPayment: (id: number, reason: string, undoReceived = false) => api.post(`/restaurant/orders/${id}/revert-payment`, { reason, undo_received: undoReceived }),
  undoReceived: (id: number, reason: string) => api.post(`/restaurant/orders/${id}/undo-received`, { reason }),
  markPrinted: (id: number, type: 'receipt' | 'kot') => api.post(`/restaurant/orders/${id}/printed`, { type }),

  // Kitchen
  getReadyFeed: (since?: string) => api.get('/restaurant/kitchen/ready-feed', { params: { since } }),
  getKitchenOrders: (params?: Record<string, any>) => api.get('/restaurant/kitchen/orders', { params }),
  setKitchenStatus: (id: number, kitchen_status: 'pending' | 'ready' | 'served') =>
    api.post(`/restaurant/orders/${id}/kitchen-status`, { kitchen_status }),

  // Customers (existing general module) for udhaar
  searchRestaurantCustomers: (q: string) => api.get('/restaurant/customers/search', { params: { q } }),
  searchCustomers: (search: string) => api.get('/customers', { params: { search, per_page: 10 } }),
  createCustomer: (data: { name: string; phone?: string | null; address?: string | null }) => api.post('/customers', data),

  // Udhaar bills: receive payment through the existing Customer Receipts endpoints
  /** Receive udhaar (full or part) on one or several bills of one customer; oldest settled first. */
  receiveKhata: (orderIds: number[], amount: number, method: string, reference?: string | null) =>
    api.post('/restaurant/khata/receive', { order_ids: orderIds, amount, method, reference }),

  // Reports
  getSummary: (params?: { from?: string; to?: string }) => api.get('/restaurant/reports/summary', { params }),
};

// ============================================================
// HELPERS
// ============================================================

/** Use a same-origin path for uploaded files so it works on live and in local dev. */
export function mediaUrl(url?: string | null): string | null {
  if (!url) return null;
  const i = url.indexOf('/storage/');
  return i >= 0 ? url.substring(i) : url;
}

export function money(value: number | string | null | undefined, currency = 'Rs'): string {
  const n = Number(value || 0);
  const formatted = n.toLocaleString('en-PK', {
    minimumFractionDigits: Number.isInteger(n) ? 0 : 2,
    maximumFractionDigits: 2,
  });
  return `${currency} ${formatted}`;
}

export const CREDIT_METHOD = 'credit';
export const CREDIT_LABEL = 'Udhaar (Khata)';

/** Label of a payment method key, including the reserved udhaar key. */
export function paymentLabel(key: string | null | undefined, settings?: RestaurantSettings | null): string {
  if (!key) return '-';
  if (key === CREDIT_METHOD) return CREDIT_LABEL;
  if (key === 'split') return 'Split payment';
  return settings?.payment_methods.find((m) => m.key === key)?.label || key;
}

export const ORDER_TYPE_LABELS: Record<string, string> = {
  dine_in: 'Dine-In',
  takeaway: 'Takeaway',
  delivery: 'Delivery',
};

export function apiError(e: any, fallback = 'Something went wrong'): string {
  const data = e?.response?.data;
  if (data?.errors) {
    const first = Object.values(data.errors)[0] as any;
    if (Array.isArray(first) && first.length) return String(first[0]);
  }
  return data?.message || fallback;
}

/** "Cash 1,000 + JazzCash 500 + Udhaar 1,000" for a paid bill (falls back to its single method). */
export function paymentSummary(order: { payment_method?: string | null; payments?: OrderPaymentLine[] }, settings?: RestaurantSettings | null): string {
  const lines = order.payments || [];
  if (lines.length > 1) {
    return lines.map((p) => `${paymentLabel(p.method, settings)} ${Number(p.amount).toLocaleString('en-PK', { maximumFractionDigits: 2 })}`).join(' + ');
  }
  return paymentLabel(order.payment_method, settings);
}
