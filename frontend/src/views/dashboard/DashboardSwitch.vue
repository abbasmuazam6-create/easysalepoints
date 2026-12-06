<template>
  <!-- ONE root element: the layout hides inactive tabs with v-show, which only works on a single root -->
  <div class="dashboard-switch">
    <template v-if="isRestaurant">
      <RestaurantDashboard v-bind="$attrs" />
      <ReadyAlerts v-if="canSeeAlerts" />
    </template>
    <Dashboard v-else v-bind="$attrs" />
  </div>
</template>

<script setup lang="ts">
/**
 * Picks the dashboard for the selected shop. Restaurant shops get the restaurant
 * dashboard (and food-ready alerts); every other shop type gets the existing
 * Dashboard, unchanged. (This component is always mounted: the
 * dashboard tab is never closed.)
 */
import { computed } from 'vue';
import Dashboard from '@/views/dashboard/Dashboard.vue';
import RestaurantDashboard from '@/views/restaurant/Dashboard.vue';
import ReadyAlerts from '@/components/restaurant/ReadyAlerts.vue';
import { useAuthStore } from '@/stores/auth';
import { usePermissions } from '@/composables/usePermissions';
import { useShopStore } from '@/stores/shop';

defineOptions({ inheritAttrs: false });
const shopStore = useShopStore();
const isRestaurant = computed(() => shopStore.currentShopType === 'restaurant');
// "Food ready" alerts only for users who take orders / payments (cashier, manager, admin)
const authStore = useAuthStore();
const { can } = usePermissions();
const canSeeAlerts = computed(() => !!authStore.user && can('restaurant-pos.view'));

// The modern theme is switched OFF (owner prefers the original look). Make sure it is never left on.
document.documentElement.classList.remove('theme-modern');
</script>

<style scoped>
.dashboard-switch { height: 100%; }
</style>
