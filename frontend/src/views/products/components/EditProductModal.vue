<template>
  <AppModal
    v-model="isOpen"
    :title="modalTitle"
    size="sm"
    :persistent="true"
    @close="close"
  >
    <!-- Body -->
    <template #body>
      <div v-if="!product" class="loading-text">Loading product data...</div>

      <form v-else @submit.prevent="save" class="space-y-2">
        <!-- Product Name -->
        <div class="form-group">
          <label class="form-label">Product Name <span class="text-red-500">*</span></label>
          <input
            v-model="form.name"
            type="text"
            class="form-input"
            required
          />
        </div>

        <!-- Auto Parts Fields -->
        <template v-if="shopType === 'auto-parts'">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Brand</label>
              <select v-model="form.brand_id" class="form-input">
                <option :value="null">Select Brand</option>
                <option v-for="brand in brands" :key="brand.id" :value="brand.id">
                  {{ brand.name }}
                </option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Category</label>
              <select v-model="form.category_id" class="form-input">
                <option :value="null">Select Category</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                  {{ cat.name }}
                </option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Vehicle</label>
            <input
              v-model="form.vehicle"
              type="text"
              class="form-input"
              placeholder="e.g., Toyota Corolla"
            />
          </div>
        </template>

        <!-- Feed & Fodder Fields -->
        <template v-else>
          <div class="form-group">
            <label class="form-label">Category</label>
            <select v-model="form.category_id" class="form-input">
              <option :value="null">Select Category</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                {{ cat.name }}
              </option>
            </select>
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
              <span class="unit-hint">(Always in KG)</span>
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
          <input
            v-model.number="form.minimum_stock"
            type="number"
            class="form-input"
            placeholder="0"
            min="0"
          />
        </div>

        <!-- Active Status -->
        <div class="form-check">
          <input type="checkbox" v-model="form.is_active" id="editProdActive" />
          <label for="editProdActive">Active</label>
        </div>
      </form>
    </template>

    <!-- Footer -->
    <template #footer>
      <div class="flex justify-end gap-2">
        <button type="button" class="btn-cancel" @click="close">
          Cancel
        </button>
        <button type="submit" class="btn-save" :disabled="saving" @click="save">
          {{ saving ? 'Saving...' : 'Save Changes' }}
        </button>
      </div>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, watch, computed } from 'vue';
import AppModal from '@/components/common/AppModal.vue';
import { useToastStore } from '@/stores/toast';

// ============================================================
// PROPS
// ============================================================
const props = defineProps<{
  show: boolean;
  product: any;
  brands?: any[];
  categories?: any[];
  shopType?: string;
}>();

// ============================================================
// EMITS
// ============================================================
const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'save', data: any): void;
}>();

// ============================================================
// STORES
// ============================================================
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
const saving = ref(false);

const form = ref({
  id: null as number | null,
  name: '',
  brand_id: null as number | null,
  category_id: null as number | null,
  vehicle: '',
  minimum_stock: 0,
  is_active: true,
  // Feed & Fodder fields
  unit_1: 'Bags',
  unit_2: 'Kg', // Always KG for Fodder
  unit_1_label: 'Bags',
  unit_2_label: 'Kgs', // Always KG for Fodder
  unit_1_custom: '',
  unit_2_custom: '',
});

// ============================================================
// COMPUTED
// ============================================================
const isOpen = computed({
  get: () => props.show,
  set: (val) => { if (!val) close(); }
});

const shopType = computed(() => props.shopType || 'auto-parts');

const modalTitle = computed(() => {
  return shopType.value === 'auto-parts' ? 'Edit Auto Parts Product' : 'Edit Feed & Fodder Product';
});

// ============================================================
// WATCHERS
// ============================================================
watch(() => props.product, (newProduct) => {
  if (newProduct) {
    form.value = {
      id: newProduct.id,
      name: newProduct.name || '',
      brand_id: newProduct.brand_id || null,
      category_id: newProduct.category_id || null,
      vehicle: newProduct.vehicle || '',
      minimum_stock: newProduct.minimum_stock || 0,
      is_active: newProduct.is_active !== undefined ? newProduct.is_active : true,
      // Feed & Fodder fields
      unit_1: newProduct.unit_1 || 'Bags',
      unit_2: 'Kg', // Always KG for Fodder
      unit_1_label: newProduct.unit_1_label || 'Bags',
      unit_2_label: 'KG', // Always KG for Fodder
      unit_1_custom: '',
      unit_2_custom: '',
    };
  }
}, { immediate: true });

// ============================================================
// METHODS
// ============================================================
function close() {
  emit('close');
}

async function save() {
  if (!form.value.name.trim()) {
    showToast('Product name is required', 'warning');
    return;
  }

  saving.value = true;
  try {
    const payload: any = {
      id: form.value.id,
      name: form.value.name.trim(),
      brand_id: form.value.brand_id,
      category_id: form.value.category_id,
      vehicle: form.value.vehicle || null,
      minimum_stock: form.value.minimum_stock || 0,
      is_active: form.value.is_active,
      shop_type: shopType.value,
    };

    // Auto Parts: no units needed
    if (shopType.value === 'auto-parts') {
      // Nothing extra needed
    }
    // Feed & Fodder: units needed
    else {
      const unit1 = form.value.unit_1 === 'custom' ? form.value.unit_1_custom : form.value.unit_1;
      
      payload.unit_1 = unit1 || 'Bags';
      payload.unit_2 = 'Kg'; // Always KG for fodder shop
      payload.unit_1_label = form.value.unit_1_label || unit1 || 'Bags';
      payload.unit_2_label = 'KG'; // Always KG for fodder shop
    }

    emit('save', payload);
  } catch (error: any) {
    showToast(error.message || 'Failed to update product', 'error');
  } finally {
    saving.value = false;
  }
}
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
.form-check {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 2px;
}
.form-check input[type="checkbox"] {
  width: 14px;
  height: 14px;
  cursor: pointer;
  accent-color: #059669;
}
.form-check label {
  cursor: pointer;
  font-size: 11px;
  color: #4b5563;
}
.unit-hint {
  font-size: 9px;
  color: #6b7280;
  display: flex;
  align-items: center;
  white-space: nowrap;
}
.flex { display: flex; }
.flex-1 { flex: 1; }
.gap-1 { gap: 4px; }
.gap-2 { gap: 6px; }
.justify-end { justify-content: flex-end; }
.loading-text {
  text-align: center;
  padding: 20px;
  color: #6b7280;
  font-size: 12px;
}
.space-y-2 > * + * { margin-top: 6px; }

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

@media (max-width: 600px) {
  .form-row {
    grid-template-columns: 1fr;
    gap: 0;
  }
}
</style>