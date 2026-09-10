import { defineStore } from 'pinia';
import { ref, type Component, markRaw } from 'vue';

export interface AdminTab {
  id: string;
  label: string;
  icon: string | string[];
  component: Component;
  path: string;
  props?: Record<string, any>;
}

export const useAdminTabStore = defineStore('adminTabs', () => {
  const tabs = ref<AdminTab[]>([]);
  const activeTabId = ref<string | null>(null);

  const addTab = (tab: AdminTab) => {
    const exists = tabs.value.some(t => t.id === tab.id);
    if (!exists) {
      tabs.value.push({
        ...tab,
        component: markRaw(tab.component),
      });
    }
    activeTabId.value = tab.id;
  };

  const removeTab = (tabId: string) => {
    if (tabId === 'admin-dashboard') return;
    
    const index = tabs.value.findIndex(t => t.id === tabId);
    if (index !== -1) {
      tabs.value.splice(index, 1);
    }
    
    if (activeTabId.value === tabId && tabs.value.length > 0) {
      const dashboard = tabs.value.find(t => t.id === 'admin-dashboard');
      if (dashboard) {
        activeTabId.value = dashboard.id;
      } else {
        activeTabId.value = tabs.value[tabs.value.length - 1].id;
      }
    }
  };

  const setActiveTab = (tabId: string) => {
    const exists = tabs.value.some(t => t.id === tabId);
    if (exists) {
      activeTabId.value = tabId;
    }
  };

  const clearTabs = () => {
    tabs.value = tabs.value.filter(t => t.id === 'admin-dashboard');
    activeTabId.value = 'admin-dashboard';
  };

  const getTab = (tabId: string) => {
    return tabs.value.find(t => t.id === tabId);
  };

  const isTabOpen = (tabId: string) => {
    return tabs.value.some(t => t.id === tabId);
  };

  const hasTabs = () => {
    return tabs.value.length > 0;
    
  };

  return {
    tabs,
    activeTabId,
    addTab,
    removeTab,
    setActiveTab,
    clearTabs,
    getTab,
    isTabOpen,
    hasTabs,
  };
});