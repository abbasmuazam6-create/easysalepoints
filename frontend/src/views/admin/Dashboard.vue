<template>
  <div class="admin-dashboard">
    <!-- Page Header -->
    <div class="page-header">
      <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Welcome back, {{ authStore.user?.name || 'Admin' }}!</p>
      </div>
      <div class="header-actions">
        <button class="btn-refresh" @click="loadDashboard" :disabled="loading">
          <font-awesome-icon icon="fa-solid fa-rotate" :class="{ 'spin': loading }" />
          <span>{{ loading ? 'Refreshing...' : 'Refresh' }}</span>
        </button>
        <span class="last-updated">Updated: {{ lastUpdated }}</span>
      </div>
    </div>

    <!-- Loading State -->
    <LoadingSpinner v-if="loading" />

    <!-- Stats Grid -->
    <div v-else class="stats-grid">
      <div class="stat-card" v-for="stat in statCards" :key="stat.key">
        <div class="stat-icon-wrapper" :class="stat.color">
          <font-awesome-icon :icon="stat.icon" class="stat-icon" />
        </div>
        <div class="stat-content">
          <span class="stat-value">{{ stat.value }}</span>
          <span class="stat-label">{{ stat.label }}</span>
          <span class="stat-sub" v-if="stat.sub">{{ stat.sub }}</span>
        </div>
      </div>
    </div>

    <!-- Recent Activity -->
    <div class="recent-grid">
      <!-- Recent Shops -->
      <div class="recent-card">
        <div class="recent-header">
          <h3>Recent Shops</h3>
          <span class="recent-count">{{ stats.recent_shops?.length || 0 }}</span>
        </div>
        <div v-if="!stats.recent_shops || stats.recent_shops.length === 0" class="empty-state">
          <p>No shops created yet</p>
        </div>
        <div v-else class="recent-list">
          <div v-for="shop in stats.recent_shops" :key="shop.id" class="recent-item">
            <div class="recent-item-info">
              <span class="recent-item-name">{{ shop.name }}</span>
              <span class="recent-item-meta">{{ shop.shop_type?.name || 'No Type' }}</span>
            </div>
            <div class="recent-item-right">
              <span class="recent-item-date">{{ formatDate(shop.created_at) }}</span>
              <span class="status-badge" :class="shop.is_active ? 'active' : 'inactive'">
                {{ shop.is_active ? 'Active' : 'Inactive' }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Users -->
      <div class="recent-card">
        <div class="recent-header">
          <h3>Recent Users</h3>
          <span class="recent-count">{{ stats.recent_users?.length || 0 }}</span>
        </div>
        <div v-if="!stats.recent_users || stats.recent_users.length === 0" class="empty-state">
          <p>No users created yet</p>
        </div>
        <div v-else class="recent-list">
          <div v-for="user in stats.recent_users" :key="user.id" class="recent-item">
            <div class="recent-item-info">
              <span class="recent-item-name">{{ user.name }}</span>
              <span class="recent-item-meta">{{ user.email }}</span>
            </div>
            <div class="recent-item-right">
              <span class="recent-item-date">{{ formatDate(user.created_at) }}</span>
              <span class="status-badge" :class="user.is_active ? 'active' : 'inactive'">
                {{ user.is_active ? 'Active' : 'Inactive' }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
      <h4>Quick Actions</h4>
      <div class="action-buttons">
        <button 
          v-for="action in quickActions" 
          :key="action.key"
          class="action-btn" 
          :class="action.color"
          @click="action.handler"
        >
          <font-awesome-icon :icon="action.icon" />
          <span>{{ action.label }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import { adminApi } from '@/api/admin';

const router = useRouter();
const authStore = useAuthStore();

// ============================================================
// STATE
// ============================================================
const loading = ref(false);
const stats = ref<any>({
  total_shops: 0,
  active_shops: 0,
  total_users: 0,
  admin_users: 0,
  shop_admin_users: 0,
  total_shop_types: 0,
  total_products: 0,
  recent_shops: [],
  recent_users: [],
});
const lastUpdated = ref('');

// ============================================================
// COMPUTED - Stat Cards
// ============================================================
const statCards = computed(() => {
  return [
    {
      key: 'shops',
      icon: 'fa-solid fa-store',
      color: 'blue',
      value: stats.value.total_shops || 0,
      label: 'Total Shops',
      sub: `${stats.value.active_shops || 0} active • ${(stats.value.total_shops || 0) - (stats.value.active_shops || 0)} inactive`
    },
    {
      key: 'users',
      icon: 'fa-solid fa-users',
      color: 'green',
      value: stats.value.total_users || 0,
      label: 'Total Users',
      sub: `${stats.value.admin_users || 0} admins • ${stats.value.shop_admin_users || 0} shop admins`
    },
    {
      key: 'types',
      icon: 'fa-solid fa-tags',
      color: 'orange',
      value: stats.value.total_shop_types || 0,
      label: 'Shop Types',
      sub: 'Available categories'
    },
    {
      key: 'products',
      icon: 'fa-solid fa-boxes',
      color: 'teal',
      value: stats.value.total_products || 0,
      label: 'Total Products',
      sub: 'Across all shops'
    }
  ];
});

// ============================================================
// COMPUTED - Quick Actions
// ============================================================
const quickActions = computed(() => {
  return [
    {
      key: 'shops',
      label: 'Manage Shops',
      icon: 'fa-solid fa-store',
      color: 'primary',
      handler: () => router.push('/admin/shops')
    },
    {
      key: 'users',
      label: 'Manage Users',
      icon: 'fa-solid fa-users',
      color: 'success',
      handler: () => router.push('/admin/users')
    },
    {
      key: 'types',
      label: 'Shop Types',
      icon: 'fa-solid fa-tags',
      color: 'warning',
      handler: () => router.push('/admin/shop-types')
    },
    {
      key: 'features',
      label: 'Features',
      icon: 'fa-solid fa-crown',
      color: 'info',
      handler: () => router.push('/admin/features')
    }
  ];
});

// ============================================================
// METHODS
// ============================================================
function formatDate(date: string) {
  if (!date) return '-';
  return new Date(date).toLocaleString();
}

function updateLastUpdated() {
  const now = new Date();
  lastUpdated.value = now.toLocaleString();
}

async function loadDashboard() {
  if (loading.value) return;
  loading.value = true;
  try {
    const response = await adminApi.getDashboard();
    stats.value = response.data.data || {};
    updateLastUpdated();
  } catch (error) {
    console.error('Failed to load dashboard:', error);
  } finally {
    loading.value = false;
  }
}

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(() => {
  loadDashboard();
});
</script>

<style scoped>
/* ============================================================
   DASHBOARD STYLES
   ============================================================ */
.admin-dashboard {
  padding: 0;
}

/* Page Header */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 24px;
  flex-wrap: wrap;
  gap: 12px;
}

.page-title {
  font-size: 24px;
  font-weight: 700;
  color: #1a2332;
  margin: 0 0 4px 0;
}

.page-subtitle {
  font-size: 14px;
  color: #6b7280;
  margin: 0;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.btn-refresh {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  cursor: pointer;
  font-size: 13px;
  color: #374151;
  transition: all 0.2s;
}
.btn-refresh:hover {
  background: #f9fafb;
  border-color: #d1d5db;
}
.btn-refresh:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.btn-refresh .spin {
  animation: spin 1s linear infinite;
}

.last-updated {
  font-size: 12px;
  color: #9ca3af;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.stat-card {
  background: white;
  border-radius: 12px;
  padding: 20px 24px;
  display: flex;
  align-items: center;
  gap: 16px;
  border: 1px solid #e5e7eb;
  transition: all 0.2s;
}
.stat-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.06);
}

.stat-icon-wrapper {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 20px;
}
.stat-icon-wrapper.blue {
  background: #eff6ff;
  color: #3b82f6;
}
.stat-icon-wrapper.green {
  background: #ecfdf5;
  color: #10b981;
}
.stat-icon-wrapper.orange {
  background: #fffbeb;
  color: #f59e0b;
}
.stat-icon-wrapper.teal {
  background: #f0fdf4;
  color: #059669;
}

.stat-icon {
  width: 20px;
  height: 20px;
}

.stat-content {
  flex: 1;
  min-width: 0;
}

.stat-value {
  font-size: 28px;
  font-weight: 700;
  color: #1a2332;
  display: block;
  line-height: 1.2;
}

.stat-label {
  font-size: 13px;
  color: #6b7280;
  font-weight: 500;
}

.stat-sub {
  font-size: 11px;
  color: #9ca3af;
  display: block;
  margin-top: 2px;
}

/* Recent Grid */
.recent-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  margin-bottom: 24px;
}

.recent-card {
  background: white;
  border-radius: 12px;
  border: 1px solid #e5e7eb;
  overflow: hidden;
}

.recent-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 14px 20px;
  border-bottom: 1px solid #f3f4f6;
}

.recent-header h3 {
  font-size: 15px;
  font-weight: 600;
  color: #1a2332;
  margin: 0;
}

.recent-count {
  font-size: 12px;
  color: #6b7280;
  background: #f3f4f6;
  padding: 2px 10px;
  border-radius: 12px;
}

.empty-state {
  padding: 30px;
  text-align: center;
  color: #9ca3af;
  font-size: 14px;
}
.empty-state p {
  margin: 0;
}

.recent-list {
  padding: 4px 0;
}

.recent-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 20px;
  border-bottom: 1px solid #f9fafb;
  transition: all 0.2s;
}
.recent-item:hover {
  background: #f9fafb;
}
.recent-item:last-child {
  border-bottom: none;
}

.recent-item-info {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.recent-item-name {
  font-size: 14px;
  font-weight: 500;
  color: #1a2332;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.recent-item-meta {
  font-size: 12px;
  color: #6b7280;
}

.recent-item-right {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-shrink: 0;
}

.recent-item-date {
  font-size: 11px;
  color: #9ca3af;
  white-space: nowrap;
}

/* Status Badges */
.status-badge {
  padding: 2px 12px;
  border-radius: 12px;
  font-size: 10px;
  font-weight: 500;
  white-space: nowrap;
}
.status-badge.active {
  background: #ecfdf5;
  color: #10b981;
}
.status-badge.inactive {
  background: #fef2f2;
  color: #ef4444;
}

/* Quick Actions */
.quick-actions {
  background: white;
  border-radius: 12px;
  padding: 20px 24px;
  border: 1px solid #e5e7eb;
}

.quick-actions h4 {
  margin: 0 0 16px 0;
  font-size: 15px;
  font-weight: 600;
  color: #1a2332;
}

.action-buttons {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.action-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 20px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
  transition: all 0.2s;
  color: white;
}
.action-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}
.action-btn.primary {
  background: #3b82f6;
}
.action-btn.primary:hover {
  background: #2563eb;
}
.action-btn.success {
  background: #10b981;
}
.action-btn.success:hover {
  background: #059669;
}
.action-btn.warning {
  background: #f59e0b;
}
.action-btn.warning:hover {
  background: #d97706;
}
.action-btn.info {
  background: #8b5cf6;
}
.action-btn.info:hover {
  background: #7c3aed;
}

/* Animations */
@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

/* Responsive */
@media (max-width: 1024px) {
  .recent-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .page-header {
    flex-direction: column;
    align-items: stretch;
  }
  .header-actions {
    flex-wrap: wrap;
  }
  .stats-grid {
    grid-template-columns: 1fr 1fr;
  }
  .action-buttons {
    flex-direction: column;
  }
  .action-btn {
    justify-content: center;
  }
}

@media (max-width: 480px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }
  .stat-card {
    padding: 16px;
  }
  .recent-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
  }
  .recent-item-right {
    width: 100%;
    justify-content: space-between;
  }
}
</style>