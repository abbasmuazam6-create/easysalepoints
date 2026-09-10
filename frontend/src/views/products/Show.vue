<template>
  <div class="max-w-6xl mx-auto">
    <div class="flex items-center gap-3 mb-4">
      <button @click="closeTab" class="text-gray-500 hover:text-gray-700 transition-colors">
        <font-awesome-icon icon="fa-solid fa-arrow-left" />
      </button>
      <div v-if="product">
        <h1 class="text-lg font-semibold text-gray-900">{{ product.name }}</h1>
        <p class="text-xs text-gray-500">SKU: {{ product.sku }}</p>
      </div>
    </div>

    <div v-if="loading" class="flex justify-center py-12">
      <LoadingSpinner text="Loading product details..." />
    </div>

    <div v-else-if="error" class="bg-red-50 border border-red-200 rounded-lg p-6 text-center">
      <font-awesome-icon icon="fa-regular fa-circle-exclamation" class="text-3xl text-red-500 mb-3" />
      <p class="text-red-600">{{ error }}</p>
      <button @click="closeTab" class="text-emerald-600 hover:text-emerald-700 mt-4 inline-block">
        Close Tab
      </button>
    </div>

    <div v-else-if="product" class="space-y-4">
      <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4">
        <div class="grid grid-cols-2 gap-4">
          <div>
            <p class="text-xs text-gray-500">Name</p>
            <p class="text-sm font-medium">{{ product.name }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-500">SKU</p>
            <p class="text-sm font-medium">{{ product.sku }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-500">Category</p>
            <p class="text-sm font-medium">{{ product.category?.name || '-' }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-500">Brand</p>
            <p class="text-sm font-medium">{{ product.brand?.name || '-' }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-500">Sale Price</p>
            <p class="text-sm font-medium">${{ product.sale_price?.toFixed(2) || '0.00' }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-500">Stock</p>
            <p class="text-sm font-medium">{{ product.current_stock || 0 }}</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useProductStore } from '@/stores/product';
import { useTabStore } from '@/stores/tabs';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';

const route = useRoute();
const router = useRouter();
const tabStore = useTabStore();
const productStore = useProductStore();

const productId = ref(Number(route.params.id));
const loading = ref(true);
const error = ref('');

const product = computed(() => productStore.currentProduct);

const closeTab = () => {
  const tabId = `product-${productId.value}`;
  tabStore.removeTab(tabId);
  if (tabStore.tabs.length === 0) {
    router.push('/dashboard');
  }
};

onMounted(async () => {
  try {
    loading.value = true;
    await productStore.fetchProduct(productId.value);
    loading.value = false;
  } catch (err: any) {
    loading.value = false;
    error.value = err.response?.data?.message || 'Failed to load product';
  }
});
</script>