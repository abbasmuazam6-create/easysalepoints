<template>
  <div class="product-search">
    <!-- Search & Filters -->
    <div class="search-filters">
      <div class="search-wrapper">
        <input
          v-model="searchQuery"
          type="text"
          class="search-input"
          placeholder="Search products..."
          @input="handleSearchInput"
        />
      </div>

      <div class="filter-group">
        <select
          v-if="shopType === 'auto-parts'"
          v-model="brandFilter"
          class="filter-select"
        >
          <option value="">All Brands</option>
          <option v-for="brand in brands" :key="brand.id" :value="brand.id">
            {{ brand.name }}
          </option>
        </select>

        <select
          v-model="categoryFilter"
          class="filter-select"
        >
          <option value="">All Categories</option>
          <option v-for="cat in categories" :key="cat.id" :value="cat.id">
            {{ cat.name }}
          </option>
        </select>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="search-loading">
      <span class="spinner">⟳</span> Loading...
    </div>

    <!-- Prompt -->
    <div v-else-if="!hasSearched && !brandFilter && !categoryFilter" class="search-prompt">
      Type to search or select filters
    </div>

    <!-- Empty -->
    <div v-else-if="filteredProducts.length === 0" class="search-empty">
      No products found
    </div>

    <!-- Results -->
    <div v-else class="product-tiles">
      <button
        v-for="product in filteredProducts"
        :key="product.id"
        class="product-tile"
        :class="{ 'in-cart': isInCart(product.id) }"
        @click="handleProductClick(product)"
      >
        <!-- ✅ Auto Parts: Show Brand & Vehicle -->
        <template v-if="shopType === 'auto-parts'">
          <div class="product-info">
            <span class="product-name">{{ product.name }}</span>
            <span v-if="product.vehicle" class="product-vehicle">{{ product.vehicle }}</span>
            <span v-if="product.brand" class="product-brand">{{ product.brand?.name }}</span>
          </div>
        </template>
        
        <!-- ✅ Feed & Fodder: Show Category -->
        <template v-else>
          <div class="product-info">
            <span class="product-name">{{ product.name }}</span>
            <span v-if="product.category" class="product-category">{{ product.category.name }}</span>
          </div>
        </template>
        
        <span v-if="isInCart(product.id)" class="in-cart-badge">✓</span>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';
import api from '@/api';

// ============================================================
// PROPS
// ============================================================
const props = defineProps<{
  selectedIds?: number[];
  shopType?: string;
}>();

// ============================================================
// EMITS
// ============================================================
const emit = defineEmits<{
  (e: 'add', product: any): void;
  (e: 'remove', productId: number): void;
}>();

// ============================================================
// STORES
// ============================================================
const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
const products = ref<any[]>([]);
const loading = ref(false);
const searchQuery = ref('');
const brandFilter = ref('');
const categoryFilter = ref('');
const brands = ref<any[]>([]);
const categories = ref<any[]>([]);
const searchTimeout = ref<any>(null);
const selectedIds = ref<number[]>([]);
const hasSearched = ref(false);

// ============================================================
// COMPUTED
// ============================================================
const shopType = computed(() => props.shopType || shopStore.currentShopType || 'auto-parts');

const filteredProducts = computed(() => {
  let results = products.value;

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase();
    results = results.filter(p =>
      p.name.toLowerCase().includes(query) ||
      p.brand?.name?.toLowerCase().includes(query) ||
      p.vehicle?.toLowerCase().includes(query) ||
      p.sku?.toLowerCase().includes(query) ||
      p.category?.name?.toLowerCase().includes(query)
    );
  }

  return results;
});

function isInCart(productId: number): boolean {
  return selectedIds.value.includes(productId);
}

// ============================================================
// METHODS
// ============================================================
function handleSearchInput() {
  clearTimeout(searchTimeout.value);

  if (searchQuery.value.trim()) {
    hasSearched.value = true;
    searchTimeout.value = setTimeout(() => {
      loadProducts();
    }, 300);
  } else {
    if (brandFilter.value || categoryFilter.value) {
      hasSearched.value = true;
      loadProducts();
    } else {
      hasSearched.value = false;
      products.value = [];
    }
  }
}

function handleProductClick(product: any) {
  if (isInCart(product.id)) {
    emit('remove', product.id);
  } else {
    const costPrice = product.purchase_price || 0;
    const salePrice = product.selling_price || 0;

    // ✅ Show category in toast for Fodder shops
    const extraInfo = shopType.value !== 'auto-parts' && product.category 
      ? ` | ${product.category.name}` 
      : shopType.value === 'auto-parts' && product.brand
      ? ` | ${product.brand.name}`
      : '';
    
    showToast(
      `📦 ${product.name}${extraInfo} | Cost: Rs ${costPrice} | Sale: Rs ${salePrice}`,
      'info',
      { duration: 3000 }
    );

    emit('add', product);
  }
}

async function loadProducts() {
  const hasActiveFilter = searchQuery.value.trim() || brandFilter.value || categoryFilter.value;

  if (!hasActiveFilter) {
    products.value = [];
    hasSearched.value = false;
    return;
  }

  loading.value = true;
  try {
    const params: any = {
      per_page: 100,
      active_only: true,
    };

    if (searchQuery.value) params.search = searchQuery.value;
    if (shopType.value === 'auto-parts' && brandFilter.value) params.brand_id = brandFilter.value;
    if (categoryFilter.value) params.category_id = categoryFilter.value;

    const response = await api.get('/products', { params });

    if (response.data.success === false) {
      showToast(response.data.message || 'Failed to load products', 'error');
      products.value = [];
      return;
    }

    products.value = response.data.data?.data || response.data.data || [];
  } catch (error: any) {
    console.error('Failed to load products:', error);
    showToast(error.response?.data?.message || 'Failed to load products', 'error');
    products.value = [];
  } finally {
    loading.value = false;
  }
}

async function loadBrandsAndCategories() {
  try {
    const [brandResponse, categoryResponse] = await Promise.all([
      api.get('/brands', { params: { active_only: true, limit: 100 } }),
      api.get('/categories', { params: { active_only: true, limit: 100 } }),
    ]);

    if (brandResponse.data.success) {
      brands.value = brandResponse.data.data?.data || brandResponse.data.data || [];
    }
    if (categoryResponse.data.success) {
      categories.value = categoryResponse.data.data?.data || categoryResponse.data.data || [];
    }
  } catch (error: any) {
    console.error('Failed to load brands/categories:', error);
  }
}

function refresh() {
  if (searchQuery.value.trim() || brandFilter.value || categoryFilter.value) {
    loadProducts();
  }
}

// ============================================================
// WATCHERS
// ============================================================
watch(() => props.selectedIds, (newVal) => {
  selectedIds.value = newVal || [];
}, { immediate: true });

watch([brandFilter, categoryFilter], () => {
  if (brandFilter.value || categoryFilter.value) {
    hasSearched.value = true;
    loadProducts();
  } else if (!searchQuery.value.trim()) {
    products.value = [];
    hasSearched.value = false;
  }
});

watch(() => shopType.value, () => {
  loadBrandsAndCategories();
});

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(() => {
  loadBrandsAndCategories();
});

defineExpose({ refresh, products });
</script>

<style scoped>
.product-search {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

/* ============================================================
   SEARCH & FILTERS - Smaller & Cleaner
   ============================================================ */
.search-filters {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  align-items: center;
}

.search-wrapper {
  flex: 2;
  min-width: 120px;
}

.search-input {
  width: 100%;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 11px;
  background: #ffffff;
  height: 28px;
  transition: all 0.2s;
}

.search-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.search-input::placeholder {
  color: #9ca3af;
  font-size: 11px;
}

.filter-group {
  display: flex;
  gap: 4px;
  flex: 1;
  min-width: 160px;
}

.filter-select {
  flex: 1;
  padding: 4px 6px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 11px;
  background: #ffffff;
  height: 28px;
  min-width: 70px;
  transition: all 0.2s;
  color: #374151;
}

.filter-select:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

/* ============================================================
   LOADING / EMPTY / PROMPT
   ============================================================ */
.search-loading {
  padding: 10px;
  text-align: center;
  color: #6b7280;
  font-size: 11px;
}

.search-loading .spinner {
  display: inline-block;
  animation: spin 1s linear infinite;
  margin-right: 4px;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.search-prompt {
  padding: 14px;
  text-align: center;
  color: #9ca3af;
  font-size: 11px;
}

.search-empty {
  padding: 14px;
  text-align: center;
  color: #9ca3af;
  font-size: 11px;
}

/* ============================================================
   PRODUCT TILES - Cleaner & Smaller
   ============================================================ */
.product-tiles {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  max-height: 200px;
  overflow-y: auto;
  padding: 2px 0;
  align-content: flex-start;
}

.product-tiles::-webkit-scrollbar {
  width: 4px;
}

.product-tiles::-webkit-scrollbar-track {
  background: #f3f4f6;
  border-radius: 2px;
}

.product-tiles::-webkit-scrollbar-thumb {
  background: #d1d5db;
  border-radius: 2px;
}

.product-tile {
  padding: 4px 8px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.15s;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  min-height: 26px;
  min-width: 90px;
  position: relative;
  font-size: 11px;
}

.product-tile:hover {
  background: #ecfdf5;
  border-color: #059669;
}

.product-tile.in-cart {
  background: #d1fae5;
  border-color: #059669;
}

.product-info {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px;
}

.product-name {
  font-weight: 500;
  color: #1f2937;
  font-size: 11px;
}

/* ✅ Auto Parts: Vehicle & Brand */
.product-vehicle {
  font-size: 9px;
  color: #6b7280;
  background: #f3f4f6;
  padding: 0px 6px;
  border-radius: 10px;
}

.product-brand {
  font-size: 9px;
  color: #6b7280;
  background: #e5e7eb;
  padding: 0px 6px;
  border-radius: 10px;
}

/* ✅ Feed & Fodder: Category */
.product-category {
  font-size: 9px;
  color: #059669;
  background: #ecfdf5;
  padding: 0px 6px;
  border-radius: 10px;
  font-weight: 500;
}

.in-cart-badge {
  color: #059669;
  font-weight: 700;
  font-size: 11px;
  flex-shrink: 0;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 600px) {
  .search-filters {
    flex-direction: column;
    gap: 4px;
  }

  .search-wrapper {
    width: 100%;
    flex: none;
    min-width: 0;
  }

  .filter-group {
    width: 100%;
    min-width: 0;
    flex-direction: row;
  }

  .filter-select {
    min-width: 0;
    flex: 1;
  }

  .product-tiles {
    max-height: 150px;
  }
}
</style>