import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import AdminLayout from '@/components/layouts/AdminLayout.vue';
import { useTabStore } from '@/stores/tabs';

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  // Landing page section links (/#features) scroll smoothly under the fixed top bar
  scrollBehavior(to) {
    if (to.hash) return { el: to.hash, top: 72, behavior: 'smooth' };
    return { top: 0 };
  },
  routes: [
    // ============================================================
    // LANDING PAGE (Public)
    // ============================================================
    {
      path: '/',
      name: 'Landing',
      component: () => import('@/views/Landing.vue'),
      meta: { guest: true },
    },
    // Public legal pages (open for everyone, signed in or not)
    {
      path: '/privacy',
      name: 'Privacy',
      component: () => import('@/views/Legal.vue'),
      props: { page: 'privacy' },
    },
    {
      path: '/terms',
      name: 'Terms',
      component: () => import('@/views/Legal.vue'),
      props: { page: 'terms' },
    },

    // ============================================================
    // ADMIN MODULE (Super Admin Only)
    // ============================================================
    {
      path: '/admin',
      component: AdminLayout,
      meta: { requiresAuth: true, requiresAdmin: true },
      children: [
        {
          path: '',
          name: 'AdminDashboard',
          component: () => import('@/views/admin/Dashboard.vue'),
          meta: { title: 'Admin Dashboard' },
        },
        {
          path: 'users',
          name: 'AdminUsers',
          component: () => import('@/views/admin/Users/Index.vue'),
          meta: { title: 'Manage Users' },
        },
        {
          path: 'shops',
          name: 'AdminShops',
          component: () => import('@/views/admin/Shops/Index.vue'),
          meta: { title: 'Manage Shops' },
        },
        {
          path: 'shops/:id',
          name: 'AdminShopDetail',
          component: () => import('@/views/admin/Shops/Detail.vue'),
          meta: { title: 'Shop Details' },
        },
        {
          path: 'shop-types',
          name: 'AdminShopTypes',
          component: () => import('@/views/admin/ShopTypes/Index.vue'),
          meta: { title: 'Manage Shop Types' },
        },
        {
          path: 'features',
          name: 'AdminFeatures',
          component: () => import('@/views/admin/Features/Index.vue'),
          meta: { title: 'Manage Features' },
        },
        {
          path: 'roles',
          name: 'AdminRoles',
          component: () => import('@/views/admin/roles/Index.vue'),
          meta: { title: 'Manage Roles' },
        },
        {
          path: 'roles/edit/:id',
          name: 'AdminRoleEdit',
          component: () => import('@/views/admin/roles/Edit.vue'),
          meta: { title: 'Edit Role' },
        },
      ],
    },

    // ============================================================
    // DASHBOARD (Protected)
    // ============================================================
    {
      path: '/dashboard',
      component: () => import('@/components/layouts/MainLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        // ============================================================
        // CORE
        // ============================================================
        {
          path: '',
          name: 'Dashboard',
          component: () => import('@/views/dashboard/Dashboard.vue'),
          meta: { title: 'Dashboard' },
        },

        // ============================================================
        // SALES - POS Only
        // ============================================================
        {
          path: 'pos',
          name: 'POS',
          component: () => import('@/views/sales/POS.vue'),
          meta: { title: 'Point of Sale' },
        },

        // ============================================================
        // RESTAURANT MODULE (menu entries only appear for restaurant shops)
        // ============================================================
        { path: 'restaurant/pos', name: 'RestaurantPOS', component: () => import('@/views/restaurant/POS.vue'), meta: { title: 'Restaurant POS' } },
        { path: 'restaurant/orders', name: 'RestaurantOrders', component: () => import('@/views/restaurant/Orders.vue'), meta: { title: 'Orders' } },
        { path: 'restaurant/kitchen', name: 'RestaurantKitchen', component: () => import('@/views/restaurant/Kitchen.vue'), meta: { title: 'Kitchen' } },
        { path: 'restaurant/menu', name: 'RestaurantMenu', component: () => import('@/views/restaurant/Menu.vue'), meta: { title: 'Menu' } },
        { path: 'restaurant/reports', name: 'RestaurantReports', component: () => import('@/views/restaurant/Reports.vue'), meta: { title: 'Restaurant Reports' } },
        { path: 'restaurant/payment-history', name: 'RestaurantPaymentHistory', component: () => import('@/views/restaurant/PaymentHistory.vue'), meta: { title: 'Payment History' } },
        { path: 'restaurant/business-report', name: 'RestaurantBusinessReport', component: () => import('@/views/restaurant/BusinessReport.vue'), meta: { title: 'Business Report' } },
        { path: 'restaurant/settings', name: 'RestaurantSettings', component: () => import('@/views/restaurant/Settings.vue'), meta: { title: 'Restaurant Settings' } },
        // STAFF MODULE
        { path: 'staff', name: 'StaffList', component: () => import('@/views/staff/StaffList.vue'), meta: { title: 'Staff' } },
        { path: 'staff/attendance', name: 'StaffAttendance', component: () => import('@/views/staff/Attendance.vue'), meta: { title: 'Attendance' } },
        { path: 'staff/salaries', name: 'StaffSalaries', component: () => import('@/views/staff/Salaries.vue'), meta: { title: 'Salaries' } },
        // INVENTORY MODULE
        { path: 'inventory', name: 'InventoryItems', component: () => import('@/views/inventory/StockItems.vue'), meta: { title: 'Stock Items' } },
        { path: 'inventory/stock-in', name: 'InventoryStockIn', component: () => import('@/views/inventory/StockIn.vue'), meta: { title: 'Stock-In' } },
        { path: 'inventory/history', name: 'InventoryHistory', component: () => import('@/views/inventory/History.vue'), meta: { title: 'Stock History' } },

        // ============================================================
        // PRODUCTS
        // ============================================================
        {
          path: 'products',
          name: 'products-list',
          component: () => import('@/views/products/List.vue'),
          meta: { title: 'Products' },
        },
        {
          path: 'products/damaged',
          name: 'products-damaged',
          component: () => import('@/views/products/Damaged.vue'),
          meta: { title: 'Damaged Items' },
        },
        {
          path: 'products/import',
          name: 'products-import',
          component: () => import('@/views/products/Import.vue'),
          meta: { title: 'Import Products' },
        },

// ============================================================
// CUSTOMERS
// ============================================================
{
  path: 'customers',
  name: 'Customers',
  component: () => import('@/views/customers/Index.vue'),
  meta: { title: 'Customers' },
},
{
  path: 'customers/create',
  name: 'CreateCustomer',
  component: () => import('@/views/customers/Create.vue'),
  meta: { title: 'Add Customer' },
},
{
  path: 'customers/edit/:id',
  name: 'EditCustomer',
  component: () => import('@/views/customers/Create.vue'),
  meta: { title: 'Edit Customer' },
},
{
  path: 'customers/:id',
  name: 'CustomerView',
  component: () => import('@/views/customers/View.vue'),
  meta: { title: 'Customer Details' },
},
{
  path: 'customers/:id/ledger',
  name: 'CustomerLedger',
  component: () => import('@/views/customers/Ledger.vue'),
  meta: { title: 'Customer Ledger' },
},
{
  path: 'suppliers/:id/ledger',
  name: 'SupplierLedger',
  component: () => import('@/views/suppliers/SupplierLedger.vue'),
  meta: { title: 'Supplier Ledger' },
},
{
  path: 'customers/:id/receipts',
  name: 'CustomerReceipts',
  component: () => import('@/views/customers/Receipts.vue'),
  meta: { title: 'Customer Receipts' },
},
// ============================================================
// SUPPLIERS
// ============================================================
{
  path: 'suppliers',
  name: 'Suppliers',
  component: () => import('@/views/suppliers/Index.vue'),
  meta: { title: 'Suppliers' },
},
        // ============================================================
        // PURCHASES
        // ============================================================
        {
          path: 'purchases',
          name: 'Purchases',
          component: () => import('@/views/purchases/List.vue'),
          meta: { title: 'Purchases' },
        },
        {
          path: 'purchases/create',
          name: 'CreatePurchase',
          component: () => import('@/views/purchases/Create.vue'),
          meta: { title: 'Add Purchase' },
        },
        {
          path: 'purchases/edit/:id',
          name: 'EditPurchase',
          component: () => import('@/views/purchases/Create.vue'),
          meta: { title: 'Edit Purchase' },
        },
        {
          path: 'purchases/:id',
          name: 'PurchaseView',
          component: () => import('@/views/purchases/View.vue'),
          meta: { title: 'Purchase Details' },
        },

        // ============================================================
        // EXPENSES
        // ============================================================
        {
          path: 'expenses',
          name: 'Expenses',
          component: () => import('@/views/expenses/Index.vue'),
          meta: { title: 'Expenses' },
        },
        {
          path: 'expenses/create',
          name: 'CreateExpense',
          component: () => import('@/views/expenses/Create.vue'),
          meta: { title: 'Add Expense' },
        },

        // ============================================================
        // PAYMENTS / RECEIPTS
        // ============================================================
        {
          path: 'receipts',
          name: 'Receipts',
          component: () => import('@/views/payments/Receipts.vue'),
          meta: { title: 'Receipts' },
        },
        {
          path: 'payments',
          name: 'Payments',
          component: () => import('@/views/payments/Payments.vue'),
          meta: { title: 'Payments' },
        },

{
          path: 'reports/auto-parts/daily-cashflow',
          name: 'AutoPartsDailyCashflow',
          component: () => import('@/views/reports/auto-parts/DailyCashflow.vue'),
          meta: { title: 'Daily Cashflow - Auto Parts' },
        },
        {
          path: 'reports/auto-parts/profit-analysis',
          name: 'AutoPartsProfitAnalysis',
          component: () => import('@/views/reports/auto-parts/ProfitAnalysis.vue'),
          meta: { title: 'Profit Analysis - Auto Parts' },
        },
        {
          path: 'reports/auto-parts/progress-dashboard',
          name: 'AutoPartsProgressDashboard',
          component: () => import('@/views/reports/auto-parts/ProgressDashboard.vue'),
          meta: { title: 'Progress Dashboard - Auto Parts' },
        },
        {
          path: 'reports/auto-parts/bottleneck-breaker',
          name: 'AutoPartsBottleneckBreaker',
          component: () => import('@/views/reports/auto-parts/BottleneckBreaker.vue'),
          meta: { title: 'Bottleneck Breaker - Auto Parts' },
        },

        // ============================================================
        // ✅ NEW REPORTS - Feed & Fodder
        // ============================================================
        {
          path: 'reports/feed-fodder/daily-cashflow',
          name: 'FeedFodderDailyCashflow',
          component: () => import('@/views/reports/feed-fodder/DailyCashflow.vue'),
          meta: { title: 'Daily Cashflow - Feed & Fodder' },
        },
        {
          path: 'reports/feed-fodder/profit-analysis',
          name: 'FeedFodderProfitAnalysis',
          component: () => import('@/views/reports/feed-fodder/ProfitAnalysis.vue'),
          meta: { title: 'Profit Analysis - Feed & Fodder' },
        },
        {
          path: 'reports/feed-fodder/progress-dashboard',
          name: 'FeedFodderProgressDashboard',
          component: () => import('@/views/reports/feed-fodder/ProgressDashboard.vue'),
          meta: { title: 'Progress Dashboard - Feed & Fodder' },
        },
        {
          path: 'reports/feed-fodder/bottleneck-breaker',
          name: 'FeedFodderBottleneckBreaker',
          component: () => import('@/views/reports/feed-fodder/BottleneckBreaker.vue'),
          meta: { title: 'Bottleneck Breaker - Feed & Fodder' },
        },
        {
          path: 'reports/feed-fodder/unit-variability',
          name: 'FeedFodderUnitVariability',
          component: () => import('@/views/reports/feed-fodder/UnitVariabilityAnalysis.vue'),
          meta: { title: 'Unit Variability - Feed & Fodder' },
        },

// ============================================================
// ✅ SETTINGS - All settings pages (Single source of truth)
// ============================================================
{
  path: 'settings/general',
  name: 'SettingsGeneral',
  component: () => import('@/views/settings/General.vue'),
  meta: { title: 'General Settings' },
},
{
  path: 'settings/locations',
  name: 'SettingsLocations',
  component: () => import('@/views/settings/Locations.vue'),
  meta: { title: 'Locations' },
},
{
  path: 'settings/categories',
  name: 'SettingsCategories',
  component: () => import('@/views/settings/Categories.vue'),
  meta: { title: 'Categories' },
},
{
  path: 'settings/categories/product',
  name: 'SettingsProductCategories',
  component: () => import('@/views/settings/Categories.vue'),
  meta: { title: 'Product Categories' },
},
{
  path: 'settings/categories/expense',
  name: 'SettingsExpenseCategories',
  component: () => import('@/views/settings/ExpenseCategories.vue'),
  meta: { title: 'Expense Categories' },
},
{
  path: 'settings/brands',
  name: 'SettingsBrands',
  component: () => import('@/views/settings/Brands.vue'),
  meta: { title: 'Brands' },
},
// ✅ Redirect old settings to general
{
  path: 'settings',
  name: 'Settings',
  redirect: '/dashboard/settings/general',
},

      ],
    },

    // ============================================================
    // CATCH-ALL REDIRECT
    // ============================================================
    {
      path: '/:pathMatch(.*)*',
      redirect: '/',
    },
  ],
});

// ============================================================
// NAVIGATION GUARD
// ============================================================

router.beforeEach(async (to, from) => {
  const authStore = useAuthStore();
  await authStore.checkAuth();

  const isAuthenticated = authStore.isAuthenticated;

  if (to.meta.requiresAuth && !isAuthenticated) {
    return '/';
  }

  if (to.meta.requiresAdmin && !authStore.isSuperAdmin) {
    return '/dashboard';
  }

  if (isAuthenticated && to.path === '/') {
    return '/dashboard';
  }

  return true;
});

router.onError((error) => {
  console.error('Router error:', error);
  if (error.message?.includes('Failed to fetch dynamically imported module')) {
    console.warn('⚠️ Module loading failed, refreshing...');
    window.location.reload();
  }
});

export default router;