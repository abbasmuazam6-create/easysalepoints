<template>
  <div class="bg-white border-b border-gray-200 flex items-center h-9 px-2 overflow-x-auto">
    <div
      v-for="tab in tabs"
      :key="tab.id"
      class="flex items-center gap-1.5 px-3 py-1 text-xs rounded-lg cursor-pointer whitespace-nowrap transition-colors"
      :class="[
        activeTabId === tab.id 
          ? 'bg-emerald-50 text-emerald-600' 
          : 'text-gray-500 hover:bg-gray-100'
      ]"
      @click="$emit('tab-click', tab.id)"
    >
      <font-awesome-icon :icon="tab.icon" class="text-xs" />
      <span>{{ tab.label }}</span>
      <button
        v-if="tab.id !== 'dashboard'"
        @click.stop="$emit('tab-close', tab.id)"
        class="ml-1 text-gray-400 hover:text-red-500 transition-colors"
      >
        <font-awesome-icon icon="fa-solid fa-xmark" class="text-[10px]" />
      </button>
    </div>
    <div class="flex-1"></div>
    <span class="text-[10px] text-gray-400">{{ tabs.length }} tabs</span>
  </div>
</template>

<script setup lang="ts">
import type { Tab } from '@/stores/tabs';

defineProps<{
  tabs: Tab[];
  activeTabId: string | null;
}>();

defineEmits<{
  (e: 'tab-click', tabId: string): void;
  (e: 'tab-close', tabId: string): void;
}>();
</script>