<template>
  <div class="flex h-screen bg-gray-50">
    <!-- Admin Sidebar -->
    <aside 
      class="bg-gradient-to-b from-slate-900 to-emerald-950 text-white flex flex-col transition-all duration-300 shrink-0"
      :class="sidebarCollapsed ? 'w-14' : 'w-52'"
    >
      <!-- Logo -->
      <div class="flex items-center h-12 px-3 border-b border-white/10">
        <div v-if="!sidebarCollapsed" class="flex items-center gap-2">
          <span class="text-lg font-bold text-white">EasyShop</span>
          <span class="text-[10px] text-emerald-200 bg-emerald-800/70 px-1.5 py-0.5 rounded">Admin</span>
        </div>
        <button 
          @click="toggleSidebar"
          class="ml-auto p-1 rounded hover:bg-white/10 transition-colors text-gray-400 hover:text-white"
        >
          <font-awesome-icon 
            :icon="sidebarCollapsed ? 'fa-solid fa-chevron-right' : 'fa-solid fa-chevron-left'" 
            class="text-xs"
          />
        </button>
      </div>

      <!-- Navigation -->
      <nav class="flex-1 overflow-y-auto p-2 space-y-0.5">
        <button
          v-for="item in menuItems"
          :key="item.id"
          @click="openAdminTab(item)"
          class="w-full flex items-center gap-3 px-2.5 py-1.5 rounded-lg text-xs transition-all"
          :class="[
            activeTabId === item.id
              ? 'bg-emerald-600 text-white shadow-sm'
              : 'text-slate-300 hover:bg-white/10 hover:text-white'
          ]"
        >
          <font-awesome-icon :icon="item.icon" class="w-4 text-center text-xs" />
          <span v-if="!sidebarCollapsed" class="text-xs">{{ item.label }}</span>
        </button>
      </nav>

      <!-- User Section -->
      <div class="border-t border-white/10 p-2">
        <div class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-white/10 transition-colors">
          <div class="w-7 h-7 rounded-full bg-emerald-600 flex items-center justify-center text-white font-semibold text-xs">
            {{ userInitials }}
          </div>
          <div v-if="!sidebarCollapsed" class="flex-1 min-w-0">
            <p class="text-xs font-medium text-white truncate">{{ authStore.user?.name || 'Admin' }}</p>
            <p class="text-[10px] text-gray-400 truncate">{{ authStore.user?.email || '' }}</p>
          </div>
        </div>
        

        <!-- Back to POS -->
        <button
          @click="goToPOS"
          class="w-full mt-1 flex items-center gap-3 px-2.5 py-1.5 text-xs text-gray-400 hover:bg-white/10 hover:text-white rounded-lg transition-colors"
          :class="sidebarCollapsed ? 'justify-center' : ''"
        >
          <font-awesome-icon icon="fa-solid fa-arrow-left" class="text-xs" />
          <span v-if="!sidebarCollapsed" class="text-xs">Back to POS</span>
        </button>

        <button 
          @click="handleLogout"
          class="w-full mt-0.5 flex items-center gap-3 px-2.5 py-1.5 text-xs text-red-400 hover:bg-red-900/30 hover:text-red-300 rounded-lg transition-colors"
          :class="sidebarCollapsed ? 'justify-center' : ''"
        >
          <font-awesome-icon icon="fa-solid fa-sign-out-alt" class="text-xs" />
          <span v-if="!sidebarCollapsed" class="text-xs">Logout</span>
        </button>
      </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
      <!-- Top Bar -->
      <div class="bg-white border-b border-gray-200 flex items-center justify-between h-10 px-4">
        <div class="flex items-center gap-3">
          <h2 class="text-sm font-semibold text-gray-800">{{ currentTabTitle }}</h2>
        </div>
        <div class="flex items-center gap-2">
          <span class="text-[10px] text-gray-400">Super Admin</span>
        </div>
      </div>

      <!-- ✅ Tab Bar -->
      <div v-if="tabStore.hasTabs()" class="bg-gray-50 border-b border-gray-200 flex items-center h-7 px-2 overflow-x-auto">
        <div
          v-for="tab in tabStore.tabs"
          :key="tab.id"
          class="flex items-center gap-1 px-2.5 py-0.5 text-[10px] rounded cursor-pointer whitespace-nowrap transition-colors"
          :class="[
            tabStore.activeTabId === tab.id 
              ? 'bg-white text-emerald-600 border border-gray-200 shadow-sm' 
              : 'text-gray-500 hover:bg-gray-100'
          ]"
          @click="switchTab(tab.id)"
        >
          <font-awesome-icon :icon="tab.icon" class="text-[10px]" />
          <span>{{ tab.label }}</span>
          <!-- ✅ Dashboard tab cannot be closed -->
          <button
            v-if="tab.id !== 'admin-dashboard'"
            @click.stop="closeTab(tab.id)"
            class="ml-0.5 text-gray-400 hover:text-red-500 transition-colors"
          >
            <font-awesome-icon icon="fa-solid fa-xmark" class="text-[8px]" />
          </button>
        </div>
      </div>

      <!-- Page Content -->
      <div class="flex-1 overflow-y-auto p-4 bg-gray-50">
        <component 
          v-for="tab in tabStore.tabs" 
          :key="tab.id"
          :is="tab.component"
          v-show="tabStore.activeTabId === tab.id"
          v-bind="tab.props || {}"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch, markRaw } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useAdminTabStore } from '@/stores/adminTabs';
import { useToastStore } from '@/stores/toast';
import AdminRoles from '@/views/admin/roles/Index.vue';

// ============================================================
// ADMIN COMPONENT IMPORTS
// ============================================================
import AdminDashboard from '@/views/admin/Dashboard.vue';
import AdminUsers from '@/views/admin/Users/Index.vue';
import AdminShops from '@/views/admin/Shops/Index.vue';
import AdminShopTypes from '@/views/admin/ShopTypes/Index.vue';
import AdminFeatures from '@/views/admin/Features/Index.vue';

const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();
const tabStore = useAdminTabStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
const sidebarCollapsed = ref(false);

// ============================================================
// ADMIN MENU ITEMS - Use markRaw to prevent reactivity issues
// ============================================================
const menuItems = [
  {
  id: 'admin-roles',
  label: 'Roles',
  icon: 'fa-solid fa-shield-halved',
  path: '/admin/roles',
  component: markRaw(AdminRoles)
},
  { 
    id: 'admin-dashboard', 
    label: 'Dashboard', 
    icon: 'fa-solid fa-grip', 
    path: '/admin', 
    component: markRaw(AdminDashboard) 
  },
  { 
    id: 'admin-users', 
    label: 'Users', 
    icon: 'fa-regular fa-user', 
    path: '/admin/users', 
    component: markRaw(AdminUsers) 
  },
    {
  id: 'admin-roles',
  label: 'Roles',
  icon: 'fa-solid fa-shield-halved',
  path: '/admin/roles',
  component: markRaw(AdminRoles)
},

  { 
    id: 'admin-shops', 
    label: 'Shops', 
    icon: 'fa-solid fa-store', 
    path: '/admin/shops', 
    component: markRaw(AdminShops) 
  },
  { 
    id: 'admin-shop-types', 
    label: 'Shop Types', 
    icon: 'fa-regular fa-folder', 
    path: '/admin/shop-types', 
    component: markRaw(AdminShopTypes) 
  },
  
  { 
    id: 'admin-features', 
    label: 'Features', 
    icon: 'fa-solid fa-cubes', 
    path: '/admin/features', 
    component: markRaw(AdminFeatures) 
  },
];

// ============================================================
// COMPUTED
// ============================================================
const activeTabId = computed(() => tabStore.activeTabId);

const currentTabTitle = computed(() => {
  const tab = tabStore.tabs.find(t => t.id === tabStore.activeTabId);
  return tab?.label || 'Admin';
});

const userInitials = computed(() => {
  const name = authStore.user?.name || 'Admin';
  const parts = name.split(' ');
  if (parts.length >= 2) {
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }
  return name.substring(0, 2).toUpperCase();
});

// ============================================================
// METHODS
// ============================================================
const toggleSidebar = () => {
  sidebarCollapsed.value = !sidebarCollapsed.value;
};

const openAdminTab = (item: any) => {
  const existingTab = tabStore.getTab(item.id);
  
  if (existingTab) {
    tabStore.setActiveTab(item.id);
  } else {
    tabStore.addTab({
      id: item.id,
      label: item.label,
      icon: item.icon,
      component: item.component,
      path: item.path,
      props: {},
    });
  }
  
  router.push(item.path);
};

const switchTab = (tabId: string) => {
  tabStore.setActiveTab(tabId);
  const tab = tabStore.getTab(tabId);
  if (tab) {
    router.push(tab.path);
  }
};

const closeTab = (tabId: string) => {
  if (tabId === 'admin-dashboard') return;
  
  const currentTab = tabStore.getTab(tabId);
  if (currentTab && currentTab.path === route.path) {
    const dashboard = tabStore.getTab('admin-dashboard');
    if (dashboard) {
      tabStore.setActiveTab('admin-dashboard');
      router.push('/admin');
    }
  }
  
  tabStore.removeTab(tabId);
};

const goToPOS = () => {
  router.push('/dashboard');
};

const handleLogout = async () => {
  await authStore.logout();
  tabStore.clearTabs();
  showToast('Logged out successfully', 'success');
  router.push('/');
};

// ============================================================
// WATCHERS
// ============================================================
watch(() => route.path, (newPath) => {
  const matchingTab = tabStore.tabs.find(t => t.path === newPath);
  if (matchingTab) {
    tabStore.setActiveTab(matchingTab.id);
  }
});

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(() => {
  // ✅ Always open dashboard tab by default
  if (!tabStore.hasTabs()) {
    const dashboard = menuItems.find(m => m.id === 'admin-dashboard');
    if (dashboard) {
      tabStore.addTab({
        id: dashboard.id,
        label: dashboard.label,
        icon: dashboard.icon,
        component: dashboard.component,
        path: dashboard.path,
        props: {},
      });
    }
  }
});
</script>

<style scoped>
/* Add any admin-specific styles here */
</style>