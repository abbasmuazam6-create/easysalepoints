<template>
  <AppModal
    v-model="isOpen"
    title="👁 Product Details"
    size="large"
    :show-footer="false"
    @cancel="close"
  >
    <template #body>
      <div v-if="loading" class="text-center py-8 text-gray-500">Loading...</div>
      <div v-else-if="product" class="product-details">
        <div class="detail-header">
          <h2>{{ product.name }}</h2>
          <span class="status-badge" :class="getStatusClass(product)">
            {{ getStatusLabel(product) }}
          </span>
        </div>
        <div class="detail-grid">
          <div>
            <p><strong>Brand:</strong> {{ product.brand || '-' }}</p>
            <p><strong>Vehicle:</strong> {{ product.vehicle || '-' }}</p>
            <p><strong>SKU:</strong> {{ product.sku || '-' }}</p>
            <p><strong>Unit:</strong> {{ product.unit || 'piece' }}</p>
          </div>
          <div>
            <p><strong>Sale Price:</strong> Rs {{ formatPrice(product.selling_price) }}</p>
            <p><strong>Cost Price:</strong> Rs {{ formatPrice(product.purchase_price) }}</p>
            <p><strong>Stock:</strong> {{ product.stock_quantity || 0 }}</p>
            <p><strong>Min Stock:</strong> {{ product.minimum_stock || 0 }}</p>
          </div>
        </div>
        <div v-if="product.description" class="description">
          <p><strong>Description:</strong> {{ product.description }}</p>
        </div>
        <div v-if="product.stock_by_location?.length" class="locations">
          <p><strong>📍 Stock by Location:</strong></p>
          <div v-for="loc in product.stock_by_location" :key="loc.location_id" class="location-item">
            {{ loc.location_name }}: {{ loc.quantity }} units
          </div>
        </div>
      </div>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { productApi } from '@/api/products';
import { useNotification } from '@/composables/useNotification';

const props = defineProps<{
  modelValue: boolean;
  productId?: number | null;
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void;
}>();

const { showNotification } = useNotification();

const isOpen = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
});

const loading = ref(false);
const product = ref<any>(null);

function formatPrice(price: number) {
  return price?.toLocaleString() || '0';
}

function getStatusLabel(product: any) {
  const stock = product.stock_quantity || 0;
  if (stock <= 0) return 'Out of Stock';
  if (stock <= (product.minimum_stock || 0)) return 'Low Stock';
  return 'In Stock';
}

function getStatusClass(product: any) {
  const stock = product.stock_quantity || 0;
  if (stock <= 0) return 'out-of-stock';
  if (stock <= (product.minimum_stock || 0)) return 'low-stock';
  return 'in-stock';
}

async function loadProduct() {
  if (!props.productId) { product.value = null; return; }
  loading.value = true;
  try {
    const response = await productApi.getProduct(props.productId);
    product.value = response.data.data;
  } catch (error: any) {
    showNotification(error.message || 'Failed to load product', 'error');
    product.value = null;
  } finally {
    loading.value = false;
  }
}

function close() { isOpen.value = false; }

watch(() => props.modelValue, (val) => { if (val && props.productId) loadProduct(); });
</script>

<style scoped>
.product-details { padding: 4px 0; }
.detail-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid #e5e7eb; padding-bottom: 12px; }
.detail-header h2 { font-size: 18px; font-weight: 600; color: #1a2332; margin: 0; }
.detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.detail-grid p { margin: 6px 0; font-size: 14px; }
.detail-grid p strong { color: #4b5563; }
.description { margin-top: 12px; padding-top: 12px; border-top: 1px solid #e5e7eb; }
.locations { margin-top: 12px; padding-top: 12px; border-top: 1px solid #e5e7eb; }
.location-item { font-size: 14px; padding: 4px 0; }
.status-badge { padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 500; }
.status-badge.in-stock { background: #d1fae5; color: #065f46; }
.status-badge.low-stock { background: #fef3c7; color: #92400e; }
.status-badge.out-of-stock { background: #fee2e2; color: #991b1b; }
</style>