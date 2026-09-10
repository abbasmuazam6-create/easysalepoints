<template>
  <aside class="sidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
      <div class="sidebar-brand-icon">E</div>
      <span class="sidebar-brand-text">EasyShop</span>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
      <div class="sidebar-label">Main</div>
      
      <router-link 
        v-for="item in menuItems" 
        :key="item.path"
        :to="item.path"
        class="sidebar-link"
        active-class="active"
      >
        <i :class="`fas fa-${item.icon} icon`"></i>
        <span>{{ item.name }}</span>
      </router-link>
      
      <div class="sidebar-divider"></div>
      
      <div class="sidebar-label">Other</div>
      
      <router-link 
        v-for="item in otherItems" 
        :key="item.path"
        :to="item.path"
        class="sidebar-link"
        active-class="active"
      >
        <i :class="`fas fa-${item.icon} icon`"></i>
        <span>{{ item.name }}</span>
      </router-link>
    </nav>
    
    <!-- Footer -->
    <div class="border-t border-gray-200/60 px-4 py-2">
      <p class="text-[10px] text-gray-400">v1.0.0</p>
    </div>
  </aside>
</template>

<script setup lang="ts">
const menuItems = [
  { name: 'Dashboard', path: '/dashboard', icon: 'home' },
  { name: 'POS', path: '/dashboard/pos', icon: 'cash-register' },
  { name: 'Products', path: '/dashboard/products', icon: 'box' },
  { name: 'Categories', path: '/dashboard/categories', icon: 'list' },
  { name: 'Customers', path: '/dashboard/customers', icon: 'users' },
  { name: 'Suppliers', path: '/dashboard/suppliers', icon: 'truck' },
  { name: 'Purchases', path: '/dashboard/purchases', icon: 'shopping-cart' },
  { name: 'Expenses', path: '/dashboard/expenses', icon: 'wallet' },
]

const otherItems = [
  { name: 'Reports', path: '/dashboard/reports/sales', icon: 'chart-bar' },
  { name: 'Settings', path: '/dashboard/settings', icon: 'cog' },
]
</script>

