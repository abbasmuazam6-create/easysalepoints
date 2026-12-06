<template>
  <div class="dashboard-shell">
    <div class="dashboard-wrapper">
      <!-- Header -->
      <header class="dashboard-header">
        <div class="header-titles">
          <div class="header-badge">
            <span class="status-dot"></span>
            <span>Live</span>
          </div>
          <h1 class="page-title">{{ pageTitle }}</h1>
          <p class="page-subtitle">{{ pageSubtitle }}</p>
        </div>
        <div class="header-actions">
          <button class="btn-secondary" @click="loadDashboard" :disabled="loading">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" :class="{ spin: loading }">
              <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
            </svg>
            {{ loading ? 'Loading...' : 'Refresh' }}
          </button>
          <button class="btn-primary" @click="openDemandModal" v-if="showRecordEntry">
            <span>+</span>
            Record Entry
          </button>
        </div>
      </header>

      <!-- Shop Selector & Date Range (Dashboard only) -->
      <div class="selector-bar" v-if="showShopSelector">
        <ShopSelector
          v-if="availableShops.length > 0"
          :shops="availableShops"
          :selected-ids="selectedShopIds"
          @update:selected-ids="selectedShopIds = $event"
          @change="onShopChange"
        />
        <DateRangeFilter
          :from-date="fromDate"
          :to-date="toDate"
          @update:from-date="fromDate = $event"
          @update:to-date="toDate = $event"
          @apply="onFilterApply"
          :loading="loading"
        />
        <span class="selected-shops-info" v-if="selectedShopIds.length > 0">
          {{ selectedShopIds.length }} shop{{ selectedShopIds.length > 1 ? 's' : '' }} selected
        </span>
      </div>

      <!-- Global Date Filter -->
      <div v-else class="filter-bar-simple">
        <DateRangeFilter
          :from-date="fromDate"
          :to-date="toDate"
          @update:from-date="fromDate = $event"
          @update:to-date="toDate = $event"
          @apply="onFilterApply"
          :loading="loading"
        />
      </div>

      <!-- KPI Cards -->
      <KPICards :stats="stats" :role="userRole" />

      <!-- Charts Row -->
      <div class="grid-two-col">
        <div class="panel-card">
          <div class="panel-header">
            <div>
              <h3 class="panel-title">Sales vs Expenses</h3>
              <p class="panel-subtitle">{{ selectedShopIds.length }} shop(s) combined</p>
            </div>
          </div>
          <div class="panel-body" v-if="showSalesChart">
            <SalesExpensesChart :data="chartData.sales_expenses" />
          </div>
        </div>

        <div class="panel-card" v-if="showRevenueCategory">
          <div class="panel-header">
            <div>
              <h3 class="panel-title">Revenue by Category</h3>
              <p class="panel-subtitle">Combined sales distribution</p>
            </div>
          </div>
          <div class="panel-body">
            <RevenueByCategory :data="chartData.revenue_by_category" />
          </div>
        </div>
      </div>

      <!-- Top Products -->
      <div class="panel-card" v-if="showTopProducts">
        <div class="panel-header">
          <div>
            <h3 class="panel-title">Top Selling Products</h3>
            <p class="panel-subtitle">Combined across selected shops</p>
          </div>
        </div>
        <div class="panel-body">
          <TopProducts :data="chartData.top_products" :shop-type="currentShopType" />
        </div>
      </div>

      <!-- Shop Comparison -->
      <div class="panel-card" v-if="showShopComparison">
        <div class="panel-header">
          <div>
            <h3 class="panel-title">Shop Comparison</h3>
            <p class="panel-subtitle">{{ shopComparison.length }} shops compared</p>
          </div>
          <div class="segmented-control">
            <button class="segment-btn" :class="{ active: comparisonView === 'chart' }" @click="comparisonView = 'chart'">
              Chart
            </button>
            <button class="segment-btn" :class="{ active: comparisonView === 'table' }" @click="comparisonView = 'table'">
              Table
            </button>
          </div>
        </div>
        <div class="panel-body">
          <ShopComparison 
            v-if="shopComparison.length > 0"
            :data="shopComparison" 
            :view="comparisonView"
          />
          <div v-else class="empty-state">No shops selected</div>
        </div>
      </div>

      <!-- Tables Row -->
      <div class="grid-two-col">
        <div class="panel-card" v-if="showDailyCashflow">
          <div class="panel-header">
            <h3 class="panel-title">Daily Cashflow</h3>
            <p class="panel-subtitle">Combined cashflow</p>
          </div>
          <div class="panel-body flush">
            <DailyCashflow :data="tableData.cashflow" />
          </div>
        </div>

        <div class="panel-card" v-if="showRecentSales">
          <div class="panel-header">
            <h3 class="panel-title">Recent Sales</h3>
            <p class="panel-subtitle">Combined recent sales</p>
          </div>
          <div class="panel-body flush">
            <RecentSales :data="tableData.recent_sales" />
          </div>
        </div>
      </div>

      <!-- Alerts Row -->
      <div class="grid-two-col">
        <div class="panel-card" v-if="showCustomerDemand">
          <div class="panel-header">
            <h3 class="panel-title">Customer Demand</h3>
          </div>
          <div class="panel-body flush">
            <CustomerDemand
              :data="tableData.customer_demand"
              @edit="editDemand"
              @delete="deleteDemand"
            />
          </div>
        </div>

        <div class="panel-card danger-card" v-if="showLowStock">
          <div class="panel-header">
            <h3 class="panel-title">Low Stock Alerts</h3>
            <span class="status-indicator danger" v-if="tableData.low_stock.length > 0">
              <span class="pulse-dot"></span>
              {{ tableData.low_stock.length }} items
            </span>
          </div>
          <div class="panel-body flush">
            <LowStockAlert :data="tableData.low_stock" />
          </div>
        </div>
      </div>

      <!-- Business Insights -->
      <div class="panel-card" v-if="showBusinessInsights">
        <div class="panel-header">
          <div>
            <h3 class="panel-title">Business Insights</h3>
            <p class="panel-subtitle">Combined business summary</p>
          </div>
        </div>
        <div class="panel-body">
          <BusinessInsights :stats="stats" />
        </div>
      </div>

      <!-- Admin Panel Link -->
      <div v-if="showAdminLink" class="admin-link-wrapper">
        <router-link to="/admin" class="admin-link">
          Go to Admin Panel →
        </router-link>
      </div>

      <!-- Customer Demand Modal -->
      <CustomerDemandModal
        v-if="showDemandModal"
        :show="showDemandModal"
        :edit-data="editingDemand"
        :categories="categories"
        @close="closeDemandModal"
        @save="saveDemand"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { useAuthStore } from '@/stores/auth';
import { useShopStore } from '@/stores/shop';
import { useDashboardStore } from '@/stores/dashboard';
import { useToastStore } from '@/stores/toast';
import { usePermissions } from '@/composables/usePermissions';

// Components
import DateRangeFilter from './components/DateRangeFilter.vue';
import ShopSelector from './components/ShopSelector.vue';
import KPICards from './components/KPICards.vue';
import SalesExpensesChart from './components/SalesExpensesChart.vue';
import RevenueByCategory from './components/RevenueByCategory.vue';
import TopProducts from './components/TopProducts.vue';
import ShopComparison from './components/ShopComparison.vue';
import DailyCashflow from './components/DailyCashflow.vue';
import RecentSales from './components/RecentSales.vue';
import CustomerDemand from './components/CustomerDemand.vue';
import LowStockAlert from './components/LowStockAlert.vue';
import BusinessInsights from './components/BusinessInsights.vue';
import CustomerDemandModal from './components/CustomerDemandModal.vue';

const authStore = useAuthStore();
const shopStore = useShopStore();
const dashboardStore = useDashboardStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// State
const loading = ref(false);
const fromDate = ref(new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0]);
const toDate = ref(new Date().toISOString().split('T')[0]);
const selectedShopIds = ref<number[]>([]);
const comparisonView = ref<'chart' | 'table'>('chart');
const showDemandModal = ref(false);
const editingDemand = ref<any>(null);
const categories = ref<any[]>([]);

// Computed
// Account roles (super_admin / executive / regular) are on the user; shop roles
// (shop_admin, manager, cashier, ...) are on the assignment to the selected shop.
const { can } = usePermissions();
const userRole = computed(() => {
  const roles = authStore.user?.roles || [];
  if (roles.includes('super_admin')) return 'super_admin';
  if (roles.includes('executive')) return 'executive';
  const assignment = authStore.user?.shop_assignments?.find((a: any) => a.shop_id === shopStore.currentShopId);
  return assignment?.role?.slug || 'viewer';
});

const currentShopType = computed(() => shopStore.currentShopType || 'auto-parts');

const isAdmin = computed(() => ['super_admin', 'executive', 'shop_admin'].includes(userRole.value));
const isManager = computed(() => userRole.value === 'manager');

// ✅ All assigned shops for the user (regardless of main dropdown)
const availableShops = computed(() => {
  return shopStore.availableShops || [];
});

const pageTitle = computed(() => {
  if (userRole.value === 'super_admin') return 'Super Admin Dashboard';
  if (userRole.value === 'executive') return 'Executive Dashboard';
  return 'Dashboard';
});

const pageSubtitle = computed(() => {
  const count = selectedShopIds.value.length;
  const total = availableShops.value.length;
  if (count === 0) return 'Select shops to view data';
  if (count === total && total > 0) return `Showing all ${total} assigned shop${total > 1 ? 's' : ''}`;
  return `Showing ${count} of ${total} assigned shop${total > 1 ? 's' : ''}`;
});

// ✅ Shop selector shows if user has multiple assigned shops
const showShopSelector = computed(() => {
  return availableShops.value.length > 1;
});

const showRecordEntry = computed(() => isAdmin.value || isManager.value || can('sales.create'));
const showAdminLink = computed(() => userRole.value === 'super_admin');

// Section visibility
// Each section follows the permissions of the user's role (updates when the role changes)
const canReports = computed(() => isAdmin.value || can('reports.view'));
const showSalesChart = computed(() => canReports.value);
const showRevenueCategory = computed(() => canReports.value);
const showTopProducts = computed(() => canReports.value);
const showShopComparison = computed(() => {
  return selectedShopIds.value.length > 1;
});
const showDailyCashflow = computed(() => canReports.value);
const showRecentSales = computed(() => isAdmin.value || can('sales.view'));
const showCustomerDemand = computed(() => isAdmin.value || can('customers.view'));
const showLowStock = computed(() => isAdmin.value || can('products.view'));
const showBusinessInsights = computed(() => canReports.value);

// Store data
const stats = computed(() => dashboardStore.stats);
const chartData = computed(() => dashboardStore.charts);
const tableData = computed(() => dashboardStore.tables);
const shopComparison = computed(() => dashboardStore.shopComparison);

// ============================================================
// ✅ MAIN DASHBOARD LOAD - INDEPENDENT OF MAIN DROPDOWN
// ============================================================
async function loadDashboard() {
  loading.value = true;
  try {
    // ✅ Get shop IDs from DASHBOARD SELECTOR (not main dropdown)
    let shopIds = [...selectedShopIds.value];
    
    // If no shops selected, use ALL available shops
    if (shopIds.length === 0) {
      shopIds = availableShops.value.map(s => s.id);
      // Update selector to show all selected
      selectedShopIds.value = shopIds;
    }

    if (shopIds.length === 0) {
      console.warn('No shops available for dashboard');
      loading.value = false;
      return;
    }

    const params: any = {
      from_date: fromDate.value,
      to_date: toDate.value,
      shop_ids: shopIds.join(','),
    };


    // ✅ Fetch combined dashboard data
    await dashboardStore.fetchDashboard(params);

    // ✅ Fetch shop comparison
    await dashboardStore.fetchShopComparison({
      shop_ids: shopIds,
      from_date: fromDate.value,
      to_date: toDate.value,
    });

  } catch (error) {
    console.error('Dashboard load error:', error);
    showToast('Failed to load dashboard data', 'error');
  } finally {
    loading.value = false;
  }
}

// ============================================================
// ✅ SHOP SELECTOR CHANGE - ONLY UPDATES DASHBOARD
// ============================================================
function onShopChange(ids: number[]) {
  selectedShopIds.value = ids;
  
  // ✅ Just reload dashboard with new selection
  // ✅ DO NOT change the main shop dropdown
  loadDashboard();
}

function onFilterApply() {
  loadDashboard();
}

// ============================================================
// DEMAND MODAL METHODS
// ============================================================
function openDemandModal() {
  editingDemand.value = null;
  showDemandModal.value = true;
}

function editDemand(item: any) {
  editingDemand.value = item;
  showDemandModal.value = true;
}

function closeDemandModal() {
  showDemandModal.value = false;
  editingDemand.value = null;
}

async function saveDemand(data: any) {
  try {
    if (editingDemand.value) {
      await dashboardStore.updateDemand(editingDemand.value.id, data);
      showToast('Demand updated successfully', 'success');
    } else {
      await dashboardStore.createDemand(data);
      showToast('Demand added successfully', 'success');
    }
    closeDemandModal();
    await loadDashboard();
  } catch (error) {
    showToast('Failed to save demand', 'error');
  }
}

async function deleteDemand(id: number) {
  if (!confirm('Are you sure you want to delete this demand?')) return;
  try {
    await dashboardStore.deleteDemand(id);
    showToast('Demand deleted', 'success');
    await loadDashboard();
  } catch (error) {
    showToast('Failed to delete demand', 'error');
  }
}

// ============================================================
// ✅ WATCHERS - INDEPENDENT OF MAIN DROPDOWN
// ============================================================

// ✅ Only watch dashboard selector changes
watch(() => selectedShopIds.value, (newIds) => {
}, { deep: true });

// ✅ DO NOT watch shopStore.currentShopId - it should not affect dashboard

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(async () => {
  // Ensure shops are loaded
  if (shopStore.shops.length === 0) {
    await shopStore.fetchShops(true);
  }
  
  // ✅ Select ALL available shops by default
  if (selectedShopIds.value.length === 0 && availableShops.value.length > 0) {
    selectedShopIds.value = availableShops.value.map(s => s.id);
  }
  
  // Load dashboard (will use selectedShopIds, not main dropdown)
  await loadDashboard();
});
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

.dashboard-shell {
  min-height: 100vh;
  background-color: #f8fafc;
  background-image: radial-gradient(#e2e8f0 0.8px, transparent 0.8px);
  background-size: 24px 24px;
  color: #0f172a;
  font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  padding: 20px 24px;
  box-sizing: border-box;
}

.dashboard-wrapper {
  max-width: 1440px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

/* Header */
.dashboard-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  padding-bottom: 4px;
}

.header-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: #ecfdf5;
  border: 1px solid #a7f3d0;
  padding: 2px 8px;
  border-radius: 99px;
  font-size: 9px;
  font-weight: 700;
  color: #047857;
  margin-bottom: 4px;
}

.status-dot {
  width: 5px;
  height: 5px;
  background: #10b981;
  border-radius: 50%;
  box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
}

.page-title {
  font-size: 20px;
  font-weight: 800;
  color: #0f172a;
  margin: 0;
  letter-spacing: -0.02em;
}

.page-subtitle {
  font-size: 11px;
  color: #64748b;
  margin: 2px 0 0 0;
  font-weight: 500;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn-primary {
  background: #059669;
  color: #fff;
  border: none;
  padding: 6px 14px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  transition: background 0.2s;
}

.btn-primary:hover {
  background: #047857;
}

.btn-secondary {
  background: #fff;
  color: #334155;
  border: 1px solid #e2e8f0;
  padding: 6px 12px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  transition: all 0.2s;
}

.btn-secondary:hover {
  background: #f8fafc;
  border-color: #cbd5e1;
}

/* Filter Bar */
.selector-bar {
  display: flex;
  align-items: center;
  gap: 12px;
  background: #fff;
  padding: 6px 12px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  flex-wrap: wrap;
}

.selector-bar .selected-shops-info {
  font-size: 10px;
  color: #64748b;
  font-weight: 500;
  margin-left: auto;
  white-space: nowrap;
}

.filter-bar-simple {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  background: #fff;
  padding: 6px 12px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
}

/* Grids */
.grid-two-col {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
}

/* Panel Cards */
.panel-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.danger-card {
  border-color: #fecaca;
}

.panel-header {
  padding: 12px 16px;
  border-bottom: 1px solid #f1f5f9;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.panel-title {
  font-size: 13px;
  font-weight: 700;
  color: #0f172a;
  margin: 0;
}

.panel-subtitle {
  font-size: 10px;
  color: #64748b;
  margin: 1px 0 0 0;
}

.panel-body {
  padding: 14px 16px;
  flex: 1;
}

.panel-body.flush {
  padding: 0;
}

/* Segmented Control */
.segmented-control {
  display: flex;
  background: #f1f5f9;
  padding: 2px;
  border-radius: 6px;
  gap: 2px;
}

.segment-btn {
  border: none;
  background: transparent;
  padding: 3px 10px;
  font-size: 9px;
  font-weight: 600;
  color: #64748b;
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.15s;
}

.segment-btn.active {
  background: #fff;
  color: #059669;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
}

/* Status Indicator */
.status-indicator.danger {
  font-size: 9px;
  font-weight: 700;
  background: #fef2f2;
  color: #dc2626;
  padding: 2px 8px;
  border-radius: 99px;
  border: 1px solid #fee2e2;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.pulse-dot {
  width: 5px;
  height: 5px;
  background: #ef4444;
  border-radius: 50%;
  animation: pulse 1.8s infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.4; transform: scale(1.3); }
}

/* Admin Link */
.admin-link-wrapper {
  text-align: center;
  padding: 4px 0;
}

.admin-link {
  color: #059669;
  font-size: 11px;
  font-weight: 600;
  text-decoration: none;
  padding: 4px 12px;
  border: 1px solid #a7f3d0;
  border-radius: 6px;
  background: #ecfdf5;
  transition: all 0.2s;
}

.admin-link:hover {
  background: #d1fae5;
  border-color: #6ee7b7;
}

.spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.empty-state {
  text-align: center;
  color: #94a3b8;
  font-size: 11px;
  padding: 20px 0;
}

/* Responsive */
@media (max-width: 1024px) {
  .grid-two-col {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .dashboard-shell {
    padding: 12px;
  }
  
  .dashboard-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
  }
  
  .selector-bar {
    flex-direction: column;
    align-items: stretch;
  }
  
  .selector-bar .selected-shops-info {
    margin-left: 0;
    text-align: center;
  }
  
  .filter-bar-simple {
    justify-content: stretch;
  }
}
</style>