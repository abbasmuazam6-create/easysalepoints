<template>
  <div
    v-if="visible && hoveredItem?.children?.length"
    class="child-menu-container fixed z-[100]"
    :style="menuStyle"
    @mouseenter="handleEnter"
    @mouseleave="handleLeave"
  >
    <div class="bg-emerald-800 text-white rounded-lg shadow-xl border border-emerald-700 min-w-[180px]">
      <div class="p-1.5 border-b border-emerald-700">
        <span class="text-[10px] font-semibold text-emerald-300 px-2">{{ hoveredItem?.label }}</span>
      </div>
      <div class="p-1 space-y-0.5">
        <button
          v-for="child in hoveredItem?.children || []"
          :key="child.id"
          @click="handleChildClick(child)"
          class="w-full flex items-center gap-3 px-3 py-1.5 rounded text-xs transition-all text-emerald-200 hover:bg-emerald-700 hover:text-white text-left"
          :class="[activeTabId === child.id ? 'bg-emerald-700 text-white' : '']"
        >
          <font-awesome-icon :icon="child.icon" class="w-4 text-center text-xs" />
          <span class="text-xs">{{ child.label }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useTabStore } from '@/stores/tabs';

const props = defineProps<{
  visible: boolean;
  hoveredItem: any;
  menuStyle: any;
}>();

const emit = defineEmits<{
  (e: 'enter'): void;
  (e: 'leave'): void;
  (e: 'click', child: any): void;
}>();

const tabStore = useTabStore();
const activeTabId = computed(() => tabStore.activeTabId);

function handleEnter() {
  emit('enter');
}

function handleLeave() {
  emit('leave');
}

function handleChildClick(child: any) {
  emit('click', child);
}
</script>

<style scoped>
.child-menu-container {
  position: fixed !important;
  pointer-events: auto;
  z-index: 9999 !important;
  animation: slideIn 0.15s ease;
}

@keyframes slideIn {
  from { opacity: 0; transform: translateX(-8px) scale(0.98); }
  to { opacity: 1; transform: translateX(0) scale(1); }
}
</style>