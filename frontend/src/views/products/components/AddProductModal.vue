<template>
  <AppModal
    v-model="isOpen"
    :title="modalTitle"
    size="sm"
    :persistent="true"
    @close="close"
  >
    <template #body>
      <form @submit.prevent="save" class="space-y-2">
        <!-- Product Name -->
        <div class="form-group">
          <label class="form-label">Product Name <span class="text-red-500">*</span></label>
          <input
            v-model="form.name"
            type="text"
            class="form-input"
            placeholder="Enter product name"
            required
          />
        </div>

        <!-- Auto Parts Fields -->
        <template v-if="shopType === 'auto-parts'">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Brand</label>
              <div class="flex gap-1">
                <select v-model="form.brand_id" class="form-input flex-1">
                  <option :value="null">Select Brand</option>
                  <option v-for="brand in brands" :key="brand.id" :value="brand.id">
                    {{ brand.name }}
                  </option>
                </select>
                <button type="button" class="btn-add-new" @click="showBrandInput = !showBrandInput" title="Add new brand">+</button>
              </div>
              <div v-if="showBrandInput" class="mt-1 flex gap-1">
                <input v-model="newBrandName" type="text" class="form-input flex-1" placeholder="New brand" @keyup.enter="createNewBrand" />
                <button type="button" class="btn-save-small" @click="createNewBrand">Add</button>
                <button type="button" class="btn-cancel-small" @click="showBrandInput = false; newBrandName = ''">✕</button>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Category</label>
              <div class="flex gap-1">
                <select v-model="form.category_id" class="form-input flex-1">
                  <option :value="null">Select Category</option>
                  <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                    {{ cat.name }}
                  </option>
                </select>
                <button type="button" class="btn-add-new" @click="showCategoryInput = !showCategoryInput" title="Add new category">+</button>
              </div>
              <div v-if="showCategoryInput" class="mt-1 flex gap-1">
                <input v-model="newCategoryName" type="text" class="form-input flex-1" placeholder="New category" @keyup.enter="createNewCategory" />
                <button type="button" class="btn-save-small" @click="createNewCategory">Add</button>
                <button type="button" class="btn-cancel-small" @click="showCategoryInput = false; newCategoryName = ''">✕</button>
              </div>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Vehicle</label>
            <input v-model="form.vehicle" type="text" class="form-input" placeholder="e.g., Toyota Corolla" />
          </div>
        </template>

        <!-- Feed & Fodder Fields -->
        <template v-else>
          <div class="form-group">
            <label class="form-label">Category</label>
            <div class="flex gap-1">
              <select v-model="form.category_id" class="form-input flex-1">
                <option :value="null">Select Category</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                  {{ cat.name }}
                </option>
              </select>
              <button type="button" class="btn-add-new" @click="showCategoryInput = !showCategoryInput" title="Add new category">+</button>
            </div>
            <div v-if="showCategoryInput" class="mt-1 flex gap-1">
              <input v-model="newCategoryName" type="text" class="form-input flex-1" placeholder="New category" @keyup.enter="createNewCategory" />
              <button type="button" class="btn-save-small" @click="createNewCategory">Add</button>
              <button type="button" class="btn-cancel-small" @click="showCategoryInput = false; newCategoryName = ''">✕</button>
            </div>
          </div>

          <!-- Unit 1 -->
          <div class="form-group">
            <label class="form-label">Unit 1 <span class="text-red-500">*</span></label>
            <div class="flex gap-1">
              <select v-model="form.unit_1" class="form-input flex-1">
                <option value="Bags">Bags</option>
                <option value="Bales">Bales</option>
                <option value="Open Silage">Open Silage</option>
                <option value="Kg">Kg</option>
                <option value="Tons">Tons</option>
                <option value="Liters">Liters</option>
                <option value="custom">+ Add New</option>
              </select>
              <input
                v-if="form.unit_1 === 'custom'"
                v-model="form.unit_1_custom"
                type="text"
                class="form-input"
                placeholder="Unit name"
                style="width: 90px;"
              />
            </div>
          </div>

          <!-- Unit 2 - Hardcoded as KG for Fodder -->
          <div class="form-group">
            <label class="form-label">Unit 2 <span class="text-red-500">*</span></label>
            <div class="flex gap-1">
              <input 
                type="text" 
                class="form-input" 
                value="KG" 
                disabled
                style="background: #f3f4f6; color: #374151; font-weight: 600; cursor: not-allowed;"
              />
              <span class="unit-hint">(Always in KG for Fodder)</span>
            </div>
          </div>

          <!-- Unit 1 Label Only -->
          <div class="form-group">
            <label class="form-label">Unit 1 Label</label>
            <input v-model="form.unit_1_label" type="text" class="form-input" placeholder="e.g., Bags" />
          </div>
        </template>

        <!-- Minimum Stock -->
        <div class="form-group">
          <label class="form-label">Minimum Stock</label>
          <input v-model.number="form.minimum_stock" type="number" class="form-input" placeholder="0" min="0" />
        </div>
      </form>
    </template>

    <template #footer>
      <div class="flex justify-end gap-2">
        <button type="button" class="btn-cancel" @click="close" :disabled="saving">Cancel</button>
        <button type="submit" class="btn-save" :disabled="saving || !form.name.trim()" @click="save">
          {{ saving ? 'Saving...' : 'Add Product' }}
        </button>
      </div>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, watch, computed } from 'vue';
import AppModal from '@/components/common/AppModal.vue';
import { useToastStore } from '@/stores/toast';
import { useShopStore } from '@/stores/shop';
import api from '@/api';

// ============================================================
// PROPS
// ============================================================
const props = defineProps<{
  show: boolean;
  shopType: string;
  brands?: any[];
  categories?: any[];
}>();

// ============================================================
// EMITS
// ============================================================
const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'save', product: any): void;
  (e: 'brand-added', brand: any): void;
  (e: 'category-added', category: any): void;
}>();

// ============================================================
// STORES
// ============================================================
const toastStore = useToastStore();
const shopStore = useShopStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
const saving = ref(false);
const submitCount = ref(0);

const form = ref({
  name: '',
  brand_id: null as number | null,
  category_id: null as number | null,
  vehicle: '',
  minimum_stock: 0,
  unit_1: 'Bags',
  unit_2: 'Kg',
  unit_1_label: 'Bags',
  unit_2_label: 'Kgs',
  unit_1_custom: '',
  unit_2_custom: '',
});

const showBrandInput = ref(false);
const showCategoryInput = ref(false);
const newBrandName = ref('');
const newCategoryName = ref('');

// ============================================================
// COMPUTED
// ============================================================
const isOpen = computed({
  get: () => props.show,
  set: (val) => { if (!val) close(); }
});

const modalTitle = computed(() => {
  return props.shopType === 'auto-parts' ? 'Add Auto Parts Product' : 'Add Feed & Fodder Product';
});

// ============================================================
// METHODS
// ============================================================
function close() {
  if (saving.value) return;
  emit('close');
  resetForm();
}

function resetForm() {
  form.value = {
    name: '',
    brand_id: null,
    category_id: null,
    vehicle: '',
    minimum_stock: 0,
    unit_1: 'Bags',
    unit_2: 'Kg',
    unit_1_label: 'Bags',
    unit_2_label: 'Kgs',
    unit_1_custom: '',
    unit_2_custom: '',
  };
  showBrandInput.value = false;
  showCategoryInput.value = false;
  newBrandName.value = '';
  newCategoryName.value = '';
  submitCount.value = 0;
}

async function createNewBrand() {
  if (!newBrandName.value.trim()) {
    showToast('Please enter a brand name', 'warning');
    return;
  }
  try {
    const response = await api.post('/brands', { name: newBrandName.value.trim() });
    if (response.data.success) {
      const newBrand = response.data.data;
      emit('brand-added', newBrand);
      form.value.brand_id = newBrand.id;
      showBrandInput.value = false;
      newBrandName.value = '';
      showToast('Brand added successfully', 'success');
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || 'Failed to add brand', 'error');
  }
}

async function createNewCategory() {
  if (!newCategoryName.value.trim()) {
    showToast('Please enter a category name', 'warning');
    return;
  }
  try {
    const response = await api.post('/categories', { name: newCategoryName.value.trim() });
    if (response.data.success) {
      const newCategory = response.data.data;
      emit('category-added', newCategory);
      form.value.category_id = newCategory.id;
      showCategoryInput.value = false;
      newCategoryName.value = '';
      showToast('Category added successfully', 'success');
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || 'Failed to add category', 'error');
  }
}

// ============================================================
// SAVE - FIXED: Prevents duplicate submissions
// ============================================================
async function save() {
  // ✅ Prevent duplicate submissions
  if (saving.value) {
    console.log('⚠️ Save already in progress, skipping...');
    return;
  }

  // ✅ Prevent multiple clicks
  submitCount.value++;
  if (submitCount.value > 1) {
    console.log('⚠️ Multiple submit attempts detected, skipping...');
    return;
  }

  if (!form.value.name.trim()) {
    showToast('Product name is required', 'warning');
    submitCount.value = 0;
    return;
  }

  const shopId = shopStore.currentShopId;
  if (!shopId) {
    showToast('No shop selected. Please select a shop first.', 'error');
    submitCount.value = 0;
    return;
  }

  saving.value = true;
  
  try {
    const payload: any = {
      shop_id: shopId,
      name: form.value.name.trim(),
      brand_id: form.value.brand_id,
      category_id: form.value.category_id,
      vehicle: form.value.vehicle || null,
      minimum_stock: Math.round(form.value.minimum_stock || 0),
      selling_price: 0,
      purchase_price: 0,
      stock_quantity: 0,
      shop_type: props.shopType,
      unit: 'piece',
      is_active: true,
    };

    if (props.shopType !== 'auto-parts') {
      const unit1 = form.value.unit_1 === 'custom' ? form.value.unit_1_custom : form.value.unit_1;
      
      payload.unit_1 = unit1 || 'Bags';
      payload.unit_2 = 'Kg';
      payload.unit_1_label = form.value.unit_1_label || unit1 || 'Bags';
      payload.unit_2_label = 'KG';
    }

    console.log('📤 Sending product payload:', payload);

    const response = await api.post('/products', payload);
    console.log('📦 Product creation response:', response.data);
    
    if (response.data.success && response.data.data) {
      const createdProduct = response.data.data;
      console.log('✅ Product created successfully:', createdProduct);
      
      // ✅ Emit the actual product data
      emit('save', createdProduct);
      
      // ✅ Reset submit count
      submitCount.value = 0;
      
      // ✅ Close the modal
      close();
      showToast('Product added successfully!', 'success');
    } else {
      showToast(response.data.message || 'Failed to add product', 'error');
      submitCount.value = 0;
    }
    
  } catch (error: any) {
    console.error('❌ Error saving product:', error);
    const message = error.response?.data?.message || error.message || 'Failed to add product';
    showToast(message, 'error');
    submitCount.value = 0;
  } finally {
    saving.value = false;
  }
}

// ============================================================
// WATCHERS
// ============================================================
watch(() => props.show, (val) => {
  if (val) {
    resetForm();
    saving.value = false;
    submitCount.value = 0;
  }
});
</script>

<style scoped>
.form-group { margin-bottom: 0; }
.form-label {
  display: block;
  font-size: 10px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 2px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}
.text-red-500 { color: #ef4444; }
.form-input {
  width: 100%;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 11px;
  transition: all 0.2s;
  background: #ffffff;
  height: 28px;
}
.form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}
.form-hint {
  font-size: 9px;
  color: #6b7280;
  margin-top: 2px;
}
.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
}
.flex { display: flex; }
.flex-1 { flex: 1; }
.gap-1 { gap: 4px; }
.gap-2 { gap: 6px; }
.justify-end { justify-content: flex-end; }
.mt-1 { margin-top: 4px; }
.unit-hint {
  font-size: 9px;
  color: #6b7280;
  display: flex;
  align-items: center;
  white-space: nowrap;
}

.btn-add-new {
  padding: 0 8px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 14px;
  font-weight: 600;
  color: #059669;
  cursor: pointer;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
  min-width: 28px;
  height: 28px;
}
.btn-add-new:hover {
  background: #ecfdf5;
  border-color: #059669;
}
.btn-save-small {
  padding: 2px 10px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  font-size: 10px;
  cursor: pointer;
  transition: all 0.2s;
  height: 28px;
}
.btn-save-small:hover {
  background: #047857;
}
.btn-cancel-small {
  padding: 2px 8px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  cursor: pointer;
  color: #6b7280;
  transition: all 0.2s;
  height: 28px;
}
.btn-cancel-small:hover {
  background: #e5e7eb;
}
.btn-cancel {
  padding: 4px 14px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 11px;
  color: #374151;
  transition: all 0.2s;
  height: 30px;
}
.btn-cancel:hover {
  background: #e5e7eb;
}
.btn-save {
  padding: 4px 16px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 11px;
  font-weight: 500;
  transition: all 0.2s;
  height: 30px;
}
.btn-save:hover:not(:disabled) {
  background: #047857;
}
.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.space-y-2 > * + * { margin-top: 6px; }

@media (max-width: 600px) {
  .form-row {
    grid-template-columns: 1fr;
    gap: 0;
  }
}
</style>