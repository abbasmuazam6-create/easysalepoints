<template>
  <div class="products-page">
    <!-- Action Bar -->
    <ActionBar
      :actions="actions"
      :selected-count="selectedIds.length"
      :all-selected="allSelected"
      :loading="loading"
      @toggle-all="toggleAll"
      @refresh="refresh"
      @add="openCreateModal"
      @edit="openEditModal"
      @delete="bulkDelete"
      @damaged="bulkDamaged"
      @export="exportProducts"
      @stock="openStockMovement"
    />

    <!-- Filters -->
    <div class="filters-wrapper">
      <FilterBar
        :filters="filters"
        :filter-fields="filterFields"
        search-placeholder="Search products..."
        @filter-change="applyFilters"
        @clear="clearFilters"
      />
      <div class="deleted-toggle">
        <label>
          <input type="checkbox" v-model="showDeleted" @change="loadProducts" />
          🗑️ Show Deleted Products
        </label>
        <span v-if="deletedCount > 0" class="deleted-count">({{ deletedCount }} deleted)</span>
      </div>
    </div>

    <!-- ✅ Modern SaaS Loading State -->
    <div v-if="loading" class="loading-state">
      <div class="loading-skeleton">
        <div class="skeleton-row" v-for="i in 5" :key="i">
          <div class="skeleton-cell" v-for="j in 6" :key="j"></div>
        </div>
      </div>
      <div class="loading-overlay">
        <div class="loading-spinner">
          <div class="spinner-ring"></div>
          <span class="loading-text">Loading products...</span>
        </div>
      </div>
    </div>

    <!-- ✅ DataTable - Only show when NOT loading -->
    <DataTable
      v-else
      :data="displayProducts"
      :columns="columns"
      :selectable="!showDeleted"
      :selected-ids="selectedIds"
      @update:selected-ids="selectedIds = $event"
      :loading="loading"
      :show-total="false"
      :show-pagination="false"
      :pagination="pagination"
      :items-per-page="perPage"
      @update:items-per-page="updatePerPage"
      empty-message="No products found"
      class="data-table-wrapper"
      @edit="openEditModal"
      @delete="confirmDelete"
    >
      <!-- Custom Columns -->
      <template #col-name="{ item }">
        <div class="product-name" @dblclick="!item.deleted_at && startInlineEdit(item.id, 'name')">
          {{ item.name }}
        </div>
        <div v-if="shopType === 'auto-parts' && item.vehicle && !item.deleted_at" class="product-vehicle">
          {{ item.vehicle }}
        </div>
      </template>

      <template v-if="shopType === 'auto-parts'" #col-brand="{ item }">
        <span>{{ item.brand?.name || '-' }}</span>
      </template>

      <template #col-category="{ item }">
        <span>{{ item.category?.name || '-' }}</span>
      </template>

<!-- ✅ Feed & Fodder: Unit with Alternative Stock -->
<template v-if="shopType !== 'auto-parts'" #col-unit="{ item }">
  <div class="unit-stock-cell">
    <span class="unit-label">{{ item.unit_1_label || item.unit_1 || 'Bags' }}</span>
    <span class="unit-stock">{{ formatNumber(item.stock_quantity_1 || 0) }}</span>
  </div>
</template>

<!-- ✅ Feed & Fodder: Weight Column (KGs / Mann) -->
<template v-if="shopType !== 'auto-parts'" #col-weight="{ item }">
  <div class="weight-cell">
    <span class="weight-kg">{{ formatNumber(item.stock_quantity_2 || 0) }} Kg</span>
    <span class="weight-mann">{{ formatMann(item.stock_quantity_2 || 0) }}</span>
  </div>
</template>
      <template #col-price="{ item }">
        <div class="price-cell">
          <span v-if="editingId === item.id && editingField === 'selling_price' && !item.deleted_at">
            <input v-model.number="editForm.selling_price" class="inline-input" @blur="saveInlineEdit(item.id, 'selling_price')" @keyup.enter="saveInlineEdit(item.id, 'selling_price')" autofocus />
          </span>
          <span v-else class="sale-price" @dblclick="!item.deleted_at && startInlineEdit(item.id, 'selling_price')">
            Rs {{ formatPrice(item.selling_price) }}
          </span>
          <span class="cost-price" v-if="item.purchase_price">
            Cost: Rs {{ formatPrice(item.purchase_price) }}
          </span>
        </div>
      </template>

      <!-- Stock Column - Auto Parts only -->
      <template v-if="shopType === 'auto-parts'" #col-stock="{ item }">
        <div class="stock-cell">
          {{ formatNumber(item.stock_quantity) }}
        </div>
      </template>

      <template v-if="shopType === 'auto-parts'" #col-locations="{ item }">
        <span 
          v-if="item.stock_by_location && item.stock_by_location.length && !item.deleted_at" 
          class="location-badge" 
          @click="openLocationModal(item)"
        >
           {{ item.stock_by_location.length }}
        </span>
        <span v-else class="no-location">-</span>
      </template>

      <template #col-status="{ item }">
        <span v-if="item.deleted_at" class="status-badge deleted"> Deleted</span>
        <span v-else class="status-badge" :class="getStatusClass(item)">{{ getStatusLabel(item) }}</span>
      </template>

      <template #actions="{ item }">
        <div class="action-buttons">
          <button v-if="item.deleted_at" class="action-btn restore" @click="restoreProduct(item)">↩️ Restore</button>
          <template v-else>
            <button class="action-btn edit" @click="openEditModal(item)">Edit</button>
            <button class="action-btn delete" @click="confirmDelete(item)">Delete</button>
          </template>
        </div>
      </template>
    </DataTable>

    <StickyTotalRow
      :columns="columns"
      :totals="totalData"
      :row-count="displayProducts.length"
      :total-items="pagination.total || 0"
      :formatters="totalFormatters"
      :per-page="perPage"
      :current-page="pagination.current_page || 1"
      :total-pages="pagination.last_page || 1"
      @update:perPage="updatePerPage"
      @pageChange="goToPage"
    />

    <!-- ==========================================================
         MODALS
         ========================================================== -->

    <!-- Add Product Modal -->
    <AddProductModal
      v-show="shouldShowAddModal"
      :show="shouldShowAddModal"
      :shop-type="shopType"
      :brands="brands"
      :categories="categories"
      @close="closeAddModal"
      @save="saveAddProduct"
      @brand-added="handleBrandAdded"
      @category-added="handleCategoryAdded"
    />

    <!-- Edit Modal -->
    <EditProductModal
      v-show="shouldShowEditModal"
      :show="shouldShowEditModal"
      :product="editProductData"
      :brands="brands"
      :categories="categories"
      :shop-type="shopType"
      @close="closeEditModal"
      @save="saveEditProduct"
    />

    <!-- Bulk Delete Confirmation Modal -->
    <ConfirmModal
      v-model="showBulkDeleteModal"
      title="Delete Selected Products"
      :message="bulkDeleteMessage"
      confirm-text="Delete All"
      cancel-text="Cancel"
      variant="danger"
      @confirm="confirmBulkDelete"
      @cancel="showBulkDeleteModal = false"
    />

    <!-- Single Delete Confirmation Modal -->
    <ConfirmModal
      v-model="showDeleteModal"
      title="Delete Product"
      :message="deleteMessage"
      confirm-text="Delete"
      cancel-text="Cancel"
      variant="danger"
      @confirm="executeDelete"
      @cancel="cancelDelete"
    />

    <!-- Damaged Modal -->
    <DamageModal
      v-if="showDamagedModal"
      :show="showDamagedModal"
      :product="damagedTarget"
      :suppliers="suppliers"
      @close="closeDamagedModal"
      @save="executeDamaged"
    />

    <!-- Location Modal -->
    <LocationModal
      v-if="showLocationModal"
      :show="showLocationModal"
      :product="locationProduct"
      @close="closeLocationModal"
      @transferred="onLocationTransfer"
    />

    <!-- Import Modal -->
    <ImportProducts
      v-if="showImportModal"
      :show="showImportModal"
      @close="closeImportModal"
      @imported="onImported"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onActivated, computed, watch } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useProductStore } from '@/stores/product';
import { useLocationStore } from '@/stores/location';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';
import { useTabStore } from '@/stores/tabs';
import ActionBar from '@/components/common/ActionBar.vue';
import FilterBar from '@/components/common/FilterBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import StickyTotalRow from '@/components/common/StickyTotalRow.vue';
import AddProductModal from '@/views/products/components/AddProductModal.vue';
import EditProductModal from '@/views/products/components/EditProductModal.vue';
import DamageModal from '@/views/products/components/DamageModal.vue';
import LocationModal from '@/views/products/components/LocationModal.vue';
import ImportProducts from '@/views/products/Import.vue';
import api from '@/api';

const router = useRouter();
const route = useRoute();
const productStore = useProductStore();
const locationStore = useLocationStore();
const shopStore = useShopStore();
const toastStore = useToastStore();
const tabStore = useTabStore();
const { showToast } = toastStore;

// ============================================================
// COMPUTED
// ============================================================
const products = computed(() => productStore.products || []);
const pagination = computed(() => productStore.pagination);
const loading = computed(() => productStore.loading);
const editingId = computed(() => productStore.editingId);
const editingField = computed(() => productStore.editingField);

const shopType = computed(() => shopStore.currentShopType || 'auto-parts');

const showDeleted = ref(false);

const displayProducts = computed(() => {
  if (showDeleted.value) {
    return products.value.filter(p => p.deleted_at);
  }
  return products.value.filter(p => !p.deleted_at);
});

const deletedCount = computed(() => products.value.filter(p => p.deleted_at).length);

// ============================================================
// STATE
// ============================================================
const perPage = ref(20);

const filters = ref({
  search: '',
  brand_id: null as number | null,
  category_id: null as number | null,
  location_id: null as number | null,
  status: '',
});

const editForm = ref({
  name: '',
  selling_price: 0,
  stock: 0,
});

const selectedIds = ref<number[]>([]);
const locations = ref<any[]>([]);
const brands = ref<any[]>([]);
const categories = ref<any[]>([]);
const suppliers = ref<any[]>([]);
const showLocations = ref<number | null>(null);

// Modals
const showAddModal = ref(false);
const showEditModal = ref(false);
const showDamagedModal = ref(false);
const showDeleteModal = ref(false);
const showBulkDeleteModal = ref(false);
const showImportModal = ref(false);
const showLocationModal = ref(false);
const locationProduct = ref<any>(null);
const editProductData = ref<any>(null);
const damagedTarget = ref<any>(null);
const transferTarget = ref<any>(null);
const deleteTarget = ref<any>(null);
const deleteMessage = ref('');
const bulkDeleteMessage = ref('');
const bulkDeleteCount = ref(0);

// ============================================================
// MODAL VISIBILITY
// ============================================================
const isProductsPage = computed(() => route.path === '/dashboard/products');
const shouldShowAddModal = computed(() => showAddModal.value && isProductsPage.value);
const shouldShowEditModal = computed(() => showEditModal.value && isProductsPage.value);

// ============================================================
// TABLE CONFIG - Updated for Feed & Fodder
// ============================================================
const columns = computed(() => {
  const baseColumns = [
    { key: 'name', label: 'Product Name', width: shopType.value === 'auto-parts' ? '20%' : '16%' },
  ];

  if (shopType.value === 'auto-parts') {
    baseColumns.push(
      { key: 'brand', label: 'Brand', width: '10%' },
      { key: 'category', label: 'Category', width: '10%' }
    );
  } else {
    baseColumns.push(
      { key: 'category', label: 'Category', width: '10%' },
      { key: 'unit', label: 'Unit / Stock', width: '12%', align: 'center' },
      { key: 'weight', label: 'Weight (KGs / Mann)', width: '14%', align: 'center' }
    );
  }

  baseColumns.push(
    { key: 'price', label: 'Sale Price / Cost', width: '16%', align: 'right' }
  );

  if (shopType.value === 'auto-parts') {
    baseColumns.push({ key: 'stock', label: 'Stock', width: '12%', align: 'center' });
    baseColumns.push({ key: 'locations', label: 'Locations', width: '10%', align: 'center' });
  }

  baseColumns.push({ key: 'status', label: 'Status', width: '10%', align: 'center' });

  if (showDeleted.value) {
    baseColumns.push({ key: 'actions', label: 'Actions', width: '10%', align: 'center' });
  }

  return baseColumns;
});

// ============================================================
// ACTION BAR
// ============================================================
const actions = computed(() => {
  const baseActions = [];

 baseActions.push({
    key: 'add',
    label: 'Add',
    icon: '➕',
    class: 'add',
    event: 'add',
    requiresSelection: false,
  });
  // Damaged only for auto-parts
  if (shopType.value === 'auto-parts') {
    baseActions.push({
      key: 'damaged',
      label: 'Damaged',
      icon: '⚠️',
      class: 'damaged',
      event: 'damaged',
      requiresSelection: true,
    });
  }

  baseActions.push(
    {
      key: 'delete',
      label: 'Delete',
      icon: '🗑️',
      class: 'delete',
      event: 'delete',
      requiresSelection: true,
    },
    {
      key: 'export',
      label: 'Export',
      icon: '📥',
      class: 'export',
      event: 'export',
      requiresSelection: false,
    }
  );

  return baseActions;
});

// ============================================================
// FILTER FIELDS
// ============================================================
const filterFields = computed(() => {
  const fields: any[] = [];

  if (shopType.value === 'auto-parts') {
    fields.push({
      key: 'brand_id',
      label: 'Brand',
      type: 'select',
      options: Array.isArray(brands.value) ? brands.value.map((b: any) => ({ value: b.id, label: b.name })) : [],
    });
    fields.push({
      key: 'category_id',
      label: 'Category',
      type: 'select',
      options: Array.isArray(categories.value) ? categories.value.map((c: any) => ({ value: c.id, label: c.name })) : [],
    });
    
    fields.push({
      key: 'location_id',
      label: 'Location',
      type: 'select',
      options: Array.isArray(locations.value) ? locations.value.map((l: any) => ({ value: l.id, label: l.name })) : [],
    });
  } else {
    fields.push({
      key: 'category_id',
      label: 'Category',
      type: 'select',
      options: Array.isArray(categories.value) ? categories.value.map((c: any) => ({ value: c.id, label: c.name })) : [],
    });
  }

  fields.push({
    key: 'status',
    label: 'Status',
    type: 'select',
    options: [
      { value: 'in-stock', label: '✅ In Stock' },
      { value: 'low-stock', label: '🟡 Low Stock' },
      { value: 'out-of-stock', label: '❌ Out of Stock' },
    ],
  });

  return fields;
});

// ============================================================
// TOTALS
// ============================================================
const totalData = computed(() => ({
  price: totalSalePrice.value,
  stock: totalStock.value,
}));

const totalFormatters = {
  price: (value: number) => 'Rs ' + Math.round(value).toLocaleString(),
  stock: (value: number) => Math.round(value).toLocaleString(),
};

const allSelected = computed(() => {
  if (!displayProducts.value || displayProducts.value.length === 0) return false;
  return selectedIds.value.length === displayProducts.value.length;
});

const totalSalePrice = computed(() => {
  if (!displayProducts.value || displayProducts.value.length === 0) return 0;
  return Math.round(displayProducts.value.reduce((sum: number, p: any) => sum + Number(p.selling_price || 0), 0));
});

const totalCostPrice = computed(() => {
  if (!displayProducts.value || displayProducts.value.length === 0) return 0;
  return Math.round(displayProducts.value.reduce((sum: number, p: any) => sum + Number(p.purchase_price || 0), 0));
});

const totalStock = computed(() => {
  if (!displayProducts.value || displayProducts.value.length === 0) return 0;
  if (shopType.value === 'auto-parts') {
    return Math.round(displayProducts.value.reduce((sum: number, p: any) => sum + Number(p.stock_quantity || 0), 0));
  } else {
    // For Feed & Fodder, total stock in KG
    return Math.round(displayProducts.value.reduce((sum: number, p: any) => sum + Number(p.stock_quantity_2 || 0), 0));
  }
});

// ============================================================
// HELPERS
// ============================================================
function formatPrice(price: any) {
  const num = Number(price);
  if (isNaN(num) || num === 0) return '0';
  return Math.round(num).toLocaleString();
}

function formatNumber(value: any) {
  const num = Number(value);
  if (isNaN(num)) return '0';
  return Math.round(num).toString();
}

function formatMann(kg: number): string {
  if (!kg || kg === 0) return '0 Mann';
  const mann = kg / 40;
  return Math.round(mann).toString() + ' Mann';
}

function getStatusLabel(item: any) {
  if (item.deleted_at) return 'Deleted';
  const stock = shopType.value === 'auto-parts' 
    ? Number(item.stock_quantity) || 0 
    : Number(item.stock_quantity_2) || 0;
  const minStock = Number(item.minimum_stock) || 0;
  if (stock <= 0) return 'Out of Stock';
  if (stock <= minStock) return 'Low Stock';
  return 'In Stock';
}

function getStatusClass(item: any) {
  if (item.deleted_at) return 'deleted';
  const stock = shopType.value === 'auto-parts' 
    ? Number(item.stock_quantity) || 0 
    : Number(item.stock_quantity_2) || 0;
  const minStock = Number(item.minimum_stock) || 0;
  if (stock <= 0) return 'out-of-stock';
  if (stock <= minStock) return 'low-stock';
  return 'in-stock';
}

function toggleAll(checked: boolean) {
  if (!displayProducts.value) return;
  selectedIds.value = checked ? displayProducts.value.map((p: any) => p.id) : [];
}

// ============================================================
// LOAD FUNCTIONS
// ============================================================
async function loadProducts() {
  try {
    const params: any = {};
    if (filters.value.search) params.search = filters.value.search;
    if (filters.value.brand_id) params.brand_id = filters.value.brand_id;
    if (filters.value.category_id) params.category_id = filters.value.category_id;
    if (filters.value.location_id && shopType.value === 'auto-parts') {
      params.location_id = filters.value.location_id;
    }
    if (filters.value.status) params.status = filters.value.status;
    params.per_page = perPage.value;

    if (showDeleted.value) {
      await productStore.fetchProductsWithDeleted(params);
    } else {
      await productStore.fetchProducts(params);
    }
  } catch (error) {
    console.error('Error loading products:', error);
    showToast('Failed to load products', 'error');
  }
}

async function loadBrandsAndCategories() {
  try {
    const brandResponse = await api.get('/brands', { params: { active_only: true } });
    const categoryResponse = await api.get('/categories', { params: { active_only: true } });
    if (brandResponse.data.success) {
      let brandData = [];
      const rawData = brandResponse.data.data;
      if (Array.isArray(rawData)) {
        brandData = rawData;
      } else if (rawData && Array.isArray(rawData.data)) {
        brandData = rawData.data;
      }
      brands.value = brandData;
    }
    if (categoryResponse.data.success) {
      categories.value = Array.isArray(categoryResponse.data.data) ? categoryResponse.data.data : [];
    }
  } catch (error) {
    console.error('Error loading brands/categories:', error);
    brands.value = [];
    categories.value = [];
  }
}

async function loadLocations() {
  try {
    await locationStore.fetchLocations({ active_only: true });
    locations.value = locationStore.locations || [];
  } catch (error) {
    locations.value = [];
  }
}

async function applyFilters() {
  await loadProducts();
}

async function clearFilters() {
  filters.value = { search: '', brand_id: null, category_id: null, location_id: null, status: '' };
  await loadProducts();
}

async function goToPage(page: number) {
  if (page < 1 || page > (pagination.value.last_page || 1)) return;
  await productStore.fetchProducts({ ...filters.value, page, per_page: perPage.value });
}

async function refresh() {
  await loadProducts();
  showToast('Data refreshed!', 'success');
}

function updatePerPage(newPerPage: number) {
  perPage.value = newPerPage;
  loadProducts();
}

// ============================================================
// ADD MODAL - FIXED
// ============================================================
function openCreateModal() {
  showAddModal.value = true;
}

function closeAddModal() {
  showAddModal.value = false;
}

// ✅ FIXED: Product is already created by the modal
// Just refresh the list and show success
async function saveAddProduct(product: any) {
  try {
    console.log('🟢 Product created, refreshing list:', product);
    
    // ✅ Product already created - just refresh the list
    await loadProducts();
    
    // ✅ Close modal
    closeAddModal();
    
    // ✅ Show success
    showToast('Product added successfully!', 'success');
  } catch (error: any) {
    console.error('❌ Error refreshing products:', error);
    showToast(error.message || 'Failed to refresh products', 'error');
  }
}
// ============================================================
// EDIT MODAL
// ============================================================
function openEditModal(product: any) {
  if (!product && selectedIds.value.length === 1) {
    product = displayProducts.value.find((p: any) => p.id === selectedIds.value[0]);
  }
  if (!product || product.deleted_at) {
    showToast('Cannot edit a deleted product', 'warning');
    return;
  }
  editProductData.value = product;
  showEditModal.value = true;
}

function closeEditModal() {
  showEditModal.value = false;
}

async function saveEditProduct(data: any) {
  try {
    const payload = {
      ...data,
      shop_id: data.shop_id || shopStore.currentShopId,
    };
    await productStore.updateProduct(data.id, payload);
    showToast('Product updated successfully!', 'success');
    closeEditModal();
    await loadProducts();
  } catch (error: any) {
    showToast(error.message || 'Failed to update product', 'error');
  }
}

// ============================================================
// BULK DELETE
// ============================================================
function bulkDelete() {
  if (selectedIds.value.length === 0) {
    showToast('Please select products to delete', 'warning');
    return;
  }
  bulkDeleteCount.value = selectedIds.value.length;
  bulkDeleteMessage.value = `Are you sure you want to delete ${bulkDeleteCount.value} selected product(s)? This action can be undone.`;
  showBulkDeleteModal.value = true;
}

async function confirmBulkDelete() {
  try {
    let deletedCount = 0;
    const idsToDelete = [...selectedIds.value];
    for (const id of idsToDelete) {
      await productStore.deleteProduct(id);
      deletedCount++;
    }
    showToast(`${deletedCount} products deleted successfully!`, 'success');
    selectedIds.value = [];
    await loadProducts();
  } catch (error: any) {
    showToast(error.message || 'Failed to delete some products', 'error');
  } finally {
    showBulkDeleteModal.value = false;
  }
}

// ============================================================
// SINGLE DELETE
// ============================================================
function confirmDelete(product: any) {
  if (product.deleted_at) {
    showToast('Product is already deleted', 'warning');
    return;
  }
  deleteTarget.value = product;
  deleteMessage.value = `Are you sure you want to delete "${product.name}"? This action can be undone.`;
  showDeleteModal.value = true;
}

function cancelDelete() {
  deleteTarget.value = null;
}

async function executeDelete() {
  if (!deleteTarget.value) return;
  try {
    await productStore.deleteProduct(deleteTarget.value.id);
    showToast('Product deleted!', 'success');
    await loadProducts();
  } catch (error: any) {
    const message = error.response?.data?.message || error.message || 'Failed to delete';
    showToast(message, 'error');
  } finally {
    showDeleteModal.value = false;
    deleteTarget.value = null;
  }
}

// ============================================================
// INLINE EDITING
// ============================================================
function startInlineEdit(id: number, field: string) {
  if (field === 'stock') return;
  if (!displayProducts.value) return;
  const product = displayProducts.value.find((p: any) => p.id === id);
  if (product && !product.deleted_at) {
    editForm.value = {
      name: product.name || '',
      selling_price: Math.round(Number(product.selling_price) || 0),
      stock: Math.round(Number(product.stock_quantity) || 0),
    };
    productStore.startInlineEdit(id, field);
  }
}

async function saveInlineEdit(id: number, field: string) {
  if (field === 'stock') return;
  let value: any = editForm.value[field as keyof typeof editForm.value];
  if (field === 'selling_price') {
    value = parseFloat(value);
    if (isNaN(value) || value < 0) {
      showToast('Price must be a positive number', 'warning');
      return;
    }
    value = Math.round(value);
  }
  if (field === 'name' && !value) {
    showToast('Name is required', 'warning');
    return;
  }
  try {
    const updateData: any = {};
    if (field === 'name') {
      updateData.name = value;
      await productStore.updateProduct(id, updateData);
      showToast('Name updated!', 'success');
    } else if (field === 'selling_price') {
      updateData.selling_price = value;
      await productStore.updateProduct(id, updateData);
      showToast('Price updated!', 'success');
    }
    await loadProducts();
  } catch (error: any) {
    showToast(error.message || 'Failed to update', 'error');
  }
  productStore.cancelInlineEdit();
}

// ============================================================
// DAMAGED
// ============================================================
function bulkDamaged() {
  if (selectedIds.value.length === 0) {
    showToast('Please select a product to mark as damaged', 'warning');
    return;
  }
  if (selectedIds.value.length > 1) {
    showToast('Please select only one product', 'warning');
    return;
  }
  const product = displayProducts.value.find((p: any) => p.id === selectedIds.value[0]);
  if (product && !product.deleted_at) {
    damagedTarget.value = product;
    showDamagedModal.value = true;
  } else {
    showToast('Cannot mark a deleted product as damaged', 'warning');
  }
}

function closeDamagedModal() {
  showDamagedModal.value = false;
  damagedTarget.value = null;
}

async function executeDamaged(data: any) {
  try {
    await productStore.markDamaged(damagedTarget.value.id, data);
    showToast('Product marked as damaged!', 'success');
    closeDamagedModal();
    await loadProducts();
  } catch (error: any) {
    showToast(error.message || 'Failed to mark as damaged', 'error');
  }
}

// ============================================================
// TRANSFER
// ============================================================
function openLocationModal(product: any) {
  if (product.deleted_at) {
    showToast('Cannot view locations of a deleted product', 'warning');
    return;
  }
  locationProduct.value = product;
  showLocationModal.value = true;
}

function closeLocationModal() {
  showLocationModal.value = false;
  locationProduct.value = null;
}

async function onLocationTransfer() {
  await loadProducts();
}

// ============================================================
// EXPORT
// ============================================================
function exportProducts() {
  const ids = selectedIds.value.length > 0 ? selectedIds.value : displayProducts.value.map((p: any) => p.id);
  const url = `/products/export?ids=${ids.join(',')}`;
  window.open(url, '_blank');
}

// ============================================================
// IMPORT
// ============================================================
function openImport() {
  router.push({ name: 'ProductImport' });
}

function closeImportModal() {
  showImportModal.value = false;
}

async function onImported() {
  await loadProducts();
}

// ============================================================
// RESTORE
// ============================================================
async function restoreProduct(product: any) {
  try {
    await productStore.restoreProduct(product.id);
    showToast('Product restored successfully!', 'success');
    await loadProducts();
  } catch (error: any) {
    showToast(error.message || 'Failed to restore product', 'error');
  }
}

// ============================================================
// LIFECYCLE
// ============================================================
watch(() => shopType.value, () => loadProducts());
watch(displayProducts, (newVal) => {
  console.log('🔄 displayProducts changed:', newVal.length);
}, { deep: true });

onMounted(async () => {
  await loadLocations();
  await loadBrandsAndCategories();
  await loadProducts();
});

onActivated(() => {
  if (!loading.value) loadProducts();
});
</script>

<style scoped>
.products-page {
  display: flex;
  flex-direction: column;
  height: 100%;
  min-height: 100%;
  padding: 0;
  overflow: hidden;
}

.filters-wrapper {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 8px;
  flex-shrink: 0;
}
.filters-wrapper .filters-bar {
  flex: 1;
  min-width: 200px;
}

.deleted-toggle {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: #4b5563;
  white-space: nowrap;
  padding: 4px 10px;
  background: #f9fafb;
  border-radius: 4px;
  border: 1px solid #e5e7eb;
  flex-shrink: 0;
}
.deleted-toggle label {
  display: flex;
  align-items: center;
  gap: 4px;
  cursor: pointer;
}
.deleted-toggle input[type="checkbox"] {
  width: 14px;
  height: 14px;
  cursor: pointer;
  accent-color: #059669;
}
.deleted-count {
  color: #6b7280;
  font-size: 11px;
}

:deep(.data-table-wrapper) {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 0;
  overflow: hidden;
}
:deep(.data-table-wrapper .table-container) {
  flex: 1;
  overflow: auto;
}

/* ============================================================
   ✅ MODERN SAAS LOADING STATE
   ============================================================ */
.loading-state {
  flex: 1;
  position: relative;
  background: #ffffff;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  overflow: hidden;
  min-height: 300px;
}

.loading-skeleton {
  padding: 16px;
}

.skeleton-row {
  display: flex;
  gap: 12px;
  margin-bottom: 10px;
}

.skeleton-row:last-child {
  margin-bottom: 0;
}

.skeleton-cell {
  height: 32px;
  background: #f1f5f9;
  border-radius: 6px;
  flex: 1;
  animation: shimmer 1.5s ease-in-out infinite;
  background-image: linear-gradient(
    90deg,
    #f1f5f9 0%,
    #e2e8f0 50%,
    #f1f5f9 100%
  );
  background-size: 200% 100%;
}

.skeleton-cell:nth-child(1) { flex: 2; }
.skeleton-cell:nth-child(2) { flex: 1; }
.skeleton-cell:nth-child(3) { flex: 1; }
.skeleton-cell:nth-child(4) { flex: 0.8; }
.skeleton-cell:nth-child(5) { flex: 1; }
.skeleton-cell:nth-child(6) { flex: 0.6; }

@keyframes shimmer {
  0% {
    background-position: -200% 0;
  }
  100% {
    background-position: 200% 0;
  }
}

.loading-overlay {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.7);
  backdrop-filter: blur(2px);
}

.loading-spinner {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}

.spinner-ring {
  width: 40px;
  height: 40px;
  border: 3px solid #e2e8f0;
  border-top-color: #059669;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

.loading-text {
  font-size: 13px;
  color: #64748b;
  font-weight: 500;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* ============================================================
   DATA TABLE STYLES
   ============================================================ */
.data-table {
  table-layout: fixed;
  width: 100%;
}
.data-table td {
  padding: 6px 8px;
  vertical-align: middle;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.data-table td:first-child {
  white-space: normal;
}

.product-name {
  font-weight: 500;
  color: #0f172a;
  cursor: pointer;
  padding: 2px 4px;
  border-radius: 3px;
}
.product-name:hover { background: #e2e8f0; }

.product-vehicle {
  font-size: 11px;
  color: #64748b;
  margin-top: 1px;
}

.price-cell {
  display: flex;
  flex-direction: column;
}
.sale-price {
  font-weight: 600;
  color: #059669;
  cursor: pointer;
  padding: 2px 4px;
  border-radius: 3px;
}
.sale-price:hover { background: #e2e8f0; }
.cost-price { font-size: 10px; color: #94a3b8; }

.stock-cell {
  padding: 2px 4px;
  border-radius: 3px;
  display: inline-block;
}

/* Feed & Fodder: Unit Stock Cell */
.unit-stock-cell {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1px;
}
.unit-label {
  font-size: 10px;
  font-weight: 600;
  color: #4b5563;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}
.unit-stock {
  font-size: 12px;
  font-weight: 600;
  color: #1f2937;
}

/* Feed & Fodder: Weight Cell */
.weight-cell {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1px;
}
.weight-kg {
  font-size: 12px;
  font-weight: 600;
  color: #1f2937;
}
.weight-mann {
  font-size: 10px;
  color: #6b7280;
  background: #f3f4f6;
  padding: 0px 8px;
  border-radius: 10px;
}

.status-badge {
  padding: 2px 10px;
  border-radius: 12px;
  font-size: 10px;
  font-weight: 500;
  text-align: center;
  display: inline-block;
}
.status-badge.in-stock { background: #dcfce7; color: #166534; }
.status-badge.low-stock { background: #fef3c7; color: #92400e; }
.status-badge.out-of-stock { background: #fee2e2; color: #991b1b; }
.status-badge.deleted { background: #f3f4f6; color: #6b7280; }

.action-buttons {
  display: flex;
  gap: 4px;
  flex-wrap: wrap;
  justify-content: center;
}
.action-btn {
  padding: 2px 8px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 10px;
  background: transparent;
  transition: all 0.2s;
}
.action-btn.edit:hover { background: #dbeafe; color: #1d4ed8; }
.action-btn.delete:hover { background: #fee2e2; color: #dc2626; }
.action-btn.restore {
  background: #d1fae5;
  color: #059669;
}
.action-btn.restore:hover { background: #a7f3d0; }

.location-badge {
  display: inline-block;
  padding: 2px 10px;
  background: #e0f2fe;
  color: #0369a1;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 500;
  cursor: pointer;
  position: relative;
}
.no-location { color: #94a3b8; font-size: 12px; }
.location-tooltip {
  display: block;
  position: absolute;
  bottom: 100%;
  left: 50%;
  transform: translateX(-50%);
  background: #0f172a;
  color: white;
  padding: 8px 12px;
  border-radius: 6px;
  font-size: 12px;
  z-index: 100;
  margin-bottom: 4px;
  min-width: 160px;
  white-space: nowrap;
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
.location-item {
  display: block;
  padding: 2px 0;
  border-bottom: 1px solid rgba(255,255,255,0.1);
}
.location-item:last-child { border-bottom: none; }

.inline-input {
  padding: 2px 6px;
  border: 1px solid #059669;
  border-radius: 4px;
  font-size: 12px;
  width: 100%;
  min-width: 80px;
  background: white;
}

:deep(.sticky-total-row) {
  flex-shrink: 0;
  margin: 0;
  border-top: 1px solid #e5e7eb;
  background: #ffffff;
  position: sticky;
  bottom: 0;
  z-index: 10;
}

@media (max-width: 768px) {
  .data-table td {
    padding: 4px 6px;
    font-size: 11px;
  }
  .filters-wrapper {
    flex-direction: column;
    align-items: stretch;
  }
  .deleted-toggle {
    justify-content: center;
  }
}
</style>