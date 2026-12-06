<template>
  <RestaurantDashboard v-if="isRestaurant" v-bind="$attrs" />
  <ReadyAlerts v-if="isRestaurant && canSeeAlerts" />
  <Dashboard v-else v-bind="$attrs" />
</template>

<script setup lang="ts">
/**
 * Picks the dashboard for the selected shop. Restaurant shops get the restaurant
 * dashboard and the modern theme; every other shop type gets the existing
 * Dashboard and look, unchanged. (This component is always mounted: the
 * dashboard tab is never closed.)
 */
import '@/styles/theme-modern.css';
import { computed, watch, onUnmounted } from 'vue';
import Dashboard from '@/views/dashboard/Dashboard.vue';
import RestaurantDashboard from '@/views/restaurant/Dashboard.vue';
import ReadyAlerts from '@/components/restaurant/ReadyAlerts.vue';
import { useAuthStore } from '@/stores/auth';
import { useShopStore } from '@/stores/shop';

defineOptions({ inheritAttrs: false });
const shopStore = useShopStore();
const isRestaurant = computed(() => shopStore.currentShopType === 'restaurant');
// "Food ready" alerts: the server only answers users with POS access (cashier / admin);
// for anyone else the feed is refused and the alerts stay silent.
const authStore = useAuthStore();
const canSeeAlerts = computed(() => !!authStore.user);

watch(isRestaurant, (v) => document.documentElement.classList.toggle('theme-modern', v), { immediate: true });
onUnmounted(() => document.documentElement.classList.remove('theme-modern'));
</script>
