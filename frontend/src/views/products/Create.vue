<template>
  <div class="product-create">
    <div class="page-header">
      <h2>➕ Add Product</h2>
      <div class="header-actions">
        <button class="btn-secondary" @click="goBack">← Back to Products</button>
        <button class="btn-primary" @click="save" :disabled="saving">
          {{ saving ? 'Saving...' : '💾 Save Product' }}
        </button>
      </div>
    </div>

    <div class="form-container">
      <div v-if="validationErrors.length > 0" class="validation-errors">
        <p class="error-title">Please fix the following errors:</p>
        <ul>
          <li v-for="(error, index) in validationErrors" :key="index">{{ error }}</li>
        </ul>
      </div>

      <div class="form-group">
        <label>Product Name *</label>
        <input v-model="form.name" class="form-input" required placeholder="Enter product name" />
      </div>

      <div v-if="shopType === 'auto-parts'" class="form-group">
        <label>Vehicle</label>
        <input v-model="form.vehicle" class="form-input" placeholder="e.g., Toyota Camry 2020" />
      </div>

      <div class="form-group">
        <label>{{ categoryLabel }} *</label>
        <div class="select-with-add">
          <select v-model="form.category_brand_id" class="form-input" required>
            <option :value="null">Select {{ categoryLabel }}</option>
            <option v-for="item in categoryList" :key="item.id" :value="item.id">
              {{ item.name }}
            </option>
          </select>
          <button type="button" class="btn-add-new" @click="openAddBrandModal">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <line x1="12" y1="5" x2="12" y2="19"/>
              <line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
          </button>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Sale Price *</label>
          <input v-model.number="form.selling_price" type="number" step="1" class="form-input" required placeholder="0" />
        </div>
        <div class="form-group">
          <label>Purchase Price</label>
          <input v-model.number="form.purchase_price" type="number" step="1" class="form-input" placeholder="0" />
        </div>
      </div>

      <div class="form-group">
        <label>Minimum Stock</label>
        <input v-model.number="form.minimum_stock" type="number" step="1" class="form-input" placeholder="0" />
      </div>

      <div class="form-group">
        <label>Description</label>
        <textarea v-model="form.description" class="form-input" rows="2" placeholder="Product description..."></textarea>
      </div>

      <div class="form-check">
        <input type="checkbox" v-model="form.is_active" id="isActive" />
        <label for="isActive">Active</label>
      </div>
    </div>

    <!-- Add Brand Modal -->
    <div v-if="showAddBrandModal" class="modal-overlay" @click.self="closeAddBrandModal">
      <div class="modal-content modal-sm">
        <div class="modal-header">
          <h4>➕ Add {{ categoryLabel }}</h4>
          <button class="modal-close" @click="closeAddBrandModal">×</button>
        </div>
        <form @submit.prevent="saveBrand">
          <div class="modal-body">
            <div class="form-group">
              <label>{{ categoryLabel }} Name *</label>
              <input v-model="newBrandName" class="form-input form-input-sm" required placeholder="Enter name" />
            </div>
          </div>
          <div class="modal-actions">
            <button type="button" class="btn-cancel btn-sm" @click="closeAddBrandModal">Cancel</button>
            <button type="submit" class="btn-save btn-sm" :disabled="savingBrand">
              {{ savingBrand ? 'Adding...' : '➕ Add' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useShopStore } from '@/stores/shop';
import { useProductStore } from '@/stores/product';
import { useToastStore } from '@/stores/toast';
import api from '@/api';

const router = useRouter();
const shopStore = useShopStore();
const productStore = useProductStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

const saving = ref(false);
const validationErrors = ref<string[]>([]);
const categories = ref<any[]>([]);
const brands = ref<any[]>([]);

const showAddBrandModal = ref(false);
const newBrandName = ref('');
const savingBrand = ref(false);

const shopType = computed(() => shopStore.currentShopType || 'auto-parts');
const categoryLabel = computed(() => shopType.value === 'auto-parts' ? 'Brand' : 'Category');

const categoryList = computed(() => {
  return shopType.value === 'auto-parts' ? brands.value : categories.value;
});

const form = ref({
  name: '',
  vehicle: '',
  category_brand_id: null as number | null,
  selling_price: 0,
  purchase_price: 0,
  minimum_stock: 0,
  description: '',
  is_active: true,
});

function goBack() {
  router.push('/dashboard/products');
}

async function loadCategories() {
  try {
    const endpoint = shopType.value === 'auto-parts' ? '/brands' : '/categories';
    const response = await api.get(endpoint, { params: { active_only: true } });
    if (response.data.success) {
      if (shopType.value === 'auto-parts') {
        brands.value = response.data.data || [];
      } else {
        categories.value = response.data.data || [];
      }
    }
  } catch (error) {
    console.error('Error loading categories:', error);
  }
}

function openAddBrandModal() {
  newBrandName.value = '';
  showAddBrandModal.value = true;
}

function closeAddBrandModal() {
  showAddBrandModal.value = false;
  newBrandName.value = '';
}

async function saveBrand() {
  if (!newBrandName.value.trim()) {
    showToast(`${categoryLabel.value} name is required`, 'warning');
    return;
  }

  savingBrand.value = true;
  try {
    const endpoint = shopType.value === 'auto-parts' ? '/brands' : '/categories';
    const response = await api.post(endpoint, {
      name: newBrandName.value.trim(),
      is_active: true,
    });

    if (response.data.success) {
      showToast(`${categoryLabel.value} added successfully!`, 'success');
      const newItem = response.data.data;
      if (shopType.value === 'auto-parts') {
        brands.value = [...brands.value, newItem];
      } else {
        categories.value = [...categories.value, newItem];
      }
      form.value.category_brand_id = newItem.id;
      closeAddBrandModal();
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || 'Failed to add brand', 'error');
  } finally {
    savingBrand.value = false;
  }
}

async function save() {
  validationErrors.value = [];

  if (!form.value.name) validationErrors.value.push('Product name is required');
  if (!form.value.category_brand_id) validationErrors.value.push(`Please select a ${categoryLabel.value}`);
  if (!form.value.selling_price || form.value.selling_price < 0) validationErrors.value.push('Please enter a valid sale price');

  if (validationErrors.value.length > 0) {
    showToast(validationErrors.value.join('. '), 'error');
    return;
  }

  saving.value = true;
  try {
    const data: any = {
      name: form.value.name,
      vehicle: form.value.vehicle || null,
      description: form.value.description || null,
      selling_price: form.value.selling_price,
      purchase_price: form.value.purchase_price || 0,
      minimum_stock: form.value.minimum_stock || 0,
      is_active: form.value.is_active,
    };

    if (shopType.value === 'auto-parts') {
      data.brand_id = form.value.category_brand_id;
    } else {
      data.category_id = form.value.category_brand_id;
    }

    await productStore.createProduct(data);
    showToast('Product created successfully!', 'success');
    router.push('/dashboard/products');
  } catch (error: any) {
    const message = error.response?.data?.errors 
      ? Object.values(error.response.data.errors).flat().join(', ')
      : error.response?.data?.message || 'Failed to create product';
    showToast(message, 'error');
  } finally {
    saving.value = false;
  }
}

onMounted(() => {
  loadCategories();
});
</script>

<style scoped>
.product-create { padding: 0; }

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.page-header h2 {
  font-size: 18px;
  font-weight: 600;
  color: #1a2332;
  margin: 0;
}

.header-actions {
  display: flex;
  gap: 8px;
}

.btn-secondary {
  padding: 6px 14px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
}

.btn-secondary:hover { background: #e5e7eb; }

.btn-primary {
  padding: 6px 14px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
}

.btn-primary:hover { background: #047857; }
.btn-primary:disabled { opacity: 0.6; cursor: not-allowed; }

.form-container {
  background: white;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  padding: 20px;
  max-width: 600px;
}

.validation-errors {
  background: #fee2e2;
  border: 1px solid #fecaca;
  border-radius: 4px;
  padding: 10px 14px;
  margin-bottom: 16px;
}

.validation-errors .error-title {
  font-weight: 600;
  color: #991b1b;
  margin: 0 0 4px 0;
  font-size: 13px;
}

.validation-errors ul {
  margin: 0;
  padding-left: 20px;
  color: #991b1b;
  font-size: 13px;
}

.form-group {
  margin-bottom: 14px;
}

.form-group label {
  display: block;
  font-size: 12px;
  font-weight: 500;
  color: #4b5563;
  margin-bottom: 4px;
}

.form-input {
  width: 100%;
  padding: 6px 10px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 13px;
}

.form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5,150,105,0.1);
}

textarea.form-input {
  resize: vertical;
  min-height: 50px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}

.select-with-add {
  display: flex;
  gap: 4px;
  align-items: center;
}

.select-with-add select { flex: 1; }

.btn-add-new {
  padding: 0 6px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  height: 32px;
  min-width: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-add-new:hover { background: #047857; }

.form-check {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 4px;
}

.form-check label {
  font-size: 13px;
  color: #4b5563;
  cursor: pointer;
}

.modal-overlay {
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0,0,0,0.4);
  z-index: 9999;
  display: flex;
  justify-content: center;
  align-items: center;
}

.modal-content {
  background: white;
  border-radius: 10px;
  padding: 20px;
  max-width: 380px;
  width: 95%;
  box-shadow: 0 20px 60px rgba(0,0,0,0.2);
}

.modal-sm { max-width: 380px; padding: 16px; }

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
  padding-bottom: 10px;
  border-bottom: 1px solid #e5e7eb;
}

.modal-header h4 {
  margin: 0;
  font-size: 15px;
  font-weight: 600;
  color: #0f172a;
}

.modal-close {
  background: none;
  border: none;
  font-size: 22px;
  cursor: pointer;
  color: #94a3b8;
}
.modal-close:hover { color: #dc2626; }

.modal-actions {
  display: flex;
  gap: 6px;
  justify-content: flex-end;
  padding-top: 10px;
  border-top: 1px solid #e5e7eb;
}

.btn-cancel {
  padding: 4px 12px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
  height: 28px;
}

.btn-cancel:hover { background: #e5e7eb; }

.btn-save {
  padding: 4px 14px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
  height: 28px;
}

.btn-save:hover { background: #047857; }
.btn-save:disabled { opacity: 0.6; cursor: not-allowed; }

.btn-sm { height: 26px; font-size: 11px; padding: 3px 10px; }

@media (max-width: 768px) {
  .form-row { grid-template-columns: 1fr; }
  .page-header { flex-direction: column; align-items: stretch; gap: 8px; }
}
</style>