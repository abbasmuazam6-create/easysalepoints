// ============================================================
// BASE MODEL
// ============================================================

export interface BaseModel {
  id: number;
  created_at: string;
  updated_at: string;
}

// ============================================================
// USER & AUTH
// ============================================================

export interface User extends BaseModel {
  name: string;
  email: string;
  phone: string | null;
  shop_id: number | null;
  is_active: boolean;
  shop?: Shop;
  roles?: Role[];
}

export interface Role extends BaseModel {
  name: string;
  guard_name: string;
}

export interface Permission extends BaseModel {
  name: string;
  guard_name: string;
}

// ============================================================
// SHOP
// ============================================================

export interface Shop extends BaseModel {
  name: string;
  address: string;
  phone: string;
  email: string;
  shop_type_id: number;
  shop_type?: ShopType;
  is_active: boolean;
}

export interface ShopType extends BaseModel {
  name: string;
  slug: string;
  description: string | null;
  is_active: boolean;
}

// ============================================================
// CATEGORIES & BRANDS
// ============================================================

export interface Category extends BaseModel {
  name: string;
  slug: string;
  parent_id: number | null;
  children?: Category[];
  parent?: Category;
  is_active: boolean;
}

export interface Brand extends BaseModel {
  name: string;
  slug: string;
  is_active: boolean;
}

// ============================================================
// PRODUCTS
// ============================================================

export interface Product extends BaseModel {
  shop_id: number;
  category_id: number;
  brand_id: number;
  supplier_id: number;
  name: string;
  sku: string;
  barcode: string;
  description: string | null;
  cost_price: number;
  sale_price: number;
  wholesale_price: number;
  current_stock: number;
  minimum_stock: number;
  unit: string;
  bulk_minimum_quantity: number;
  bulk_discount: number;
  image: string | null;
  is_active: boolean;
  category?: Category;
  brand?: Brand;
  supplier?: Supplier;
  // Shop-specific meta data (JSON)
  shop_meta?: Record<string, any>;
  // Feature data
  variants?: ProductVariant[];
  batches?: ProductBatch[];
  serials?: ProductSerial[];
  tags?: string[];
    // Warranty fields
  warranty?: string;        // ← Add this
  warranty_period?: string;
  warranty_terms?: string;
}

// ============================================================
// PRODUCT VARIANTS (For Clothing, Mobile, etc.)
// ============================================================

export interface ProductVariant extends BaseModel {
  product_id: number;
  sku: string;
  barcode: string | null;
  attributes: Record<string, any>;
  cost_price: number;
  sale_price: number;
  current_stock: number;
  minimum_stock: number;
  is_active: boolean;
  product?: Product;
}

// ============================================================
// PRODUCT BATCHES (For Pharmacy, Grocery, etc.)
// ============================================================

export interface ProductBatch extends BaseModel {
  product_id: number;
  batch_number: string;
  expiry_date: string | null;
  cost_price: number;
  sale_price: number;
  current_stock: number;
  minimum_stock: number;
  is_active: boolean;
  product?: Product;
}

// ============================================================
// SERIAL / IMEI (For Mobile, Electronics, etc.)
// ============================================================

export interface ProductSerial extends BaseModel {
  product_id: number;
  serial_number: string;
  type: 'serial' | 'imei';
  status: 'available' | 'sold' | 'returned' | 'damaged';
  sale_id: number | null;
  product?: Product;
}

// ============================================================
// CUSTOMERS & SUPPLIERS
// ============================================================

export interface Customer extends BaseModel {
  shop_id: number;
  name: string;
  phone: string;
  email: string | null;
  address: string | null;
  customer_type: 'retail' | 'wholesale';
  opening_balance: number;
  credit_limit: number;
  total_purchases: number;
  balance: number;
  is_active: boolean;
}

export interface Supplier extends BaseModel {
  shop_id: number;
  name: string;
  phone: string;
  email: string | null;
  address: string | null;
  contact_person: string | null;
  opening_balance: number;
  total_purchases: number;
  balance: number;
  is_active: boolean;
}

// ============================================================
// SALES & POS
// ============================================================

export interface Sale extends BaseModel {
  shop_id: number;
  user_id: number;
  customer_id: number;
  invoice_number: string;
  sale_date: string;
  sale_type: 'retail' | 'wholesale';
  is_bulk: boolean;
  bulk_quantity: number | null;
  subtotal: number;
  discount: number;
  tax: number;
  total: number;
  paid: number;
  balance: number;
  payment_method: string;
  payment_status: 'paid' | 'partial' | 'unpaid';
  status: 'completed' | 'pending' | 'cancelled';
  customer?: Customer;
  user?: User;
  sale_items?: SaleItem[];
}

export interface SaleItem extends BaseModel {
  sale_id: number;
  product_id: number;
  quantity: number;
  unit_price: number;
  cost_price: number;
  discount: number;
  total: number;
  product?: Product;
}

// ============================================================
// PURCHASES
// ============================================================

export interface Purchase extends BaseModel {
  shop_id: number;
  user_id: number;
  supplier_id: number;
  purchase_number: string;
  purchase_date: string;
  subtotal: number;
  discount: number;
  tax: number;
  total: number;
  paid: number;
  balance: number;
  status: 'completed' | 'pending' | 'cancelled';
  supplier?: Supplier;
  purchase_items?: PurchaseItem[];
}

export interface PurchaseItem extends BaseModel {
  purchase_id: number;
  product_id: number;
  quantity: number;
  unit_price: number;
  total: number;
  product?: Product;
}

// ============================================================
// EXPENSES
// ============================================================

export interface ExpenseCategory extends BaseModel {
  name: string;
  is_active: boolean;
}

export interface Expense extends BaseModel {
  shop_id: number;
  expense_category_id: number;
  user_id: number;
  description: string;
  amount: number;
  expense_date: string;
  reference_number: string | null;
  payment_method: string;
  is_active: boolean;
  expense_category?: ExpenseCategory;
}

// ============================================================
// PAYMENTS
// ============================================================

export interface Payment extends BaseModel {
  shop_id: number;
  user_id: number;
  customer_id: number | null;
  supplier_id: number | null;
  payment_type: 'customer_receipt' | 'supplier_payment';
  amount: number;
  payment_method: string;
  reference_number: string | null;
  notes: string | null;
  status: 'completed' | 'pending' | 'cancelled';
  customer?: Customer;
  supplier?: Supplier;
  allocations?: PaymentAllocation[];
}

export interface PaymentAllocation extends BaseModel {
  payment_id: number;
  invoice_type: 'sale' | 'purchase';
  invoice_id: number;
  allocated_amount: number;
}

// ============================================================
// STOCK
// ============================================================

export interface StockMovement extends BaseModel {
  shop_id: number;
  product_id: number;
  user_id: number;
  quantity: number;
  type: 'add' | 'subtract' | 'set';
  reference_type: string | null;
  reference_id: number | null;
  notes: string | null;
  product?: Product;
}

// ============================================================
// CASH SESSION
// ============================================================

export interface CashSession extends BaseModel {
  shop_id: number;
  user_id: number;
  opening_balance: number;
  closing_balance: number | null;
  opening_date: string;
  closing_date: string | null;
  status: 'open' | 'closed';
  user?: User;
}

// ============================================================
// AUDIT LOG
// ============================================================

export interface AuditLog extends BaseModel {
  user_id: number;
  action: string;
  table_name: string;
  record_id: number;
  old_values: Record<string, any> | null;
  new_values: Record<string, any> | null;
  ip_address: string | null;
  user_agent: string | null;
  user?: User;
}

// ============================================================
// DASHBOARD
// ============================================================

export interface DashboardKPI {
  today_sales: number;
  today_purchases: number;
  today_expenses: number;
  total_products: number;
  low_stock_products: number;
  total_customers: number;
  total_suppliers: number;
  customer_receivables: number;
  supplier_payables: number;
  total_sales: number;
  total_purchases: number;
  total_expenses: number;
  estimated_profit: number;
  recent_sales: Sale[];
  low_stock_products_list: Product[];
}