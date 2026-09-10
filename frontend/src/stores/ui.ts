import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useUiStore = defineStore('ui', () => {
  // State
  const filters = ref<Record<string, any>>({});

  // Actions
  function setFilters(module: string, filterData: any) {
    if (filterData === null) {
      delete filters.value[module];
    } else {
      filters.value[module] = filterData;
    }
    // Persist to localStorage if needed
    localStorage.setItem('ui_filters', JSON.stringify(filters.value));
  }

  function getFilters(module: string) {
    return filters.value[module] || {};
  }

  function clearAllFilters() {
    filters.value = {};
    localStorage.removeItem('ui_filters');
  }

  // Load from localStorage on init
  function loadFilters() {
    const saved = localStorage.getItem('ui_filters');
    if (saved) {
      try {
        filters.value = JSON.parse(saved);
      } catch (e) {
        filters.value = {};
      }
    }
  }

  // Initialize
  loadFilters();

  return {
    filters,
    setFilters,
    getFilters,
    clearAllFilters,
  };
});