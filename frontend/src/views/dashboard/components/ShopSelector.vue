<template>
  <div class="shop-selector">
    <button 
      class="selector-toggle" 
      @click.stop="toggleDropdown" 
      :disabled="shops.length === 0"
    >
      <span class="selector-label">Shops</span>
      <span class="selector-value">{{ selectedLabel }}</span>
      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" :class="{ 'rotate': isOpen }">
        <path d="M6 9l6 6 6-6"/>
      </svg>
    </button>

    <div v-if="isOpen" class="selector-dropdown" ref="dropdownRef">
      <div class="dropdown-search">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search shops..."
          class="search-input"
          @click.stop
        />
      </div>
      <div class="dropdown-options">
        <label class="option-item" @click.stop="toggleAll">
          <input type="checkbox" :checked="allSelected" />
          <span>All Shops</span>
        </label>
        <label
          v-for="shop in filteredShops"
          :key="shop.id"
          class="option-item"
          @click.stop
        >
          <input
            type="checkbox"
            :checked="tempSelectedIds.includes(shop.id)"
            @change="toggleShop(shop.id)"
          />
          <div class="shop-info">
            <span class="shop-name">{{ shop.name }}</span>
            <span v-if="shop.address" class="shop-address">{{ getFirstWord(shop.address) }}</span>
          </div>
        </label>
      </div>
      <div class="dropdown-actions">
        <button class="action-cancel" @click.stop="closeDropdown">Cancel</button>
        <button class="action-apply" @click.stop="applySelection">Apply</button>
      </div>
    </div>

    <div v-if="shops.length === 0" class="selector-empty">
      <span>No shops available</span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps<{
  shops: Array<{ id: number; name: string; is_active: boolean; address?: string }>;
  selectedIds: number[];
}>();

const emit = defineEmits<{
  (e: 'update:selectedIds', value: number[]): void;
  (e: 'change', value: number[]): void;
}>();

const isOpen = ref(false);
const searchQuery = ref('');
const tempSelectedIds = ref<number[]>([]);
const dropdownRef = ref<HTMLElement | null>(null);

console.log('ShopSelector props.shops:', props.shops);

function getFirstWord(address: string): string {
  if (!address) return '';
  const words = address.trim().split(' ');
  return words[0] || '';
}

const filteredShops = computed(() => {
  const query = searchQuery.value.toLowerCase().trim();
  const activeShops = props.shops.filter(shop => shop.is_active !== false);
  console.log('Filtered shops:', activeShops);
  if (!query) return activeShops;
  return activeShops.filter(shop =>
    shop.name.toLowerCase().includes(query)
  );
});

const selectedLabel = computed(() => {
  if (!props.shops || props.shops.length === 0) return 'No shops';
  if (props.selectedIds.length === 0) return 'None selected';
  if (props.selectedIds.length === props.shops.length) return 'All Shops';
  if (props.selectedIds.length === 1) {
    const shop = props.shops.find(s => s.id === props.selectedIds[0]);
    return shop?.name || '1 shop';
  }
  return `${props.selectedIds.length} shops`;
});

const allSelected = computed({
  get: () => {
    const activeShops = props.shops.filter(s => s.is_active !== false);
    return tempSelectedIds.value.length === activeShops.length && activeShops.length > 0;
  },
  set: (checked: boolean) => {
    const activeShops = props.shops.filter(s => s.is_active !== false);
    tempSelectedIds.value = checked ? activeShops.map(s => s.id) : [];
  }
});

function toggleDropdown() {
  console.log('toggleDropdown called, isOpen:', isOpen.value);
  if (props.shops.length === 0) {
    console.log('No shops available');
    return;
  }
  if (isOpen.value) {
    closeDropdown();
  } else {
    openDropdown();
  }
}

function openDropdown() {
  console.log('Opening dropdown');
  tempSelectedIds.value = [...props.selectedIds];
  isOpen.value = true;
}

function closeDropdown() {
  console.log('Closing dropdown');
  isOpen.value = false;
}

function toggleAll() {
  allSelected.value = !allSelected.value;
}

function toggleShop(shopId: number) {
  const index = tempSelectedIds.value.indexOf(shopId);
  if (index === -1) {
    tempSelectedIds.value.push(shopId);
  } else {
    tempSelectedIds.value.splice(index, 1);
  }
}

function applySelection() {
  console.log('Applying selection:', tempSelectedIds.value);
  emit('update:selectedIds', tempSelectedIds.value);
  emit('change', tempSelectedIds.value);
  closeDropdown();
}

function handleClickOutside(event: MouseEvent) {
  if (dropdownRef.value && !dropdownRef.value.contains(event.target as Node)) {
    closeDropdown();
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
});

watch(() => props.selectedIds, (newVal) => {
  tempSelectedIds.value = [...newVal];
}, { immediate: true });

watch(() => props.shops, (newVal) => {
  console.log('Shops updated in ShopSelector:', newVal);
}, { immediate: true });
</script>
<style scoped>
.shop-selector {
  position: relative;
}

.selector-toggle {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  font-size: 11px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  cursor: pointer;
  color: #0f172a;
  min-height: 30px;
  transition: border-color 0.2s;
}

.selector-toggle:hover:not(:disabled) {
  border-color: #94a3b8;
}

.selector-toggle:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.selector-label {
  font-weight: 600;
  color: #64748b;
  font-size: 10px;
}

.selector-value {
  font-weight: 500;
  color: #0f172a;
  font-size: 10px;
  max-width: 120px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.selector-toggle svg {
  flex-shrink: 0;
  transition: transform 0.2s;
  color: #94a3b8;
}

.selector-toggle svg.rotate {
  transform: rotate(180deg);
}

.selector-dropdown {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  min-width: 220px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.1);
  z-index: 100;
  padding: 6px 0;
}

.selector-empty {
  padding: 6px 12px;
  font-size: 10px;
  color: #94a3b8;
}

.dropdown-search {
  padding: 0 8px 6px 8px;
  border-bottom: 1px solid #f1f5f9;
}

.search-input {
  width: 100%;
  padding: 4px 8px;
  font-size: 10px;
  border: 1px solid #e2e8f0;
  border-radius: 4px;
  outline: none;
  background: #f8fafc;
}

.search-input:focus {
  border-color: #059669;
}

.dropdown-options {
  max-height: 180px;
  overflow-y: auto;
  padding: 4px 0;
}

.option-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 4px 12px;
  font-size: 10px;
  cursor: pointer;
  transition: background 0.15s;
}

.option-item:hover {
  background: #f1f5f9;
}

.option-item input[type="checkbox"] {
  width: 13px;
  height: 13px;
  accent-color: #059669;
  cursor: pointer;
  flex-shrink: 0;
}

.shop-info {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-width: 0;
}

.shop-name {
  font-size: 10px;
  font-weight: 500;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.shop-address {
  font-size: 8px;
  color: #94a3b8;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.dropdown-actions {
  display: flex;
  justify-content: flex-end;
  gap: 6px;
  padding: 6px 10px;
  border-top: 1px solid #f1f5f9;
}

.action-cancel {
  padding: 3px 12px;
  font-size: 9px;
  font-weight: 500;
  background: transparent;
  border: none;
  color: #64748b;
  cursor: pointer;
  border-radius: 4px;
}

.action-cancel:hover {
  background: #f1f5f9;
}

.action-apply {
  padding: 3px 14px;
  font-size: 9px;
  font-weight: 600;
  background: #059669;
  color: #ffffff;
  border: none;
  border-radius: 4px;
  cursor: pointer;
}

.action-apply:hover {
  background: #047857;
}
</style>