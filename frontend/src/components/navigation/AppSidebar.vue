<template>
<aside
  ref="sidebarRef"
  class="bg-gradient-to-b from-emerald-800 to-emerald-900 text-white flex flex-col transition-all duration-300 relative z-20 shadow-xl shrink-0"
  :class="collapsed ? 'w-12' : 'w-44'"
  @mouseleave="handleNavLeave"
>

  <!-- Logo -->
  <div class="flex items-center h-12 px-3 border-b border-emerald-800 bg-white">
    <div v-if="!collapsed" class="flex items-center gap-2">
      <img
        v-if="shopLogo && !logoLoading"
        :src="shopLogo"
        alt="Shop Logo"
        class="h-8 w-8 object-contain rounded"
      />
      <span v-else class="text-lg font-bold text-gray-800">EasyShop</span>
      <span class="text-[10px] text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded">POS</span>
    </div>
    <button
      @click="toggleSidebar"
      class="ml-auto p-1 rounded hover:bg-gray-100 transition-colors text-gray-400 hover:text-gray-600"
    >
      <font-awesome-icon
        :icon="collapsed ? 'fa-solid fa-chevron-right' : 'fa-solid fa-chevron-left'"
        class="text-xs"
      />
    </button>
  </div>

<!-- Navigation -->
<nav class="flex-1 overflow-y-auto p-0 space-y-0">
  <div
    v-for="(item, index) in filteredMenuItems"
    :key="item?.id || index"
    class="relative nav-item"
    :data-index="index"
    @mouseenter="item && handleItemHover(item, $event)"
  >
    <button
      v-if="item"
      @click="handleMenuClick(item)"
      class="w-full flex items-center gap-3 px-4 py-3 text-left transition-colors duration-150"
      :class="[
        item.children?.length && !collapsed && activeParent === item.id
          ? 'bg-black/20 text-emerald-200 font-semibold border-l-[3px] border-transparent'
          : activeParent === item.id || activeTabId === item.id
            ? 'bg-white/15 text-white font-semibold border-l-[3px] border-emerald-300'
            : 'text-emerald-50/90 hover:bg-white/10 hover:text-white border-l-[3px] border-transparent'
      ]"
    >
      <!-- Icon stays at full w-5 scale -->
      <font-awesome-icon 
        :icon="item.icon || 'fa-solid fa-square'" 
        class="w-5 text-center text-sm shrink-0" 
      />
      <!-- Smaller, clean font layout for text labels -->
      <span v-if="!collapsed" class="flex-1 text-xs truncate tracking-wide">
        {{ item.label }}
      </span>
      <font-awesome-icon
        v-if="!collapsed && item.children && item.children.length > 0"
        :icon="activeParent === item.id ? 'fa-solid fa-chevron-down' : 'fa-solid fa-chevron-right'"
        class="text-[10px] text-emerald-300 shrink-0"
      />
    </button>
    <!-- Expanded sidebar: sub-items shown inline under their group -->
    <div v-if="item && !collapsed && activeParent === item.id && item.children?.length" class="bg-black/20 pb-1.5">
      <button
        v-for="child in item.children"
        :key="child.id"
        @click="openTab(child)"
        class="relative w-[calc(100%-1.75rem)] ml-6 flex items-center gap-2 border-l border-emerald-500/40 pl-3 pr-2 py-1.5 text-left text-[11px] transition-colors rounded-r-md"
        :class="activeTabId === child.id ? 'text-white font-semibold bg-emerald-500/25 border-l-2 border-emerald-300' : 'text-emerald-100/75 hover:text-white hover:bg-white/5'"
      >
        <font-awesome-icon :icon="child.icon || 'fa-solid fa-circle'" class="w-3.5 text-center text-[10px] shrink-0" />
        <span class="truncate">{{ child.label }}</span>
      </button>
    </div>
  </div>
</nav>

  <!-- User Section -->
  <div class="border-t border-white/10 p-2">
    <div class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-white/10 transition-colors">
      <div class="w-7 h-7 rounded-full bg-emerald-600 flex items-center justify-center text-white font-semibold text-xs flex-shrink-0">
        {{ userInitials }}
      </div>
      <div v-if="!collapsed" class="flex-1 min-w-0">
        <p class="text-xs font-medium text-white truncate">{{ authStore.user?.name || 'User' }}</p>
        <p class="text-[10px] text-emerald-300 truncate">{{ authStore.user?.email || '' }}</p>
      </div>
    </div>

    <div v-if="authStore.isSuperAdmin" class="mt-1">
      <button
        @click="goToAdmin"
        class="w-full flex items-center gap-3 px-2.5 py-1.5 text-xs text-emerald-300 hover:bg-emerald-800 hover:text-white rounded-lg transition-colors"
        :class="collapsed ? 'justify-center' : ''"
      >
        <font-awesome-icon icon="fa-solid fa-shield-halved" class="text-xs" />
        <span v-if="!collapsed" class="text-xs">Admin Panel</span>
      </button>
    </div>

    <button
      @click="handleLogout"
      class="w-full mt-0.5 flex items-center gap-3 px-2.5 py-1.5 text-xs text-red-300 hover:bg-red-900/30 hover:text-red-200 rounded-lg transition-colors"
      :class="collapsed ? 'justify-center' : ''"
    >
      <font-awesome-icon icon="fa-solid fa-sign-out-alt" class="text-xs" />
      <span v-if="!collapsed" class="text-xs">Logout</span>
    </button>
  </div>

</aside>  
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch, markRaw, nextTick } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useShopStore } from '@/stores/shop';
import { useTabStore } from '@/stores/tabs';
import { useToastStore } from '@/stores/toast';
import api from '@/api';

// ============================================================
// COMPONENT IMPORTS
// ============================================================
import Dashboard from '@/views/dashboard/Dashboard.vue';
import DashboardSwitch from '@/views/dashboard/DashboardSwitch.vue';
import { usePermissions } from '@/composables/usePermissions';
import POS from '@/views/sales/POS.vue';
import ProductsList from '@/views/products/List.vue';
import DamagedItems from '@/views/products/Damaged.vue';
import ImportProducts from '@/views/products/Import.vue';
import Customers from '@/views/customers/Index.vue';
import CustomerReceipts from '@/views/customers/Receipts.vue';
import Suppliers from '@/views/suppliers/Index.vue';
import Purchases from '@/views/purchases/List.vue';
import CreatePurchase from '@/views/purchases/Create.vue';
import Expenses from '@/views/expenses/Index.vue';

// ✅ Report Imports - Auto Parts
import DailyCashflowAuto from '@/views/reports/auto-parts/DailyCashflow.vue';
import ProfitAnalysisAuto from '@/views/reports/auto-parts/ProfitAnalysis.vue';
import ProgressDashboardAuto from '@/views/reports/auto-parts/ProgressDashboard.vue';
import BottleneckBreakerAuto from '@/views/reports/auto-parts/BottleneckBreaker.vue';

// ✅ Report Imports - Feed & Fodder
import DailyCashflowFeed from '@/views/reports/feed-fodder/DailyCashflow.vue';
import ProfitAnalysisFeed from '@/views/reports/feed-fodder/ProfitAnalysis.vue';
import ProgressDashboardFeed from '@/views/reports/feed-fodder/ProgressDashboard.vue';
import BottleneckBreakerFeed from '@/views/reports/feed-fodder/BottleneckBreaker.vue';
import UnitVariabilityFeed from '@/views/reports/feed-fodder/UnitVariabilityAnalysis.vue';

// Settings
import GeneralSettings from '@/views/settings/General.vue';
import Locations from '@/views/settings/Locations.vue';
import Categories from '@/views/settings/Categories.vue';
import ExpenseCategoriesSettings from '@/views/settings/ExpenseCategories.vue';
import Brands from '@/views/settings/Brands.vue';

// Restaurant module (only shown for shops of type "restaurant")
import RestaurantPOS from '@/views/restaurant/POS.vue';
import RestaurantOrders from '@/views/restaurant/Orders.vue';
import RestaurantKitchen from '@/views/restaurant/Kitchen.vue';
import RestaurantMenu from '@/views/restaurant/Menu.vue';
import RestaurantReports from '@/views/restaurant/Reports.vue';
import RestaurantBusinessReport from '@/views/restaurant/BusinessReport.vue';
import RestaurantSettings from '@/views/restaurant/Settings.vue';
import RestaurantPaymentHistory from '@/views/restaurant/PaymentHistory.vue';
import StaffList from '@/views/staff/StaffList.vue';
import StaffAttendance from '@/views/staff/Attendance.vue';
import StaffSalaries from '@/views/staff/Salaries.vue';
import InventoryStockItems from '@/views/inventory/StockItems.vue';
import InventoryStockIn from '@/views/inventory/StockIn.vue';
import InventoryHistory from '@/views/inventory/History.vue';

// ============================================================
// PROPS & EMITS
// ============================================================
const props = defineProps<{
  shopLogo?: string | null;
  logoLoading?: boolean;
}>();

const emit = defineEmits<{
  (e: 'toggle'): void;
  (e: 'logout'): void;
  (e: 'open-tab', tab: any): void;
  (e: 'hover-item', item: any, event: MouseEvent): void;
  (e: 'hover-leave'): void;
}>();

// ============================================================
// ROUTER & STORES
// ============================================================
const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const { can } = usePermissions();
const shopStore = useShopStore();
const tabStore = useTabStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
// Open by default on desktop, collapsed on small screens; the user's own choice is remembered.
const SIDEBAR_KEY = 'sidebar_collapsed';
const savedSidebar = typeof localStorage !== 'undefined' ? localStorage.getItem(SIDEBAR_KEY) : null;
const collapsed = ref(savedSidebar !== null ? savedSidebar === '1' : window.innerWidth < 1024);
const activeParent = ref<string | null>('products');
const enabledModules = ref<string[]>([]);

// ============================================================
// COMPUTED – SHOP TYPE
// ============================================================
const shopType = computed(() => shopStore.currentShopType || 'auto-parts');

// ============================================================
// COMPUTED – ACTIVE TAB ID
// ============================================================
const activeTabId = computed(() => tabStore.activeTabId);

// ============================================================
// ✅ REPORTS CHILDREN - All Reports
// ============================================================
const reportsChildren = computed(() => {
  const isAutoParts = shopType.value === 'auto-parts';
  const isFeedFodder = shopType.value === 'feed-fodder';

  const reports = [];

  // 1. Daily Cashflow
  reports.push({
    id: 'report-daily-cashflow',
    label: 'Daily Cashflow',
    tabLabel: 'Daily Cashflow Report',
    icon: 'fa-solid fa-coins',
    path: isAutoParts 
      ? '/dashboard/reports/auto-parts/daily-cashflow' 
      : '/dashboard/reports/feed-fodder/daily-cashflow',
    component: isAutoParts ? markRaw(DailyCashflowAuto) : markRaw(DailyCashflowFeed),
  });

  // 2. Profit Analysis
  reports.push({
    id: 'report-profit-analysis',
    label: 'Profit Analysis',
    tabLabel: 'Profit Analysis Report',
    icon: 'fa-solid fa-chart-line',
    path: isAutoParts 
      ? '/dashboard/reports/auto-parts/profit-analysis' 
      : '/dashboard/reports/feed-fodder/profit-analysis',
    component: isAutoParts ? markRaw(ProfitAnalysisAuto) : markRaw(ProfitAnalysisFeed),
  });


  return reports;
});

// ============================================================
// PRODUCTS CHILDREN - Conditional based on shop type
// ============================================================
const productsChildren = computed(() => {
  const children = [
    {
      id: 'products-list',
      label: 'List',
      tabLabel: 'Products List',
      icon: 'fa-solid fa-list-ul',
      path: '/dashboard/products',
      component: markRaw(ProductsList),
    },
  ];

  if (shopType.value === 'auto-parts') {
    children.push({
      id: 'products-damaged',
      label: 'Damaged Items',
      tabLabel: 'Damaged Items',
      icon: 'fa-solid fa-exclamation-triangle',
      path: '/dashboard/products/damaged',
      component: markRaw(DamagedItems),
    });
    children.push({
      id: 'products-import',
      label: 'Import',
      tabLabel: 'Import Products',
      icon: 'fa-solid fa-file-upload',
      path: '/dashboard/products/import',
      component: markRaw(ImportProducts),
    });
  }

  return children;
});

// ============================================================
// SETTINGS CHILDREN - Conditional based on shop type
// ============================================================
const settingsChildren = computed(() => {
  const children = [
    {
      id: 'general-settings',
      label: 'General',
      tabLabel: 'General Settings',
      icon: 'fa-solid fa-sliders-h',
      path: '/dashboard/settings/general',
      component: markRaw(GeneralSettings),
    },
  ];

  if (shopType.value === 'auto-parts') {
    children.push({
      id: 'location-settings',
      label: 'Locations',
      tabLabel: 'Locations',
      icon: 'fa-solid fa-location-dot',
      path: '/dashboard/settings/locations',
      component: markRaw(Locations),
    });
  }

  children.push({
    id: 'product-categories',
    label: 'Product Categories',
    tabLabel: 'Product Categories',
    icon: 'fa-solid fa-tags',
    path: '/dashboard/settings/categories/product',
    component: markRaw(Categories),
  });

  children.push({
    id: 'expense-categories',
    label: 'Expense Categories',
    tabLabel: 'Expense Categories',
    icon: 'fa-solid fa-coins',
    path: '/dashboard/settings/categories/expense',
    component: markRaw(ExpenseCategoriesSettings),
  });

  if (shopType.value === 'auto-parts') {
    children.push({
      id: 'brand-settings',
      label: 'Brands',
      tabLabel: 'Brands',
      icon: 'fa-solid fa-tag',
      path: '/dashboard/settings/brands',
      component: markRaw(Brands),
    });
  }

  return children;
});

// ============================================================
// ✅ BASE MENU ITEMS
// ============================================================
const BASE_MENU_ITEMS = [
  { id: 'dashboard', label: 'Dashboard', icon: 'fa-solid fa-house', path: '/dashboard', component: markRaw(Dashboard) },
  { id: 'pos', label: 'Point of Sale', icon: 'fa-solid fa-cart-shopping', path: '/dashboard/pos', component: markRaw(POS) },
  
  {
    id: 'products',
    label: 'Products',
    icon: 'fa-solid fa-box',
    children: [],
  },
  
  {
    id: 'purchases',
    label: 'Purchases',
    icon: 'fa-solid fa-cart-plus',
    children: [
      { id: 'purchases-list', label: 'Bills List', tabLabel: 'Bills List', icon: 'fa-solid fa-receipt', path: '/dashboard/purchases', component: markRaw(Purchases) },
      { id: 'purchases-create', label: 'New Purchase', tabLabel: 'New Purchase', icon: 'fa-solid fa-plus-circle', path: '/dashboard/purchases/create', component: markRaw(CreatePurchase) },
    ]
  },
  
  { id: 'suppliers', label: 'Suppliers', tabLabel: 'Suppliers', icon: 'fa-solid fa-truck', path: '/dashboard/suppliers', component: markRaw(Suppliers) },
  
  {
    id: 'customers',
    label: 'Customers',
    icon: 'fa-regular fa-user',
    children: [
      { id: 'customers-list', label: 'List', tabLabel: 'Customers List', icon: 'fa-solid fa-list-ul', path: '/dashboard/customers', component: markRaw(Customers) },
      { id: 'customers-receipts', label: 'Receipts', tabLabel: 'Customer Receipts', icon: 'fa-regular fa-credit-card', path: '/dashboard/customers/receipts', component: markRaw(CustomerReceipts) },
    ]
  },
  
  { id: 'expenses', label: 'Expenses', tabLabel: 'Expenses', icon: 'fa-solid fa-coins', path: '/dashboard/expenses', component: markRaw(Expenses) },
  
  {
    id: 'reports',
    label: 'Reports',
    icon: 'fa-solid fa-chart-simple',
    children: [], // ✅ Will be populated by reportsChildren
  },
  
  {
    id: 'settings',
    label: 'Settings',
    icon: 'fa-solid fa-gear',
    children: [],
  },
];

// ============================================================
// ✅ GENERAL MODULE MENUS (reusable by any shop type: add them to that type's menu)
// ============================================================
const INVENTORY_MENU_ITEM = {
  id: 'inventory',
  label: 'Inventory',
  icon: 'fa-solid fa-boxes-stacked',
  children: [
    { id: 'inv-items', label: 'Stock Items', tabLabel: 'Stock Items', icon: 'fa-solid fa-box-open', path: '/dashboard/inventory', component: markRaw(InventoryStockItems) },
    { id: 'inv-stock-in', label: 'Purchases & Stock-In', tabLabel: 'Purchases', icon: 'fa-solid fa-truck-ramp-box', path: '/dashboard/inventory/stock-in', component: markRaw(InventoryStockIn) },
    { id: 'inv-history', label: 'History & Wastage', tabLabel: 'Stock History', icon: 'fa-solid fa-clock-rotate-left', path: '/dashboard/inventory/history', component: markRaw(InventoryHistory) },
  ],
};

// ============================================================
// ✅ RESTAURANT MENU (used ONLY when the selected shop is a restaurant;
//    every other shop type keeps the exact menu below)
// ============================================================
const RESTAURANT_MENU_ITEMS = [
  { id: 'dashboard', label: 'Dashboard', icon: 'fa-solid fa-house', path: '/dashboard', component: markRaw(DashboardSwitch) },
  { id: 'rest-pos', label: 'New Order (POS)', tabLabel: 'POS', icon: 'fa-solid fa-utensils', path: '/dashboard/restaurant/pos', component: markRaw(RestaurantPOS) },
  { id: 'rest-orders', label: 'Orders & Payments', tabLabel: 'Orders', icon: 'fa-solid fa-receipt', path: '/dashboard/restaurant/orders', component: markRaw(RestaurantOrders) },
  { id: 'rest-payment-history', label: 'Payment History', tabLabel: 'Payment History', icon: 'fa-solid fa-clock-rotate-left', path: '/dashboard/restaurant/payment-history', component: markRaw(RestaurantPaymentHistory) },
  { id: 'rest-kitchen', label: 'Kitchen (KOT)', tabLabel: 'Kitchen', icon: 'fa-solid fa-fire-burner', path: '/dashboard/restaurant/kitchen', component: markRaw(RestaurantKitchen) },
  { id: 'rest-menu', label: 'Menu & Items', tabLabel: 'Menu', icon: 'fa-solid fa-book-open', path: '/dashboard/restaurant/menu', component: markRaw(RestaurantMenu) },
  INVENTORY_MENU_ITEM,
  // Reused general modules (not fodder-specific): customer & supplier khata in one place
  {
    id: 'khata',
    label: 'Khata (Udhaar)',
    icon: 'fa-solid fa-book',
    children: [
      { id: 'customers-list', label: 'Customers', tabLabel: 'Customers List', icon: 'fa-regular fa-user', path: '/dashboard/customers', component: markRaw(Customers) },
      { id: 'suppliers', label: 'Suppliers', tabLabel: 'Suppliers', icon: 'fa-solid fa-truck', path: '/dashboard/suppliers', component: markRaw(Suppliers) },
    ],
  },
  { id: 'expenses', label: 'Expenses', tabLabel: 'Expenses', icon: 'fa-solid fa-coins', path: '/dashboard/expenses', component: markRaw(Expenses) },
  {
    id: 'staff',
    label: 'Staff & Payroll',
    icon: 'fa-solid fa-users',
    children: [
      { id: 'staff-list', label: 'Staff List', tabLabel: 'Staff', icon: 'fa-solid fa-id-card', path: '/dashboard/staff', component: markRaw(StaffList) },
      { id: 'staff-attendance', label: 'Attendance', tabLabel: 'Attendance', icon: 'fa-solid fa-calendar-check', path: '/dashboard/staff/attendance', component: markRaw(StaffAttendance) },
      { id: 'staff-salaries', label: 'Salaries & Advances', tabLabel: 'Salaries', icon: 'fa-solid fa-money-check-dollar', path: '/dashboard/staff/salaries', component: markRaw(StaffSalaries) },
    ],
  },
  {
    id: 'rest-reports-group',
    label: 'Reports',
    icon: 'fa-solid fa-chart-simple',
    children: [
      { id: 'rest-business', label: 'Business Report (A–Z)', tabLabel: 'Business Report', icon: 'fa-solid fa-briefcase', path: '/dashboard/restaurant/business-report', component: markRaw(RestaurantBusinessReport) },
      { id: 'rest-reports', label: 'Daily Reports', tabLabel: 'Restaurant Reports', icon: 'fa-solid fa-chart-simple', path: '/dashboard/restaurant/reports', component: markRaw(RestaurantReports) },
    ],
  },
  {
    id: 'settings',
    label: 'Settings',
    icon: 'fa-solid fa-gear',
    children: [
      { id: 'rest-settings', label: 'Restaurant', tabLabel: 'Restaurant Settings', icon: 'fa-solid fa-store', path: '/dashboard/restaurant/settings', component: markRaw(RestaurantSettings) },
      { id: 'general-settings', label: 'General', tabLabel: 'General Settings', icon: 'fa-solid fa-sliders-h', path: '/dashboard/settings/general', component: markRaw(GeneralSettings) },
      { id: 'expense-categories', label: 'Expense Categories', tabLabel: 'Expense Categories', icon: 'fa-solid fa-coins', path: '/dashboard/settings/categories/expense', component: markRaw(ExpenseCategoriesSettings) },
    ],
  },
];

const restaurantMenuItems = computed<any[]>(() => {
  if (authStore.isSuperAdmin) return RESTAURANT_MENU_ITEMS;
  return RESTAURANT_MENU_ITEMS
    .map((item: any) => item.children
      ? { ...item, children: item.children.filter((c: any) => hasPermissionForMenuItem(c.id)) }
      : item)
    .filter((item: any) => item.id === 'dashboard'
      || (item.children ? item.children.length > 0 : hasPermissionForMenuItem(item.id)));
});

const filteredMenuItems = computed(() => {
  if (shopType.value === 'restaurant') return restaurantMenuItems.value;

  let items = [...BASE_MENU_ITEMS];

  const productsIndex = items.findIndex(item => item.id === 'products');
  if (productsIndex !== -1) {
    items[productsIndex] = {
      ...items[productsIndex],
      children: productsChildren.value,
    };
  }

  const reportsIndex = items.findIndex(item => item.id === 'reports');
  if (reportsIndex !== -1) {
    items[reportsIndex] = {
      ...items[reportsIndex],
      children: reportsChildren.value,
    };
  }

  const settingsIndex = items.findIndex(item => item.id === 'settings');
  if (settingsIndex !== -1) {
    items[settingsIndex] = {
      ...items[settingsIndex],
      children: settingsChildren.value,
    };
  }

  // Super Admin sees everything (bypass all checks)
  if (authStore.isSuperAdmin) {
    return items;
  }

  // For other roles: Check both shop modules AND user permissions
  return items.filter(item => {
    // Dashboard is always visible
    if (item.id === 'dashboard') return true;
    
    // Check if module is enabled for this shop
    const isModuleEnabled = enabledModules.value.includes(item.id);
    
    // Check if user has permission for this module
    const hasUserPermission = hasPermissionForMenuItem(item.id);
    
    // For parent items with children
    if (item.children && item.children.length > 0) {
      // Filter children that are accessible (shop enabled + user permission)
      const accessibleChildren = item.children.filter(child => {
        const isChildEnabled = enabledModules.value.includes(child.id) || 
                              enabledModules.value.includes(item.id);
        const hasChildPermission = hasPermissionForMenuItem(child.id);
        // Special case: products-list should always show if products is accessible
        if (child.id === 'products-list') {
          return isChildEnabled && hasChildPermission;
        }
        return isChildEnabled && hasChildPermission;
      });
      
      // Show parent if it has any accessible children OR if the parent itself is accessible
      return isModuleEnabled && hasUserPermission && accessibleChildren.length > 0;
    }
    
    // For leaf items: both conditions must be true
    return isModuleEnabled && hasUserPermission;
  });
});

function hasPermissionForMenuItem(menuId: string): boolean {
    if (authStore.isSuperAdmin) return true;

    const permissionMap: Record<string, string> = {
        'dashboard': 'dashboard.view',
        'pos': 'sales.view',
        'products': 'products.view',
        'products-list': 'products.view',
        'products-damaged': 'damaged-items.view',
        'products-import': 'products.create',
        'purchases': 'purchases.view',
        'purchases-list': 'purchases.view',
        'purchases-create': 'purchases.create',
        'suppliers': 'suppliers.view',
        'customers': 'customers.view',
        'customers-list': 'customers.view',
        'customers-receipts': 'customer-receipts.view',
        'expenses': 'expenses.view',
        'reports': 'reports.view',
        'report-daily-cashflow': 'reports.view',
        'report-profit-analysis': 'reports.view',
        'settings': 'settings.view',
        'general-settings': 'settings.view',
        'location-settings': 'settings.view',
        'product-categories': 'settings.view',
        'expense-categories': 'settings.view',
        'brand-settings': 'settings.view',
        // Restaurant module
        'rest-pos': 'restaurant-pos.view',
        'rest-orders': 'restaurant-orders.view',
        'rest-kitchen': 'restaurant-kitchen.view',
        'rest-menu': 'restaurant-menu.view',
        'rest-reports': 'restaurant-reports.view',
        'rest-payment-history': 'restaurant-reports.view',
        'rest-business': 'restaurant-reports.view',
        'rest-settings': 'restaurant-settings.view',
        'staff-list': 'staff.view',
        'staff-attendance': 'staff-attendance.view',
        'staff-salaries': 'staff-salaries.view',
        'inventory': 'inventory.view',
        'inv-items': 'inventory.view',
        'inv-stock-in': 'inventory-stock-in.create',
        'inv-history': 'inventory.view',
    };
    
    const requiredPermission = permissionMap[menuId];
    if (!requiredPermission) return false;

    // Same check as everywhere else (role of the user in the selected shop);
    // updates by itself when the user's permissions are refreshed.
    return can(requiredPermission);
}
// ============================================================
// USER INITIALS
// ============================================================
const userInitials = computed(() => {
  const name = authStore.user?.name || '';
  const parts = name.split(' ');
  if (parts.length >= 2) {
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }
  return name.substring(0, 2).toUpperCase();
});

// ============================================================
// LOAD ENABLED MODULES
// ============================================================
function loadEnabledModules() {
  const shopId = shopStore.currentShopId;
  if (!shopId) {
    enabledModules.value = ['dashboard', 'pos', 'products', 'customers', 'suppliers', 'purchases', 'expenses', 'transactions', 'reports', 'settings'];
    return;
  }

  const saved = localStorage.getItem(`shop_modules_${shopId}`);
  if (saved) {
    try {
      const parsed = JSON.parse(saved);
      // Ensure purchases and expenses are included if not present
      if (!parsed.includes('purchases')) {
        parsed.push('purchases');
      }
      if (!parsed.includes('expenses')) {
        parsed.push('expenses');
      }
      enabledModules.value = parsed;
    } catch (e) {
      enabledModules.value = ['dashboard', 'pos', 'products', 'customers', 'suppliers', 'purchases', 'expenses', 'transactions', 'reports', 'settings'];
    }
  } else {
    enabledModules.value = ['dashboard', 'pos', 'products', 'customers', 'suppliers', 'purchases', 'expenses', 'transactions', 'reports', 'settings'];
  }
}
// ============================================================
// SIDEBAR METHODS
// ============================================================
function toggleSidebar() {
  collapsed.value = !collapsed.value;
  try { localStorage.setItem(SIDEBAR_KEY, collapsed.value ? '1' : '0'); } catch { /* private mode */ }
  emit('toggle');
}

function goToAdmin() {
  router.push('/admin');
}

function handleMenuClick(item: any) {
  if (item.children && item.children.length > 0) {
    // Open sidebar: a group only expands / collapses, it never opens a page by itself
    if (!collapsed.value) {
      activeParent.value = activeParent.value === item.id ? null : item.id;
      return;
    }
    if (activeParent.value === item.id) {
      activeParent.value = null;
    } else {
      activeParent.value = item.id;
      const hasActiveChild = item.children.some((child: any) =>
        tabStore.tabs.find((t: any) => t.id === child.id)
      );
      if (!hasActiveChild && item.children.length > 0) {
        openTab(item.children[0]);
      }
    }
  } else {
    activeParent.value = null;
    openTab(item);
  }
}

function openTab(item: any) {
  emit('open-tab', item);
}

function handleItemHover(item: any, event: MouseEvent) {
  // Flyout menus / tooltips only when collapsed; when open, labels and sub-items are already visible
  if (!collapsed.value) { emit('hover-leave'); return; }
  emit('hover-item', item, event);
}
function handleNavLeave() {
  emit('hover-leave');
}

function handleLogout() {
  emit('logout');
}

// ============================================================
// WATCHERS & LIFECYCLE
// ============================================================
watch(() => shopStore.currentShopId, () => {
  loadEnabledModules();
});

onMounted(() => {
  loadEnabledModules();
});

defineExpose({
  toggleSidebar,
  collapsed,
});

</script>

<style scoped>
aside { z-index: 20; }
</style>