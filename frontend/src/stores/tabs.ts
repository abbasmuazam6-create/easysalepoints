import { defineStore } from 'pinia';
import { ref, type Component } from 'vue';

export interface Tab {
  id: string;
  label: string;
  icon: string | string[];
  component: Component;  // ✅ Changed: must be a Component, not a function
  path: string;
  props?: Record<string, any>;
}

export const useTabStore = defineStore('tabs', () => {
  const tabs = ref<Tab[]>([]);
  const activeTabId = ref<string | null>(null);

  const addTab = (tab: Tab) => {
    const exists = tabs.value.some(t => t.id === tab.id);
    if (!exists) {
      tabs.value.push(tab);
    }
    activeTabId.value = tab.id;
  };

  const removeTab = (tabId: string) => {
    if (tabId === 'dashboard') return;
    
    const index = tabs.value.findIndex(t => t.id === tabId);
    if (index !== -1) {
      tabs.value.splice(index, 1);
    }
    
    if (activeTabId.value === tabId && tabs.value.length > 0) {
      activeTabId.value = tabs.value[tabs.value.length - 1].id;
    }
  };

  const setActiveTab = (tabId: string) => {
    const exists = tabs.value.some(t => t.id === tabId);
    if (exists) {
      activeTabId.value = tabId;
    }
  };

  const clearTabs = () => {
    tabs.value = tabs.value.filter(t => t.id === 'dashboard');
    activeTabId.value = 'dashboard';
  };

  const getTab = (tabId: string) => {
    return tabs.value.find(t => t.id === tabId);
  };

  const isTabOpen = (tabId: string) => {
    return tabs.value.some(t => t.id === tabId);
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
  };
});