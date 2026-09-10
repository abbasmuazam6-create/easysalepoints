<template>
  <div class="settings-page">
    <!-- Header -->
    <div class="page-header">
      <h1>⚙️ Settings</h1>
      <p class="text-muted">Manage your shop configuration</p>
    </div>

    <!-- Tabs -->
    <div class="settings-tabs">
      <button
        v-for="tab in tabs"
        :key="tab.key"
        class="tab-btn"
        :class="{ active: activeTab === tab.key }"
        @click="activeTab = tab.key"
      >
        <span class="tab-icon">{{ tab.icon }}</span>
        <span class="tab-label">{{ tab.label }}</span>
      </button>
    </div>

    <!-- Tab Content -->
    <div class="settings-content">
      <General v-if="activeTab === 'general'" />
      <Locations v-if="activeTab === 'locations'" />
      <Categories v-if="activeTab === 'categories'" />
      <Brands v-if="activeTab === 'brands'" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import General from './General.vue';
import Locations from './Locations.vue';
import Categories from './Categories.vue';
import Brands from './Brands.vue';

const route = useRoute();
const router = useRouter();

const tabs = [
  { key: 'general', label: 'General', icon: '📋' },
  { key: 'locations', label: 'Locations', icon: '📍' },
  { key: 'categories', label: 'Categories', icon: '📁' },
  { key: 'brands', label: 'Brands', icon: '🏷️' },
];

const activeTab = ref('general');

onMounted(() => {
  if (route.query.tab) {
    activeTab.value = route.query.tab as string;
  }
});

watch(activeTab, (newTab) => {
  router.replace({ query: { tab: newTab } });
});
</script>

<style scoped>
.settings-page { padding: 0; }

.page-header {
  margin-bottom: 16px;
}
.page-header h1 {
  font-size: 20px;
  font-weight: 600;
  color: #1a2332;
  margin: 0;
}
.page-header .text-muted {
  color: #6b7280;
  font-size: 13px;
  margin-top: 2px;
}

.settings-tabs {
  display: flex;
  gap: 4px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 4px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}

.tab-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  border: none;
  background: transparent;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
  color: #6b7280;
  border-radius: 6px;
  transition: all 0.2s;
}
.tab-btn:hover {
  background: #f3f4f6;
  color: #1a2332;
}
.tab-btn.active {
  background: white;
  color: #059669;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
.tab-icon { font-size: 16px; }

.settings-content {
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 20px;
}
</style>