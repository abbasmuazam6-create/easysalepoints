<template>
  <div class="max-w-4xl mx-auto">
    <div class="flex items-center gap-3 mb-4">
      <button @click="closeTab" class="text-gray-500 hover:text-gray-700 transition-colors">
        <font-awesome-icon icon="fa-solid fa-arrow-left" />
      </button>
      <div>
        <h1 class="text-lg font-semibold text-gray-900">Edit Product</h1>
        <p class="text-xs text-gray-500">Update product details</p>
      </div>
    </div>

    <div v-if="loading" class="flex justify-center py-12">
      <LoadingSpinner text="Loading product..." />
    </div>

    <div v-else-if="error" class="bg-red-50 border border-red-200 rounded-lg p-6 text-center">
      <font-awesome-icon icon="fa-regular fa-circle-exclamation" class="text-3xl text-red-500 mb-3" />
      <p class="text-red-600">{{ error }}</p>
      <button @click="closeTab" class="text-emerald-600 hover:text-emerald-700 mt-4 inline-block">
        Close Tab
      </button>
    </div>

    <ProductForm v-else :product-id="productId" @success="handleSuccess" />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useProductStore } from '@/stores/product';
import { useTabStore } from '@/stores/tabs';
import ProductForm from './components/ProductForm.vue';
import LoadingSpinner from '@/components/common/LoadingSpinner.vue';

const route = useRoute();
const router = useRouter();
const tabStore = useTabStore();
const productStore = useProductStore();

const productId = ref(Number(route.params.id));
const loading = ref(true);
const error = ref('');

const closeTab = () => {
  const tabId = `product-edit-${productId.value}`;
  tabStore.removeTab(tabId);
  if (tabStore.tabs.length === 0) {
    router.push('/dashboard');
  }
};

const handleSuccess = () => {
  closeTab();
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