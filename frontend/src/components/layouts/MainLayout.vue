<template>
  <!-- Loading Overlay -->
  <div
    v-if="isLoading"
    class="fixed inset-0 z-[9999] flex items-center justify-center bg-white/95 backdrop-blur-sm transition-opacity"
  >
    <LoadingSpinner :logo="shopLogo || '/logo.png'" size="lg" text="Loading your shop..." />
  </div>

  <!-- Main Layout -->
  <div v-else class="flex h-screen bg-[#f4f6f8]">
    <!-- Sidebar -->
    <AppSidebar
      ref="sidebarRef"
      :shop-logo="shopLogo"
      :logo-loading="logoLoading"
      @toggle="handleSidebarToggle"
      @logout="handleLogout"
      @open-tab="openTab"
      @hover-item="handleHoverItem"
      @hover-leave="handleHoverLeave"
    />

<!-- Child Menu (for items with children) -->
<div
  v-if="hoveredItem && hoveredItem.children && hoveredItem.children.length > 0"
  class="child-menu-container fixed z-[100]"
  :style="childMenuStyle"
  @mouseenter="handleChildEnter"
  @mouseleave="handleChildLeave"
>
  <div class="bg-emerald-700 text-white rounded-lg shadow-xl border border-emerald-600 min-w-[180px]">
    <div class="p-1.5 border-b border-emerald-700">
      <span class="text-[10px] font-semibold text-emerald-300 px-2">{{ hoveredItem?.label }}</span>
    </div>
    <div class="p-1 space-y-0.5">
      <button
        v-for="child in hoveredItem?.children || []"
        :key="child.id"
        @click="openTab(child)"
        class="w-full flex items-center gap-3 px-3 py-1.5 rounded text-xs transition-all text-emerald-50 hover:bg-emerald-600 hover:text-white text-left"
        :class="[activeTabId === child.id ? 'bg-emerald-600 text-white' : '']"
      >
        <font-awesome-icon :icon="child.icon" class="w-4 text-center text-xs" />
        <span class="text-xs">{{ child.label }}</span>
      </button>
    </div>
  </div>
</div>

<!-- Tooltip (for items without children) -->
<div
  v-if="hoveredItem && (!hoveredItem.children || hoveredItem.children.length === 0)"
  class="tooltip-container fixed z-[100]"
  :style="childMenuStyle"
  @mouseenter="handleChildEnter"
  @mouseleave="handleChildLeave"
>
  <div class="bg-emerald-700 text-white rounded-lg shadow-xl border border-emerald-600 px-3 py-1.5">
    <span class="text-xs font-medium text-white whitespace-nowrap">{{ hoveredItem.label }}</span>
  </div>
</div>
    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
      <!-- Top Bar -->
      <div class="bg-white border-b border-gray-200 flex items-center justify-between h-9 px-4">
        <div class="flex items-center gap-3">
          <span class="text-sm font-semibold text-gray-800">{{ currentTabTitle }}</span>
        </div>
<!-- Shop Dropdown -->
<div class="flex items-center gap-3">
  <div class="relative shop-dropdown-container">
    <button
      @click="toggleShopDropdown"
      class="flex items-center gap-1.5 px-3 py-1 text-xs text-gray-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition-colors border border-emerald-100"
      :disabled="shopStore.loading"
    >
      <font-awesome-icon icon="fa-solid fa-store" class="text-emerald-600 text-xs" />
      <span class="font-medium">Shop:</span>
      <span class="text-emerald-700 font-semibold">
        {{ shopStore.currentShopName }}<span v-if="currentShopAddressFirstWord">, {{ currentShopAddressFirstWord }}</span>
      </span>
      <font-awesome-icon
        icon="fa-solid fa-chevron-down"
        class="text-[10px] text-gray-400 transition-transform"
        :class="{ 'rotate-180': showShopDropdown }"
      />
    </button>

    <div v-if="showShopDropdown" class="shop-dropdown">
      <!-- Search Bar -->
      <div class="dropdown-search">
        <font-awesome-icon icon="fa-solid fa-search" class="search-icon" />
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search shops..."
          class="search-input"
          @input="handleSearch"
        />
        <button v-if="searchQuery" class="clear-search" @click="clearSearch">×</button>
      </div>

      <!-- Loading -->
      <div v-if="shopStore.loading" class="dropdown-loading">
        <span class="spinner spin">⟳</span> Loading shops...
      </div>

      <!-- Empty -->
      <div v-else-if="shopStore.availableShops.length === 0" class="dropdown-empty">
        <span v-if="searchQuery">No shops found for "{{ searchQuery }}"</span>
        <span v-else>No shops available</span>
      </div>

      <!-- Shop List -->
      <div v-else>
        <div class="dropdown-header">
          <span>{{ shopStore.availableShops.length }} Shop{{ shopStore.availableShops.length > 1 ? 's' : '' }}</span>
        </div>

        <div
          v-for="shop in shopStore.filteredShops"
          :key="shop.id"
          @click="selectShop(shop.id)"
          class="dropdown-item"
          :class="{ 'active': shopStore.currentShopId === shop.id }"
        >
          <div class="dropdown-item-left">
            <font-awesome-icon
              :icon="shopStore.currentShopId === shop.id ? 'fa-solid fa-check-circle' : 'fa-regular fa-circle'"
              class="text-emerald-500 text-xs flex-shrink-0"
            />
            <div class="dropdown-shop-info">
              <span class="dropdown-shop-name">{{ shop.name }}</span>
              <span v-if="shop.address" class="dropdown-shop-address">{{ shop.address }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
      </div>

<!-- Tab Bar -->
<div class="bg-emerald-900 border-b-2 border-emerald-500 flex items-center h-6 px-2 overflow-x-auto shadow-sm relative mt-3">
  <div
    v-for="tab in tabs"
    :key="tab.id"
    class="flex items-center gap-1.5 px-3 py-0.5 text-[10px] cursor-pointer whitespace-nowrap transition-all duration-200 relative h-full"
    :class="[
      activeTabId === tab.id
        ? 'text-white font-medium bg-emerald-700 rounded-t border-t border-x border-emerald-600'
        : 'text-emerald-300 hover:text-white'
    ]"
    @click="switchTab(tab.id)"
  >
    <font-awesome-icon :icon="tab.icon" class="text-[10px]" />
    <span>{{ tab.label }}</span>
    <button
      v-if="tab.id !== 'dashboard'"
      @click.stop="closeTab(tab.id)"
      class="ml-0.5 text-emerald-400 hover:text-red-400 transition-colors"
    >
      <font-awesome-icon icon="fa-solid fa-xmark" class="text-[8px]" />
    </button>
  </div>
</div>
      <!-- Page Content -->
      <div class="flex-1 overflow-y-auto p-3 bg-[#f4f6f8]">
        <component
          v-for="tab in tabs"
          :key="tab.id"
          :is="tab.component"
          v-show="activeTabId === tab.id"
          v-bind="tab.props || {}"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch, onUnmounted, nextTick, markRaw } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useIdleTimeout } from '@/composables/useIdleTimeout';
import { useAuthStore } from '@/stores/auth';
import { useShopStore } from '@/stores/shop';
import { useTabStore } from '@/stores/tabs';
import { useToastStore } from '@/stores/toast';
// DashboardSwitch shows the existing Dashboard for every shop type except restaurant
import Dashboard from '@/views/dashboard/DashboardSwitch.vue'; 
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';
import AppSidebar from '@/components/navigation/AppSidebar.vue';
import api from '@/api';

// ============================================================
// ROUTER & STORES
// ============================================================
const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const shopStore = useShopStore();
const tabStore = useTabStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ✅ Auto-logout after 15 minutes of inactivity
useIdleTimeout({
  timeoutMinutes: 15,
  onIdle: () => {
    authStore.logout();
    showToast('Session expired due to inactivity. Please login again.', 'warning');
    router.push('/');
  },
});

// ============================================================
// STATE
// ============================================================
const sidebarRef = ref<any>(null);
const activeTabId = ref('dashboard');
const showShopDropdown = ref(false);
const searchQuery = ref('');
const hoveredItem = ref<any>(null);
const hoverTimeout = ref<any>(null);
const childHoverTimeout = ref<any>(null);

// Shop Logo
const shopLogo = ref<string | null>(null);
const logoLoading = ref(true);

const childMenuStyle = ref({
  top: '0px',
  left: '0px',
});

// ============================================================
// COMPUTED
// ============================================================
const isLoading = computed(() => {
  return authStore.loading || shopStore.loading;
});

const tabs = computed(() => tabStore.tabs);

const currentTabTitle = computed(() => {
  const tab = tabs.value.find(t => t.id === activeTabId.value);
  return tab?.label || '';
});
const currentShopAddressFirstWord = computed(() => {
  const address = shopStore.currentShop?.address;
  if (!address) return '';
  const words = address.trim().split(' ');
  return words[0] || '';
});

// ============================================================
// LOAD SHOP LOGO
// ============================================================
let logoLoadingInProgress = false;

async function loadShopLogo() {
  if (logoLoadingInProgress) return;
  logoLoadingInProgress = true;
  logoLoading.value = true;

  try {
    let response = null;
    for (const endpoint of endpoints) {
      try {
        response = await api.get(endpoint);
        if (response?.data?.success && response?.data?.data?.logo) {
          shopLogo.value = response.data.data.logo;
          break;
        }
      } catch (e) {}
    }
    if (!shopLogo.value) {
      shopLogo.value = '/logo.png';
    }
  } catch (error) {
    shopLogo.value = '/logo.png';
  } finally {
    logoLoading.value = false;
    logoLoadingInProgress = false;
  }
}

// ============================================================
// CHILD MENU METHODS
// ============================================================
function handleHoverItem(item: any, event: MouseEvent) {
  clearTimeout(hoverTimeout.value);
  clearTimeout(childHoverTimeout.value);
  hoveredItem.value = item;

  // Calculate position for child menu
  nextTick(() => {
    const target = event.currentTarget as HTMLElement;
    const sidebar = document.querySelector('aside');
    if (!sidebar) return;

    const rect = target.getBoundingClientRect();
    const sidebarRect = sidebar.getBoundingClientRect();

    childMenuStyle.value = {
      top: rect.top + 'px',
      left: (sidebarRect.right) + 'px',
    };
  });
}
function getFirstWord(address: string): string {
  if (!address) return '';
  const words = address.trim().split(' ');
  return words[0] || '';
}
function handleHoverLeave() {
  hoverTimeout.value = setTimeout(() => {
    hoveredItem.value = null;
  }, 300);
}

function handleChildEnter() {
  clearTimeout(hoverTimeout.value);
  clearTimeout(childHoverTimeout.value);
}

function handleChildLeave() {
  childHoverTimeout.value = setTimeout(() => {
    hoveredItem.value = null;
  }, 200);
}

// ============================================================
// TABS METHODS
// ============================================================
function openTab(item: any) {
  const tabLabel = item.tabLabel || item.label;
  const existingTab = tabs.value.find(t => t.id === item.id);
  if (existingTab) {
    activeTabId.value = item.id;
    router.push(item.path);
  } else {
    tabStore.addTab({
      id: item.id,
      label: tabLabel,
      icon: item.icon,
      component: item.component,
      path: item.path,
      props: item.props || {},
    });
    activeTabId.value = item.id;
    router.push(item.path);
  }
  setTimeout(() => {
    hoveredItem.value = null;
  }, 100);
}

function switchTab(tabId: string) {
  activeTabId.value = tabId;
  const tab = tabs.value.find(t => t.id === tabId);
  if (tab) {
    router.push(tab.path);
  }
}

function closeTab(tabId: string) {
  if (tabId === 'dashboard') return;
  tabStore.removeTab(tabId);
  if (activeTabId.value === tabId) {
    const remainingTabs = tabs.value;
    if (remainingTabs.length > 0) {
      const lastTab = remainingTabs[remainingTabs.length - 1];
      activeTabId.value = lastTab.id;
      router.push(lastTab.path);
    }
  }
}

// ============================================================
// SIDEBAR EVENTS
// ============================================================
function handleSidebarToggle() {
  // Sidebar collapsed state is handled internally
}

function handleLogout() {
  authStore.logout();
  showToast('Logged out successfully', 'success');
  router.push('/');
}

// ============================================================
// SHOP DROPDOWN METHODS
// ============================================================
function toggleShopDropdown() {
  if (shopStore.loading) return;
  showShopDropdown.value = !showShopDropdown.value;
  if (showShopDropdown.value) {
    searchQuery.value = '';
    shopStore.setSearchQuery('');
  }
}

function handleSearch() {
  shopStore.setSearchQuery(searchQuery.value);
}

function clearSearch() {
  searchQuery.value = '';
  shopStore.setSearchQuery('');
}

function selectShop(shopId: number) {
  if (shopStore.currentShopId === shopId) {
    showShopDropdown.value = false;
    return;
  }
  const shop = shopStore.getShopById(shopId);
  if (!shop) return;
  if (!shop.is_active) {
    showToast('This shop is inactive', 'warning');
    return;
  }
  showShopDropdown.value = false;
  const success = shopStore.switchShop(shopId);
  if (success) {
    showToast(`Switched to ${shop.name}`, 'success');
    window.location.reload();
  }
}

function handleClickOutside(event: MouseEvent) {
  const target = event.target as HTMLElement;
  if (!target.closest('.shop-dropdown-container')) {
    showShopDropdown.value = false;
  }
}

// ============================================================
// WATCHERS & LIFECYCLE
// ============================================================
watch(() => route.path, (newPath) => {
  const matchingTab = tabs.value.find(t => t.path === newPath);
  if (matchingTab) {
    activeTabId.value = matchingTab.id;
  }
});

onMounted(() => {
  document.addEventListener('click', handleClickOutside);
  loadShopLogo();

  // ✅ Ensure dashboard tab exists
  if (tabs.value.length === 0) {
    tabStore.addTab({
      id: 'dashboard',
      label: 'Dashboard',
      icon: 'fa-solid fa-grip',
      component: markRaw(Dashboard),
      path: '/dashboard',
      props: {},
    });
    activeTabId.value = 'dashboard';
  }
});

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
});
</script>

<style scoped>
/* ============================================================
   SHOP DROPDOWN STYLES
   ============================================================ */

.shop-dropdown-container {
  position: relative;
}

.shop-dropdown {
  position: absolute;
  top: 100%;
  right: 0;
  margin-top: 6px;
  background: #ffffff;
  border-radius: 12px;
  box-shadow: 0 12px 48px rgba(0, 0, 0, 0.12);
  border: 1px solid #e5e7eb;
  min-width: 280px;
  max-width: 340px;
  z-index: 999;
  padding: 6px 0;
  animation: dropdownSlide 0.15s ease;
}

@keyframes dropdownSlide {
  from {
    opacity: 0;
    transform: translateY(-8px) scale(0.98);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

/* ===== SEARCH ===== */
.dropdown-search {
  display: flex;
  align-items: center;
  padding: 8px 14px;
  border-bottom: 1px solid #f3f4f6;
  position: sticky;
  top: 0;
  background: #ffffff;
  border-radius: 12px 12px 0 0;
  z-index: 1;
}

.search-icon {
  color: #9ca3af;
  font-size: 12px;
  margin-right: 10px;
  flex-shrink: 0;
}

.search-input {
  flex: 1;
  border: none;
  outline: none;
  font-size: 13px;
  color: #1a2332;
  background: transparent;
}

.search-input::placeholder {
  color: #9ca3af;
}

.clear-search {
  background: none;
  border: none;
  font-size: 16px;
  cursor: pointer;
  color: #9ca3af;
  padding: 0 4px;
  transition: color 0.2s;
}

.clear-search:hover {
  color: #ef4444;
}

/* ===== LOADING / EMPTY ===== */
.dropdown-loading {
  padding: 16px 20px;
  text-align: center;
  color: #6b7280;
  font-size: 13px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
}

.dropdown-empty {
  padding: 16px 20px;
  text-align: center;
  color: #9ca3af;
  font-size: 13px;
}

/* ===== HEADER ===== */
.dropdown-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 6px 16px;
  font-size: 9px;
  font-weight: 600;
  text-transform: uppercase;
  color: #9ca3af;
  letter-spacing: 0.5px;
  border-bottom: 1px solid #f3f4f6;
}

/* ===== DROPDOWN ITEMS ===== */
.dropdown-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 16px;
  cursor: pointer;
  transition: all 0.15s ease;
  gap: 10px;
}

.dropdown-item:hover {
  background: #f0fdf4;
}

.dropdown-item.active {
  background: #ecfdf5;
}

.dropdown-item.active .dropdown-shop-name {
  color: #059669;
  font-weight: 600;
}

/* ===== ITEM LEFT ===== */
.dropdown-item-left {
  display: flex;
  align-items: center;
  gap: 10px;
  flex: 1;
  min-width: 0;
}

/* ===== SHOP INFO ===== */
.dropdown-shop-info {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.dropdown-shop-name {
  font-size: 13px;
  font-weight: 500;
  color: #1a2332;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.dropdown-shop-address {
  font-size: 10px;
  color: #9ca3af;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.dropdown-item.active .dropdown-shop-address {
  color: #6ee7b7;
}

/* ===== MISC ===== */
.rotate-180 {
  transform: rotate(180deg);
}

.spinner {
  display: inline-block;
  font-size: 14px;
}

.spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

/* ===== SCROLLBAR ===== */
.shop-dropdown::-webkit-scrollbar {
  width: 4px;
}

.shop-dropdown::-webkit-scrollbar-track {
  background: #f1f3f6;
  border-radius: 9999px;
}

.shop-dropdown::-webkit-scrollbar-thumb {
  background: #d1d5db;
  border-radius: 9999px;
}

.shop-dropdown::-webkit-scrollbar-thumb:hover {
  background: #9ca3af;
}
</style>