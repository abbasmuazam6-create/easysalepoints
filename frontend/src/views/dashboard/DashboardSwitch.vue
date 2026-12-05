<template>
  <RestaurantDashboard v-if="isRestaurant" v-bind="$attrs" />
  <Dashboard v-else v-bind="$attrs" />
</template>

<script setup lang="ts">
/**
 * Picks the dashboard for the selected shop. Restaurant shops get the restaurant
 * dashboard; every other shop type gets the existing Dashboard unchanged.
 */
import { computed } from 'vue';
import Dashboard from '@/views/dashboard/Dashboard.vue';
import RestaurantDashboard from '@/views/restaurant/Dashboard.vue';
import { useShopStore } from '@/stores/shop';

defineOptions({ inheritAttrs: false });
const shopStore = useShopStore();
const isRestaurant = computed(() => shopStore.currentShopType === 'restaurant');
</script>
